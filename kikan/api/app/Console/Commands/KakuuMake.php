<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Kakuu\KakuuRules;
use App\Console\Commands\Kakuu\KakuuSql;
use Illuminate\Console\Command;

/**
 * 架空データ化：写した DB の個人情報・職員名・パスワード・自由記入を、架空の値に置き換える
 *
 *   php artisan kikan:kakuu-make --db=actdb2026_kakuu --web=web_actdb2022_kakuu --oppass-file=<txt>
 *   php artisan kikan:kakuu-make --db=actdb2026_test --dry-run      （試運転：置き換えて形を確かめ、最後に元に戻す）
 *
 *   ・置き換えるのは名前が _kakuu で終わる DB だけ（--dry-run のときは _test も可）。本物の DB には何もしない
 *   ・ログイン用の共通パスワード（オペレーターの pass に入れる）は --oppass-file のファイルの1行目から読む。画面には出さない
 *   ・置き換えの決まりは KakuuRules、作り方は docs/架空データ化計画.md
 *
 * .env の KIKAN_ALLOW_WRITE とは別（画面の API ではなく、この道具だけが使う接続で書く）。
 * 2026-12-02 古屋さん依頼「架空データ化を計画だけでなく実行まで（ローカル18で）」
 */
class KakuuMake extends Command
{
    protected $signature = 'kikan:kakuu-make
        {--db= : 置き換える DB（_kakuu で終わる名前）}
        {--web= : 一緒に置き換える Web 予約の DB（_kakuu で終わる名前。省略可）}
        {--oppass-file= : オペレーターのログイン用パスワードを書いたファイル（1行目）}
        {--dry-run : 置き換えて形を確かめたあと、元に戻す（試運転）}';

    protected $description = '架空データ化：写した DB の個人情報などを架空の値に置き換える（_kakuu の DB だけ）';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        $dry = (bool) $this->option('dry-run');
        $ok = fn (?string $db) => $db !== null && $db !== '' && (preg_match('/_kakuu$/', $db) || ($dry && preg_match('/_test$/', $db)));
        $db = (string) $this->option('db');
        $web = (string) $this->option('web');
        if (! $ok($db) || ($web !== '' && ! $ok($web))) {
            $this->error('置き換えられるのは名前が _kakuu で終わる DB だけです（試運転 --dry-run のときは _test も可）');

            return self::FAILURE;
        }

        $opPass = 'dry-run-not-used';
        if (! $dry) {
            $f = (string) $this->option('oppass-file');
            if ($f === '' || ! is_file($f)) {
                $this->error('--oppass-file（ログイン用パスワードを書いたファイル）が要ります');

                return self::FAILURE;
            }
            $opPass = trim((string) strtok(preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($f)), "\r\n"));   // 先頭の BOM は外す
            if (strlen($opPass) < 8 || strlen($opPass) > 20) {
                $this->error('ログイン用パスワードは 8〜20 文字にしてください（m_code.pass は 20 文字まで）');

                return self::FAILURE;
            }
        }
        // この実行だけの乱数。どこにも書かない（架空の値から元の値を割り出せないように）
        $salt = bin2hex(random_bytes(16));

        $bad = 0;
        foreach (array_filter([[$db, KakuuRules::main()], $web !== '' ? [$web, KakuuRules::web()] : null]) as [$name, $rules]) {
            $this->line('');
            $this->info("=== {$name}" . ($dry ? '（試運転。最後に元に戻す）' : '') . ' ===');
            $c = KakuuSql::connect('kakuu_' . $name, $name);
            $c->beginTransaction();
            try {
                KakuuSql::createFunctions($c, $salt, $opPass);
                foreach ($rules as $key => $cols) {
                    [$table, $where] = KakuuRules::target($key);
                    $have = KakuuSql::columns($c, $table);
                    if ($have === []) {
                        $this->warn("  {$key}: 表がありません（飛ばします）");
                        continue;
                    }
                    $sets = [];
                    $any = [];
                    foreach ($cols as $col => $rule) {
                        if (! in_array($col, $have, true)) {
                            $this->warn("  {$key}.{$col}: 列がありません（飛ばします）");
                            continue;
                        }
                        $sets[] = "\"{$col}\" = " . KakuuSql::expr($col, $rule, $cols);
                        $any[] = "coalesce(btrim(\"{$col}\"), '') <> ''";
                    }
                    if ($sets === []) {
                        continue;
                    }
                    $w = '(' . implode(' or ', $any) . ')' . ($where !== '' ? " and {$where}" : '');
                    $t0 = microtime(true);
                    $n = $c->affectingStatement("update \"{$table}\" set " . implode(', ', $sets) . " where {$w}");
                    $this->line(sprintf('  %-24s %8s 行（%d 列、%.1f 秒）', $key, number_format($n), count($sets), microtime(true) - $t0));
                }

                $this->line('  --- 形の確認（空でないのに架空の形でない行）');
                foreach (KakuuSql::formatCheck($c, $rules) as $r) {
                    if ($r['bad'] > 0) {
                        $bad++;
                        $this->error(sprintf('  NG %s.%s（%s）%d / %d 行', $r['table'], $r['col'], $r['rule'], $r['bad'], $r['filled']));
                    }
                }
                if ($dry) {
                    $c->rollBack();
                    $this->line('  元に戻しました（試運転）');
                } elseif ($bad > 0) {
                    $c->rollBack();
                    $this->error('  形の確認で NG があったので、元に戻しました');
                } else {
                    $c->commit();
                    $this->info('  確定しました');
                }
            } catch (\Throwable $e) {
                $c->rollBack();
                $this->error('  失敗したので元に戻しました：' . get_class($e) . ' ' . mb_substr($e->getMessage(), 0, 300));

                return self::FAILURE;
            }
        }
        $this->line('');
        $this->line($bad === 0 ? '形の確認：すべて OK' : "形の確認：NG {$bad} 列");

        return $bad === 0 ? self::SUCCESS : self::FAILURE;
    }
}
