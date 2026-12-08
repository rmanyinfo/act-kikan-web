<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Services\Common\ReportService;
use App\Services\Common\Yoyaku\YoyakuPrint;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.11 予約詳細の帳票（区切り6a）
 *
 *   POST /api/yoyaku/no011/print/uchiawase {yoyano, eda, format: xlsx|html}   打合せ＝研修交流センター鍵使用書（現行 btnUchiawase → PrintUchiawase）
 *   POST /api/yoyaku/no011/print/bihin     {yoyano, eda, format: xlsx|html}   備品明細＝備品ご利用明細書（現行 btnBihinMeisai → PrintBihinMeisai）
 *
 * 印刷・PDF は html（ブラウザの印刷）、Excel は xlsx。どちらも読むだけ（DB に書かない）。
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
 */
class No011PrintController extends Controller
{
    public function __construct(
        private readonly YoyakuPrint $print,
        private readonly ReportService $report,
    ) {
    }

    public function uchiawase(Request $request): Response
    {
        [$yn, $yr, $ye, $html] = $this->args($request);

        return $this->out($this->print->uchiawase($yn, $yr, $ye), $html, '研修交流センター鍵使用書');
    }

    public function bihin(Request $request): Response
    {
        [$yn, $yr, $ye, $html] = $this->args($request);

        return $this->out($this->print->bihin($yn, $yr, $ye), $html, '備品ご利用明細書');
    }

    /** @return array{0:int,1:int,2:int,3:bool} */
    private function args(Request $request): array
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'], 'eda' => ['required', 'integer', 'min:0', 'max:999'],
            'format' => ['required', 'in:xlsx,html'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('予約詳細', '該当の予約番号は未登録です。', 404);
        }

        return [(int) substr($no, 0, 2), (int) substr($no, 2, 5), (int) $v['eda'], $v['format'] === 'html'];
    }

    private function out(\PhpOffice\PhpSpreadsheet\Spreadsheet $book, bool $html, string $name): Response
    {
        return $html ? $this->report->htmlResponse($book, true) : $this->report->xlsxResponse($book, $name);
    }
}
