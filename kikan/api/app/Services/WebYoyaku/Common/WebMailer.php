<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Common;

use Illuminate\Support\Facades\Mail;

/**
 * Web予約のメール（現行 cmnFunc.php の Mail::factory("mail")->send と sendMailLog）
 *
 * 現行は送ったあと、必ず log/sendYYYYMMDD.log に「SUBJECT: TO: FROM: BODY:」を 1 行で書いていた。
 * Web版は、既定では送らずにログだけ書く（storage/logs/webyoyaku_mail-YYYYMMDD.log）。
 * 本当に送るのは .env の WEBYOYAKU_MAIL_SEND=true のときだけ（送り方は Laravel の MAIL_* の設定）。
 * 現行のマルチパート（テキストと HTML）・ISO-2022-JP-MS の符号化は、送るのを有効にするときに合わせる（いまはテキストだけ）。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」：メールは実際には送らない設定（ログ出力のみ）を既定に
 */
class WebMailer
{
    /** 現行の差出人の表示名 */
    private const FROM_NAME = 'アクトシティ';

    public function send(string $to, string $subject, string $body): void
    {
        $from = (string) config('webyoyaku.admin_email');

        if (config('webyoyaku.mail_send')) {
            Mail::raw($body, function ($m) use ($to, $subject, $from) {
                $m->to($to)->subject($subject);
                if ($from !== '') {
                    $m->from($from, self::FROM_NAME);
                }
            });
        }

        $this->log($to, $subject, self::FROM_NAME . '<' . $from . '>', $body, (bool) config('webyoyaku.mail_send'));
    }

    /**
     * HTML のメール（現行 RV0004 の、管理者のプリンターへ送る決裁欄つきの申込）
     * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
     */
    public function sendHtml(string $to, string $subject, string $html): void
    {
        $from = (string) config('webyoyaku.admin_email');

        if (config('webyoyaku.mail_send')) {
            Mail::html($html, function ($m) use ($to, $subject, $from) {
                $m->to($to)->subject($subject);
                if ($from !== '') {
                    $m->from($from, self::FROM_NAME);
                }
            });
        }

        $this->log($to, $subject, self::FROM_NAME . '<' . $from . '>', $html, (bool) config('webyoyaku.mail_send'));
    }

    private function log(string $to, string $subject, string $from, string $body, bool $sent): void
    {
        $line = sprintf(
            "%s SEND_MAIL [%s] SUBJECT:%s TO:%s FROM:%s BODY:%s\n",
            now()->format('Y/m/d H:i:s'),
            $sent ? '送信' : '送信せず（WEBYOYAKU_MAIL_SEND=false）',
            $subject,
            $to,
            $from,
            $body,
        );
        @file_put_contents(storage_path('logs/webyoyaku_mail-' . now()->format('Ymd') . '.log'), $line, FILE_APPEND | LOCK_EX);
    }
}
