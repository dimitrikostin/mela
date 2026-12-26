<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\UsesPager;

#[Title('Рассылка')]
class Subscribers extends Component
{
    use RequiresAdmin, UsesPager;

    #[Url] public string $search = '';
    #[Url] public string $role = '';
    #[Url] public string $show = 'active';   // active | verified | revoked

    public function updating($name): void
    {
        $this->resetPage();
    }

    public static function query(string $show, string $role, string $search)
    {
        $q = User::whereNotNull('mailing_consent_at')->where('role', '!=', 'admin');

        $q = match ($show) {
            'revoked' => $q->whereNotNull('mailing_revoked_at'),
            'verified' => $q->whereNull('mailing_revoked_at')->whereNotNull('email_verified_at'),
            default => $q->whereNull('mailing_revoked_at'),
        };

        if (in_array($role, ['company', 'executor', 'customer'], true)) {
            $q->where('role', $role);
        }

        if (trim($search) !== '') {
            $s = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($search))).'%';
            $q->where(fn ($w) => $w->whereRaw('LOWER(email) LIKE ?', [$s])->orWhereRaw('LOWER(name) LIKE ?', [$s]));
        }

        return $q;
    }

    public function render()
    {
        $base = User::whereNotNull('mailing_consent_at')->where('role', '!=', 'admin');

        return view('livewire.admin.subscribers', [
            'rows' => self::query($this->show, $this->role, $this->search)->orderByDesc('mailing_consent_at')->paginate(50),
            'activeCount' => (clone $base)->whereNull('mailing_revoked_at')->count(),
            'verifiedCount' => (clone $base)->whereNull('mailing_revoked_at')->whereNotNull('email_verified_at')->count(),
            'revokedCount' => (clone $base)->whereNotNull('mailing_revoked_at')->count(),
            'totalUsers' => User::where('role', '!=', 'admin')->count(),
        ]);
    }
}
