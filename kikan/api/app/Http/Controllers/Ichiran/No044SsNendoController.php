<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No044SsNendoRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.44 年度別実績一覧（現行 基幹システム/Act.SS.Nendosyukei の frmSSnendosyukei「サポートサービス月別集計」）
 *
 *   GET  /api/ichiran/no044/init    年度のコンボ（cmbTsymdSet）
 *   GET  /api/ichiran/no044/read    表示（btnDisp_Click：dataRead → resultListSet → dataDisp）
 *   POST /api/ichiran/no044/output  印刷・Excel・PDF（output）・CSV（csvOutput）。現行と同じく画面の一覧から作る
 *
 * 2026-12-04 古屋さん依頼「サポート：No.44 年度別実績一覧」
 */
class No044SsNendoController extends Controller
{
    private const TEMPLATE = 'templates/Ichiran/サポートサービス集計表.xlsx';

    private const SHEET = 'サポートサービス集計表';

    /** 現行 _ZAIDAN_CD（業種コード：財団） */
    private const ZAIDAN_CD = '12';

    /** 現行 _sisecd（利用エリアコード。最後の ZZ は帳票の「全体」だけ） */
    private const SISECD = ['01', '02', '03', '11', '21', 'OO', 'ZZ'];

    /** 一覧の列（現行 dgvList の列の順。利用エリアコードは隠し列） */
    private const COLS = ['月', '利用エリアコード', '利用エリア', '一般件数', '財団件数', '一般サポートサービス料', '財団サポートサービス料', '手数料'];

    public function __construct(
        private readonly No044SsNendoRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    /** 現行 cmbTsymdSet：件数が 1 以上の年（並びは DB が返した順のまま） */
    public function init(): JsonResponse
    {
        $years = [];
        foreach ($this->repo->years() as $r) {
            if (self::otoi($r['cnt'] ?? 0) > 0) {
                $years[] = (string) ($r['year'] ?? '');
            }
        }

        return response()->json(['years' => $years]);
    }

    /**
     * 現行 btnDisp_Click
     *   ・年度の 4 月から 12 か月、月ごとに利用終了日（endymd）がその月の予約のサポートを読む（収入確定済は kakflg = 2 だけ）
     *   ・利用エリア 01・02・03・11・21 と、それ以外（OO「屋外施設・市民ロビー」）に分けて、業種コード 12 を財団、ほかを一般にする
     *   ・件数は発注番号が 0 でないものの数。サービス料は全部を足す。手数料は一般だけ
     *   ・一覧に出すのは件数（一般＋財団）が 1 以上の行だけ。合計は一覧に出した行だけを足す（現行どおり。確認事項 78）
     */
    public function read(Request $request): JsonResponse
    {
        $v = $request->validate(['year' => ['required', 'integer', 'between:1900,9999'], 'kakutei' => ['required', 'in:0,1']]);
        $year = (int) $v['year'];
        $kakutei = $v['kakutei'] === '1' || $v['kakutei'] === 1;

        // 現行 sisenmGet：施設コードの最初の行の名前（無ければ空）
        $sisenm = [];
        foreach ($this->repo->shisetu() as $r) {
            $cd = (string) ($r['sisecd'] ?? '');
            if (! array_key_exists($cd, $sisenm)) {
                $sisenm[$cd] = (string) ($r['sisenm'] ?? '');
            }
        }

        // 現行 resultListInitialize：月（4〜3 月）ごとに利用エリア 6 つ
        $result = [];
        $month = 4;
        for ($i = 0; $i < 12; $i++) {
            $work = [];
            for ($j = 0; $j < count(self::SISECD) - 1; $j++) {
                $work[] = ['month' => $month, 'rhsiscd' => self::SISECD[$j], 'rhsisnm' => '', 'ci' => 0, 'cz' => 0, 'si' => 0, 'sz' => 0, 'tesugk' => 0];
            }
            $result[] = $work;
            $month = $month < 12 ? $month + 1 : 1;
        }

        // 現行 dataRead（月ごと）→ resultListSet
        for ($i = 0; $i < 12; $i++) {
            $first = mktime(0, 0, 0, 4 + $i, 1, $year);
            $sd = (int) date('Ymd', $first);
            $ed = (int) date('Ymd', mktime(0, 0, 0, 4 + $i + 1, 0, $year));
            foreach ($this->repo->month($sd, $ed, $kakutei) as $r) {
                $scd = (string) ($r['rhsiscd'] ?? '');
                $idx = -1;
                foreach ($result[$i] as $k => $w) {
                    if ($w['rhsiscd'] === $scd) {
                        $idx = $k;
                        break;
                    }
                }
                if ($idx === -1) {
                    $idx = count($result[$i]) - 1;
                    $name = '屋外施設・市民ロビー';
                } else {
                    $name = $sisenm[$result[$i][$idx]['rhsiscd']] ?? '';
                }
                $w = &$result[$i][$idx];
                $w['rhsisnm'] = $name;
                $hacyuno = (int) self::val((string) ($r['hacyuno'] ?? ''));
                if ((string) ($r['gyocd'] ?? '') === self::ZAIDAN_CD) {
                    if ($hacyuno !== 0) {
                        $w['cz']++;
                    }
                    $w['sz'] += self::otoi($r['servgk'] ?? '');
                } else {
                    if ($hacyuno !== 0) {
                        $w['ci']++;
                    }
                    $w['si'] += self::otoi($r['servgk'] ?? '');
                    $w['tesugk'] += self::otoi($r['tesugk'] ?? '');
                }
                unset($w);
            }
        }

        // 現行 dataDisp（値は「N0」の文字。合計も同じ）
        $n0 = fn (int $n) => number_format($n);
        $rows = [];
        $t = ['ci' => 0, 'cz' => 0, 'si' => 0, 'sz' => 0, 'tesugk' => 0];
        foreach ($result as $work) {
            foreach ($work as $w) {
                if ($w['cz'] + $w['ci'] > 0) {
                    $rows[] = [
                        '月' => $w['month'] . '月', '利用エリアコード' => $w['rhsiscd'], '利用エリア' => $w['rhsisnm'],
                        '一般件数' => $n0($w['ci']), '財団件数' => $n0($w['cz']),
                        '一般サポートサービス料' => $n0($w['si']), '財団サポートサービス料' => $n0($w['sz']), '手数料' => $n0($w['tesugk']),
                    ];
                    foreach ($t as $k => $_) {
                        $t[$k] += $w[$k];
                    }
                }
            }
        }
        $goukeiI = $t['si'] + $t['tesugk'];
        $totals = [
            'txtHachuI' => $n0($t['ci']), 'txtServiceI' => $n0($t['si']), 'txtTesuuI' => $n0($t['tesugk']), 'txtGoukeiI' => $n0($goukeiI),
            // 現行 goukeiClear：財団の手数料は「-」
            'txtHachuZ' => $n0($t['cz']), 'txtServiceZ' => $n0($t['sz']), 'txtTesuuZ' => '-', 'txtGoukeiZ' => $n0($t['sz']),
            'txtHachuG' => $n0($t['ci'] + $t['cz']), 'txtServiceG' => $n0($t['si'] + $t['sz']), 'txtTesuuG' => $n0($t['tesugk']), 'txtGoukeiG' => $n0($goukeiI + $t['sz']),
        ];

        return response()->json(['rows' => $rows, 'totals' => $totals]);
    }

    /** 現行 output（印刷・Excel・PDF）・csvOutput */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'format' => ['required', 'in:html,xlsx,csv'], 'page2' => ['required', 'boolean'], 'rows' => ['present', 'array'],
            // 現行：コンボで何も選ばれていないと年度は 0（「0000」）
            'year' => ['required', 'integer', 'between:0,9999'], 'kakutei' => ['required', 'boolean'],
        ]);
        $rows = KanriService::rows($v['rows']);
        $year = (int) $v['year'];
        // 現行：sele は「収入確定済」か「すべて」
        $sele = $v['kakutei'] ? '収入確定済' : 'すべて';
        $now = new \DateTimeImmutable('now');
        $name = self::SHEET . sprintf('%04d', $year);
        if ($v['format'] === 'csv') {
            return $this->csv($rows, $year, $sele, $now, $name . '.csv');
        }
        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($rows, $year, $sele, $now, (bool) $v['page2']);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $name . '.xlsx');
    }

    /**
     * 現行 output（帳票の部分）
     *   ・テンプレートは 1 枚のシートの上半分（全体・大ホール・中ホール）と下半分（展示イベントホール・コングレスセンター・研修交流センター・屋外施設・市民ロビー）
     *   ・Excel はシート 1 枚に全部を書く。印刷・PDF は上半分を書いたシートと下半分を書いたシートの 2 枚にする
     *     （どちらもシート全体なので、1 枚目の下半分・2 枚目の上半分は値が空。現行どおり。確認事項 78）
     *   ・値は一覧の値から利用エリアごと・月ごとに足し直す（全体は全部）。「N0」の文字
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(array $rows, int $year, string $sele, \DateTimeImmutable $now, bool $page2): Spreadsheet
    {
        $x = new CellReport(resource_path(self::TEMPLATE));
        $x->pageStart(self::SHEET);
        $x->cell('**年度', $year);
        $x->cell('**選択', $sele);
        $x->text('**発行日1', '発行日：' . $now->format('Y.m.d') . ' (1/2)');
        foreach ([6, 1, 0] as $i) {
            $this->area($x, $rows, self::SISECD[$i]);
        }
        if ($page2) {
            $x->pageEnd();
            $x->pageStart(self::SHEET);
        }
        $x->cell('**年度', $year);
        $x->cell('**選択', $sele);
        $x->text('**発行日2', '発行日：' . $now->format('Y.m.d') . ' (2/2)');
        foreach ([3, 2, 4, 5] as $i) {
            $this->area($x, $rows, self::SISECD[$i]);
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 printListValueClear・printAreaCalc（利用エリア 1 つ分。ZZ は全部）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function area(CellReport $x, array $rows, string $cd): void
    {
        $keys = ['一般件数' => 'ci', '財団件数' => 'cz', '一般サポートサービス料' => 'si', '財団サポートサービス料' => 'sz', '手数料' => 'tesugk'];
        $zero = array_fill_keys(array_values($keys), 0);
        $sum = array_fill(0, 12, $zero);
        $total = $zero;
        foreach ($rows as $r) {
            if ($cd !== self::SISECD[6] && $cd !== (string) ($r['利用エリアコード'] ?? '')) {
                continue;
            }
            $m = self::otoi($r['月'] ?? '');
            if ($m < 1 || $m > 12) {
                continue;
            }
            foreach ($keys as $col => $k) {
                $v = self::otoi($r[$col] ?? '');
                $sum[$m - 1][$k] += $v;
                $total[$k] += $v;
            }
        }
        foreach ($keys as $col => $k) {
            for ($m = 1; $m <= 12; $m++) {
                $x->text(sprintf('**%s_%s%02d', $cd, $col, $m), number_format($sum[$m - 1][$k]));
            }
            $x->text(sprintf('**%s_%s合計', $cd, $col), number_format($total[$k]));
        }
    }

    /**
     * 現行 csvOutput（Shift_JIS。1 行目に年度・選択・発行日、2 行目は空、3 行目に見出し、最後に合計）
     *   ・隠し列（利用エリアコード）は書かない。月・利用エリアは文字、ほかは「,」の無い数
     *
     * @param list<array<string, mixed>> $rows
     */
    private function csv(array $rows, int $year, string $sele, \DateTimeImmutable $now, string $name): Response
    {
        $last = count(self::COLS) - 1;
        $lines = [sprintf('%04d年度,,%s,,,,発行日：%s', $year, $sele, $now->format('Y.m.d')), ''];
        $rec = '';
        foreach (self::COLS as $c => $h) {
            if ($c !== 1) {
                $rec .= $h . ($c < $last ? ',' : '');
            }
        }
        $lines[] = $rec;
        $total = array_fill(3, 5, 0);
        foreach ($rows as $r) {
            $rec = '';
            foreach (self::COLS as $c => $h) {
                if ($c === 1) {
                    continue;
                }
                if ($c === 0 || $c === 2) {
                    $work = (string) ($r[$h] ?? '');
                } else {
                    $value = self::otoi($r[$h] ?? '');
                    $total[$c] += $value;
                    $work = (string) $value;
                }
                $rec .= $work . ($c < $last ? ',' : '');
            }
            $lines[] = $rec;
        }
        $lines[] = '合計,,' . implode(',', $total);
        $text = mb_convert_encoding(implode("\r\n", $lines) . "\r\n", 'SJIS-win', 'UTF-8');

        return response()->streamDownload(function () use ($text) {
            echo $text;
        }, $name, ['Content-Type' => 'text/csv; charset=Shift_JIS']);
    }

    /** 現行 OtoI：CInt(Val(値の文字から「,」を除いたもの)) */
    private static function otoi(mixed $value): int
    {
        $n = self::val(str_replace(',', '', (string) ($value ?? '')));
        if (abs($n) > 2147483647) {
            return 0; // 現行 CInt のあふれは例外 → 0
        }

        return (int) round($n, 0, PHP_ROUND_HALF_EVEN);
    }

    /** VB の Val：前から読める数だけ（空白は飛ばす。読めなければ 0） */
    private static function val(string $s): float
    {
        $s = str_replace([' ', "\t", "\n", "\r"], '', $s);

        return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?/', $s, $m) ? (float) $m[0] : 0.0;
    }
}
