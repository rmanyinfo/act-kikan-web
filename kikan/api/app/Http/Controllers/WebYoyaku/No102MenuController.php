<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Http\Middleware\EnsureWebYoyakuLoggedIn;
use App\Services\WebYoyaku\Common\KokyakuCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.102 AD0001 メニュー（ログイン後のメニュー）とログインの照合
 *
 * 現行：shared/modules/actions/AD0001/auth.php・default.php、webmaster/js/login.js
 *   ・auth：ID・パスワードを照合し（checkForms.php の AD0001_auth）、OK なら $_SESSION['AD'] に
 *     uid（kokcd）・name（kokkn）・namej（kokkj）・email（mail1_1）・tel（daitel）・time を入れて "3" を返す
 *     "2"：ID・パスワードが未入力もしくは間違っている、"1"：パスワードがまだ登録されていない
 *   ・default：ログインしていなければトップ（?from= があればログイン画面）へ戻す → 画面側で me を見て戻す
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
 */
class No102MenuController extends WebYoyakuController
{
    /** 現行 login.js の jAlert の文言 */
    private const MSG = [
        '2' => 'ID・パスワードが未入力もしくは間違っているためログインできません。',
        '1' => '該当IDのパスワードはまだ登録されていません。',
    ];

    public function __construct(private readonly KokyakuCheck $check)
    {
    }

    public function auth(Request $request): JsonResponse
    {
        $code = $this->check->ad0001Auth($this->str($request, 'uid'), $this->str($request, 'password'));
        if ($code !== '') {
            return $this->alert(self::MSG[$code]);
        }

        $row = $this->check->row;
        // セッションを作り直してから入れる（セッション固定攻撃の対策。現行は毎回 session_regenerate_id していた）
        $request->session()->regenerate();
        $request->session()->put(EnsureWebYoyakuLoggedIn::KEY, [
            'uid'   => (string) $row['kokcd'],
            'name'  => (string) ($row['kokkn'] ?? ''),
            'namej' => (string) ($row['kokkj'] ?? ''),
            'email' => (string) ($row['mail1_1'] ?? ''),
            'tel'   => (string) ($row['daitel'] ?? ''),
            'time'  => time(),
            'last'  => time(),
        ]);

        return response()->json(['result' => '3']);
    }

    /** ログイン中か（画面の表示のときに呼ぶ。CSRF 用の Cookie もここで配られる） */
    public function me(Request $request): JsonResponse
    {
        if (! EnsureWebYoyakuLoggedIn::check($request)) {
            return response()->json(['loggedIn' => false]);
        }
        $ad = (array) $request->session()->get(EnsureWebYoyakuLoggedIn::KEY);

        return response()->json(['loggedIn' => true, 'uid' => $ad['uid'] ?? '', 'namej' => $ad['namej'] ?? '']);
    }
}
