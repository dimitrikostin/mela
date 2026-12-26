<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Переводит все числовые первичные ключи и ссылки на них в ULID (char(26)) без потери данных.
 *
 * Как это работает (PostgreSQL, всё в одной транзакции: при любой ошибке база остаётся как была):
 *  1. находим все таблицы с целочисленным id и все внешние ключи на них (через системные каталоги);
 *  2. каждой строке выдаём ULID со временем её created_at, поэтому порядок «по id» сохраняется;
 *  3. во всех таблицах-потомках создаём столбец со ссылкой-ULID и заполняем его через join;
 *  4. меняем столбцы местами, заново создаём первичные ключи, внешние ключи и индексы;
 *  5. переписываем ссылки, которые хранятся не в столбцах: адреса в уведомлениях и vacancy_id в meta платежей.
 * Служебные таблицы Laravel (jobs, failed_jobs, migrations, cache, sessions) не трогаем.
 * Сессии очищаются: пользователям придётся войти заново.
 */
return new class extends Migration
{
    private const SKIP = ['jobs', 'failed_jobs', 'job_batches', 'migrations', 'cache', 'cache_locks', 'sessions', 'password_reset_tokens'];

    /** Столбцы без внешнего ключа, имя родителя которых не угадывается по имени столбца. */
    private const LOOSE_PARENT = ['paid_credit_id' => 'publication_credits'];

    /** Полиморфные пары: таблица => [столбец id, столбец типа]. Значения типа разбираются в resolveMorph(). */
    private const MORPH = [
        'admin_audit_logs' => ['subject_id', 'subject_type'],
        'access_logs' => ['subject_id', 'subject_type'],
    ];

    /** Адреса в уведомлениях: [регулярное выражение, таблица-родитель]. Группы: 1 — до id, 2 — id, 3 — после. */
    private const URL_PATTERNS = [
        ['~(/vacancies/)(\d+)(/edit)~', 'vacancies'],
        ['~([?&]boost=)(\d+)()~', 'vacancies'],
        ['~(/chats/)(\d+)()~', 'conversations'],
        ['~([?&]open=)(\d+)()~', 'error_reports'],
    ];

    private array $mapCache = [];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Миграция рассчитана на PostgreSQL.');
        }

        $schema = DB::selectOne('select current_schema() as s')->s;

        // 1. Таблицы, у которых id — целое число
        $found = DB::select(
            "select c.table_name as t from information_schema.columns c
             join information_schema.tables x on x.table_schema = c.table_schema and x.table_name = c.table_name and x.table_type = 'BASE TABLE'
             where c.table_schema = ? and c.column_name = 'id' and c.data_type in ('bigint', 'integer', 'smallint')",
            [$schema]
        );
        $parents = array_values(array_diff(array_map(fn ($r) => $r->t, $found), self::SKIP));
        if (! $parents) {
            return; // уже переведено
        }

        // 2. Внешние ключи на эти таблицы
        $fks = DB::select(
            "select con.conname as name, cl.relname as child, a.attname as col, fcl.relname as parent, fa.attname as fcol,
                    con.confdeltype as del, con.confupdtype as upd
             from pg_constraint con
             join pg_class cl on cl.oid = con.conrelid
             join pg_namespace n on n.oid = cl.relnamespace
             join pg_class fcl on fcl.oid = con.confrelid
             join pg_attribute a on a.attrelid = con.conrelid and a.attnum = con.conkey[1]
             join pg_attribute fa on fa.attrelid = con.confrelid and fa.attnum = con.confkey[1]
             where con.contype = 'f' and n.nspname = ? and array_length(con.conkey, 1) = 1",
            [$schema]
        );
        $fks = array_values(array_filter($fks, fn ($f) => in_array($f->parent, $parents, true) && $f->fcol === 'id'));

        // Что считать ссылкой: [таблица, столбец, родитель, есть ли FK, имя FK, del, upd]
        $links = [];
        $covered = [];
        foreach ($fks as $f) {
            $links[] = ['t' => $f->child, 'c' => $f->col, 'p' => $f->parent, 'fk' => $f->name, 'del' => $f->del, 'upd' => $f->upd];
            $covered[$f->child.'.'.$f->col] = true;
        }

        // Остальные целочисленные *_id без внешнего ключа
        $morphCols = [];
        foreach (self::MORPH as $t => [$idCol, $typeCol]) {
            $morphCols[$t.'.'.$idCol] = true;
        }
        $loose = DB::select(
            "select table_name as t, column_name as c from information_schema.columns
             where table_schema = ? and column_name like '%\\_id' and data_type in ('bigint', 'integer', 'smallint')",
            [$schema]
        );
        foreach ($loose as $l) {
            $key = $l->t.'.'.$l->c;
            if (isset($covered[$key]) || isset($morphCols[$key]) || in_array($l->t, self::SKIP, true)) {
                continue;
            }
            $parent = $this->guessParent($l->c, $parents);
            if (! $parent) {
                throw new RuntimeException("Не удалось определить таблицу для {$l->t}.{$l->c}: добавьте её в LOOSE_PARENT.");
            }
            $links[] = ['t' => $l->t, 'c' => $l->c, 'p' => $parent, 'fk' => null, 'del' => null, 'upd' => null];
        }

        // Допустимость NULL для столбцов-ссылок
        $nullable = [];
        foreach ($links as $l) {
            $nullable[$l['t'].'.'.$l['c']] = DB::selectOne(
                'select is_nullable as n from information_schema.columns where table_schema = ? and table_name = ? and column_name = ?',
                [$schema, $l['t'], $l['c']]
            )->n === 'YES';
        }

        // Индексы, которые исчезнут вместе со старыми столбцами (кроме первичных ключей)
        $touched = array_values(array_unique(array_merge($parents, array_map(fn ($l) => $l['t'], $links), array_keys(self::MORPH))));
        $pk = array_map(fn ($r) => $r->name, DB::select(
            "select con.conname as name from pg_constraint con join pg_namespace n on n.oid = con.connamespace where con.contype = 'p' and n.nspname = ?",
            [$schema]
        ));
        $indexes = [];
        foreach (DB::select('select tablename as t, indexname as n, indexdef as d from pg_indexes where schemaname = ?', [$schema]) as $i) {
            if (in_array($i->t, $touched, true) && ! in_array($i->n, $pk, true)) {
                $indexes[$i->n] = $i->d;
            }
        }

        // Запасной генератор на стороне базы: сидеры и ручные INSERT без id получат корректный ULID
        DB::unprepared(<<<'SQL'
create or replace function gen_ulid() returns char(26) as $$
declare
  alphabet constant text := '0123456789abcdefghjkmnpqrstvwxyz';
  t bigint := (extract(epoch from clock_timestamp()) * 1000)::bigint;
  res text := '';
  i int;
begin
  for i in 1..10 loop
    res := substr(alphabet, (t % 32)::int + 1, 1) || res;
    t := t / 32;
  end loop;
  for i in 1..16 loop
    res := res || substr(alphabet, floor(random() * 32)::int + 1, 1);
  end loop;
  return res;
end;
$$ language plpgsql volatile
SQL);

        // Номера счетов раньше брались из id; чтобы выданные документы не меняли номер, фиксируем его в отдельном столбце
        foreach (['payments', 'executor_payments'] as $t) {
            if (! in_array($t, $parents, true) || Schema::hasColumn($t, 'number')) {
                continue;
            }
            $seq = $t.'_number_seq';
            DB::statement('alter table '.$this->q($t).' add column number bigint');
            DB::update('update '.$this->q($t).' set number = id');
            DB::statement('create sequence '.$this->q($seq));
            DB::select('select setval(?, greatest((select coalesce(max(number), 0) from '.$this->q($t).'), 1), (select count(*) > 0 from '.$this->q($t).'))', [$seq]);
            DB::statement('alter table '.$this->q($t).' alter column number set default nextval(\''.$seq.'\')');
            DB::statement('alter table '.$this->q($t).' alter column number set not null');
            DB::statement('alter sequence '.$this->q($seq).' owned by '.$this->q($t).'.number');
            DB::statement('create unique index '.$this->q($t.'_number_unique').' on '.$this->q($t).' (number)');
        }

        // 3. Выдаём ULID каждой строке
        foreach ($parents as $t) {
            DB::statement('alter table '.$this->q($t).' add column ulid_new char(26)');
            $hasCreated = Schema::hasColumn($t, 'created_at');
            DB::table($t)->select($hasCreated ? ['id', 'created_at'] : ['id'])->chunkById(1000, function ($chunk) use ($t, $hasCreated) {
                $bind = [];
                foreach ($chunk as $r) {
                    $time = $hasCreated && $r->created_at ? new DateTimeImmutable((string) $r->created_at) : null;
                    $bind[] = $r->id;
                    $bind[] = strtolower((string) Str::ulid($time));
                }
                $values = implode(',', array_fill(0, count($chunk), '(?::bigint, ?::char(26))'));
                DB::update('update '.$this->q($t).' set ulid_new = v.u from (values '.$values.') as v(i, u) where '.$this->q($t).'.id = v.i', $bind);
            });
        }

        // 4. Столбцы-ссылки: снимаем внешние ключи, готовим новые столбцы
        foreach ($links as $l) {
            if ($l['fk']) {
                DB::statement('alter table '.$this->q($l['t']).' drop constraint '.$this->q($l['fk']));
            }
            DB::statement('alter table '.$this->q($l['t']).' add column '.$this->q($l['c'].'_ulid').' char(26)');
            DB::update(
                'update '.$this->q($l['t']).' set '.$this->q($l['c'].'_ulid').' = p.ulid_new from '.$this->q($l['p']).' p where '.$this->q($l['t']).'.'.$this->q($l['c']).' = p.id'
            );
        }

        // Полиморфные ссылки: если тип не опознан, сохраняем старое число текстом, чтобы не терять след
        foreach (self::MORPH as $t => [$idCol, $typeCol]) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, $idCol)) {
                continue;
            }
            DB::statement('alter table '.$this->q($t).' add column '.$this->q($idCol.'_ulid').' varchar(26)');
            DB::update('update '.$this->q($t).' set '.$this->q($idCol.'_ulid').' = '.$this->q($idCol).'::text where '.$this->q($idCol).' is not null');
            $types = DB::table($t)->whereNotNull($typeCol)->distinct()->pluck($typeCol);
            foreach ($types as $type) {
                $parent = $this->resolveMorph((string) $type, $parents);
                if ($parent) {
                    DB::update(
                        'update '.$this->q($t).' set '.$this->q($idCol.'_ulid').' = p.ulid_new from '.$this->q($parent).' p where '.$this->q($t).'.'.$this->q($typeCol).' = ? and '.$this->q($t).'.'.$this->q($idCol).' = p.id',
                        [$type]
                    );
                }
            }
        }

        // 5. Ссылки, лежащие не в столбцах (пока старые id ещё на месте)
        $this->rewriteNotificationUrls($parents);
        $this->rewritePaymentMeta($parents);

        // 6. Подменяем первичные ключи
        foreach ($parents as $t) {
            $name = DB::selectOne(
                "select con.conname as n from pg_constraint con join pg_class cl on cl.oid = con.conrelid join pg_namespace ns on ns.oid = cl.relnamespace
                 where con.contype = 'p' and cl.relname = ? and ns.nspname = ?",
                [$t, $schema]
            )?->n;
            if ($name) {
                DB::statement('alter table '.$this->q($t).' drop constraint '.$this->q($name));
            }
            DB::statement('alter table '.$this->q($t).' drop column id');
            DB::statement('alter table '.$this->q($t).' rename column ulid_new to id');
            DB::statement('alter table '.$this->q($t).' alter column id set not null');
            DB::statement('alter table '.$this->q($t).' add primary key (id)');
            DB::statement('alter table '.$this->q($t).' alter column id set default gen_ulid()');
        }

        // 7. Подменяем столбцы-ссылки
        foreach ($links as $l) {
            $this->swapColumn($l['t'], $l['c'], $nullable[$l['t'].'.'.$l['c']]);
        }
        foreach (self::MORPH as $t => [$idCol, $typeCol]) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, $idCol.'_ulid')) {
                continue;
            }
            $isNullable = DB::selectOne('select is_nullable as n from information_schema.columns where table_schema = ? and table_name = ? and column_name = ?', [$schema, $t, $idCol])->n === 'YES';
            $this->swapColumn($t, $idCol, $isNullable, 'varchar(26)');
        }

        // 8. Возвращаем индексы и внешние ключи
        $existing = array_map(fn ($r) => $r->indexname, DB::select('select indexname from pg_indexes where schemaname = ?', [$schema]));
        foreach ($indexes as $name => $def) {
            if (! in_array($name, $existing, true)) {
                DB::statement($def);
            }
        }
        $action = ['a' => 'no action', 'r' => 'restrict', 'c' => 'cascade', 'n' => 'set null', 'd' => 'set default'];
        foreach ($links as $l) {
            if ($l['fk']) {
                DB::statement(
                    'alter table '.$this->q($l['t']).' add constraint '.$this->q($l['fk']).' foreign key ('.$this->q($l['c']).') references '.$this->q($l['p']).' (id)'
                    .' on delete '.$action[$l['del']].' on update '.$action[$l['upd']]
                );
            }
        }

        // В кеше могли остаться числовые id (дерево городов, счётчики категорий)
        if (Schema::hasTable('cache')) {
            DB::table('cache')->delete();
        }

        // Сессии хранят числовой id пользователя: после перехода они недействительны
        if (Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')) {
            DB::table('sessions')->delete();
            DB::statement('alter table sessions alter column user_id type char(26) using null');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Перевод на ULID необратим. Для отката восстановите базу из резервной копии.');
    }

    private function swapColumn(string $table, string $col, bool $nullable, string $type = 'char(26)'): void
    {
        $t = $this->q($table);
        DB::statement("alter table {$t} drop column ".$this->q($col));
        DB::statement("alter table {$t} rename column ".$this->q($col.'_ulid').' to '.$this->q($col));
        if (! $nullable && ! DB::table($table)->whereNull($col)->exists()) {
            DB::statement("alter table {$t} alter column ".$this->q($col).' set not null');
        }
    }

    private function guessParent(string $col, array $parents): ?string
    {
        if (isset(self::LOOSE_PARENT[$col]) && in_array(self::LOOSE_PARENT[$col], $parents, true)) {
            return self::LOOSE_PARENT[$col];
        }
        $base = substr($col, 0, -3);

        return $this->matchTable($base, $parents);
    }

    private function resolveMorph(string $type, array $parents): ?string
    {
        return $this->matchTable($type, $parents);
    }

    private function matchTable(string $base, array $tables): ?string
    {
        $candidates = [$base, $base.'s', $base.'es', preg_replace('/y$/', 'ies', $base)];
        foreach ($candidates as $c) {
            if (in_array($c, $tables, true)) {
                return $c;
            }
        }

        return null;
    }

    /** Новый id по старому, пока в родителе есть оба столбца. */
    private function ulidFor(string $table, int|string $old): ?string
    {
        $key = $table.':'.$old;
        if (! array_key_exists($key, $this->mapCache)) {
            $this->mapCache[$key] = DB::table($table)->where('id', $old)->value('ulid_new');
        }

        return $this->mapCache[$key];
    }

    private function rewriteNotificationUrls(array $parents): void
    {
        foreach (['company_notifications', 'user_notifications', 'admin_notifications'] as $t) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, 'url')) {
                continue;
            }
            DB::table($t)->whereNotNull('url')->orderBy('id')->each(function ($row) use ($t, $parents) {
                $url = $row->url;
                foreach (self::URL_PATTERNS as [$re, $parent]) {
                    if (! in_array($parent, $parents, true)) {
                        continue;
                    }
                    $url = preg_replace_callback($re, function ($m) use ($parent) {
                        $new = $this->ulidFor($parent, $m[2]);

                        return $new ? $m[1].$new.$m[3] : $m[0];
                    }, $url);
                }
                if ($url !== $row->url) {
                    DB::table($t)->where('id', $row->id)->update(['url' => $url]);
                }
            });
        }
    }

    private function rewritePaymentMeta(array $parents): void
    {
        if (! in_array('payments', $parents, true) || ! in_array('vacancies', $parents, true) || ! Schema::hasColumn('payments', 'meta')) {
            return;
        }
        DB::update(
            "update payments p set meta = jsonb_set(p.meta::jsonb, '{vacancy_id}', to_jsonb(v.ulid_new::text))
             from vacancies v
             where (p.meta::jsonb ->> 'vacancy_id') ~ '^[0-9]+$' and v.id = (p.meta::jsonb ->> 'vacancy_id')::bigint"
        );
    }

    private function q(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }
};
