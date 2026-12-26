<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Models\PromoCode;
use App\Models\User;
use App\Services\PromoService;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Промокоды')]
class PromoCodes extends Component
{
    use RequiresAdmin, Flashes;

    public string $code = '';
    public string $scope = 'all';
    public string $type = 'percent';   // percent | fixed
    public string $value = '';
    public string $mode = 'reusable';  // reusable | personal
    public string $email = '';
    public string $startsAt = '';
    public string $endsAt = '';
    public string $maxUses = '';
    public string $note = '';

    public function generate(): void
    {
        if (! \App\Support\Features::promo()) {
            $this->fail('Промокоды выключены в разделе «Функции сайта».');

            return;
        }

        do {
            $c = strtoupper(Str::random(8));
            $c = strtr($c, ['O' => 'X', '0' => '7', 'I' => 'K', '1' => '3', 'L' => 'M']);
        } while (PromoCode::where('code', $c)->exists());

        $this->code = $c;
    }

    public function create(): void
    {
        if (! \App\Support\Features::promo()) {
            $this->fail('Промокоды выключены в разделе «Функции сайта».');

            return;
        }

        $this->validate([
            'code' => 'required|string|min:4|max:40',
            'scope' => 'required|in:all,plan,executor',
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'mode' => 'required|in:reusable,personal',
            'startsAt' => 'nullable|date',
            'endsAt' => 'nullable|date|after:startsAt',
            'maxUses' => 'nullable|integer|min:1|max:1000000',
            'note' => 'nullable|string|max:200',
        ], ['value.regex' => 'Укажите число.', 'endsAt.after' => 'Конец должен быть позже начала.'],
            ['code' => 'код', 'value' => 'размер скидки', 'startsAt' => 'начало', 'endsAt' => 'конец', 'maxUses' => 'лимит']);

        $code = PromoService::normalize($this->code);

        if (! preg_match('/^[A-ZА-ЯЁ0-9_-]{4,40}$/u', $code)) {
            $this->addError('code', 'Код: буквы, цифры, дефис и подчёркивание, от 4 знаков.');
            return;
        }

        if (PromoCode::where('code', $code)->exists()) {
            $this->addError('code', 'Такой код уже есть.');
            return;
        }

        $num = (float) str_replace(',', '.', $this->value);

        if ($this->type === 'percent' && ($num < 1 || $num > 100 || floor($num) != $num)) {
            $this->addError('value', 'Процент — целое число от 1 до 100.');
            return;
        }

        $value = $this->type === 'percent' ? (int) $num : (int) round($num * 100);

        if ($value < 1) {
            $this->addError('value', 'Скидка должна быть больше нуля.');
            return;
        }

        $userId = null;
        if ($this->mode === 'personal') {
            $userId = User::where('email', mb_strtolower(trim($this->email)))->value('id');

            if (! $userId) {
                $this->addError('email', 'Пользователь с такой почтой не найден: персональный код выдаётся зарегистрированному.');
                return;
            }
        }

        $p = PromoCode::create([
            'code' => $code, 'scope' => $this->scope, 'discount_type' => $this->type, 'discount_value' => $value,
            'mode' => $this->mode, 'user_id' => $userId,
            'starts_at' => $this->startsAt ?: null, 'ends_at' => $this->endsAt ?: null,
            'max_uses' => $this->mode === 'personal' ? 1 : ($this->maxUses !== '' ? (int) $this->maxUses : null),
            'note' => trim($this->note) ?: null,
        ]);

        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'promo.create', 'subject_type' => 'promo', 'subject_id' => $p->id, 'details' => ['code' => $code]]);
        $this->reset(['code', 'value', 'email', 'startsAt', 'endsAt', 'maxUses', 'note']);
        $this->ok("Промокод {$code} создан.");
    }

    public function toggle(string $id): void
    {
        if (! \App\Support\Features::promo()) {
            $this->fail('Промокоды выключены в разделе «Функции сайта».');

            return;
        }

        $p = PromoCode::findOrFail($id);
        $p->update(['is_active' => ! $p->is_active]);
    }

    public function remove(string $id): void
    {
        if (! \App\Support\Features::promo()) {
            $this->fail('Промокоды выключены в разделе «Функции сайта».');

            return;
        }

        $p = PromoCode::findOrFail($id);

        if ($p->used_count > 0) {
            $this->fail('Код уже применялся: удалить нельзя, только выключить.');
            return;
        }

        $p->delete();
        $this->ok('Промокод удалён.');
    }

    public function render()
    {
        return view('livewire.admin.promo-codes', ['codes' => PromoCode::with('user')->latest('id')->limit(200)->get()]);
    }
}
