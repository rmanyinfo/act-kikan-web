<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Http\Middleware\EnsureWebKanriLoggedIn;
use App\Services\WebYoyaku\Kanri\No021ChokuzenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.21 直前割引予約管理（職員用。現行は Windows の画面 actcity.exe）。画面は /manage/chokuzen/
 *   POST /no021/auth           ログイン（現行 LoginForm。tbl_manage。ログインは要らない）
 *   GET  /no021/akisuu         空室タブ（web_akisuu の 8 日分）
 *   POST /no021/akisuu         空室更新（全部消して入れ直す）
 *   POST /no021/genzai         現在数で更新（No.91 空き状況更新を動かす）
 *   POST /no021/kokyaku/search 顧客の検索
 *   POST /no021/kokyaku/update 顧客更新
 * ログインは Web管理（No.133 MN0001）と同じ tbl_manage・同じセッション（webyoyaku.MN）。ログイン以外は EnsureWebKanriLoggedIn を付ける。
 * 書き込みが止まっている（WEBYOYAKU_ALLOW_WRITE=false）ときは、共通の「書き込み停止中」（403）が返る。
 *
 * 2026-12-10 ふるやさん「そっちでできるものはやって」（No.21 を Web管理へ移す）
 */
class No021ChokuzenController extends WebYoyakuController
{
    public function __construct(private readonly No021ChokuzenService $service)
    {
    }

    /** ログイン（現行 LoginShori：前後の空白を除いて空なら止める。照合は入力のまま） */
    public function auth(Request $request): JsonResponse
    {
        $mid = $this->str($request, 'mid');
        $pass = $this->str($request, 'pass');
        if (trim($mid) === '') {
            return $this->alert('「オペレーターID」が入力されていません。', '');
        }
        if (trim($pass) === '') {
            return $this->alert('「パスワード」が入力されていません。', '');
        }
        if (! $this->service->login($mid, $pass)) {
            return $this->alert('「オペレーターID」、または「パスワード」を確認してください。', 'ログインできません');
        }
        $request->session()->regenerate();
        $request->session()->put(EnsureWebKanriLoggedIn::KEY, ['uid' => trim($mid), 'time' => time(), 'last' => time()]);

        return response()->json(['result' => 'ok']);
    }

    public function akisuu(): JsonResponse
    {
        return response()->json(['rows' => $this->service->akisuu()]);
    }

    public function akisuuUpdate(Request $request): JsonResponse
    {
        $rows = $request->input('rows');
        $err = $this->service->akisuuUpdate(is_array($rows) ? array_values(array_filter($rows, 'is_array')) : []);
        if ($err !== null) {
            return $this->alert($err, '空室入力エラー');
        }

        return response()->json(['result' => 'ok']);
    }

    /** 現在数で更新（現行は exe を起動して 10 秒待ち、何も出さずに読み直していた。Web版は動かなかったときだけ知らせる） */
    public function genzai(): JsonResponse
    {
        $r = $this->service->genzai();
        if ($r['status'] === 'locked') {
            return $this->alert('空き状況の更新が別に動いているため、今回は更新しませんでした。しばらくしてから、もう一度押してください。', '現在数で更新');
        }
        if ($r['status'] === 'error') {
            return $this->alert('空き状況の更新が途中で止まりました（storage/logs/webyoyaku_batch の日付のログを見てください）。', '例外エラー');
        }
        if ($r['dry']) {
            return response()->json(['messages' => [['title' => '書き込み停止中', 'message' => '書き込みが止まっているため、空き状況は更新していません（WEBYOYAKU_ALLOW_WRITE）。']], 'focus' => null], 403);
        }

        return response()->json(['result' => 'ok']);
    }

    public function search(Request $request): JsonResponse
    {
        return response()->json(['rows' => $this->service->search(
            $this->str($request, 'id'), $this->str($request, 'kana'), $this->str($request, 'mail'))]);
    }

    public function update(Request $request): JsonResponse
    {
        $rows = $request->input('rows');
        $err = $this->service->update(is_array($rows) ? array_values(array_filter($rows, 'is_array')) : []);
        if ($err !== null) {
            return $this->alert($err, '顧客入力エラー');
        }

        return response()->json(['result' => 'ok']);
    }
}
