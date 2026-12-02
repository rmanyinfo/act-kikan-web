<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Kakuu\KakuuRules;
use App\Console\Commands\Kakuu\KakuuSql;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;

/**
 * 架空データ化の置換漏れチェック（読むだけ。値は出さず、件数だけ出す）
 *
 *   php artisan kikan:kakuu-check --src=actdb2026 --dst=actdb2026_kakuu --src-web=web_actdb2022 --dst-web=web_actdb2022_kakuu
 *
 *   1. 形：置き換えた列が、空でなければ全部「架空の形」になっているか
 *   2. 元の値が残っていないか：元の DB の名前・住所・電話・メール・自由記入の値（3文字以上、数字・記号だけのものを除く）を集め、
 *      架空の DB の「すべての表のすべての文字の列」に、同じ値が無いかを数える
 *   3. 電話・メールらしい文字：架空の DB のすべての文字の列で、架空の形（000-…・@example.com）でない電話番号・メールアドレスを数える
 *
 *   パスワードの列は読まない（元の DB でも架空の DB でも）。
 * 2026-12-02 古屋さん依頼「置換漏れチェック（元DBの値が架空DBに残っていないか）を自動で」
 */
class KakuuCheck extends Command
{
    protected $signature = 'kikan:kakuu-check
        {--src=actdb2026 : 元の DB} {--dst= : 架空の DB}
        {--src-web= : 元の Web 予約の DB} {--dst-web= : 架空の Web 予約の DB}';

    protected $description = '架空データ化の置換漏れチェック（読むだけ。件数だけ出す）';

    /** 読まない列（パスワード） */
    private const NO_READ = ['pass'];

    /** 置き換えない公開の情報（アクト自身の代表電話・FAX。運用条件マスタ）。電話らしい文字の確認から外す（確認事項 No.24。2026-12-02） */
    private const PUBLIC_COLS = ['m_unyojyoken.zaitel', 'm_unyojyoken.zaifax'];

    private const TEL = '0[0-9]{1,4}-[0-9]{1,4}-[0-9]{3,4}';
    private const MAIL = '[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        $pairs = [[(string) $this->option('src'), (string) $this->option('dst'), KakuuRules::main()]];
        if ($this->option('src-web') && $this->option('dst-web')) {
            $pairs[] = [(string) $this->option('src-web'), (string) $this->option('dst-web'), KakuuRules::web()];
        }
        foreach ($pairs as [$s, $d]) {
            if ($d === '' || ! preg_match('/_(kakuu|test)$/', $d) || $s === $d) {
                $this->error('--dst には架空の DB（_kakuu）を指定してください');

                return self::FAILURE;
            }
        }

        $ng = 0;
        // 1. 形
        $this->info('=== 1. 形（置き換えた列が架空の形か） ===');
        foreach ($pairs as [$s, $d, $rules]) {
            $dc = KakuuSql::connect('chk_d_' . $d, $d);
            $n = 0;
            foreach (KakuuSql::formatCheck($dc, $rules) as $r) {
                $n++;
                if ($r['bad'] > 0) {
                    $ng++;
                    $this->error(sprintf('  NG %s.%s %d / %d 行', $r['table'], $r['col'], $r['bad'], $r['filled']));
                }
            }
            $this->line("  {$d}：{$n} 列を確かめました");
        }

        // 2. 元の値が残っていないか
        $this->info('=== 2. 元の値が架空の DB に残っていないか ===');
        $set = [];
        foreach ($pairs as [$s, $d, $rules]) {
            $sc = KakuuSql::connect('chk_s_' . $s, $s);
            foreach ($rules as $key => $cols) {
                [$table, $where] = KakuuRules::target($key);
                $have = KakuuSql::columns($sc, $table);
                foreach ($cols as $col => $rule) {
                    if (in_array($col, self::NO_READ, true) || ! in_array($col, $have, true)) {
                        continue;
                    }
                    $w = $where !== '' ? "and {$where}" : '';
                    foreach ($sc->cursor("select distinct btrim(\"{$col}\") as v from \"{$table}\" where coalesce(btrim(\"{$col}\"), '') <> '' {$w}") as $r) {
                        $v = (string) $r->v;
                        // 元の値が、もともと架空の電話の形（000-0000-0000 など）なら比べない（架空の値と見分けがつかないため。2026-12-02）
                        if (preg_match('/^000-[0-9]{4}-[0-9]{4}$/', $v)) {
                            continue;
                        }
                        // 置き換えずに残す値（システムの決まった値・記号や空白だけの値）は比べない（2026-12-02 2回目の NG の原因）
                        if (self::isKeep($v)) {
                            continue;
                        }
                        if (in_array($v, KakuuRules::KEEP_VALUES, true) || mb_strlen($v) < 3 || preg_match('/^[0-9０-９\s\-－ー:：\/．.,、。()（）～~]*$/u', $v)) {
                            continue;   // 短い値・数字や記号だけの値（時刻・コードと区別がつかない）は比べない
                        }
                        $set[md5($v, true)] = true;
                    }
                }
            }
        }
        $this->line('  元の値（比べる対象）：' . number_format(count($set)) . ' 種類');
        foreach ($pairs as [$s, $d, $rules]) {
            $dc = KakuuSql::connect('chk_d_' . $d, $d);
            // 置き換えた列（m_code の OPECD のように、行を絞って置き換えた列は、その条件も覚える）
            $ruleCols = [];
            foreach ($rules as $key => $cols) {
                [$tbl, $where] = KakuuRules::target($key);
                foreach (array_keys($cols) as $col) {
                    $ruleCols[$tbl . '.' . $col] = $where;
                }
            }
            $hit = 0;
            foreach ($this->textColumns($dc) as [$table, $col]) {
              $w = $ruleCols["{$table}.{$col}"] ?? null;
              // 行を絞って置き換えた列は、置き換えた行（NG の対象）と、それ以外の行（要確認）に分けて数える
              $parts = ($w !== null && $w !== '') ? [[true, "and ($w)"], [false, "and not ($w)"]] : [[$w !== null, '']];
              foreach ($parts as [$isRule, $cond]) {
                $m = 0;
                foreach ($dc->cursor("select distinct btrim(\"{$col}\") as v from \"{$table}\" where coalesce(btrim(\"{$col}\"), '') <> '' {$cond}") as $r) {
                    if (isset($set[md5((string) $r->v, true)])) {
                        $m++;
                    }
                }
                if ($m > 0) {
                    $hit++;
                    if ($isRule) {
                        $ng++;
                    }
                    $this->line(sprintf('  %s %s.%s：元の値と同じものが %d 種類%s', $isRule ? 'NG' : '要確認', $table, $col, $m,
                        $isRule ? '（置き換えた列に残っている）' : '（置き換えていない列・行。名前などが入っていないか確かめる）'));
                }
              }
            }
            $this->line("  {$d}：" . ($hit === 0 ? '残っていません' : "{$hit} 列で見つかりました"));
        }

        // 3. 電話・メールらしい文字
        $this->info('=== 3. 架空の形でない電話番号・メールアドレス ===');
        foreach ($pairs as [$s, $d]) {
            $dc = KakuuSql::connect('chk_d_' . $d, $d);
            $hit = 0;
            foreach ($this->textColumns($dc) as [$table, $col]) {
                if (in_array("{$table}.{$col}", self::PUBLIC_COLS, true)) {
                    continue;
                }
                $r = $dc->selectOne("select
                    count(*) filter (where \"{$col}\" ~ ? and \"{$col}\" !~ '^\\s*000-[0-9]{4}-[0-9]{4}\\s*$') as tel,
                    count(*) filter (where \"{$col}\" ~ ? and \"{$col}\" !~ '^\\s*test[0-9]{8}@example\\.com\\s*$') as mail
                    from \"{$table}\" where coalesce(\"{$col}\", '') <> ''", [self::TEL, self::MAIL]);
                if ($r->tel > 0 || $r->mail > 0) {
                    $hit++;
                    $this->line(sprintf('  要確認 %s.%s：電話らしい %d 行・メールらしい %d 行', $table, $col, $r->tel, $r->mail));
                }
            }
            $this->line("  {$d}：" . ($hit === 0 ? '見つかりません' : "{$hit} 列で見つかりました"));
        }

        $this->line('');
        $this->line($ng === 0 ? '結果：NG なし（「要確認」は中身を見て判断）' : "結果：NG {$ng} 件");

        return $ng === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** 置き換えずに残す値か（KakuuRules::KEEP_VALUES・KEEP_RE と同じ） */
    private static function isKeep(string $v): bool
    {
        return in_array(trim($v), KakuuRules::KEEP_VALUES, true) || preg_match('/^[\s　・\/／.．,，:：\-－ー_＿*＊]*$/u', $v) === 1;
    }

    /** @return array<int, array{0:string,1:string}> すべての表の文字の列（パスワードの列を除く） */
    private function textColumns(Connection $c): array
    {
        $out = [];
        foreach ($c->select("select c.table_name, c.column_name from information_schema.columns c
            join information_schema.tables t on t.table_schema = c.table_schema and t.table_name = c.table_name and t.table_type = 'BASE TABLE'
            where c.table_schema = 'public' and c.data_type in ('character varying', 'character', 'text') order by 1, c.ordinal_position") as $r) {
            if (! in_array($r->column_name, self::NO_READ, true)) {
                $out[] = [$r->table_name, $r->column_name];
            }
        }

        return $out;
    }
}
