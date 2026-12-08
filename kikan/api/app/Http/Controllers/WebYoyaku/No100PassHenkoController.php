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
 * No.100 CP0001 パスワード変更・No.101 CP0002 パスワード変更完了
 *
 * 現行：shared/modules/actions/CP0001/auth.php、CP0002/default.php、change_password/js/change.js
 *   ・auth（CP0001）：ID・現在のパスワードを照合（AD0001_auth と同じ）→ 新しいパスワードのチェック。OK なら "5"
 *     "1"：パスワード未登録、"2"：ID・パスワード違い、"3"：英数字混在 6〜10 文字でない、"4"：確認用と違う
 *   ・kanryo（CP0002）：同じチェックをもう一度（違えばエラー画面「登録エラー」）、メールアドレス（mail1_1）があれば
 *     「パスワード変更のお知らせ」（kokkj の名前入り）を送り、web_kokyaku.pass を新しいパスワードの暗号にする
 *     新しいパスワードは trim も小文字化もせずに暗号化する（現行どおり。照合のときは小文字にして比べる）
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
 */
class No100PassHenkoController extends WebYoyakuController
{
    /** 現行 change.js の jAlert の文言 */
    private const MSG = [
        '4' => '新しいパスワードと確認用のパスワードが一致していません。',
        '3' => '新しいパスワードはすべて半角英数字混在で6から10文字で入力してください。',
        '2' => 'ID・パスワードが未入力もしくは間違っているためログインできません。',
        '1' => '該当IDのパスワードはまだ登録されていません。',
    ];

    public function __construct(
        private readonly KokyakuCheck $check,
        private readonly KokyakuRepository $repo,
        private readonly Rj256Crypt $crypt,
        private readonly WebMailer $mailer,
    ) {
    }

    private function checkAll(Request $request): string
    {
        $code = $this->check->ad0001Auth($this->str($request, 'uid'), $this->str($request, 'password'));
        if ($code !== '') {
            return $code;
        }

        return KokyakuCheck::newPassword($this->str($request, 'passwordnew'), $this->str($request, 'passwordnewcheck'));
    }

    /** CP0001_auth */
    public function auth(Request $request): JsonResponse
    {
        $code = $this->checkAll($request);
        if ($code !== '') {
            return $this->alert(self::MSG[$code]);
        }

        return response()->json(['result' => '5']);
    }

    /** CP0002（変更の実行と完了画面） */
    public function kanryo(Request $request): JsonResponse
    {
        if ($this->checkAll($request) !== '') {
            return $this->errorPage('登録エラー');
        }
        if (! config('webyoyaku.allow_write')) {
            throw new WriteDisabledException();
        }
        $row     = $this->check->row;
        $encoded = $this->crypt->encrypt($this->str($request, 'passwordnew'));

        $to = (string) ($row['mail1_1'] ?? '');
        if ($to !== '' && $to !== '0') {   // 現行 if($toAddress)
            $this->mailer->send($to, WebMailText::PASSWORD_MAIL_SUB, sprintf(WebMailText::PASSWORD_MAIL_MSG, (string) ($row['kokkj'] ?? '')));
        }

        try {
            $this->repo->updatePass((string) $row['kokcd'], $encoded);
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)', 500);
        }

        return response()->json(['result' => 'ok']);
    }
}
