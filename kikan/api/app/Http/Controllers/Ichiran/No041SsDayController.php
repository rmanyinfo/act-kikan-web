<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No041SsDayRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.41 日別サービス提供一覧（現行 基幹システム/Act.SS.Day の FormStart「日別サービス提供一覧」）
 *
 *   GET  /api/ichiran/no041/init    提供施設のコンボ（cmbInit）
 *   GET  /api/ichiran/no041/read    表示（read_supports）
 *   POST /api/ichiran/no041/output  印刷・Excel・PDF（警備用：OutputKeibi2、財団用：output_Zaidan_Report）
 *   POST /api/ichiran/no041/csv     CSV（警備用：create_CSVkeibi、財団用：create_CSVzaidan）
 *
 * 帳票・CSV は現行と同じく、画面の一覧（datResult）から作る。
 * 2026-12-04 古屋さん依頼「サポート：No.41 日別サービス提供一覧」
 */
class No041SsDayController extends Controller
{
    private const TPL_KEIBI = 'SS日別警備用';

    /** 現行 datInit の列（提供日・回収日・回収時刻・種類・提供施設は一覧では隠す） */
    public const COLS = ['提供日', '時刻', '回収日', '回収時刻', '催事', '申込団体名', '担当者名', '種類', '提携企業名', 'サービス名', '種別', '単価', '数量', '提供施設', '提供場所', '発注No', '発注日', '備考', '財団担当者名'];

    public function __construct(
        private readonly No041SsDayRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    /** 現行 cmbInit：「すべて」と「施設コード : 施設名」 */
    public function init(): JsonResponse
    {
        $items = ['すべて'];
        foreach ($this->repo->shisetuCombo() as $r) {
            $items[] = $r['施設コード'] . ' : ' . $r['施設名'];
        }

        return response()->json(['shisetu' => $items]);
    }

    /**
     * 現行 read_supports
     *   ・提供日か回収日がその日のサポート（段階 M を除く）。提供施設を選んでいればその施設だけ
     *   ・取消・発注日が 0・発注番号が 0 のものは出さない
     *   ・名前（担当者・場所・サービス・種別・施設・提携企業）は、見つからないときは前の行の名前のまま（現行どおり）
     *   ・サービス名・種別は、備品種別（BIHSYB）のあとに大中分類（DAICHU）を足した一覧で最初に見つかった名前
     *   ・帳票の「施設」は、コンボの文字の 5 文字目から（「01 : 大ホール」なら「 大ホール」。頭に空白が付く。現行どおり）
     */
    public function read(Request $request): JsonResponse
    {
        $v = $request->validate(['ymd' => ['required', 'date_format:Y-m-d'], 'shisetu' => ['present', 'nullable', 'string', 'max:100']]);
        $ymd = (int) str_replace('-', '', $v['ymd']);
        $text = (string) ($v['shisetu'] ?? '');
        $len = mb_strlen($text);
        if ($text !== 'すべて' && $len > 4) {
            $sisecd = mb_substr($text, 0, 2);
            $shisenm = mb_substr($text, 4, $len - 4);
        } else {
            $sisecd = null;
            $shisenm = 'すべて';
        }
        $src = $this->repo->supports($ymd, $sisecd);

        $tant = $this->codeMap(['OPECD']);
        $serv = $this->codeMap(['BIHSYB', 'DAICHU']);
        $tki = $this->codeMap(['TKIGYO']);
        $heya = [];
        foreach ($this->repo->heya() as $r) {
            $heya[$r['sisecd'] . "\t" . $r['heyacd']] ??= (string) $r['heyanm'];
        }
        $sise = [];
        foreach ($this->repo->shisetu() as $r) {
            $sise[(string) $r['sisecd']] ??= (string) $r['sisenm'];
        }

        // 現行 stcFsupports（ループの外で 1 つ。見つからない名前は前の行のまま）
        $st = ['saijinm' => '', 'kokkj' => '', 'tantocd' => 0, 'tantonm' => '', 'heynm' => '', 'svnm' => '', 'sbtnm' => '', 'hsisnm' => '', 'tkigyo' => ''];
        $rows = [];
        foreach ($src as $r) {
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            $hacyno = (int) $s('hacyuno');
            $hacymd = (int) $s('hacymd');
            if ((int) $s('torflg') !== 0 || $hacymd === 0 || $hacyno === 0) {
                continue;
            }
            $st['saijinm'] = $s('y_moyonm');
            $st['kokkj'] = $s('y_kokkj');
            $st['tantocd'] = (int) self::val($s('y_tantcd1'));
            $key = sprintf('%05d', $st['tantocd']);
            if (array_key_exists($key, $tant)) {
                $st['tantonm'] = $tant[$key];
            }
            $hk = $s('hsiscd') . "\t" . $s('hheycd');
            if (array_key_exists($hk, $heya)) {
                $st['heynm'] = $heya[$hk];
            }
            if (array_key_exists($s('cdsvn'), $serv)) {
                $st['svnm'] = $serv[$s('cdsvn')];
            }
            if (array_key_exists($s('cdsbt'), $serv)) {
                $st['sbtnm'] = $serv[$s('cdsbt')];
            }
            if (array_key_exists($s('hsiscd'), $sise)) {
                $st['hsisnm'] = $sise[$s('hsiscd')];
            }
            if (array_key_exists($s('tkigyo'), $tki)) {
                $st['tkigyo'] = $tki[$s('tkigyo')];
            }
            $len = strlen((string) (int) $s('ynendo')) + 5;
            $h = (string) $hacyno;
            $rows[] = [
                '提供日' => (string) (int) $s('tsymd'), '時刻' => (string) (int) $s('tstime'), '回収日' => (string) (int) $s('kstime'), '回収時刻' => (string) (int) $s('ketime'),
                '催事' => $st['saijinm'], '申込団体名' => $st['kokkj'], '担当者名' => $s('renkj'), '種類' => $st['sbtnm'], '提携企業名' => $st['tkigyo'],
                'サービス名' => $st['svnm'], '種別' => $st['sbtnm'], '単価' => number_format((int) $s('tanka')), '数量' => number_format((int) $s('suryo')),
                '提供施設' => $st['hsisnm'], '提供場所' => $st['heynm'],
                '発注No' => substr($h, 0, $len) . '-' . sprintf('%03d', (int) substr($h, $len)),
                '発注日' => (string) $hacymd, '備考' => $s('biko'), '財団担当者名' => $st['tantonm'],
            ];
        }

        return response()->json(['rows' => $rows, 'none' => count($src) === 0, 'shisenm' => $shisenm]);
    }

    /** 現行 outpt_Print（警備用・財団用。印刷・Excel・PDF） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'kind' => ['required', 'in:keibi,zaidan'], 'format' => ['required', 'in:html,xlsx'], 'print' => ['required', 'boolean'],
            'rows' => ['present', 'array'], 'ymd' => ['required', 'integer', 'between:10101,99991231'], 'shisenm' => ['present', 'nullable', 'string', 'max:100'],
        ]);
        $rows = KanriService::rows($v['rows']);
        $ymd = (int) $v['ymd'];
        $shisenm = (string) ($v['shisenm'] ?? '');
        try {
            if ($v['kind'] === 'keibi') {
                return $this->kanri->output($this->keibi($rows, $ymd, $shisenm), $v['format'], self::TPL_KEIBI . '.xlsx');
            }

            return $this->kanri->output($this->zaidan($rows, $ymd, $shisenm, (bool) $v['print']), $v['format'], 'サポートサービス提供一覧' . $ymd . '.xlsx');
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }
    }

    /**
     * 現行 create_CSVkeibi・create_CSVzaidan（Shift_JIS。値は "" で囲まない）
     *   ・財団用は見出しが 15 列、行は 14 列（「財団担当者」の列が無く、後ろの列が 1 つずつずれる）。最後が空の行は 13 列（現行どおり。確認事項 80）
     *   ・現行はデスクトップに「CsvKeibi／CsvZaidan＋日時.csv」で保存。Web版はその名前でダウンロード
     */
    public function csv(Request $request): Response
    {
        $v = $request->validate([
            'kind' => ['required', 'in:keibi,zaidan'], 'rows' => ['present', 'array'], 'ymd' => ['required', 'integer', 'between:10101,99991231'],
        ]);
        $rows = KanriService::rows($v['rows']);
        $ymd = (int) $v['ymd'];
        $chop = fn (string $s) => str_ends_with($s, ',') ? substr($s, 0, -1) : $s;
        try {
            if ($v['kind'] === 'keibi') {
                $lines = [$chop('提供・納品時刻,撤去・回収時刻,提携企業名,サービス内容,提供（納品）場所,催事名,申込団体名,財団担当者,')];
                foreach ($rows as $r) {
                    $g = fn (string $k) => (string) ($r[$k] ?? '');
                    [$ts, $ks] = self::times($r, $ymd);
                    $lines[] = $chop($ts . ',' . $ks . ',' . $g('提携企業名') . ',' . $g('種別') . ',' . $g('提供施設') . '　' . $g('提供場所') . ','
                        . $g('催事') . ',' . $g('申込団体名') . ',' . $g('財団担当者名') . ',');
                }
                $name = 'CsvKeibi';
            } else {
                $lines = [$chop('提供・納品時刻,撤去・回収時刻,提携企業名,サービス内容,提供（納品）場所,催事名,申込団体名,財団担当者,発注No,申込者名,サービス名,数量,レ,備考,担当者,')];
                foreach ($rows as $r) {
                    $g = fn (string $k) => (string) ($r[$k] ?? '');
                    [$ts, $ks] = self::times($r, $ymd);
                    $lines[] = $chop($ts . ',' . $ks . ',' . $g('提携企業名') . ',' . $g('種別') . ',' . $g('提供施設') . '　' . $g('提供場所') . ','
                        . $g('催事') . ',' . $g('申込団体名') . ',' . $g('発注No') . ',' . $g('担当者名') . ',' . $g('サービス名') . ',' . $g('数量') . ',,'
                        . $g('備考') . ',' . $g('財団担当者名'));
                }
                $name = 'CsvZaidan';
            }
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }
        $text = mb_convert_encoding(implode("\r\n", $lines) . "\r\n", 'SJIS-win', 'UTF-8');

        return response()->streamDownload(function () use ($text) {
            echo $text;
        }, $name . date('YmdHis') . '.csv', ['Content-Type' => 'text/csv; charset=Shift_JIS']);
    }

    /**
     * 現行 OutputKeibi2（テンプレート SS日別警備用.xlsx）
     *   ・一覧の行のうち、前に書いた行と時刻・提携企業・種別・場所・催事・団体・担当者が同じものは 1 行にまとめる（filter_PrintTkigyo）
     *   ・1 ページ 12 行（1 行が 2 段）。ページ数は 行数 ÷ 12 ＋ 1（12 の倍数のときは最後のページが空。現行どおり）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function keibi(array $rows, int $ymd, string $shisenm): Spreadsheet
    {
        $list = self::filterPrintTkigyo($rows);
        $count = count($list);
        $def = 12;
        $pages = intdiv($count, $def) + 1;
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_KEIBI . '.xlsx'));
        $x->pageStart(self::TPL_KEIBI);
        for ($i = 0; $i < $pages; $i++) {
            if ($i >= 1) {
                $x->pageEnd();
                $x->pageStart(self::TPL_KEIBI);
            }
            $x->text('**指定年月日', self::ymdText($ymd, 'Y年m月d日'));
            $x->text('**総頁数', ($i + 1) . '/' . $pages);
            $x->text('**施設', $shisenm);
            $start = $i * $def;
            $end = $i === $pages - 1 ? $start + $count % $def : $start + $def;
            for ($j = $start, $y = 0; $j < $end; $j++, $y += 2) {
                $r = $list[$j];
                [$ts, $ks] = self::times($r, $ymd);
                $x->text('**提供時刻', $ts, 0, $y);
                $x->text('**回収時刻', $ks, 0, $y);
                $x->text('**提携企業名', (string) $r['提携企業名'], 0, $y);
                $x->text('**種別', (string) $r['種別'], 0, $y);
                $x->text('**提供施設', (string) $r['提供施設'], 0, $y);
                $x->text('**提供場所', (string) $r['提供場所'], 0, $y);
                $x->text('**催事名', (string) $r['催事'], 0, $y);
                $x->text('**団体名', (string) $r['申込団体名'], 0, $y);
                $x->text('**第一担当者', (string) $r['財団担当者名'], 0, $y);
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 filter_PrintTkigyo
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function filterPrintTkigyo(array $rows): array
    {
        $keys = ['提供日', '時刻', '回収日', '回収時刻', '提携企業名', '種別', '提供施設', '提供場所', '催事', '申込団体名', '財団担当者名'];
        $num = ['提供日' => true, '時刻' => true, '回収日' => true, '回収時刻' => true];
        $out = [];
        $prev = null;
        foreach ($rows as $ri => $r) {
            $cur = [];
            foreach ($keys as $k) {
                $cur[$k] = isset($num[$k]) ? (string) (int) self::val((string) ($r[$k] ?? '')) : (string) ($r[$k] ?? '');
            }
            if ($ri === 0 || $cur !== $prev) {
                $out[] = $cur;
                $prev = $cur;
            }
        }

        return $out;
    }

    /**
     * 現行 output_Zaidan_Report（テンプレートを使わずに作る。A3 横）
     *   ・見出し：提供施設（1 枚目だけ）・検索した日・ページ／総ページ・「サポートサービス提供一覧」・項目 2 段
     *   ・行：提供時刻・回収時刻・提携企業名＋種別・施設＋場所・催事名＋団体名・発注No＋申込者名・サービス名・数量・✔・備考・担当者
     *   ・数量は「1,234」の頭の数だけ（現行 Val。1,000 以上は 1 になる。現行どおり）
     *   ・印刷のときだけ催事名を 34 バイトで切る
     *   ・改ページ：発注No・申込者名が前の行と違う行は 2 行分と数えて、56 を超えたら次のページ（2 枚目からは右上が「財団・チェック用」）
     *   ・ページの中で、上の行と同じ値の提供時刻・回収時刻・提携企業名・場所・催事名・発注No・担当者はセルをつなぐ
     *
     * @param list<array<string, mixed>> $rows
     */
    private function zaidan(array $rows, int $ymd, string $shisenm, bool $print): Spreadsheet
    {
        $book = new Spreadsheet();
        $ws = $book->getActiveSheet();
        $ws->setTitle('Sheet1');
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A3);
        $ws->getPageMargins()->setLeft(0.39)->setRight(0.39)->setTop(0.39)->setBottom(0.39)->setHeader(0.39)->setFooter(0.39);
        foreach ([10, 10, 27, 22, 34, 20, 28, 5, 3, 20, 18] as $col => $w) {
            $ws->getColumnDimensionByColumn($col + 1)->setWidth($w);
        }
        $koumoku = ["提供・納品\n時刻", "撤去・回収\n時刻", "提携企業名\nサービス内容", '提供（納品）場所', "催事名\n申込団体名", "発注No\n申込者名", 'サービス名', '数量', '✔', '備考', '担当者'];
        $values = [];
        $line = function (int $x, int $y, string $v, bool $uline, bool $bold, float $size, string $align) use ($ws) {
            $c = $ws->getCell([$x + 1, $y + 1]);
            $c->setValueExplicit($v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $st = $c->getStyle();
            $st->getAlignment()->setHorizontal($align)->setVertical(Alignment::VERTICAL_CENTER)->setShrinkToFit(true);
            $st->getFont()->setSize($size)->setBold($bold)->setUnderline($uline ? Font::UNDERLINE_SINGLE : Font::UNDERLINE_NONE);
        };
        $box = function (int $x, int $y, string $v) use ($ws, &$values) {
            $c = $ws->getCell([$x + 1, $y + 1]);
            $c->setValueExplicit($v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $st = $c->getStyle();
            $st->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $st->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            if (str_contains($v, "\n")) {
                $st->getAlignment()->setWrapText(true);
            } else {
                $st->getAlignment()->setShrinkToFit(true);
            }
            $values[$x][$y] = $v;
        };
        $merge = function (int $x1, int $y1, int $x2, int $y2) use ($ws) {
            $ws->mergeCells(Coordinate::stringFromColumnIndex(min($x1, $x2) + 1) . (min($y1, $y2) + 1) . ':' . Coordinate::stringFromColumnIndex(max($x1, $x2) + 1) . (max($y1, $y2) + 1));
        };
        // 現行 cellMerge（その列の sRow〜eRow で、上と同じ値が続くところをつなぐ）
        $cellMerge = function (int $col, int $sRow, int $eRow) use (&$values, $merge) {
            $x = $col - 1;
            $y1 = $sRow;
            $work = null;
            for ($row = $sRow; $row <= $eRow + 1; $row++) {
                $v = $row <= $eRow ? ($values[$x][$row] ?? '') : null;
                if ($row === $sRow) {
                    $work = $v;
                    continue;
                }
                if ($v !== $work || $row > $eRow) {
                    if ($row - 1 > $y1) {
                        $merge($x, $y1, $x, $row - 1);
                    }
                    $y1 = $row;
                    $work = $v;
                }
            }
        };

        // 現行 marge_Rowcount
        $dataCount = [];
        $total = 0;
        $p1 = null;
        foreach ($rows as $ri => $r) {
            $p2 = [(string) ($r['発注No'] ?? ''), (string) ($r['担当者名'] ?? '')];
            if ($ri === 0) {
                $p1 = $p2;
            }
            $dataCount[$ri] = $p1 === $p2 ? 1 : 2;
            $total += $dataCount[$ri];
            $p1 = $p2;
        }
        $def = 56;
        $pages = intdiv($total, $def) + 1;
        $pageCount = 1;
        $searchYmd = self::ymdText($ymd, 'Y年m月d日');
        $indent = 6;
        $margStart = 6;
        $L = Alignment::HORIZONTAL_CENTER;
        $line(10, 0, '提供施設：' . $shisenm, true, false, 11, Alignment::HORIZONTAL_RIGHT);
        $line(9, 0, '提供施設：' . $shisenm, true, false, 11, Alignment::HORIZONTAL_RIGHT);
        $line(0, 2, $searchYmd, true, true, 11, $L);
        $line(10, 3, $pageCount . '/' . $pages, false, false, 11, $L);
        $line(4, 2, 'サポートサービス提供一覧', false, true, 18, $L);
        $merge(4, 2, 5, 3);
        // 現行は Pos(0, 2, 1, 1)（A2:B3）で、日付を書いた A3 が左上にならない。2 ページ目からと同じ A3:B3 にした（確認事項 80）
        $merge(0, 2, 1, 2);
        $merge(9, 0, 10, 0);
        foreach ($koumoku as $cx => $k) {
            $box($cx, 4, $k);
            $box($cx, 5, $k);
            $merge($cx, 4, $cx, 5);
        }
        $count = count($rows);
        $chk = $dataCount[0] ?? 0;
        $cy = 0;
        foreach ($rows as $row => $r) {
            $g = fn (string $k) => (string) ($r[$k] ?? '');
            [$ts, $ks] = self::times($r, $ymd);
            $saiji = $g('催事');
            if ($print) {
                $saiji = self::fStrCut($saiji, 34);
            }
            $cy = $row + $indent;
            $box(0, $cy, $ts);
            $box(1, $cy, $ks);
            $box(2, $cy, $g('提携企業名') . "\n" . $g('種別'));
            $box(3, $cy, $g('提供施設') . "\n" . $g('提供場所'));
            $box(4, $cy, $saiji . "\n" . $g('申込団体名'));
            $box(5, $cy, $g('発注No') . "\n" . $g('担当者名'));
            $box(6, $cy, $g('サービス名'));
            $box(7, $cy, (string) (int) self::val($g('数量')));
            $box(8, $cy, '');
            $box(9, $cy, $g('備考'));
            $box(10, $cy, $g('財団担当者名'));
            if ($row !== $count - 1) {
                $chk += $dataCount[$row + 1];
            }
            if ($chk > $def) {
                $chk = 0;
                $ws->setBreak('A' . ($cy + 1), Worksheet::BREAK_ROW);
                $pageCount++;
                foreach ([1, 2, 3, 4, 5, 6, 11] as $col) {
                    $cellMerge($col, $margStart, $cy);
                }
                $line(10, $cy + 1, '財団・チェック用', false, false, 11, $L);
                $line(0, $cy + 3, $searchYmd, true, true, 11, $L);
                $line(10, $cy + 4, $pageCount . '/' . $pages, false, false, 11, $L);
                $line(4, $cy + 3, 'サポートサービス提供一覧', false, true, 18, $L);
                $merge(4, $cy + 3, 5, $cy + 4);
                $merge(0, $cy + 3, 1, $cy + 3);
                foreach ($koumoku as $cx => $k) {
                    $box($cx, $cy + 5, $k);
                    $box($cx, $cy + 6, $k);
                    $merge($cx, $cy + 5, $cx, $cy + 6);
                }
                $margStart = $indent + $cy + 1;
                $indent += 6;
            }
        }
        foreach ([1, 2, 3, 4, 5, 6, 11] as $col) {
            $cellMerge($col, $margStart, $cy);
        }

        return $book;
    }

    /**
     * 提供時刻・回収時刻の文字（現行の各出力で同じ書き方）
     *   提供日がその日なら時刻「0#:##」、違えば「撤去回収のみ」
     *   回収日がその日なら時刻、0「不要」・1「翌日　可」・2「催事終了後」・それより大きければ「M月dd日」
     *
     * @param array<string, mixed> $r
     * @return array{string, string}
     */
    private static function times(array $r, int $ymd): array
    {
        $tsymd = (int) self::val((string) ($r['提供日'] ?? ''));
        $kstime = (int) self::val((string) ($r['回収日'] ?? ''));
        $tstime = (int) self::val((string) ($r['時刻'] ?? ''));
        $ketime = (int) self::val((string) ($r['回収時刻'] ?? ''));
        $ts = $tsymd === $ymd ? self::zeroTime($tstime) : '撤去回収のみ';
        $ks = match (true) {
            $kstime === $ymd => self::zeroTime($ketime),
            $kstime === 0 => '不要',
            $kstime === 1 => '翌日　可',
            $kstime === 2 => '催事終了後',
            $kstime > 2 => self::ymdText($kstime, 'n月d日'),
            default => '',
        };

        return [$ts, $ks];
    }

    /** 現行 値.ToString("0#:##")（930 → 09:30、0 → 00:00） */
    private static function zeroTime(int $n): string
    {
        $s = str_pad((string) abs($n), 4, '0', STR_PAD_LEFT);

        return ($n < 0 ? '-' : '') . substr($s, 0, -2) . ':' . substr($s, -2);
    }

    /** yyyyMMdd の数を日付の文字に（日付にならないと現行は例外で止まる。Web版はメッセージを出して止める） */
    private static function ymdText(int $ymd, string $format): string
    {
        $y = intdiv($ymd, 10000);
        $m = intdiv($ymd, 100) % 100;
        $d = $ymd % 100;
        if ($y < 1 || ! checkdate($m, $d, $y)) {
            throw new \RuntimeException('日付にできない値があるため、出力できませんでした。（' . sprintf('%04d/%02d/%02d', $y, $m, $d) . '）');
        }

        return (new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d)))->format($format);
    }

    /** 現行 fStrCut：Shift_JIS で n バイトに切る（短ければ空白で n バイトにする） */
    private static function fStrCut(string $s, int $n): string
    {
        if ($s === '') {
            return $s;
        }
        $sj = mb_convert_encoding($s, 'SJIS-win', 'UTF-8');
        if (strlen($sj) <= $n) {
            return $s . str_repeat(' ', $n - strlen($sj));
        }
        $cut = mb_strcut($sj, 0, $n, 'SJIS-win');
        if (strlen($cut) < $n) {
            $cut .= ' ';
        }

        return mb_convert_encoding($cut, 'UTF-8', 'SJIS-win');
    }

    /**
     * @param list<string> $cdsyus
     * @return array<string, string> コード → 名前（現行 GetCodeList2 を続けて足した一覧で最初に見つかったもの）
     */
    private function codeMap(array $cdsyus): array
    {
        $map = [];
        foreach ($cdsyus as $cdsyu) {
            foreach ($this->repo->codes($cdsyu) as $r) {
                $map[(string) $r['cd']] ??= (string) $r['nihong'];
            }
        }

        return $map;
    }

    /** VB の Val：前から読める数だけ（空白は飛ばす。読めなければ 0） */
    private static function val(string $s): float
    {
        $s = str_replace([' ', "\t", "\n", "\r"], '', $s);

        return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?/', $s, $m) ? (float) $m[0] : 0.0;
    }
}
