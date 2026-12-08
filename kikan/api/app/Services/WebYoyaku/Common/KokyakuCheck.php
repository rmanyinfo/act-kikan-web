<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Common;

use App\Repositories\WebYoyaku\KokyakuRepository;

/**
 * 現行 checkForms.php の checkFormdata（利用者の入力チェック）のうち、ログイン・パスワードの分
 *
 * 現行は結果を数字（"1"・"2"…）で画面の JS に返し、JS が jAlert で文言を出していた。
 * Web版はここで数字を返し、コントローラが現行の JS と同じ文言にする。
 *   ・tr() は PHP の trim()（前後の空白・タブ・改行・\0・\x0B を取る）。同じく trim() を使う
 *   ・isEmpty() は「null か、trim して空」
 * 現行と変えた所（docs/web予約/画面/No097-102_ログイン・パスワード.md に記録）：
 *   ・パスワードなどの比べ方。現行は PHP の != （ゆるい比較）で、どちらも数字だけの文字列だと数として比べていた
 *     （例：「0123」と「123」が同じになる）。Web版は文字列として完全一致で比べる
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード）」
 */
class KokyakuCheck
{
    /** @var array<string, mixed>|null 最後に読んだ利用者（現行の $datCheck->rows[DB_TBL_CLIENT][$uid]） */
    public ?array $row = null;

    public function __construct(
        private readonly KokyakuRepository $repo,
        private readonly Rj256Crypt $crypt,
    ) {
    }

    /**
     * 現行 AD0001_auth（ログイン。CP0001 のパスワード変更でも使う）
     *
     * @return string '' ＝OK、'1'＝パスワード未登録、'2'＝ID・パスワード違い
     */
    public function ad0001Auth(string $uid, string $password): string
    {
        $uid      = trim($uid);
        $password = trim(strtolower($password));

        $this->row = $uid === '' ? null : $this->repo->find($uid);
        if ($this->row === null) {
            return '2';
        }
        if (self::isEmpty($this->row['pass'] ?? null)) {
            return '1';
        }
        // 現行：strtolower(decryptRJ256(pass)) を tr() して比べる（大文字・小文字は区別しない）
        $dbpass = strtolower($this->crypt->decrypt((string) $this->row['pass']));
        if ($password !== trim($dbpass)) {
            return '2';
        }

        return '';
    }

    /**
     * 現行 CP0001/auth.php・CP0002/default.php の新しいパスワードのチェック
     *
     * @return string '' ＝OK、'3'＝英数字混在 6〜10 文字でない、'4'＝確認用と違う
     */
    public static function newPassword(string $new, string $check): string
    {
        // 現行の正規表現そのまま（数字と英字が両方あればよい。記号が入っていても通る）
        if (preg_match('/([0-9].*[a-zA-Z]|[a-zA-Z].*[0-9])/s', $new) !== 1) {
            return '3';
        }
        // 現行は strlen（バイト数）
        if (strlen($new) < 6 || strlen($new) > 10) {
            return '3';
        }
        if ($new !== $check) {
            return '4';
        }

        return '';
    }

    /**
     * 現行 RM0001_auth（パスワード再設定）
     *
     * @return string '' ＝OK、'1'＝パスワード未登録、'2'＝ID違い、'3'＝カナ・メールアドレス違い
     */
    public function rm0001Auth(string $uid, string $name, string $email): string
    {
        $uid = trim($uid);

        $this->row = $uid === '' ? null : $this->repo->find($uid);
        if ($this->row === null) {
            return '2';
        }
        if (self::isEmpty($this->row['pass'] ?? null)) {
            return '1';
        }
        // 現行：tr したメールアドレスと mail1_1、tr したカナと kokkn を比べる（DB の側は trim しない。NULL は空と同じ）
        if (trim($email) !== (string) ($this->row['mail1_1'] ?? '') || trim($name) !== (string) ($this->row['kokkn'] ?? '')) {
            return '3';
        }

        return '';
    }

    /** 現行 checkForms.php の isEmpty */
    public static function isEmpty(mixed $v): bool
    {
        return $v === null || trim((string) $v) === '';
    }

    /**
     * 現行 cmnFunc.php の getRandomString(8)：英小文字と数字から 7 文字、最後の 1 文字は数字
     * （現行は mt_rand。Web版は暗号用の乱数 random_int を使う）
     */
    public static function randomPassword(int $len = 8): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $nums  = '0123456789';
        $s     = '';
        for ($i = 0; $i < $len - 1; $i++) {
            $s .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $s . $nums[random_int(0, strlen($nums) - 1)];
    }
}
