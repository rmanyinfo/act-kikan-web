<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Repositories\Master\No095JyokyoSakuseiRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.95 予約状況作成処理（現行 基幹管理用プログラムソース/予約状況作成処理 の f_yoyakujyokyoTK・Form1）
 *
 *   POST /api/master/no095 {sta, end}（yyyy-mm-dd）
 *     期間の 1 日ごとに、決まった 154 の施設・部屋の予約状況（f_yoyakujyokyo）の空の行を足す（もうある行は足さない）。
 *     足す前と後の件数の差を「n件情報を追加しました」で返す（現行どおり。開始日が終了日より後なら 0 件）。
 *
 * 現行は 1 行ずつ足し、プログレスバーで進み具合を出していた。Web版は 1 本の SQL・1 つのトランザクションで足す（途中で止まっても半端に残らない）。
 * 2026-12-04 古屋さん依頼「取りこぼし一覧」
 */
class No095JyokyoSakuseiController extends Controller
{
    private const TITLE = '予約状況データ作成';

    public function __construct(private readonly No095JyokyoSakuseiRepository $repo)
    {
    }

    public function sakusei(Request $request): JsonResponse
    {
        $v = $request->validate([
            'sta' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d'],
        ]);
        set_time_limit(0);
        $n = $this->repo->tx(function () use ($v): int {
            $before = $this->repo->count();
            if ($v['sta'] <= $v['end']) {
                $this->repo->insert($v['sta'], $v['end']);
            }

            return $this->repo->count() - $before;
        });

        return response()->json(['added' => $n, 'messages' => [['title' => '', 'message' => "{$n}件情報を追加しました"]]]);
    }
}
