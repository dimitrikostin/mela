<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\OpensRow;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AccessLog;
use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Администраторы')]
class Admins extends Component
{
    use RequiresAdmin, Flashes, OpensRow;

    public bool $creating = false;
    public string $name = '';
    public string $email = '';
    /** @var array<int,string> */
    public array $perms = [];
    /** @var array<int,string> разделы, где права только на чтение */
    public array $ro = [];

    /** Права и признаки «только чтение» одним списком для хранения: ['companies', 'ro:companies', …]. */
    private function packPerms(): array
    {
        $perms = array_values(array_unique($this->perms));

        return array_merge($perms, array_map(fn ($k) => 'ro:'.$k, array_values(array_intersect($this->ro, $perms))));
    }

    public function startCreate(): void
    {
        $this->creating = true;
        $this->name = $this->email = '';
        $this->perms = [];
        $this->ro = [];
        $this->resetErrorBag();
    }

    public function closeRow(): void
    {
        $this->openId = null;
        $this->creating = false;
        $this->resetErrorBag();
    }

    public function cancelCreate(): void
    {
        $this->creating = false;
    }

    public function create(): void
    {
        $this->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email:rfc|max:190|unique:users,email',
            'perms' => 'array',
            'perms.*' => 'in:'.implode(',', array_keys(AdminPermissions::LIST)),
            'ro' => 'array',
            'ro.*' => 'in:'.implode(',', array_keys(AdminPermissions::LIST)),
        ], [
            'email.unique' => 'Этот адрес уже зарегистрирован на сайте. Укажите другой адрес для администратора.',
        ], ['name' => 'имя', 'email' => 'адрес почты']);

        $user = User::create([
            'name' => $this->name,
            'email' => mb_strtolower(trim($this->email)),
            'password' => Str::random(40),
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
        ]);
        $user->forceFill(['admin_super' => false, 'admin_permissions' => $this->packPerms()])->save();

        AccessLog::record('admin.user', null, 'user', $user->id, ['action' => 'create', 'permissions' => $this->packPerms()]);

        // Пароль задаёт сам администратор по ссылке из письма
        Password::sendResetLink(['email' => $user->email]);

        $this->creating = false;
        $this->ok('Администратор создан. На '.$user->email.' отправлено письмо со ссылкой для установки пароля.');
    }

    public function openRow(string $id): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->findOrFail($id);
        $this->openId = $id;
        $all = $user->admin_super ? [] : array_values((array) $user->admin_permissions);
        $this->perms = array_values(array_filter($all, fn ($k) => ! str_starts_with($k, 'ro:')));
        $this->ro = array_values(array_map(fn ($k) => substr($k, 3), array_filter($all, fn ($k) => str_starts_with($k, 'ro:'))));
        $this->resetErrorBag();
    }

    public function savePerms(): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->findOrFail($this->openId);

        if ($user->admin_super) {
            $this->fail('У суперадминистратора права не меняются.');
            return;
        }

        $keys = 'in:'.implode(',', array_keys(AdminPermissions::LIST));
        $this->validate(['perms' => 'array', 'perms.*' => $keys, 'ro' => 'array', 'ro.*' => $keys]);
        $before = (array) $user->admin_permissions;
        $user->forceFill(['admin_permissions' => $this->packPerms()])->save();

        AccessLog::record('admin.user', null, 'user', $user->id, ['action' => 'permissions', 'before' => $before, 'after' => $this->packPerms()]);
        $this->closeRow();
        $this->ok('Права сохранены.');
    }

    /** Лишает прав администратора: учётная запись остаётся обычной без доступа к админке. Суперадмина понизить нельзя. */
    public function revoke(): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->findOrFail($this->openId);

        if ($user->admin_super || $user->id === auth()->id()) {
            $this->fail('Суперадминистратора и себя лишить прав нельзя.');
            return;
        }

        $user->forceFill(['role' => User::ROLE_CUSTOMER, 'admin_permissions' => null])->save();
        AccessLog::record('admin.user', null, 'user', $user->id, ['action' => 'revoke']);
        $this->closeRow();
        $this->ok('Права администратора сняты.');
    }

    public function render()
    {
        return view('livewire.admin.admins', [
            'admins' => User::where('role', User::ROLE_ADMIN)->orderByDesc('admin_super')->orderBy('name')->get(),
            'permList' => AdminPermissions::LIST,
        ]);
    }
}
