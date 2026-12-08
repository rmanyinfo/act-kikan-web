<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Common;

use App\Exceptions\KikanMessageException;
use phpseclib3\Crypt\Rijndael;

/**
 * パスワードの暗号化・復号（現行 cmnFunc.php の encryptRJ256／decryptRJ256 と同じ結果にする）
 *
 * 現行は mcrypt の MCRYPT_RIJNDAEL_256（ブロック長 256bit の Rijndael。AES ではない）・CBC で、
 * 足りない分は "\0" で埋め、base64 にして web_kokyaku.pass に入れていた。
 * PHP 8.4 対応版（修正版）は phpseclib/mcrypt_compat で同じことをしていたので、ここでは phpseclib3 の Rijndael を直接使う。
 *   ・暗号化：文字列を 32 バイトの倍数まで "\0" で埋める → Rijndael-256-CBC → base64
 *   ・復号　：base64 を戻す（32 バイトの倍数でなければ "\0" で埋める：mcrypt と同じ）→ 復号 → 末尾の "\4" だけ取る
 *     （末尾の "\0" は残る。現行は比べる前に trim() で取っていた。呼ぶ側で trim する）
 * 鍵・初期ベクトルは .env の WEBYOYAKU_CRYPT_KEY／WEBYOYAKU_CRYPT_IV（現行 Settings.php の CBF_KEY／CBF_IV と同じ値）。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」：現行 DB の値をそのまま扱えるよう互換にする
 */
class Rj256Crypt
{
    private const BLOCK = 32;

    public function encrypt(string $plain): string
    {
        if ($plain === '') {
            // mcrypt は空の文字列を暗号化すると空を返していた
            return base64_encode('');
        }

        return base64_encode($this->cipher()->encrypt($this->pad($plain)));
    }

    public function decrypt(string $encoded): string
    {
        $bin = base64_decode($encoded, false);
        if ($bin === false || $bin === '') {
            return '';
        }

        return rtrim($this->cipher()->decrypt($this->pad($bin)), "\4");
    }

    /** 鍵があるか（なければ、ログイン・パスワードの変更は動かさない） */
    public static function ready(): bool
    {
        return strlen((string) config('webyoyaku.crypt_key')) === self::BLOCK
            && strlen((string) config('webyoyaku.crypt_iv')) === self::BLOCK;
    }

    private function pad(string $s): string
    {
        $r = strlen($s) % self::BLOCK;

        return $r === 0 ? $s : $s . str_repeat("\0", self::BLOCK - $r);
    }

    private function cipher(): Rijndael
    {
        if (! self::ready()) {
            throw new KikanMessageException('エラー', '暗号の鍵がありません（api\.env の WEBYOYAKU_CRYPT_KEY・WEBYOYAKU_CRYPT_IV）。', 500);
        }
        $c = new Rijndael('cbc');
        $c->setBlockLength(self::BLOCK * 8);
        $c->setKeyLength(self::BLOCK * 8);
        $c->setKey((string) config('webyoyaku.crypt_key'));
        $c->setIV((string) config('webyoyaku.crypt_iv'));
        $c->disablePadding();

        return $c;
    }
}
