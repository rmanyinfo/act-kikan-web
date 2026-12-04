<?php

namespace App\Services\Common;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;

/**
 * 印刷用の HTML（ブラウザの印刷・PDF）を作る Writer。
 * 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：Excel の日本語の日付の書式（曜日・元号・和暦の年）を見えるとおりの文字にしてから書く（JpDateFormat）。
 */
class JpHtml extends Html
{
    /** $only：そのシートだけ（CellReport の streamHtml。見本のシートの式を文字にしないため） */
    public function __construct(Spreadsheet $spreadsheet, ?Worksheet $only = null)
    {
        JpDateFormat::apply($spreadsheet, $only);
        parent::__construct($spreadsheet);
    }
}
