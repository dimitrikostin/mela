<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdLink;
use App\Models\AdLinkClick;
use App\Models\AdminAuditLog;
use App\Models\AdCampaign;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Рекламные ссылки')]
class AdLinks extends Component
{
    use RequiresAdmin, Flashes;

    public string $name = '';
    public string $note = '';
    public string $target = '';
    public string $retarget = '';
    public ?string $openId = null;
    public int $limit = 50;
    public string $renameTo = '';
    public string $newCampaign = '';
    public string $moveTo = '';

    // Фильтры: период (all — за всё время, range — с/по) и кампания ('' все, 'none' без кампании, иначе id)
    #[Url(as: 'p')]
    public string $period = 'all';
    #[Url]
    public string $from = '';
    #[Url]
    public string $to = '';
    #[Url(as: 'c')]
    public string $campaign = '';

    // Кампания для новой ссылки и новая кампания
    public string $linkCampaign = '';
    public string $campaignName = '';

    /** @return array{0:?Carbon,1:?Carbon} */
    public function range(): array
    {
        if ($this->period !== 'range') {
            return [null, null];
        }
        $from = $this->from !== '' ? rescue(fn () => Carbon::parse($this->from)->startOfDay(), null, false) : null;
        $to = $this->to !== '' ? rescue(fn () => Carbon::parse($this->to)->endOfDay(), null, false) : null;

        return [$from, $to];
    }

    public function createCampaign(): void
    {
        $this->validate(['campaignName' => 'required|string|min:2|max:120'], [], ['campaignName' => 'название кампании']);
        $c = AdCampaign::create(['name' => trim($this->campaignName)]);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'adcampaign.create', 'subject_type' => 'ad_campaign', 'subject_id' => $c->id, 'details' => ['name' => $c->name]]);
        $this->campaignName = '';
        $this->linkCampaign = $c->id;
        $this->ok('Кампания «'.$c->name.'» создана.');
    }

    public function deleteCampaign(string $id): void
    {
        $c = AdCampaign::findOrFail($id);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'adcampaign.delete', 'subject_type' => 'ad_campaign', 'subject_id' => $c->id, 'details' => ['name' => $c->name]]);
        $c->delete();
        if ($this->campaign === $id) {
            $this->campaign = '';
        }
        $this->ok('Кампания удалена. Её ссылки остались, но без кампании.');
    }

    public function moveLink(): void
    {
        $target = $this->moveTo !== '' ? AdCampaign::find($this->moveTo)?->id : null;
        AdLink::whereKey($this->openId)->update(['campaign_id' => $target]);
        $this->ok('Кампания ссылки изменена.');
    }

    public function create(): void
    {
        $this->validate(['name' => 'required|string|min:2|max:120', 'note' => 'nullable|string|max:255'],
            ['name.required' => 'Назовите ссылку, например «Telegram-канал, пост 12».'], ['name' => 'название']);

        $target = AdLink::normalizeTarget($this->target);
        if ($target === false) {
            $this->addError('target', 'Укажите страницу этого сайта, например /snyat или https://мена.рф/kupit. Личный кабинет и админка не подходят.');
            return;
        }

        $link = AdLink::create(['code' => AdLink::newCode(), 'name' => trim($this->name), 'note' => trim($this->note) ?: null, 'target_path' => $target, 'created_by' => (string) auth()->id(),
            'campaign_id' => $this->linkCampaign !== '' ? AdCampaign::find($this->linkCampaign)?->id : null]);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'adlink.create', 'subject_type' => 'ad_link', 'subject_id' => $link->id, 'details' => ['name' => $link->name]]);
        $this->reset('name', 'note', 'target');
        $this->ok('Ссылка создана. Скопируйте её и передайте рекламной площадке.');
    }

    public function open(string $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
        $this->limit = 50;
        $link = $this->openId ? AdLink::find($id) : null;
        $this->renameTo = (string) $link?->name;
        $this->moveTo = (string) $link?->campaign_id;
        $this->retarget = (string) $link?->target_path;
    }

    /** Сменить страницу перехода: уже разосланная ссылка начнёт вести на новую страницу (код тот же). */
    public function saveTarget(): void
    {
        $target = AdLink::normalizeTarget($this->retarget);
        if ($target === false) {
            $this->addError('retarget', 'Укажите страницу этого сайта, например /rabota/kovrov. Личный кабинет и админка не подходят.');
            return;
        }
        $link = AdLink::findOrFail($this->openId);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'adlink.target', 'subject_type' => 'ad_link', 'subject_id' => $link->id, 'details' => ['from' => $link->target_path, 'to' => $target]]);
        $link->update(['target_path' => $target]);
        $this->retarget = (string) $target;
        $this->ok('Страница перехода сохранена: '.$link->url());
    }

    public function more(): void
    {
        $this->limit += 100;
    }

    public function rename(): void
    {
        $this->validate(['renameTo' => 'required|string|min:2|max:120'], [], ['renameTo' => 'название']);
        AdLink::whereKey($this->openId)->update(['name' => trim($this->renameTo)]);
        $this->ok('Название сохранено.');
    }

    public function toggle(string $id): void
    {
        $link = AdLink::findOrFail($id);
        $link->update(['is_active' => ! $link->is_active, 'deactivated_at' => $link->is_active ? now() : null]);
        $this->ok($link->is_active ? 'Ссылка включена: переходы считаются.' : 'Ссылка отключена: посетитель попадёт на сайт, но переход не учитывается.');
    }

    public function resetStats(string $id): void
    {
        AdLinkClick::where('ad_link_id', $id)->delete();
        $this->ok('Статистика переходов сброшена. Визиты и регистрации остаются привязанными к ссылке.');
    }

    public function remove(string $id): void
    {
        $link = AdLink::findOrFail($id);
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'adlink.delete', 'subject_type' => 'ad_link', 'subject_id' => $link->id, 'details' => ['name' => $link->name]]);
        $link->delete();
        $this->openId = null;
        $this->ok('Ссылка удалена вместе со статистикой переходов.');
    }

    public function render()
    {
        [$from, $to] = $this->range();
        $links = AdLink::report($from, $to, $this->campaign);
        $open = $this->openId ? $links->firstWhere('id', $this->openId) : null;
        $clickRange = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('clicked_at', '>=', $from);
            }
            if ($to) {
                $q->where('clicked_at', '<=', $to);
            }
        };

        return view('livewire.admin.ad-links', [
            'links' => $links,
            'open' => $open,
            'campaigns' => AdCampaign::withCount('links')->orderBy('name')->get(),
            'targets' => AdLink::targetOptions(),
            'clicks' => $open ? AdLinkClick::where('ad_link_id', $open->id)->tap($clickRange)->orderByDesc('clicked_at')->limit($this->limit)->get() : collect(),
            'cities' => $open ? AdLinkClick::where('ad_link_id', $open->id)->tap($clickRange)->selectRaw("coalesce(nullif(city, ''), 'не определён') as c, count(*) as n")->groupBy('c')->orderByDesc('n')->limit(8)->get() : collect(),
            'pdfUrl' => route('admin.ad-links.pdf', array_filter(['p' => $this->period, 'from' => $this->from, 'to' => $this->to, 'c' => $this->campaign])),
        ]);
    }
}
