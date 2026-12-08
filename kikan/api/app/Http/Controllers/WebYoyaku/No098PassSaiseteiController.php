<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\WebYoyaku\KokyakuRepository;
use App\Services\WebYoyaku\Common\KokyakuCheck;
use App\Services\WebYoyaku\Common\Rj256Crypt;
use App\Services\WebYoyaku\Common\WebMailer;
use App\Services\WebYoyaku\Common\WebMailText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.98 RM0001 パスワード再設定・No.99 RM0002 パスワード再設定完了
 *
 * 現行：shared/modules/actions/RM0001/auth.php、RM0002/default.php、reminder/js/reminder.js
 *   ・auth（RM0001）：ID・カナ・メールアドレスを照合（checkForms.php の RM0001_auth）。OK なら "4"
 *     "1"：パスワード未登録、"2"：ID違い、"3"：カナ・メールアドレス違い
 *   ・kanryo（RM0002）：もう一度照合し（違えばエラー画面「登録エラー」）、仮パスワード（英小文字・数字 8 文字）を作り、
 *     メールアドレス（mail1_1）があれば仮パスワードをメールで送り、web_kokyaku.pass を暗号化して書き換える
 *     （現行の順番：メール → DB。DB に失敗したらエラー画面「データベースの更新に失敗しました(001)」）
 * Web版で足した所：書き込みを止めている環境（WEBYOYAKU_ALLOW_WRITE=false）では、メールの前に止める
 *   （メールのログだけ残って、パスワードが変わらないのを防ぐ）。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
 */
class No098PassSaiseteiController extends WebYoyakuController
{
    /** 現行 reminder.js の jAlert の文言 */
    private const MSG = [
        '1' => '該当IDのパスワードはまだ登録されていません。',
        '2' => 'IDが未入力もしくは間違っているためパスワードの再設定できません。',
        '3' => 'カナ・メールアドレスが未入力もしくは間違っているためパスワードの再設定できません。',
    ];

    public function __construct(
        private readonly KokyakuCheck $check,
        private readonly KokyakuRepository $repo,
        private readonly Rj256Crypt $crypt,
        private readonly WebMailer $mailer,
    ) {
    }

    /** RM0001_auth */
    public function auth(Request $request): JsonResponse
    {
        $code = $this->check->rm0001Auth($this->str($request, 'uid'), $this->str($request, 'name'), $this->str($request, 'email'));
        if ($code !== '') {
            return $this->alert(self::MSG[$code]);
        }

        return response()->json(['result' => '4']);
    }

    /** RM0002（再設定の実行と完了画面） */
    public function kanryo(Request $request): JsonResponse
    {
        $uid  = $this->str($request, 'uid');
        $code = $this->check->rm0001Auth($uid, $this->str($request, 'name'), $this->str($request, 'email'));
        if ($code !== '') {
            return $this->errorPage('登録エラー');
        }
        if (! config('webyoyaku.allow_write')) {
            throw new WriteDisabledException();
        }
        $row      = $this->check->row;
        $password = KokyakuCheck::randomPassword();
        $encoded  = $this->crypt->encrypt($password);   // 鍵がなければここで止まる（メールの前）

        $to = (string) ($row['mail1_1'] ?? '');
        if ($to !== '' && $to !== '0') {   // 現行 if($toAddress)
            $this->mailer->send($to, WebMailText::REMINDER_MAIL_SUB, sprintf(WebMailText::REMINDER_MAIL_MSG, $password));
        }

        try {
            // 現行は $p->val['uid']（trim する前の値）で更新していた。照合は trim した値で通っているので、同じ利用者になる
            $this->repo->updatePass((string) $row['kokcd'], $encoded);
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)', 500);
        }

        return response()->json(['result' => 'ok']);
    }
}
