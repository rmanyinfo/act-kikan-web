<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 社内サーバーの設定の確認（読むだけ。パスワードなどの値は出さない）
 *
 *   php artisan kikan:server-check
 *
 * 2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せる手順と道具」
 */
class KikanServerCheck extends Command
{
    protected $signature = 'kikan:server-check {--no-db : DB への接続は確かめない（架空データ版の DB を置く前。2026-12-02）}';

    protected $description = '社内サーバーの設定（本番向けか・DB に繋がるか）を確かめる（読むだけ）';

    public function handle(): int
    {
        $ng = 0;
        $show = function (string $label, bool $ok, string $value, string $hint = '') use (&$ng): void {
            $this->line(sprintf('  [%s] %-28s %s%s', $ok ? 'OK' : '要確認', $label, $value, $ok || $hint === '' ? '' : "　→ {$hint}"));
            if (! $ok) {
                $ng++;
            }
        };

        $env = (string) config('app.env');
        $show('APP_ENV', $env === 'production', $env, 'サーバーでは production にする');
        $debug = (bool) config('app.debug');
        $show('APP_DEBUG', ! $debug, $debug ? 'true' : 'false', 'サーバーでは false にする（エラーの中身を画面に出さない）');
        // 形まで確かめる（暗号に使えない鍵だと画面が 500 になる。2026-12-02 NASB で起きた）。値は出さない
        $key = (string) config('app.key');
        $raw = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        $keyOk = $key !== '' && \Illuminate\Encryption\Encrypter::supported((string) $raw, (string) config('app.cipher'));
        $show('APP_KEY', $keyOk, $keyOk ? '設定あり（形 OK）' : ($key === '' ? 'なし' : '形が違う（' . strlen($key) . ' 文字。正しくは 51 文字）'),
            'docs の「6. .env を作る」の php.exe -r … で作った base64:… を1行そのまま書く');
        $write = (bool) config('kikan.allow_write');
        // どちらでも OK（2026-12-02 ふるやさん決定：NASB は架空データなので書き込み可。壊れたら 2_困ったとき\DB入れ直し.bat で戻す）。今の状態を出すだけ
        $show('KIKAN_ALLOW_WRITE', true, $write ? 'true（書き込みできる）' : 'false（見るだけ）');

        if ($this->option('no-db')) {
            $this->line('  [--] DB 接続                      確かめていません（--no-db）');
        } else try {
            $r = DB::selectOne("select current_setting('server_version') as v, current_database() as d");
            $show('DB 接続', true, "PostgreSQL {$r->v} / {$r->d}");
            $c = DB::selectOne('select count(*) as c from m_code');
            $show('DB の中身（m_code）', (int) $c->c > 0, number_format((int) $c->c) . ' 行', 'DB を復元したか確かめる');
        } catch (\Throwable $e) {
            // 例外の文にパスワードは入らないが、念のため種類だけ出す
            $show('DB 接続', false, get_class($e), '.env の DB_HOST・DB_PORT・DB_DATABASE・DB_USERNAME・DB_PASSWORD と pg_hba.conf を確かめる');
        }

        $this->line('');
        $this->line($ng === 0 ? '  すべて OK です。' : "  要確認が {$ng} 件あります。");

        return $ng === 0 ? self::SUCCESS : self::FAILURE;
    }
}
