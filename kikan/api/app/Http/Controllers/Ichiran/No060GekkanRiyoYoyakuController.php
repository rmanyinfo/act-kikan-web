<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.60 月間利用予定表（現行 Act.Zuizi.GekkanRiyoYoyaku の FormGekkanRiyoYoyaku。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no060/init    テンプレートの一覧・列・対象年月のコンボ（リソース cmbSiyoub_select.sql）
 *   GET  /api/ichiran/no060/list    表示（Shiborikomi：リソース get_data.sql。テンプレートの SQL は使わない）
 *   POST /api/ichiran/no060/output  印刷・Excel・PDF・CSV（OutPutShori：1 か月を 1 枚。日ごとに大ホール・中ホール・展示・コングレス・研修の欄）
 *
 * 2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」
 */
class No060GekkanRiyoYoyakuController extends Controller
{
    // このフォルダの中を一覧で読む（KanriService）。いまあるのは sql と templates の
    // Kanri/Act.Zuizi.GekkanRiyoYoyaku/月間利用予定表(A3)・月間利用予定表(A4)
    public const PROGRAM = 'Act.Zuizi.GekkanRiyoYoyaku';

    /** get_data.sql の列（数の列は num）。時間帯（4 つめ）は現行で一覧に出さない（Columns(3).Visible = False） */
    private const DATA_COLS = [
        ['name' => '使用日', 'num' => true], ['name' => '曜日', 'num' => false], ['name' => '使用時間帯', 'num' => false],
        ['name' => '施設コード', 'num' => false], ['name' => '施設', 'num' => false], ['name' => '部屋コード', 'num' => false],
        ['name' => '使用部屋', 'num' => false], ['name' => '催事名', 'num' => false], ['name' => '主催者名', 'num' => false],
        ['name' => '予約段階', 'num' => false], ['name' => '年度', 'num' => true], ['name' => '連番', 'num' => true],
    ];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);
        $ym = array_map(fn ($r) => (string) $r['年月'], $this->repo->rawSelect('Ichiran/No060/cmbSiyoub_select'));

        // 起動時・テンプレートを選び直したあとの列は、テンプレートの SQL の列（現行 FormKanri。行は WHERE 0 = 1 で 0 件）
        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll(self::PROGRAM, $t), 'dataCols' => self::DATA_COLS, 'ym' => $ym]);
    }

    /** 現行 Shiborikomi：get_data.sql の @siyoub を対象年月にして読む */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['ym' => ['required', 'regex:/^\d{6}$/']]);
        $n = (int) $v['ym'];
        $rows = $this->repo->rawSelect('Ichiran/No060/get_data', ['siyoub' => $n, 'siyoub_2' => $n, 'siyoub_3' => $n, 'siyoub_4' => $n]);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            'ym' => ['required', 'regex:/^\d{6}$/'],
        ]);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('月間利用予定表', '該当データがありません');
        }
        // 現行：催事名・主催者名が空（NULL）の行があれば出さない（CSV も）
        // 2026-12-04 古屋さん依頼「AI 確認の要確認の調べ」：Laravel は送られた「''」を null にする（ConvertEmptyStringsToNull）ので、
        // 催事名が ''（NULL ではない）の予約でも止まっていた。現行は NULL のときだけ止まるので、送られたままの値（JSON）で見る
        $raw = json_decode($request->getContent(), true);
        $rawRows = is_array($raw) && is_array($raw['rows'] ?? null) ? $raw['rows'] : $rows;
        foreach ($rawRows as $r) {
            if (($r['催事名'] ?? null) === null || ($r['主催者名'] ?? null) === null) {
                throw new KikanMessageException('月間利用予定表', '顧客名（略称）が登録されていない予約があるため出力できません');
            }
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            // 現行：見出しはいつも書く。すべての列（時間帯も）
            return $this->report->csvResponse($rows, $sheet, true);
        }

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $v['ym']);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 OutPutShori・KaiPageShori（y はいつも 0 なので改ページは無い。1 か月を 1 枚）
     *   ・日・曜日：その月の日数だけ（4 行ずつ）
     *   ・行を順に見て、施設ごとの文字をつなぐ。使用日の最後の行で、その日の欄（(日 - 1) × 段数 行目）に書く
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $ym): Spreadsheet
    {
        $x = new CellReport($path);
        $dansu = $x->var('**段数', 1);
        $now = new \DateTimeImmutable();
        $year = (int) substr($ym, 0, 4);
        $month = (int) substr($ym, 4, 2);
        $days = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');
        $youbi = ['日', '月', '火', '水', '木', '金', '土'];
        $x->pageStart($sheet);

        // 現行 KaiPageShori（行ごとに呼ばれるが、書く値は同じなので一度だけ書く）
        for ($i = 1; $i <= $days; $i++) {
            $x->cell('**日', $i, 0, ($i - 1) * 4);
            $w = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $i)))->format('w');
            $x->text('**曜日', '(' . $youbi[$w] . ')', 0, ($i - 1) * 4);
        }
        $x->cell('**[発行日]', $now);
        $x->cell('**[ページ]', 1);
        $x->text('**[年]', substr($ym, 0, 4) . '年');
        $x->text('**[月]', substr($ym, 4, 2) . '月');
        KanriService::putHeader($x, $rows[0]);

        $dai = $chu = $tenzi = $cong = $ken = '';
        $nendoOld = 0;
        $renbnOld = 0;
        $dspNm = '';
        $s = fn ($v) => (string) ($v ?? '');
        $n = count($rows);
        foreach ($rows as $i => $row) {
            $code = $s($row['施設コード'] ?? '');
            $sai = $s($row['催事名'] ?? '');
            $shu = $s($row['主催者名'] ?? '');
            $room = $s($row['使用部屋'] ?? '') . $s($row['使用時間帯'] ?? '');
            if ($code === '02' || $code === '01') {
                // 大ホール・中ホール。催事名が無く主催者名だけのときは、それまでの文字を置きかえる（現行どおり）
                $str = $code === '02' ? $dai : $chu;
                if ($str !== '') {
                    $str .= "\n";
                }
                $str .= $room;
                if ($sai !== '' && $shu !== '') {
                    $str .= $sai . '(' . $shu . ')';
                } elseif ($sai === '' && $shu !== '') {
                    $str = '(' . $shu . ')';
                }
                if ($code === '02') {
                    $dai = $str;
                } else {
                    $chu = $str;
                }
            } elseif ($code === '11') {
                if ($tenzi !== '') {
                    $tenzi .= "\n";
                }
                $tenzi .= $room . $sai . '(' . $shu . ')';
            } elseif ($code === '03') {
                // コングレス：予約が変わったら、前の予約の名前と「,」を付ける
                $nendo = (int) ($row['年度'] ?? 0);
                $renbn = (int) ($row['連番'] ?? 0);
                if (! ($nendo === $nendoOld && $renbn === $renbnOld) && $cong !== '') {
                    $cong .= $dspNm . ',';
                }
                $cong .= $room;
                $dspNm = self::isNine($row['予約段階'] ?? null) ? $sai : $shu;
                $nendoOld = $nendo;
                $renbnOld = $renbn;
                $cong = self::narrow($cong);
            } elseif ($code === '21') {
                if ($ken !== '') {
                    $ken .= "\n";
                }
                $ken .= $room . (self::isNine($row['予約段階'] ?? null) ? $sai : $shu);
                $ken = self::narrow($ken);
            }

            $last = $i === $n - 1 || ($row['使用日'] ?? null) !== ($rows[$i + 1]['使用日'] ?? null);
            if ($last) {
                if ($cong !== '') {
                    $cong = self::narrow($cong . $dspNm);
                }
                $dy = ((int) substr((string) $row['使用日'], 6, 2) - 1) * $dansu;
                $x->text('**大ホール', $dai, 0, $dy);
                $x->text('**中ホール', $chu, 0, $dy);
                $x->text('**展示', $tenzi, 0, $dy);
                $x->text('**コングレス', $cong, 0, $dy);
                $x->text('**研修', $ken, 0, $dy);
                $dai = $chu = $tenzi = $cong = $ken = '';
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 row.Item("予約段階") = 9（文字と数を比べる）。
     * 現行は「H」など数でない段階だと止まる（変換のエラー）。Web版は 9 でないとして続ける
     */
    private static function isNine(mixed $v): bool
    {
        return is_numeric($v) && (float) $v === 9.0;
    }

    /** 現行 StrConv(…, VbStrConv.Narrow)：全角の英数字・記号・空白・カタカナを半角にする */
    private static function narrow(string $s): string
    {
        return mb_convert_kana($s, 'ask', 'UTF-8');
    }
}
