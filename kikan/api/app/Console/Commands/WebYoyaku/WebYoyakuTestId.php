<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use App\Services\WebYoyaku\Common\KokyakuCheck;
use App\Services\WebYoyaku\Common\Rj256Crypt;
use App\Services\WebYoyaku\Kanri\No133KanriService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Web予約の架空データ DB に、ログインを試すためのテスト用パスワードを入れる（社内テストサーバー NASB 用）
 *
 *   php artisan webyoyaku:test-id --check                     … 繋がる DB・ユーザー・行数を見るだけ（書かない）
 *   php artisan webyoyaku:test-id --kokcd=000009 --mid=actyoyaku --pass=…   … 書く
 *   php artisan webyoyaku:test-id … --dry-run                 … 書いて確かめてから元に戻す（ロールバック）
 *
 *   ・利用者（web_kokyaku.pass）は現行と同じ暗号（Rj256Crypt。鍵は .env の WEBYOYAKU_CRYPT_KEY・_IV）で入れる
 *   ・Web管理（tbl_manage.pass）は現行どおり暗号にしない。mid の行が無ければ 1 行足す（受付休止は false）
 *   ・繋がっている DB の名前が --db（既定 act_webyoyaku）と違えば何もせずに止める（基幹の DB・本物データの DB には書かない）
 *   ・パスワードはログイン画面と同じく小文字で比べるので、小文字にして入れる。画面・ログに暗号文・鍵は出さない
 *   ・入れたあと、ログインと同じ確かめ（KokyakuCheck::ad0001Auth・No133KanriService::auth）で通るかを見る
 *
 * 2026-12-09 NASB の Web予約（架空データ act_webyoyaku）でログインを試せるようにする（ふるやさん：NASB はテストサーバー）
 */
class WebYoyakuTestId extends Command
{
    protected $signature = 'webyoyaku:test-id
        {--kokcd=000009 : パスワードを入れる利用者（web_kokyaku.kokcd）}
        {--mid=actyoyaku : パスワードを入れる Web管理の ID（tbl_manage.mid。無ければ足す）}
        {--pass= : テスト用パスワード（英字と数字を両方含む 6〜10 文字）。省くと聞く}
        {--db=act_webyoyaku : 書いてよい DB の名前。繋がっている DB がこれと違えば止める}
        {--check : 見るだけ（書かない）}
        {--dry-run : 書いて確かめてから元に戻す}';

    protected $description = 'Web予約の架空データ DB にテスト用のログイン ID のパスワードを入れる（NASB 用）';

    public function handle(Rj256Crypt $crypt, KokyakuCheck $kokyaku, No133KanriService $kanri): int
    {
        $db = DB::connection('pgsql_web');
        try {
            $r = $db->selectOne('select current_database() as d, current_user as u');
        } catch (\Throwable $e) {
            // 例外の文にパスワードは入らないが、念のため種類だけ出す
            $this->error('  Web予約の DB に繋がりません（' . get_class($e) . '）。shared\.env の WEB_DB_DATABASE・WEB_DB_USERNAME・WEB_DB_PASSWORD を確かめてください');

            return self::FAILURE;
        }
        $this->line("  Web予約の DB：{$r->d}（ユーザー {$r->u}）");
        $want = (string) $this->option('db');
        if ($r->d !== $want) {
            $this->error("  繋がっている DB（{$r->d}）が {$want} ではないので止めました（何も書いていません）");

            return self::FAILURE;
        }
        if (preg_match('/kikan|honban/i', (string) $r->d) === 1) {
            $this->error("  基幹・本物データの DB（{$r->d}）には書きません");

            return self::FAILURE;
        }
        try {
            $n = $db->selectOne('select (select count(*) from web_kokyaku) as k, (select count(*) from tbl_manage) as m');
        } catch (\Throwable $e) {
            $this->error('  web_kokyaku・tbl_manage を読めません（' . get_class($e) . '）。WEB_DB_USERNAME が act_webyoyaku の持ち主（act_kikan）か確かめてください');

            return self::FAILURE;
        }
        $this->line("  利用者 {$n->k} 人・Web管理 {$n->m} 行（読める）");
        $this->line('  暗号の鍵：' . (Rj256Crypt::ready() ? '設定あり' : 'なし（WEBYOYAKU_CRYPT_KEY・_IV）'));
        if ($this->option('check')) {
            return self::SUCCESS;
        }
        if (! Rj256Crypt::ready()) {
            $this->error('  暗号の鍵が無いので止めました。1_設定用\Web予約の設定を足す.bat で鍵を入れてください');

            return self::FAILURE;
        }

        $kokcd = trim((string) $this->option('kokcd'));
        $mid = trim((string) $this->option('mid'));
        $pass = (string) ($this->option('pass') ?? '');
        if ($pass === '') {
            $pass = (string) $this->ask('テスト用パスワード（英字と数字を両方含む 6〜10 文字）');
        }
        $pass = strtolower(trim($pass));
        if (KokyakuCheck::newPassword($pass, $pass) !== '') {
            $this->error('  パスワードは英字と数字を両方含む 6〜10 文字にしてください（何も書いていません）');

            return self::FAILURE;
        }
        if ($db->selectOne('select count(*) as c from web_kokyaku where kokcd = ?', [$kokcd])->c < 1) {
            $this->error("  利用者 {$kokcd} が web_kokyaku にありません（何も書いていません）");

            return self::FAILURE;
        }
        if ($mid === '' || strlen($mid) > 63) {
            $this->error('  Web管理の ID は 1〜63 文字にしてください');

            return self::FAILURE;
        }

        $ok = true;
        $db->beginTransaction();
        try {
            $db->update('update web_kokyaku set pass = ? where kokcd = ?', [$crypt->encrypt($pass), $kokcd]);
            $hit = $db->update('update tbl_manage set pass = ? where btrim(mid) = ?', [$pass, $mid]);
            if ($hit === 0) {
                $db->insert('insert into tbl_manage (mid, pass, islocklogin, guidelink) values (?, ?, false, ?)', [$mid, $pass, '']);
                $this->line("  Web管理の ID {$mid} は無かったので足しました");
            }
            // ログイン画面と同じ確かめ
            $a = $kokyaku->ad0001Auth($kokcd, $pass);
            $this->line('  利用者 ' . $kokcd . ' のログイン確認：' . ($a === '' ? 'OK' : "NG（{$a}）"));
            [$b] = $kanri->auth($mid, $pass);
            $this->line('  Web管理 ' . $mid . ' のログイン確認：' . ($b === '3' ? 'OK' : "NG（{$b}）"));
            $ok = $a === '' && $b === '3';
            if (! $ok || $this->option('dry-run')) {
                $db->rollBack();
                $this->line($ok ? '  --dry-run なので元に戻しました' : '  確認が通らなかったので元に戻しました');
            } else {
                $db->commit();
                $this->info('  入れました。');
            }
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->error('  失敗したので元に戻しました（' . get_class($e) . '）');

            return self::FAILURE;
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
