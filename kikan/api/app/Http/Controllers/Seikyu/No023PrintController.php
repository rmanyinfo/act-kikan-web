<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seikyu;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Seikyu\No023SeikyuJohoRepository;
use App\Services\Seikyu\No023SeikyuPrint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.23 請求情報の請求書発行（現行 FormSeikyuSyuturyoku）
 *
 *   GET  /api/seikyu/no023/print-info?seino=1234567-01   請求書発行の画面（FuncSeikyuInfoDisp・FuncSeikyuMeisaiDisp）
 *   PUT  /api/seikyu/no023/print-biko {seino, rows:[{recno, biko}]}   備考更新（btnBikoUpdate_Click）
 *   POST /api/seikyu/no023/print {seino, format: xlsx|html, meisai, mikanpu}   出力（btnOutput_Click）
 *        印刷（html）は2部（控え付き）、Excel（xlsx）は1部。出す前に請求の発行回数を1つ増やす（UpdateHakosu）
 *   POST /api/seikyu/no023/ryosyu {nno: 26-001234, noDate}   領収書の印刷（現行 btnNryohak_Click → FuncPrintRyosyu。印刷だけ）
 *
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
 */
class No023PrintController extends Controller
{
    public function __construct(
        private readonly No023SeikyuJohoRepository $repo,
        private readonly No023SeikyuPrint $print,
        private readonly \App\Services\Seikyu\No023RyosyuPrint $ryosyu,
    ) {
    }

    public function info(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:20']]);
        $info = $this->print->info($v['seino']);
        if ($info === null) {
            return response()->json(['messages' => [['title' => '請求入力', 'message' => '請求データがありません']]], 404);
        }

        return response()->json($info);
    }

    /** 備考更新（変わった行だけ。現行：一部失敗なら「一部の備考更新が失敗しました。」） */
    public function biko(Request $request): JsonResponse
    {
        $v = $request->validate([
            'seino' => ['required', 'string', 'max:20'], 'rows' => ['present', 'array'],
            'rows.*.recno' => ['required', 'integer'], 'rows.*.biko' => ['nullable', 'string', 'max:200'],
        ]);
        if ($v['rows'] === []) {
            return response()->json(['messages' => [['title' => '備考更新', 'message' => '更新する備考はありません。']]]);
        }
        [$no, $eda] = array_pad(explode('-', $v['seino']), 2, '0');
        $snendo = No023SeikyuJohoController::valInt(substr($no, 0, 2));
        $srenbn = No023SeikyuJohoController::valInt(substr($no, 2));
        $seieda = No023SeikyuJohoController::valInt($eda);
        $miss = 0;
        $this->repo->tx(DbException::UPDATE, function () use ($v, $snendo, $srenbn, $seieda, &$miss) {
            foreach ($v['rows'] as $r) {
                if ($this->repo->meisaiUpdateBiko($snendo, $srenbn, $seieda, (int) $r['recno'], (string) ($r['biko'] ?? '')) !== 1) {
                    $miss++;
                }
            }
        });

        return response()->json(['messages' => [['title' => '備考更新', 'message' => $miss === 0 ? '更新を行いました。' : '一部の備考更新が失敗しました。']]]);
    }

    public function output(Request $request): Response
    {
        $v = $request->validate([
            'seino' => ['required', 'string', 'max:20'], 'format' => ['required', 'in:xlsx,html'],
            'meisai' => ['boolean'], 'mikanpu' => ['nullable', 'integer'],
        ]);
        [$no, $eda] = array_pad(explode('-', $v['seino']), 2, '0');
        // 発行回数を増やす（現行：出力の前に UpdateHakosu）。書き込みできない環境（閲覧用のサーバー）では増やさずに出す
        try {
            $this->repo->tx(DbException::UPDATE, fn () => $this->repo->printUpdateHakosu(
                No023SeikyuJohoController::valInt(substr($no, 0, 2)), No023SeikyuJohoController::valInt(substr($no, 2)), No023SeikyuJohoController::valInt($eda)
            ));
        } catch (WriteDisabledException) {
            // 閲覧用：発行回数は変えない
        }
        $tmp = storage_path('app/tmp');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $html = $v['format'] === 'html';
        $book = $this->print->build($v['seino'], (bool) ($v['meisai'] ?? true), $html, (int) ($v['mikanpu'] ?? 0), $tmp);
        if ($html) {
            return response()->stream(function () use ($book) {
                $w = new \App\Services\Common\JpHtml($book);
                $w->writeAllSheets();
                $w->setEmbedImages(true); // バーコードの画像を HTML に入れる
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), '請求書.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** 領収書（現行 FuncPrintRyosyu）。印刷用の HTML を返す */
    public function ryosyu(Request $request): Response
    {
        $v = $request->validate(['nno' => ['required', 'string', 'max:20'], 'noDate' => ['boolean']]);
        $sp = explode('-', $v['nno']);
        $book = $this->ryosyu->build(
            No023SeikyuJohoController::valInt($sp[0]), No023SeikyuJohoController::valInt($sp[1] ?? '0'), (bool) ($v['noDate'] ?? false),
            (string) $request->session()->get('login_id', ''), (string) $request->session()->get('login_name', '')
        );

        return response()->stream(function () use ($book) {
            $w = new \App\Services\Common\JpHtml($book);
            $w->writeAllSheets();
            $w->setEmbedImages(true);
            $w->save('php://output');
        }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}