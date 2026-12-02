<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No086DispchkRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.86 編集中メンテナンス（現行 マスターメンテナンス/dispchk の dispchfrm）
 *
 *   GET    /api/master/no086/list      編集中データ（f_dispchk）の一覧（予約番号順）
 *   DELETE /api/master/no086/list      選んだ予約番号の編集中を解除（1件ずつ消す）
 *
 * 現行：1件ずつ消し、1件でも消えなかったら「削除できないデータがありました」、全部消えたら「削除が完了しました」。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No086DispchkController extends Controller
{
    public function __construct(private readonly No086DispchkRepository $repo)
    {
    }

    public function list(): JsonResponse
    {
        return response()->json(['rows' => $this->repo->list()]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoybns'   => ['required', 'array', 'min:1'],
            'yoybns.*' => ['required', 'integer'],
        ]);
        $ng = false;
        foreach ($v['yoybns'] as $yoybn) {
            try {
                // 現行 clsDbs.deleteData：消えた件数が 0 のときも失敗にする
                if ($this->repo->delete((int) $yoybn) === 0) {
                    $ng = true;
                }
            } catch (WriteDisabledException $e) {
                throw $e;
            } catch (DbException) {
                $ng = true;
            }
        }

        return response()->json(['messages' => [[
            'title'   => '削除',
            'message' => $ng ? '削除できないデータがありました' : '削除が完了しました',
        ]]]);
    }
}