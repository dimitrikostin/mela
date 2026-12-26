<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Company;
use App\Models\ExecutorProfile;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Полное уничтожение отключённого аккаунта (по решению администратора).
 *
 * Что связано с аккаунтом и как это обрабатывается:
 *  • компания, вакансии, платежи, публикации, подписки, услуги, работы, заявки, заказы, отзывы автора,
 *    жалобы, обращения в поддержку, избранное, уведомления, коды входа, устройства — удаляются каскадом базы;
 *  • переписка: у собеседника она остаётся, участник становится «Удалённый аккаунт» (внешние ключи SET NULL);
 *    фото из сообщений удалённого пользователя стираются, текст сообщений остаётся у собеседника;
 *  • рейтинги исполнителей, получивших отзывы от удалённого аккаунта, пересчитываются;
 *  • избранное других пользователей, ссылавшееся на удалённые вакансии, услуги и заявки, очищается;
 *  • журналы доступа и аудита остаются, но без привязки к пользователю (по закону их нужно хранить);
 *  • платёжные записи удаляются вместе с аккаунтом, а в «destroyed_accounts» сохраняется сводка без имени и почты
 *    (номер, дата, назначение, суммы), хеш почты, даты и версии согласий и сводка по заявлениям на возврат: платежи и договорные
 *    документы нужны 5 лет, подтверждение согласий — 3 года после прекращения обработки. Пользователю уходит письмо об уничтожении.
 */
class AccountDestroyService
{
    public function destroy(User $user, User $admin, ?string $note = null): void
    {
        $user = User::withTrashed()->findOrFail($user->id);

        if (! $user->trashed() || ! $user->self_deleted_at) {
            throw new DomainException('Уничтожить можно только аккаунт, который пользователь удалил сам.');
        }
        if ($user->isAdmin()) {
            throw new DomainException('Аккаунт администратора так удалить нельзя.');
        }

        $company = Company::withTrashed()->where('user_id', $user->id)->first();
        $profile = ExecutorProfile::withTrashed()->where('user_id', $user->id)->first();

        $files = $this->files($user->id, $company?->id, $profile?->id);
        $payments = $this->paymentSnapshot($user->id, $company?->id);
        $email = (string) $user->email;
        $emailHash = hash('sha256', mb_strtolower(trim($email)));
        $consents = array_filter([
            'consent_at' => $user->consent_at?->toDateTimeString(), 'consent_version' => $user->consent_version,
            'consent_distribution_at' => $user->consent_distribution_at?->toDateTimeString(),
            'mailing_consent_at' => $user->mailing_consent_at?->toDateTimeString(), 'mailing_revoked_at' => $user->mailing_revoked_at?->toDateTimeString(),
        ]);
        // Заявления на возврат (договорные документы) нужны 5 лет; текст причины, где могут быть личные данные, не сохраняем
        $documents = ($company && Schema::hasTable('refund_requests'))
            ? DB::table('refund_requests')->where('company_id', $company->id)->get(['payment_id', 'status', 'offer_kopecks', 'created_at', 'decided_at'])
                ->map(fn ($r) => ['payment_id' => $r->payment_id, 'status' => $r->status, 'offer_kopecks' => $r->offer_kopecks, 'requested_at' => $r->created_at, 'decided_at' => $r->decided_at])->all()
            : [];

        $ratedProfiles = Schema::hasTable('executor_reviews')
            ? DB::table('executor_reviews')->where('customer_id', $user->id)->pluck('executor_profile_id')->unique()->all() : [];

        DB::transaction(function () use ($user, $admin, $company, $profile, $payments, $ratedProfiles, $note) {
            // Сообщения с фото: ссылку на файл убираем ПОСЛЕ удаления пользователя (файлы удалим после фиксации).
            // Нельзя менять эти строки раньше: PostgreSQL перепроверяет внешние ключи строки, изменённой в этой же
            // транзакции, и каскадное обнуление sender_id падает на уже удалённой услуге (executor_service_id).
            $msgIds = DB::table('conversation_messages')->where('sender_id', $user->id)->whereNotNull('image_path')->pluck('id')->all();
            $supportIds = DB::table('support_messages')->where('user_id', $user->id)->whereNotNull('image_path')->pluck('id')->all();

            // Чужое избранное, ссылающееся на то, что исчезнет
            $items = [];
            if ($company) {
                $items['vacancy'] = DB::table('vacancies')->where('company_id', $company->id)->pluck('id')->all();
            }
            if ($profile) {
                $items['service'] = DB::table('executor_services')->where('executor_profile_id', $profile->id)->pluck('id')->all();
            }
            $items['request'] = DB::table('service_requests')->where('customer_id', $user->id)->pluck('id')->all();
            foreach ($items as $type => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('favorites')->where('type', $type)->whereIn('item_id', $chunk)->delete();
                }
            }

            if ($company && Schema::hasTable('refund_requests')) {
                DB::table('refund_requests')->where('company_id', $company->id)->delete();
            }
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            if (Schema::hasTable('site_visits')) {
                DB::table('site_visits')->where('user_id', $user->id)->update(['user_id' => null]);
            }

            DB::table('destroyed_accounts')->insert([
                'id' => (string) Str::ulid(),
                'user_id' => $user->id,
                'role' => (string) $user->role,
                'had_company' => (bool) $company,
                'had_executor_profile' => (bool) $profile,
                'self_deleted_at' => $user->self_deleted_at,
                'data_was_exported' => (bool) $user->data_exported_at,
                'destroyed_by' => $admin->id,
                'destroyed_at' => now(),
                'paid_kopecks' => (int) collect($payments)->sum('amount_kopecks'),
                'refunded_kopecks' => (int) collect($payments)->sum('refunded_kopecks'),
                'payments' => json_encode($payments, JSON_UNESCAPED_UNICODE),
                'email_hash' => $emailHash,
                'consents' => json_encode($consents, JSON_UNESCAPED_UNICODE),
                'documents' => json_encode($documents, JSON_UNESCAPED_UNICODE),
                'note' => $note,
            ]);

            // Всё остальное убирает база каскадом, а переписка у собеседников остаётся (SET NULL)
            $user->forceDelete();

            foreach (array_chunk($msgIds, 500) as $chunk) {
                DB::table('conversation_messages')->whereIn('id', $chunk)->update(['image_path' => null]);
            }
            foreach (array_chunk($supportIds, 500) as $chunk) {
                DB::table('support_messages')->whereIn('id', $chunk)->update(['image_path' => null]);
            }

            // Беседы, где не осталось ни одного живого участника
            DB::table('conversations')->whereNull('customer_id')->whereNull('executor_user_id')->delete();
        });

        foreach ($ratedProfiles as $pid) {
            app(ReviewService::class)->recalc($pid);
        }

        $this->deleteFiles($files);

        // Закон требует сообщить человеку об уничтожении данных (до 10 рабочих дней): письмо уходит сразу
        try {
            \Illuminate\Support\Facades\Mail::to($email)->queue(new \App\Mail\SimpleNotice(
                'Ваши данные на мела.рф уничтожены',
                'Данные уничтожены',
                'Мы уничтожили ваш аккаунт и связанные с ним данные: профиль, компанию, вакансии, услуги, работы, заявки, избранное, файлы. По закону мы сохраняем в обезличенном виде сведения об оплатах и заявлениях на возврат (5 лет), а также подтверждения ваших согласий (3 года): без имени и почты. Переписка у ваших собеседников осталась с пометкой «Удалённый аккаунт».',
                'На сайт', url('/')
            ));
            DB::table('destroyed_accounts')->where('user_id', $user->id)->update(['notified' => true]);
        } catch (\Throwable $e) {
            report($e);
        }

        AccessLog::record('account.destroy', $admin->id, 'user', $user->id, ['by_admin' => $admin->id]);
        app(ModerationService::class)->audit($admin, 'account.destroy', 'user', $user->id, ['note' => $note]);
    }

    /** @return array<int,array{0:string,1:string}> [диск, путь] */
    private function files(string $userId, ?string $companyId, ?string $profileId): array
    {
        $media = (string) config('slonj.media.disk');
        $chat = (string) config('slonj.media.chat_disk');
        $out = [];
        $add = function ($path, string $disk) use (&$out) {
            if ($path) {
                $out[] = [$disk, (string) $path];
            }
        };

        if ($companyId) {
            $add(DB::table('companies')->where('id', $companyId)->value('logo_path'), $media);
        }
        if ($profileId) {
            $photo = DB::table('executor_profiles')->where('id', $profileId)->value('photo_path');
            $add($photo, $media);
            if ($photo) {
                $add(ExecutorPhotoService::miniPath($photo), $media);
            }
            $works = DB::table('executor_works')->where('executor_profile_id', $profileId)->pluck('id')->all();
            if ($works && Schema::hasTable('executor_work_photos')) {
                foreach (DB::table('executor_work_photos')->whereIn('executor_work_id', $works)->get(['image_path', 'thumb_path']) as $p) {
                    $add($p->image_path, $media);
                    $add($p->thumb_path, $media);
                }
            }
        }

        $reqs = DB::table('service_requests')->where('customer_id', $userId)->pluck('id')->all();
        if ($reqs && Schema::hasTable('service_request_photos')) {
            foreach (DB::table('service_request_photos')->whereIn('service_request_id', $reqs)->get(['image_path', 'thumb_path']) as $p) {
                $add($p->image_path, $media);
                $add($p->thumb_path, $media);
            }
        }

        foreach (DB::table('conversation_messages')->where('sender_id', $userId)->whereNotNull('image_path')->pluck('image_path') as $p) {
            $add($p, $chat);
        }
        foreach (DB::table('support_messages')->where('user_id', $userId)->whereNotNull('image_path')->pluck('image_path') as $p) {
            $add($p, $chat);
        }

        return $out;
    }

    /** @return array<int,array<string,mixed>> */
    private function paymentSnapshot(string $userId, ?string $companyId): array
    {
        $out = [];

        if ($companyId) {
            foreach (DB::table('payments')->where('company_id', $companyId)->get(['id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at']) as $p) {
                $out[] = ['kind' => 'company', 'id' => $p->id, 'purpose' => $p->purpose, 'amount_kopecks' => (int) $p->amount_kopecks,
                    'refunded_kopecks' => (int) $p->refunded_kopecks, 'status' => $p->status, 'paid_at' => $p->paid_at];
            }
        }

        foreach (DB::table('executor_payments')->where('user_id', $userId)->get(['id', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at']) as $p) {
            $out[] = ['kind' => 'executor', 'id' => $p->id, 'purpose' => 'executor', 'amount_kopecks' => (int) $p->amount_kopecks,
                'refunded_kopecks' => (int) $p->refunded_kopecks, 'status' => $p->status, 'paid_at' => $p->paid_at];
        }

        return array_values(array_filter($out, fn ($p) => in_array($p['status'], ['paid', 'partially_refunded', 'refunded'], true)));
    }

    /** @param array<int,array{0:string,1:string}> $files */
    private function deleteFiles(array $files): void
    {
        foreach ($files as [$disk, $path]) {
            try {
                Storage::disk($disk)->delete($path);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
