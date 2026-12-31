<?php

namespace App\Console\Commands;

use App\Models\AdminAuditLog;
use App\Support\SiteSettings;
use Illuminate\Console\Command;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Доступ к админке из консоли сервера (если сменился IP и в админку не попасть):
 *   php artisan admin:access                      — показать домен и список IP
 *   php artisan admin:access --add-ip=1.2.3.4     — добавить IP (или сеть 1.2.3.0/24)
 *   php artisan admin:access --remove-ip=1.2.3.4  — убрать IP
 *   php artisan admin:access --host=admin.мена.рф — задать домен админки (--host=off — убрать)
 *   php artisan admin:access --clear-ips          — снять ограничение по IP (админка с любых адресов)
 */
class AdminAccess extends Command
{
    protected $signature = 'admin:access {--add-ip=* : добавить IP или сеть} {--remove-ip=* : убрать IP или сеть} {--host= : домен админки, off — убрать} {--clear-ips : снять ограничение по IP}';
    protected $description = 'Домен админки и IP, с которых она открывается';

    public function handle(): int
    {
        $ips = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) SiteSettings::get('admin_ips', '')) ?: [])));
        $before = ['host' => SiteSettings::get('admin_host', ''), 'ips' => $ips];

        foreach ((array) $this->option('add-ip') as $ip) {
            $ip = trim($ip);
            if (! $this->validIp($ip)) {
                $this->error("Неверный IP или сеть: {$ip}");

                return self::FAILURE;
            }
            if (! in_array($ip, $ips, true)) {
                $ips[] = $ip;
            }
        }
        foreach ((array) $this->option('remove-ip') as $ip) {
            $ips = array_values(array_diff($ips, [trim($ip)]));
        }
        if ($this->option('clear-ips')) {
            $ips = [];
        }

        $host = $this->option('host');
        if ($host !== null) {
            $host = strtolower(trim(preg_replace('~^https?://~i', '', $host), " /"));
            if ($host === 'off') {
                $host = '';
            } elseif ($host !== '' && ! preg_match('/^[a-z0-9.-]+$/', $host)) {
                $this->error("Неверный домен: {$host}");

                return self::FAILURE;
            }
            SiteSettings::set('admin_host', $host);
        }

        SiteSettings::set('admin_ips', implode("\n", $ips));

        $after = ['host' => SiteSettings::get('admin_host', ''), 'ips' => $ips];
        if ($after !== $before) {
            AdminAuditLog::create(['admin_id' => null, 'action' => 'admin_access.console', 'subject_type' => 'site', 'subject_id' => 'admin_access', 'details' => ['from' => $before, 'to' => $after]]);
        }

        $this->line('Домен админки: '.(SiteSettings::adminHost() ?: 'любой домен сайта').(config('slonj.admin_host') ? ' (задан в .env ADMIN_HOST)' : ''));
        $this->line('IP: '.(SiteSettings::adminIps() ? implode(', ', SiteSettings::adminIps()) : 'без ограничений'));

        return self::SUCCESS;
    }

    private function validIp(string $ip): bool
    {
        if (str_contains($ip, '/')) {
            [$net, $bits] = explode('/', $ip, 2);

            return filter_var($net, FILTER_VALIDATE_IP) && ctype_digit($bits) && IpUtils::checkIp($net, $ip);
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP);
    }
}
