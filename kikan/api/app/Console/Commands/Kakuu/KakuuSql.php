<?php

declare(strict_types=1);

namespace App\Console\Commands\Kakuu;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * 架空データ化の SQL を組み立てる・形を確かめる（KakuuMake・KakuuCheck から使う）
 *
 * 置き換えの関数は pg_temp（その接続の間だけある一時的な場所）に作るので、DB には何も残らない。
 * 2026-12-02 古屋さん依頼「架空データ化を計画だけでなく実行まで（ローカル18で）」
 */
final class KakuuSql
{
    /** 同じ PostgreSQL の別の DB に繋ぐ（ユーザー・パスワードは .env の DB_* のまま） */
    public static function connect(string $name, string $database): Connection
    {
        config(["database.connections.{$name}" => array_merge(config('database.connections.pgsql'), ['database' => $database])]);
        DB::purge($name);

        return DB::connection($name);
    }

    private static function arr(array $list, int $i): string
    {
        return 'array[' . implode(',', array_map(fn ($x) => "'" . (is_array($x) ? $x[$i] : $x) . "'", $list)) . ']';
    }

    /** 置き換えの関数を pg_temp に作る（$salt はこの実行だけの乱数。どこにも残さない） */
    public static function createFunctions(Connection $c, string $salt, string $opPass): void
    {
        $o1k = self::arr(KakuuRules::ORG1, 0); $o1n = self::arr(KakuuRules::ORG1, 1);
        $o2k = self::arr(KakuuRules::ORG2, 0); $o2n = self::arr(KakuuRules::ORG2, 1);
        $sk = self::arr(KakuuRules::SEI, 0); $sn = self::arr(KakuuRules::SEI, 1);
        $mk = self::arr(KakuuRules::MEI, 0); $mn = self::arr(KakuuRules::MEI, 1);
        $ev = self::arr(KakuuRules::EV, 0);
        $n1 = count(KakuuRules::ORG1); $n2 = count(KakuuRules::ORG2); $ns = count(KakuuRules::SEI); $nm = count(KakuuRules::MEI); $ne = count(KakuuRules::EV);
        $salt = str_replace("'", "''", $salt);
        $opPass = str_replace("'", "''", $opPass);
        $keep = KakuuRules::keepSql('v');

        $c->unprepared(<<<SQL
create function pg_temp.k_h(c text, v text) returns bigint language sql immutable as
  \$\$ select ('x' || substr(md5('{$salt}' || '|' || c || '|' || btrim(v)), 1, 12))::bit(48)::bigint \$\$;
create function pg_temp.k_e(v text) returns boolean language sql immutable as \$\$ select {$keep} \$\$;
create function pg_temp.k_org(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else
    ({$o1k})[pg_temp.k_h('org', v) % {$n1} + 1] || ({$o2k})[pg_temp.k_h('org', v) / {$n1} % {$n2} + 1]
    || translate((pg_temp.k_h('org', v) / {$n1} / {$n2} % 99 + 1)::text, '0123456789', '０１２３４５６７８９') end \$\$;
create function pg_temp.k_orgkn(kn text, src text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(kn) then kn else (select
    ({$o1n})[pg_temp.k_h('org', s) % {$n1} + 1] || ({$o2n})[pg_temp.k_h('org', s) / {$n1} % {$n2} + 1]
    || translate((pg_temp.k_h('org', s) / {$n1} / {$n2} % 99 + 1)::text, '0123456789', '０１２３４５６７８９')
    from (select case when pg_temp.k_e(src) then kn else src end as s) x) end \$\$;
create function pg_temp.k_psn(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else
    ({$sk})[pg_temp.k_h('psn', v) % {$ns} + 1] || '　' || ({$mk})[pg_temp.k_h('psn', v) / {$ns} % {$nm} + 1]
    || translate((pg_temp.k_h('psn', v) / {$ns} / {$nm} % 99 + 1)::text, '0123456789', '０１２３４５６７８９') end \$\$;
create function pg_temp.k_psnkn(kn text, src text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(kn) then kn else (select
    ({$sn})[pg_temp.k_h('psn', s) % {$ns} + 1] || '　' || ({$mn})[pg_temp.k_h('psn', s) / {$ns} % {$nm} + 1]
    || translate((pg_temp.k_h('psn', s) / {$ns} / {$nm} % 99 + 1)::text, '0123456789', '０１２３４５６７８９')
    from (select case when pg_temp.k_e(src) then kn else src end as s) x) end \$\$;
create function pg_temp.k_tel(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else
    '000-' || lpad((pg_temp.k_h('tel', v) % 10000)::text, 4, '0') || '-' || lpad((pg_temp.k_h('tel', v) / 10000 % 10000)::text, 4, '0') end \$\$;
create function pg_temp.k_mail(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else 'test' || lpad((pg_temp.k_h('mail', v) % 100000000)::text, 8, '0') || '@example.com' end \$\$;
create function pg_temp.k_addr3(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else
    '架空町' || (pg_temp.k_h('a3', v) % 9 + 1) || '丁目' || (pg_temp.k_h('a3', v) / 9 % 30 + 1) || '-' || (pg_temp.k_h('a3', v) / 270 % 20 + 1) end \$\$;
create function pg_temp.k_addr4(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else 'テストビル' || (pg_temp.k_h('a4', v) % 9 + 1) || '階' end \$\$;
create function pg_temp.k_ev(v text) returns text language sql immutable as \$\$
  select case when pg_temp.k_e(v) then v else
    ({$o1k})[pg_temp.k_h('ev', v) % {$n1} + 1] || ' ' || ({$ev})[pg_temp.k_h('ev', v) / {$n1} % {$ne} + 1]
    || translate((pg_temp.k_h('ev', v) / {$n1} / {$ne} % 99 + 1)::text, '0123456789', '０１２３４５６７８９') end \$\$;
create function pg_temp.k_txt(v text, t text) returns text language sql immutable as \$\$ select case when pg_temp.k_e(v) then v else t end \$\$;
create function pg_temp.k_nopass(v text) returns text language sql immutable as \$\$ select case when pg_temp.k_e(v) then v else repeat('0', char_length(btrim(v))) end \$\$;
create function pg_temp.k_oppass(v text) returns text language sql immutable as \$\$ select case when pg_temp.k_e(v) then v else '{$opPass}' end \$\$;
SQL);
    }

    /** 規則 → SET の式（$col はその列。右辺は更新前の値を見る） */
    public static function expr(string $col, string $rule, array $rules): string
    {
        $q = fn ($x) => '"' . $x . '"';
        [$kind, $arg] = array_pad(explode(':', $rule, 2), 2, '');

        return match ($kind) {
            'org' => "pg_temp.k_org({$q($col)})",
            'orgkn' => "pg_temp.k_orgkn({$q($col)}, {$q($arg)})",
            'psn' => "pg_temp.k_psn({$q($col)})",
            // 先頭の「*」（退職した担当者の印。画面はこの印で担当者のコンボから外す）は残して、残りを架空の名前にする（2026-12-03）
            'psnstar' => "case when {$q($col)} like '*%' then '*' || pg_temp.k_psn(substr({$q($col)}, 2)) else pg_temp.k_psn({$q($col)}) end",
            'psnkn' => "pg_temp.k_psnkn({$q($col)}, {$q($arg)})",
            'tel' => "pg_temp.k_tel({$q($col)})",
            'mail' => "pg_temp.k_mail({$q($col)})",
            'addr3' => "pg_temp.k_addr3({$q($col)})",
            'addr4' => "pg_temp.k_addr4({$q($col)})",
            'ev' => "pg_temp.k_ev({$q($col)})",
            'rya' => "case when pg_temp.k_e({$q($col)}) then {$q($col)} else left(" . self::expr($arg, $rules[$arg], $rules) . ', 15) end',
            'txt' => "pg_temp.k_txt({$q($col)}, '" . str_replace("'", "''", $arg) . "')",
            // 入金の取消が元の入金番号（「24-004466」の形）を書いている備考。番号だけの値は残す（照合と取消の画面がこれで元の入金を探す。2026-12-02）
            'txtno' => "case when btrim({$q($col)}) ~ '^[0-9]+-[0-9]+$' then {$q($col)} else pg_temp.k_txt({$q($col)}, '" . str_replace("'", "''", $arg) . "') end",
            'nopass' => "pg_temp.k_nopass({$q($col)})",
            'oppass' => "pg_temp.k_oppass({$q($col)})",
        };
    }

    /** 規則ごとの「架空の値の形」（正規表現。null は確かめない） */
    public static function pattern(string $rule): ?string
    {
        $alt = fn (array $l, int $i) => '(' . implode('|', array_map(fn ($x) => is_array($x) ? $x[$i] : $x, $l)) . ')';
        [$kind, $arg] = array_pad(explode(':', $rule, 2), 2, '');

        return match ($kind) {
            'org' => '^' . $alt(KakuuRules::ORG1, 0) . $alt(KakuuRules::ORG2, 0) . '[０-９]+$',
            'orgkn' => '^' . $alt(KakuuRules::ORG1, 1) . $alt(KakuuRules::ORG2, 1) . '[０-９]+$',
            'psn' => '^' . $alt(KakuuRules::SEI, 0) . '　' . $alt(KakuuRules::MEI, 0) . '[０-９]+$',
            'psnstar' => '^\*?' . $alt(KakuuRules::SEI, 0) . '　' . $alt(KakuuRules::MEI, 0) . '[０-９]+$',
            'psnkn' => '^' . $alt(KakuuRules::SEI, 1) . '　' . $alt(KakuuRules::MEI, 1) . '[０-９]+$',
            'tel' => '^000-[0-9]{4}-[0-9]{4}$',
            'mail' => '^test[0-9]{8}@example\.com$',
            'addr3' => '^架空町[0-9]+丁目[0-9]+-[0-9]+$',
            'addr4' => '^テストビル[0-9]階$',
            'ev' => '^' . $alt(KakuuRules::ORG1, 0) . ' ' . $alt(KakuuRules::EV, 0) . '[０-９]+$',
            'txt' => '^' . preg_quote($arg, '/') . '$',
            'txtno' => '^(' . preg_quote($arg, '/') . '|[0-9]+-[0-9]+)$',
            'nopass' => '^0+$',
            default => null,   // rya（略称は先頭15文字なので形が決まらない）・oppass（中身を読まない）
        };
    }

    /** その表に実際にある列（大文字小文字そのまま） */
    public static function columns(Connection $c, string $table): array
    {
        return array_map(fn ($r) => $r->column_name, $c->select(
            "select column_name from information_schema.columns where table_schema = 'public' and table_name = ?",
            [$table]
        ));
    }

    /**
     * 形の確認：置き換えた列で、空でないのに架空の形になっていない行の数
     * @return array<int, array{table:string, col:string, rule:string, bad:int, filled:int}>
     */
    public static function formatCheck(Connection $c, array $rules): array
    {
        $out = [];
        foreach ($rules as $key => $cols) {
            [$table, $where] = KakuuRules::target($key);
            $have = self::columns($c, $table);
            foreach ($cols as $col => $rule) {
                $p = self::pattern($rule);
                if ($p === null || ! in_array($col, $have, true)) {
                    continue;
                }
                $w = $where !== '' ? "and {$where}" : '';
                $keep = KakuuRules::keepSql("\"{$col}\"::text");
                $r = $c->selectOne("select count(*) filter (where btrim(\"{$col}\") !~ ?) as bad, count(*) as filled from \"{$table}\" where not {$keep} {$w}", [$p]);
                $out[] = ['table' => $key, 'col' => $col, 'rule' => $rule, 'bad' => (int) $r->bad, 'filled' => (int) $r->filled];
            }
        }

        return $out;
    }
}
