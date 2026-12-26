<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Кто прислал запрос: человек в браузере, поисковый или сервисный бот, скрипт (curl, библиотеки, сканеры)
 * или «подозрительный» клиент, который выдаёт себя за браузер, но ведёт себя не как браузер.
 * Для людей — обезличенно: только тип устройства, семейство браузера и ОС, без версии и полной строки User-Agent.
 */
class UserAgent
{
    public const KINDS = ['human' => 'Человек', 'bot' => 'Бот', 'script' => 'Скрипт', 'suspicious' => 'Подозрительный'];

    /** Известные боты: имя => шаблон. Порядок важен: сначала конкретные, общий шаблон — последним. */
    private const BOTS = [
        'Яндекс' => '/Yandex(?:Bot|Images|Metrika|Mobile|Direct|Market|Video|Favicons|Webmaster|Accessibility|Sp)|YaDirectFetcher/i',
        'Google' => '/Googlebot|Google-InspectionTool|AdsBot-Google|Mediapartners-Google|APIs-Google|Google-Read-Aloud|Storebot-Google|GoogleOther/i',
        'Bing' => '/bingbot|BingPreview|msnbot/i',
        'Mail.ru' => '/Mail\.RU_Bot/i',
        'Apple' => '/Applebot/i',
        'DuckDuckGo' => '/DuckDuckBot|DuckAssistBot/i',
        'Baidu' => '/Baiduspider/i',
        'Petal (Huawei)' => '/PetalBot/i',
        'Telegram' => '/TelegramBot/i',
        'ВКонтакте' => '/vkShare|VKRobot/i',
        'WhatsApp' => '/WhatsApp/i',
        'Facebook' => '/facebookexternalhit|facebookcatalog|meta-externalagent/i',
        'X (Twitter)' => '/Twitterbot/i',
        'Slack' => '/Slackbot/i',
        'Discord' => '/Discordbot/i',
        'Skype/Teams' => '/SkypeUriPreview|Teams/i',
        'OpenAI' => '/GPTBot|ChatGPT-User|OAI-SearchBot/i',
        'Anthropic' => '/ClaudeBot|Claude-User|Claude-SearchBot|anthropic-ai/i',
        'Perplexity' => '/PerplexityBot|Perplexity-User/i',
        'Common Crawl' => '/CCBot/i',
        'ByteDance' => '/Bytespider/i',
        'Amazon' => '/Amazonbot/i',
        'Semrush' => '/SemrushBot/i',
        'Ahrefs' => '/AhrefsBot|AhrefsSiteAudit/i',
        'Majestic' => '/MJ12bot/i',
        'Moz' => '/DotBot|rogerbot/i',
        'Serpstat' => '/serpstatbot/i',
        'DataForSEO' => '/DataForSeoBot/i',
        'Мониторинг' => '/UptimeRobot|Pingdom|StatusCake|Uptime-Kuma|Better ?Uptime|Site24x7|monitor/i',
        'Прочий бот' => '/bot\b|bot\/|crawl|spider|slurp|archiver|preview|fetcher|scraper/i',
    ];

    /** Скрипты, библиотеки и сканеры уязвимостей. */
    private const SCRIPTS = [
        'curl' => '/^curl\//i', 'wget' => '/^Wget\//i', 'Python' => '/python-requests|python-urllib|aiohttp|httpx|Python\//i',
        'Go' => '/Go-http-client|^Go\b/i', 'Java' => '/^Java\/|Apache-HttpClient|okhttp/i', 'Node.js' => '/node-fetch|axios|undici|^node\b/i',
        'PHP' => '/^PHP\/|GuzzleHttp|^WordPress\//i', 'Perl' => '/libwww-perl|LWP::/i', 'Ruby' => '/^Ruby|Faraday/i', '.NET' => '/^\.NET|WinHttp/i',
        'Scrapy' => '/Scrapy/i', 'Headless-браузер' => '/HeadlessChrome|PhantomJS|Puppeteer|Playwright|Selenium|electron/i',
        'Сканер уязвимостей' => '/sqlmap|nikto|nmap|masscan|zgrab|nuclei|wpscan|acunetix|nessus|openvas|dirbuster|gobuster|ffuf|feroxbuster|l9explore|l9tcpid|httpx|Censys|Expanse|InternetMeasurement|xfa1|Odin|Palo Alto|netcraft|zmap|fuzz|struts|jorgee|ZmEu|Hello,? World|Keydrop|Mozila|Mozlila/i',
    ];

    /**
     * @return array{kind:string,name:?string,reason:?string}
     */
    public static function classify(Request $request): array
    {
        $ua = trim((string) $request->userAgent());

        if ($ua === '') {
            return ['kind' => 'script', 'name' => null, 'reason' => 'Пустой User-Agent'];
        }
        foreach (self::SCRIPTS as $name => $re) {
            if (preg_match($re, $ua)) {
                return ['kind' => 'script', 'name' => $name, 'reason' => null];
            }
        }
        foreach (self::BOTS as $name => $re) {
            if (preg_match($re, $ua)) {
                return ['kind' => 'bot', 'name' => $name, 'reason' => null];
            }
        }
        if (! str_starts_with($ua, 'Mozilla/') && ! str_starts_with($ua, 'Opera/')) {
            return ['kind' => 'script', 'name' => null, 'reason' => 'Не браузерный User-Agent'];
        }
        if (preg_match('/^Mozilla\/5\.0\s*$/', $ua) || mb_strlen($ua) < 30) {
            return ['kind' => 'suspicious', 'name' => null, 'reason' => 'Неполный User-Agent'];
        }
        // Браузеры всегда присылают язык; скрипты, притворяющиеся браузером, часто забывают
        if (! $request->headers->has('Accept-Language')) {
            return ['kind' => 'suspicious', 'name' => null, 'reason' => 'Нет Accept-Language'];
        }
        // Слишком старые версии — типичная подделка в сканерах (Chrome < 90 вышел в 2021, Firefox < 78 — в 2020)
        if (preg_match('/(?:Chrome|CriOS)\/(\d+)\./', $ua, $m) && (int) $m[1] < 90) {
            return ['kind' => 'suspicious', 'name' => null, 'reason' => 'Устаревший Chrome '.$m[1]];
        }
        if (preg_match('/Firefox\/(\d+)\./', $ua, $m) && (int) $m[1] < 78) {
            return ['kind' => 'suspicious', 'name' => null, 'reason' => 'Устаревший Firefox '.$m[1]];
        }
        if (preg_match('/MSIE \d|Trident\//', $ua)) {
            return ['kind' => 'suspicious', 'name' => null, 'reason' => 'Internet Explorer'];
        }

        return ['kind' => 'human', 'name' => null, 'reason' => null];
    }

    /**
     * Обезличенное описание устройства человека: без версий и полной строки.
     *
     * @return array{device:string,browser:string,os:string}
     */
    public static function device(string $ua): array
    {
        $os = match (true) {
            (bool) preg_match('/iPhone|iPod/i', $ua) => 'iOS',
            (bool) preg_match('/iPad/i', $ua) => 'iPadOS',
            (bool) preg_match('/HarmonyOS/i', $ua) => 'HarmonyOS',
            (bool) preg_match('/Android/i', $ua) => 'Android',
            (bool) preg_match('/Windows/i', $ua) => 'Windows',
            (bool) preg_match('/CrOS/i', $ua) => 'ChromeOS',
            (bool) preg_match('/Mac OS X|Macintosh/i', $ua) => 'macOS',
            (bool) preg_match('/Linux|X11/i', $ua) => 'Linux',
            default => 'Другая',
        };

        $browser = match (true) {
            (bool) preg_match('/YaBrowser|YaSearchBrowser|YandexSearch/i', $ua) => 'Яндекс Браузер',
            (bool) preg_match('/Edg(?:e|A|iOS)?\//i', $ua) => 'Edge',
            (bool) preg_match('/OPR\/|Opera|OPT\//i', $ua) => 'Opera',
            (bool) preg_match('/SamsungBrowser/i', $ua) => 'Samsung Internet',
            (bool) preg_match('/MiuiBrowser|XiaoMi/i', $ua) => 'Mi Browser',
            (bool) preg_match('/Atom\//i', $ua) => 'Atom',
            (bool) preg_match('/Firefox|FxiOS/i', $ua) => 'Firefox',
            (bool) preg_match('/Chrome|CriOS|Chromium/i', $ua) => 'Chrome',
            (bool) preg_match('/Safari/i', $ua) => 'Safari',
            default => 'Другой',
        };

        // Встроенные браузеры приложений
        if (preg_match('/Telegram/i', $ua)) {
            $browser = 'Telegram';
        } elseif (preg_match('/VKAndroidApp|com\.vk\.|VKClient/i', $ua)) {
            $browser = 'ВКонтакте';
        } elseif (preg_match('/Instagram|FBAN|FBAV/i', $ua)) {
            $browser = 'Instagram/Facebook';
        }

        $device = match (true) {
            (bool) preg_match('/iPad|Tablet|SM-T\d|Tab\b/i', $ua) || ($os === 'Android' && ! preg_match('/Mobile/i', $ua)) => 'tablet',
            (bool) preg_match('/Mobile|iPhone|iPod|Android/i', $ua) => 'mobile',
            default => 'desktop',
        };

        return ['device' => $device, 'browser' => $browser, 'os' => $os];
    }

    public const DEVICES = ['desktop' => 'Компьютер', 'mobile' => 'Телефон', 'tablet' => 'Планшет'];

    /**
     * Производитель устройства — только марка, без модели (обезличенно).
     * Chrome на Android скрывает модель в User-Agent («Android 10; K»), поэтому берём её из подсказки браузера Sec-CH-UA-Model,
     * которую браузер присылает после заголовка Accept-CH (см. SecurityHeaders) — обычно уже в запросе подтверждения визита.
     */
    public static function vendor(string $ua, ?string $chModel = null): ?string
    {
        if (preg_match('/iPhone|iPad|iPod|Macintosh|Mac OS X/i', $ua)) {
            return 'Apple';
        }
        if (! preg_match('/Android|HarmonyOS/i', $ua)) {
            return preg_match('/Windows|Linux|X11|CrOS/i', $ua) ? 'Компьютер' : null;
        }

        $model = trim((string) $chModel, " \t\"");
        if ($model === '' && preg_match('/Android[^;)]*;\s*(?:[a-z]{2}[-_][a-z]{2};\s*)?([^;)]+?)(?:\s+Build\/|\))/i', $ua, $m)) {
            $model = trim($m[1]);
        }
        if ($model === '' || $model === 'K' || strcasecmp($model, 'wv') === 0) {
            $model = $ua; // модель скрыта — попробуем найти марку где-нибудь в строке
        }

        $brands = [
            'Samsung' => '/\bSM-|Galaxy|SAMSUNG|SCH-|GT-[IPN]/i',
            'Xiaomi' => '/Xiaomi|Redmi|POCO|\bMi\s|\bMI\s|MIX\s|^M\d{4}[A-Z]|^2[0-4]\d{6}[A-Z]|^2[0-4]\d{2}[A-Z0-9]{5}/i',
            'Honor' => '/HONOR|\b(?:ANY|NTH|RMO|LGE|CMA|ALI|VNE|CRT|FNE|BVL|PGT|ROD|KOZ|ELI|MGI|DUA|FRI|ANN)-/i',
            'Huawei' => '/HUAWEI|\b(?:ANE|ELS|NOH|NOP|VOG|ELE|MAR|STK|JNY|JKM|POT|YAL|LYA|CLT|EML|FIG|BAH|AGS|DBY|MRX|BAL|CET|JAD|ALN|FOA|NAM|NCO|MNA|MGA|DCO|ADA|LNA)-/i',
            'Google' => '/Pixel/i',
            'realme' => '/realme|\bRMX\d/i',
            'OPPO' => '/OPPO|\bCPH\d|\bPH[A-Z]\d{3}/i',
            'OnePlus' => '/OnePlus|\b(?:IN|LE|NE|KB|DN|GM|HD)20\d\d/i',
            'vivo' => '/vivo|\bV2\d{3}/i',
            'TECNO' => '/TECNO/i',
            'Infinix' => '/Infinix/i',
            'itel' => '/\bitel\b/i',
            'Motorola' => '/moto|Motorola|XT\d{4}/i',
            'Nokia' => '/Nokia|\bTA-\d/i',
            'Sony' => '/Sony|\bXQ-|\b[ES]\d{4}\b/i',
            'ZTE' => '/ZTE|Blade/i',
            'Lenovo' => '/Lenovo|\bTB-|\bTB\d/i',
            'Nothing' => '/Nothing|\bA0(?:63|65|142)\b/i',
            'ASUS' => '/ASUS|ZenFone|ROG Phone|\bI00\d/i',
            'Tecno/Infinix/itel' => '/TRANSSION/i',
            'Doogee/Blackview/Ulefone' => '/DOOGEE|Blackview|Ulefone|OUKITEL|UMIDIGI/i',
        ];
        foreach ($brands as $brand => $re) {
            if (preg_match($re, $model)) {
                return $brand;
            }
        }

        return 'Android: марка не определена';
    }
}
