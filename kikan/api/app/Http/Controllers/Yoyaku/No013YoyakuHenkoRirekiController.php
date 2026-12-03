<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No013YoyakuHenkoRirekiRepository;
use App\Services\Common\CellReport;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.13 予約変更履歴（現行 Act.Yoyaku.YoyakuhenkouRireki の FormYoyakuhenkouRireki）
 *
 *   GET  /api/yoyaku/no013/rireki?yoyano=&eda=1&edaS=&edaE=   履歴（現行 ReadShori）
 *   POST /api/yoyaku/no013/excel {yoyano, eda, edaS, edaE}     変更履歴 Excel 出力（現行 OutPutYoyakuhenkouRireki）
 *
 *   予約番号は 7 桁の数字（現行は「年度 2 桁＋連番 5 桁」の文字と比べていた。7 桁でなければ 0 件）
 *   枝番は 0 以上の整数（現行 CheckNum：数でない・マイナスは「数値を入力してください」「マイナス値は入力できません」）
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.13 予約変更履歴」
 */
class No013YoyakuHenkoRirekiController extends Controller
{
    /** 一覧の列（現行 CreateDataTableColumns の順） */
    public const COLS = ['催物名', '顧客名', '年度', '連番', '枝番', '変更日', '変更者コード', '取扱者', '変更項目名', '変更項目区分',
        '変更前数字', '変更前区分', '変更後数字', '変更後区分', '変更端末ID', '最終更新日', '登録年月日'];

    public function __construct(private readonly No013YoyakuHenkoRirekiRepository $repo)
    {
    }

    public function rireki(Request $request): JsonResponse
    {
        return response()->json(['rows' => $this->rows($request)]);
    }

    public function excel(Request $request, ReportService $report): Response
    {
        $rows = $this->rows($request);
        if ($rows === []) {
            throw new KikanMessageException('予約変更履歴', '出力するデータがありません', 422);
        }
        $x = new CellReport(resource_path('templates/Yoyaku/予約変更履歴.xlsx'));
        $x->pageStart('予約変更履歴');
        // 現行は全部の値を文字で書いていた（テンプレートの書式も文字）
        $map = ['年度' => '年度', '連番' => '連番', '予約番号枝番' => '枝番', '変更日' => '変更日', '変更者コード' => '変更者コード',
            '変更項目名' => '変更項目名', '変更項目区分' => '変更項目区分', '変更前数字' => '変更前数字', '変更前区分' => '変更前区分',
            '変更後数字' => '変更後数字', '変更後区分' => '変更後区分', '変更端末ID' => '変更端末ID', '最終更新日' => '最終更新日', '登録年月日' => '登録年月日'];
        foreach ($rows as $y => $r) {
            foreach ($map as $mk => $col) {
                $x->text('**' . $mk, $r[$col], 0, $y);
            }
        }

        return $report->xlsxResponse($x->finish(), '予約変更履歴');
    }

    /** @return list<array<string, string>> 画面の一覧（値はすべて文字。現行の DataTable は文字の列） */
    private function rows(Request $request): array
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:20'], 'eda' => ['nullable', 'boolean'],
            'edaS' => ['nullable'], 'edaE' => ['nullable'],
        ]);
        $no = (string) $v['yoyano'];
        if (! preg_match('/^\d{7}$/', $no)) {
            return [];
        }
        $eda = filter_var($v['eda'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $s = $eda ? self::num((string) ($v['edaS'] ?? '')) : null;
        $e = $eda ? self::num((string) ($v['edaE'] ?? '')) : null;
        $out = [];
        foreach ($this->repo->read((int) substr($no, 0, 2), (int) substr($no, 2, 5), $s, $e) as $r) {
            // PostgreSQL は英字の別名を小文字にする（「変更端末ID」→「変更端末id」）。現行の DataTable は大文字・小文字を区別せずに入れていた
            $r = array_change_key_case($r, CASE_LOWER);
            $row = [];
            foreach (self::COLS as $c) {
                $val = $r[mb_strtolower($c)] ?? null;
                $row[$c] = $val === null ? '' : (is_bool($val) ? ($val ? 'True' : 'False') : (string) $val);
            }
            $out[] = $row;
        }

        return $out;
    }

    /** 枝番の欄（空は条件なし。現行 CheckNum と同じ止め方） */
    private static function num(string $s): ?int
    {
        $t = str_replace(',', '', $s);
        if ($t === '') {
            return null;
        }
        if (str_starts_with($t, '-') || str_starts_with($t, '－')) {
            throw new KikanMessageException('予約詳細', 'マイナス値は入力できません', 422);
        }
        if (! preg_match('/^\d{1,9}$/', $t)) {
            throw new KikanMessageException('予約詳細', '数値を入力してください', 422);
        }

        return (int) $t;
    }
}
