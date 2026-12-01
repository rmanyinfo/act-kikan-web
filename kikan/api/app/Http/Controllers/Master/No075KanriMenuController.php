<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * No.75 システム管理メニュー（現行 マスターメンテナンス/ActKanriMenu の ActKanri）
 *
 *   GET /api/master/no075/conninfo   「対象DB：」に出す接続先のDB名
 *
 * 現行は DbConnection.xml を読んで、データベース名だけを lblConnInfo に出していた（connInfoRead）。
 * Web版は API の接続先（config/database.php）のDB名を返す。サーバー名・ユーザー・パスワードは返さない。
 * 2026-12-01 古屋さん決定「No.75 システム管理メニューを別画面（#/kanri）で作る」
 */
class No075KanriMenuController extends Controller
{
    public function conninfo(): JsonResponse
    {
        return response()->json(['database' => (string) config('database.connections.pgsql.database')]);
    }
}
