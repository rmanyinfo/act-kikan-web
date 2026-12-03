<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Http\Controllers\Controller;
use App\Services\Kingaku\No050ZandakaCheck;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.50 残高チェック表（現行 Act.Kakutei.ZandakaCheck の FormZandakaCheck）
 *
 *   POST /api/kingaku/no050/check   チェック表（btnChkOut1〜3_Click → PrintCheckReport）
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

    public function check(Request $request): Response
    {
        $v = $request->validate([
            'kind' => ['required', 'in:1,2,3'],
            'csv' => ['required', 'string'],
            'sta' => ['required', 'string', 'regex:#^\d{4}/\d{1,2}/\d{1,2}$#'],
            'format' => ['required', 'in:html,xlsx'],
        ]);
        // 現行も 1 日ずつ SQL を読むので時間がかかる（現行は進み具合の棒を出す）
        set_time_limit(0);
        $kind = (int) $v['kind'];
        $book = $this->svc->run($kind, $v['csv'], $v['sta'], (string) $request->session()->get('login_name', ''));
        if ($v['format'] === 'html') {
            return response()->stream(function () use ($book) {
                $w = new Html($book);
                $w->writeAllSheets();
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), No050ZandakaCheck::NAMES[$kind] . '残高チェック表.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
