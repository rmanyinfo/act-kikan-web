<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Http\Controllers\Controller;
use App\Services\Kingaku\No050ZandakaCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.50 残高チェック表（現行 Act.Kakutei.ZandakaCheck の FormZandakaCheck）
 *
 *   POST /api/kingaku/no050/prefetch 1 か月ぶんの SQL を読む（1 年分を分けて読む。2026-12-08）
 *   POST /api/kingaku/no050/check   チェック表（btnChkOut1〜3_Click → PrintCheckReport）。prefetch の結果（results）があれば DB を読まずに作る
 *
 * 会計の総勘定元帳の CSV は、現行はパソコンのファイルを読む。Web版は画面で選んだ CSV の中身を送ってもらい、
 * ここで読んでチェック表にする（サーバーには置かない。確認事項 67）。
 *
 * 2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
 */
class No050ZandakaCheckController extends Controller
{
    public function __construct(private readonly No050ZandakaCheck $svc)
    {
    }

    /**
     * 1 か月ぶんの SQL を読んで返す（画面が月ごとに呼び、最後に check へまとめて渡す）。
     * 2026-12-08 太田さんの社内サーバーでの動作検証「1 年分は数分かかる」：1 回で 1 年分を読むとサーバーの待ち時間（120 秒）を超えるため。
     * 待ち時間・メモリの上限は延ばさない（確認事項 103・99）
     */
    public function prefetch(Request $request): JsonResponse
    {
        $v = $request->validate([
            'kind' => ['required', 'in:1,2,3'],
            'csv' => ['required', 'string'],
            'sta' => ['required', 'string', 'regex:#^\d{4}/\d{1,2}/\d{1,2}$#'],
            'from' => ['nullable', 'regex:/^\d{8}$/'],
            'to' => ['nullable', 'regex:/^\d{8}$/'],
        ]);
        $r = $this->svc->prefetch((int) $v['kind'], $v['csv'], $v['sta'], $v['from'] ?? null, $v['to'] ?? null);

        return response()->json(['results' => (object) $r]);
    }

    public function check(Request $request): Response
    {
        $v = $request->validate([
            'kind' => ['required', 'in:1,2,3'],
            'csv' => ['required', 'string'],
            'sta' => ['required', 'string', 'regex:#^\d{4}/\d{1,2}/\d{1,2}$#'],
            'format' => ['required', 'in:html,xlsx'],
            'results' => ['sometimes', 'string'],
        ]);
        // prefetch の結果は JSON の文字列で受けとる（配列で受けると、Laravel の空白取り・空文字→null が中の値を変えてしまうため）
        $results = null;
        if (isset($v['results'])) {
            $results = json_decode($v['results'], true);
            if (!is_array($results)) {
                abort(422, 'results が読めません');
            }
        }
        // 現行も 1 日ずつ SQL を読むので時間がかかる（現行は進み具合の棒を出す）
        set_time_limit(0);
        $kind = (int) $v['kind'];
        $book = $this->svc->run($kind, $v['csv'], $v['sta'], (string) $request->session()->get('login_name', ''), $results);
        if ($v['format'] === 'html') {
            return response()->stream(function () use ($book) {
                $w = new \App\Services\Common\JpHtml($book);
                $w->writeAllSheets();
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), No050ZandakaCheck::NAMES[$kind] . '残高チェック表.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
