<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Http\Middleware\EnsureWebYoyakuLoggedIn;
use App\Repositories\WebYoyaku\KokyakuRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.97 LI0001 ログイン（画面の表示・ログアウト）
 *
 * 現行：shared/modules/actions/LI0001/default.php・logout.php、テンプレート LI0001.tpl
 *   ・tbl_manage に islocklogin = true の行があれば、ログインボタンの代わりに「受付を休止」の案内を出す
 *   ・休止の案内のリンク先は tbl_manage の 1 行目の guidelink
 *   ・ログアウトは $_SESSION['AD'] を消して、ログイン画面に「ログアウトしました。」を出す
 * ログインそのもの（ID・パスワードの照合）は現行どおり AD0001 の auth（No102MenuController）。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
 */
class No097LoginController extends WebYoyakuController
{
    public function __construct(private readonly KokyakuRepository $repo)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json([
            'islocklogin' => $this->repo->isLockLogin(),
            'guidelink'   => $this->repo->guideLink(),
        ]);
    }

    /** 現行 LI0001_logout：利用者のログインだけを消す（基幹の職員のログインは消さない） */
    public function logout(Request $request): JsonResponse
    {
        $request->session()->forget(EnsureWebYoyakuLoggedIn::KEY);

        return $this->init();
    }
}
