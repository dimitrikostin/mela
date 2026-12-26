<?php

namespace App\Livewire\Concerns;

use App\Support\AdminPermissions;

/** Проверяется и при открытии страницы, и при каждом обновлении компонента: нужна роль администратора и право на раздел. */
trait RequiresAdmin
{
    public function bootRequiresAdmin(): void
    {
        $user = auth()->user();

        abort_unless($user?->isAdmin() && $user->canAdmin(AdminPermissions::forClass(static::class)), 403);

        // Админка только на своём домене и с разрешённых IP (как и страницы /admin — см. AdminHost)
        $host = \App\Support\SiteSettings::adminHost();
        abort_if($host !== '' && ! \App\Support\SiteSettings::onAdminHost(), 404);
        abort_unless(\App\Support\SiteSettings::adminIpAllowed((string) request()->ip()), 404);
    }
}
