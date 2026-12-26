<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Support\Features as FeatureFlags;
use App\Support\SiteSettings;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Функции сайта')]
class Features extends Component
{
    use RequiresAdmin, Flashes;

    public bool $subscriptions = false;
    public bool $promo = false;
    public bool $priority = false;

    public function mount(): void
    {
        $this->subscriptions = FeatureFlags::subscriptions();
        $this->promo = FeatureFlags::promo();
        $this->priority = FeatureFlags::priority();
    }

    public function save(): void
    {
        $changes = [];

        foreach (['subscriptions' => $this->subscriptions, 'promo' => $this->promo, 'priority' => $this->priority] as $name => $on) {
            if ((bool) $on !== (SiteSettings::get(FeatureFlags::KEYS[$name]) === '1')) {
                $changes[$name] = $on;
            }

            SiteSettings::set(FeatureFlags::KEYS[$name], $on ? '1' : '0');
        }

        if ($changes) {
            AdminAuditLog::create([
                'admin_id' => auth()->id(), 'action' => 'features.update', 'subject_type' => 'features', 'subject_id' => '0',
                'details' => $changes,
            ]);
        }

        $this->ok('Сохранено.');
    }

    public function render()
    {
        return view('livewire.admin.features');
    }
}
