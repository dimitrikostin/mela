<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\ChatImageController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\NavBadgesController;
use App\Http\Controllers\PaymentController;
use App\Livewire\Admin\Companies as AdminCompanies;
use App\Livewire\Admin\Complaints as AdminComplaints;
use App\Livewire\Admin\Cities as AdminCities;
use App\Livewire\Admin\ErrorLog as AdminErrorLog;
use App\Livewire\Admin\Finance as AdminFinance;
use App\Livewire\Admin\Notifications as AdminNotifications;
use App\Livewire\Admin\ProfileChanges as AdminProfileChanges;
use App\Livewire\Admin\Support as AdminSupport;
use App\Livewire\Admin\Trash as AdminTrash;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\RegisterAccount;
use App\Livewire\Me\Chats;
use App\Livewire\Me\SupportChat as MeSupportChat;
use App\Livewire\Cabinet\CompanyProfile;
use App\Livewire\Cabinet\Notifications;
use App\Livewire\Cabinet\SupportChat;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ---- Публичная часть ----
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/faq', 'pages.faq')->name('faq');
Route::view('/credits', 'pages.credits')->name('credits');
Route::view('/legal', 'pages.legal')->name('legal');
Route::get('/tariffs', \App\Http\Controllers\TariffsController::class)->name('tariffs');
Route::get('/search', [HomeController::class, 'search'])->name('search');
Route::post('/city', [CityController::class, 'set'])->name('city.set');

// ---- Блог ----
Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/razdel/{category}', [\App\Http\Controllers\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{post}', [\App\Http\Controllers\BlogController::class, 'show'])->where('post', '[a-z0-9-]+')->name('blog.show');

// ---- Объявления ----
Route::get('/obyavleniya/{section?}/{sub?}', [\App\Http\Controllers\ListingController::class, 'catalog'])
    ->where(['section' => '[a-z0-9-]+', 'sub' => '[a-z0-9-]+'])->name('catalog');
Route::get('/ob', [\App\Http\Controllers\ListingController::class, 'find'])->name('listing.find');
Route::get('/ob/{number}', [\App\Http\Controllers\ListingController::class, 'show'])->whereNumber('number')->name('listing.show');

// ---- Авторизация ----
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'send'])->middleware('throttle:30,60')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->middleware('throttle:10,10')->name('password.update');
    Route::view('/register', 'auth.register-choose')->name('register');
    Route::get('/register/company', Register::class)->name('register.company');
    Route::get('/register/person', RegisterAccount::class)->name('register.person');
});

// Открыли /logout адресом (например, после «страница устарела»): выхода по GET нет, ведём на вход
Route::get('/logout', fn () => redirect()->route('login'));

Route::post('/logout', function (Request $request) {
    \App\Models\AccessLog::record('logout');
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Подтверждение визита из браузера: страница выполнила скрипт — значит, это не простой скрипт-загрузчик
Route::post('/_v', function (\Illuminate\Http\Request $request) {
    $state = $request->session()->get('slj_visit');
    if (is_array($state) && ! empty($state['id']) && empty($state['js'])) {
        $upd = ['js_ok' => true];
        // К этому запросу браузер уже прикладывает модель устройства (Sec-CH-UA-Model): уточняем марку, саму модель не храним
        if ($request->header('Sec-CH-UA-Model')) {
            $upd['vendor'] = \App\Support\UserAgent::vendor((string) $request->userAgent(), $request->header('Sec-CH-UA-Model'));
        }
        \App\Models\SiteVisit::whereKey($state['id'])->where('js_ok', false)->update($upd);
        $state['js'] = 1;
        $request->session()->put('slj_visit', $state);
    }

    return response()->noContent();
})->middleware('throttle:30,1')->name('visit.ok');
Route::post('/error-report', [\App\Http\Controllers\ErrorReportController::class, 'store'])->middleware('throttle:5,1')->name('error-report.store');

Route::middleware('auth')->prefix('two-factor')->group(function () {
    Route::get('/', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('two-factor');
    Route::post('/', [\App\Http\Controllers\TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::post('/resend', [\App\Http\Controllers\TwoFactorController::class, 'resend'])->middleware('throttle:6,10')->name('two-factor.resend');
});

Route::get('/nav/badges', NavBadgesController::class)->middleware('auth')->name('nav.badges');
// Фото из чата: доступ проверяет контроллер (участник беседы или админ при жалобе), поэтому вне группы ролей кабинета: иначе админу фото не отдаются
Route::get('/me/chats/messages/{message}/image', [ChatImageController::class, 'show'])->middleware('auth')->whereUlid('message')->name('me.chats.image');
Route::get('/support/messages/{message}/image', [\App\Http\Controllers\SupportImageController::class, 'show'])->middleware('auth')->whereUlid('message')->name('support.image');

// Подтверждение почты по ссылке из письма: работает и в другом браузере. После него ведём на страницу входа,
// где пользователь вводит пароль и получает код на почту.
Route::get('/email/verify/{id}/{hash}', function (Request $request, string $id, string $hash) {
    $user = \App\Models\User::find($id);
    abort_unless($user && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
        event(new \Illuminate\Auth\Events\Verified($user));

        // Пока компания только заполняет профиль, уведомление админу придёт при отправке на проверку
        if (($company = $user->company) && ! $company->isDraft()) {
            app(\App\Services\AdminNotificationService::class)->companyEmailVerified($company);
        }
    }

    if (Auth::check()) {
        \App\Models\AccessLog::record('logout', Auth::id(), null, null, ['reason' => 'email_verified']);
        Auth::logout();
    }
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    // Компания: после входа сразу в профиль, чтобы добавить логотип и описание, пока идёт проверка
    $isCompany = $user->role === \App\Models\User::ROLE_COMPANY;
    if ($isCompany) {
        $request->session()->put('url.intended', route('cabinet.company'));
    }

    return redirect()->route('login')
        ->with('status', $isCompany
            ? 'Почта подтверждена. Войдите: введите email и пароль, и мы отправим код на почту. После входа откроется профиль компании: добавьте логотип и описание, пока мы проверяем данные.'
            : 'Почта подтверждена. Войдите: введите email и пароль, и мы отправим код на почту.')
        ->with('login_email', $user->email);
})->whereUlid('id')->middleware(['signed', 'throttle:30,1'])->name('verification.verify');

Route::get('/mailing/unsubscribe/{token}', [\App\Http\Controllers\MailingController::class, 'unsubscribeForm'])->where('token', '[A-Za-z0-9]{40}')->name('mailing.unsubscribe.form');
Route::post('/mailing/unsubscribe/{token}', [\App\Http\Controllers\MailingController::class, 'unsubscribe'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1')->name('mailing.unsubscribe');

// Симулятор нагрузки: работает только при LOADTEST_ENABLED, тестовом режиме и верном токене (иначе 404)
Route::prefix('_lt')->middleware(\App\LoadTest\Gate::class)->group(function () {
    Route::post('/login', [\App\LoadTest\Controller::class, 'login']);
    Route::get('/targets', [\App\LoadTest\Controller::class, 'targets'])->middleware('auth');
    Route::get('/metrics', [\App\LoadTest\Controller::class, 'metrics']);
    Route::get('/errors', [\App\LoadTest\Controller::class, 'errors']);
    Route::post('/act/{action}', [\App\LoadTest\Controller::class, 'act'])->middleware('auth')->where('action', '[a-z._]+');
});

Route::middleware('auth')->group(function () {
    Route::get('/account', \App\Livewire\Account::class)->name('account');
    Route::post('/account/export', [\App\Http\Controllers\AccountExportController::class, 'download'])->middleware('throttle:5,60')->name('account.export');
    Route::get('/mailing', [\App\Http\Controllers\MailingController::class, 'show'])->name('mailing');
    Route::post('/mailing', [\App\Http\Controllers\MailingController::class, 'update'])->name('mailing.update');
    Route::get('/favorites', [\App\Http\Controllers\FavoriteController::class, 'index'])->name('favorites');
    Route::post('/favorites/toggle', [\App\Http\Controllers\FavoriteController::class, 'toggle'])->middleware('throttle:60,1')->name('favorites.toggle');
    Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');


    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Письмо отправлено повторно.');
    })->middleware('throttle:6,1')->name('verification.send');

    // Ошибся в адресе при регистрации: поменять почту до подтверждения (вместо новой регистрации)
    Route::post('/email/change', function (Request $request) {
        $user = $request->user();
        abort_if($user->hasVerifiedEmail(), 403);

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $request->validate([
            'email' => ['bail', 'required', 'email', 'max:255', new \App\Rules\EmailNotReserved, \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id), new \App\Rules\RuEmail, new \App\Rules\MailDomain],
        ], ['email.unique' => 'Этот email уже зарегистрирован. Войдите в тот аккаунт или укажите другой адрес.']);

        $old = $user->email;
        if ($request->input('email') === $old) {
            return back()->with('status', 'Это тот же адрес. Письмо можно отправить ещё раз кнопкой ниже.');
        }

        $user->forceFill(['email' => $request->input('email')])->save();
        // Контактная почта компании, заданная при регистрации, — тоже на новый адрес
        if ($user->company && $user->company->contact_email === $old) {
            $user->company->forceFill(['contact_email' => $user->email])->save();
        }
        \App\Models\AccessLog::record('email.change.unverified', $user->id, null, null, ['from' => $old, 'to' => $user->email]);
        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Почта изменена. Письмо со ссылкой отправлено на '.$user->email.'.');
    })->middleware('throttle:3,10')->name('verification.change');
});


// ---- Кабинет компании ----
Route::middleware(['auth', 'verified', 'company'])->prefix('cabinet')->name('cabinet.')->group(function () {
    Route::get('/', [CabinetController::class, 'dashboard'])->name('dashboard');
    Route::get('/company', CompanyProfile::class)->name('company');
    Route::get('/notifications', Notifications::class)->name('notifications');
    Route::get('/support', SupportChat::class)->name('support');

    Route::get('/payments/{payment}/pay', [PaymentController::class, 'fake'])->name('payments.fake');
    Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::get('/payments/{payment}/invoice.pdf', [\App\Http\Controllers\InvoiceController::class, 'mine'])->whereUlid('payment')->name('payments.invoice');
    Route::post('/payments/{payment}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');
});

// ---- Кабинет частного владельца ----
Route::middleware(['auth', 'role:customer,executor'])->prefix('me')->name('me.')->group(function () {
    Route::get('/', [MeController::class, 'dashboard'])->name('dashboard');
    Route::get('/support', MeSupportChat::class)->name('support');
    Route::get('/notifications', \App\Livewire\Me\Notifications::class)->name('notifications');
    Route::get('/chats/{conversation?}', Chats::class)->whereUlid('conversation')->name('chats');
});

// ---- Админка ----
// ---- Оплата через Robokassa ----
Route::middleware('auth')->group(function () {
    Route::get('/pay/{kind}/{id}', [\App\Http\Controllers\RobokassaController::class, 'checkout'])->whereIn('kind', ['c', 'e'])->whereUlid('id')->name('pay.robokassa');
    Route::get('/pay/{kind}/{id}/status', [\App\Http\Controllers\RobokassaController::class, 'status'])->whereIn('kind', ['c', 'e'])->whereUlid('id')->name('pay.robokassa.status');
    Route::post('/pay/{kind}/{id}/cancel', [\App\Http\Controllers\RobokassaController::class, 'cancel'])->whereIn('kind', ['c', 'e'])->whereUlid('id')->name('pay.robokassa.cancel');
});
// Уведомление сервера Robokassa: без сессии, CSRF, техработ, тестового ограничения по IP и прочих посетительских проверок
Route::match(['get', 'post'], '/payments/robokassa/result', [\App\Http\Controllers\RobokassaController::class, 'result'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\TestModeAccess::class, \App\Http\Middleware\MaintenanceMode::class, \App\Http\Middleware\GeoRedirect::class,
        \App\Http\Middleware\DetectIpCity::class, \App\Http\Middleware\AdLinkRedirect::class, \App\Http\Middleware\TrackVisit::class,
        \App\Http\Middleware\EnsureTwoFactor::class,
    ])->middleware('throttle:120,1')->name('robokassa.result');
// Дополнительное уведомление (ResultUrl2), его передаёт dev при ROBOKASSA_OWN_CALLBACKS
Route::match(['get', 'post'], '/payments/robokassa/result2', [\App\Http\Controllers\RobokassaController::class, 'result2'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\TestModeAccess::class, \App\Http\Middleware\MaintenanceMode::class, \App\Http\Middleware\GeoRedirect::class,
        \App\Http\Middleware\DetectIpCity::class, \App\Http\Middleware\AdLinkRedirect::class, \App\Http\Middleware\TrackVisit::class,
        \App\Http\Middleware\EnsureTwoFactor::class,
    ])->middleware('throttle:120,1')->name('robokassa.result2');
Route::match(['get', 'post'], '/payments/robokassa/success', [\App\Http\Controllers\RobokassaController::class, 'success'])->middleware('throttle:30,1')->name('robokassa.success');
Route::match(['get', 'post'], '/payments/robokassa/fail', [\App\Http\Controllers\RobokassaController::class, 'fail'])->middleware('throttle:30,1')->name('robokassa.fail');

Route::middleware(['auth', 'verified', 'admin', \App\Http\Middleware\LogAdminAccess::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/companies', AdminCompanies::class)->name('companies');
    Route::get('/test-mode', \App\Livewire\Admin\TestModePage::class)->name('test-mode');
    Route::get('/styles', \App\Livewire\Admin\Styles::class)->name('styles');
    Route::get('/seo', \App\Livewire\Admin\Seo::class)->name('seo');
    Route::get('/blog', \App\Livewire\Admin\Blog::class)->name('blog');
    Route::get('/blog/{id}/preview', [\App\Http\Controllers\BlogController::class, 'preview'])->name('blog.preview');
    Route::get('/styles/mail-preview', \App\Http\Controllers\MailPreviewController::class)->name('styles.mail-preview');
    Route::get('/maintenance', \App\Livewire\Admin\Maintenance::class)->name('maintenance');
    Route::get('/admin-access', \App\Livewire\Admin\AdminAccessPage::class)->name('admin-access');
    Route::get('/mail-domains', \App\Livewire\Admin\MailDomains::class)->name('mail-domains');
    Route::get('/coming-soon', \App\Livewire\Admin\ComingSoon::class)->name('coming-soon');
    Route::get('/coming-soon/preview', \App\Http\Controllers\ComingSoonPreviewController::class)->name('coming-soon.preview');
    Route::get('/complaints', AdminComplaints::class)->name('complaints');
    Route::get('/subscribers', \App\Livewire\Admin\Subscribers::class)->name('subscribers');
    Route::get('/subscribers.csv', \App\Http\Controllers\SubscribersCsvController::class)->name('subscribers.csv');
    Route::get('/features', \App\Livewire\Admin\Features::class)->name('features');
    Route::get('/ad-links', \App\Livewire\Admin\AdLinks::class)->name('ad-links');
    Route::get('/server', \App\Livewire\Admin\ServerMonitor::class)->name('server');
    Route::get('/ad-links.pdf', \App\Http\Controllers\AdLinksPdfController::class)->name('ad-links.pdf');
    Route::get('/welcome-popup', \App\Livewire\Admin\WelcomePopup::class)->name('welcome');
    Route::get('/promo-codes', \App\Livewire\Admin\PromoCodes::class)->name('promo');
    Route::get('/cities', AdminCities::class)->name('cities');
    Route::get('/errors', AdminErrorLog::class)->name('errors');
    Route::get('/trash', AdminTrash::class)->name('trash');
    Route::get('/deleted-users', \App\Livewire\Admin\DeletedUsers::class)->name('deleted-users');
    Route::get('/deleted-users/{user}/export', [\App\Http\Controllers\AccountExportController::class, 'adminDownload'])->whereUlid('user')->middleware('throttle:20,10')->name('deleted-users.export');
    Route::get('/support', AdminSupport::class)->name('support');
    Route::get('/profile-changes', AdminProfileChanges::class)->name('profile-changes');
    Route::get('/notifications', AdminNotifications::class)->name('notifications');
    Route::get('/finance', AdminFinance::class)->name('finance');
    Route::get('/finance/operations.pdf', [\App\Http\Controllers\InvoiceController::class, 'ledger'])->name('finance.ledger-pdf');
    Route::get('/finance/invoices.pdf', [\App\Http\Controllers\InvoiceController::class, 'bulk'])->name('finance.invoices-pdf');
    Route::get('/finance/payments/{payment}/invoice.pdf', [\App\Http\Controllers\InvoiceController::class, 'show'])->whereUlid('payment')->name('finance.invoice');
    Route::get('/summary', \App\Livewire\Admin\Summary::class)->name('summary');
    Route::get('/analytics', \App\Livewire\Admin\Analytics::class)->name('analytics');
    Route::get('/access-log', \App\Livewire\Admin\AccessLogView::class)->name('access-log');
    Route::get('/logs', \App\Livewire\Admin\UserLogs::class)->name('logs');
    Route::get('/logs/{user}', \App\Livewire\Admin\UserLogShow::class)->whereUlid('user')->name('logs.user');
    Route::get('/geo', \App\Livewire\Admin\GeoAccess::class)->name('geo');
    Route::get('/traffic', \App\Livewire\Admin\Traffic::class)->name('traffic');
    Route::get('/chats', \App\Livewire\Admin\Chats::class)->name('chats');
    Route::get('/admins', \App\Livewire\Admin\Admins::class)->name('admins');
    Route::get('/journals', \App\Livewire\Admin\Journals::class)->name('journals');
    Route::get('/journals/{journal}.pdf', [\App\Http\Controllers\JournalController::class, 'pdf'])->where('journal', 'requests|incidents|reviews|access')->name('journals.pdf');
});
