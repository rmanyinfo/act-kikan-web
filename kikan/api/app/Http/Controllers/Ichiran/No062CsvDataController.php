<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No062CsvDataRepository;
use App\Services\Ichiran\No062CsvData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.62 データ抽出（CSV出力）（現行 Act.CsvData の ActCsvData「項目指定データ抽出」）
 *
 *   POST /api/ichiran/no062/csv  CSV（現行 btnCSV_Click で選ばれた ○○CSV_OutPut）
 *
 * どの出力にするか（現行 btnCSV_Click の分かれ方）は、画面の連動と同じく画面側で決めて mode で送る。
 * 画面のチェック・コンボの文字・日付をそのまま受け取り、現行のコードを写した App\Services\Ichiran\No062CsvData で SQL と CSV を作る。
 * SQL に入れるのは、現行のコードに書いてある決まった文だけ（画面から来た文字は、決まった文との比べにしか使わない）。日付はバインド。
 * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
 */
class No062CsvDataController extends Controller
{
    /** 画面の mode → 現行の Sub */
    private const MODES = [
        'Memo' => 'MemoCSV_OutPut',
        'Sono' => 'SonoCSV_OutPut',
        'K' => 'EndCSV_K_OutPut',
        'SK' => 'EndCSV_SK_OutPut',
        'SMK' => 'EndCSV_SMK_OutPut',
        'SNK' => 'EndCSV_SNK_OutPut',
        'Siyo' => 'SiyoCSV_OutPut',
        'Kok' => 'KokCSV_OutPut',
    ];

    /** 現行の DateTimePicker */
    private const DATES = ['dtpKikansiteiStrt', 'dtpKikansiteiEnd', 'dtpSiyoubStart', 'dtpSiyoubEnd', 'dtpTaisyobiStart', 'dtpTaisyobiEnd'];

    public function __construct(private readonly No062CsvDataRepository $repo)
    {
    }

    public function csv(Request $request): Response
    {
        $v = $request->validate([
            'mode' => ['required', 'in:' . implode(',', array_keys(self::MODES))],
            'c' => ['present', 'array'], 'c.*' => ['boolean'],
            't' => ['present', 'array'], 't.*' => ['nullable', 'string', 'max:50'],
            'd' => ['required', 'array'],
            ...array_merge(...array_map(fn ($n) => ["d.$n" => ['required', 'date_format:Y-m-d']], self::DATES)),
        ]);
        $checked = [];
        foreach ($v['c'] as $k => $b) {
            $checked[(string) $k] = (bool) $b;
        }
        $text = [];
        foreach (['cmbGyosyu', 'cmbShisetu', 'cmbDankai'] as $n) {
            $text[$n] = (string) ($v['t'][$n] ?? '');
        }
        $dates = [];
        foreach (self::DATES as $n) {
            $dates[$n] = str_replace('-', '', $v['d'][$n]);
        }

        // 項目をたくさん選ぶと SQL だけで数十秒かかる（実 DB の 1 か月・全部の項目で約 40 秒。現行も同じ SQL）。途中で切れないようにする
        set_time_limit(600);
        $svc = new No062CsvData($checked, $text, $dates, $this->repo);
        $svc->{self::MODES[$v['mode']]}();

        if ($svc->csv === null) {
            // 現行：0 件のときは「出力できるデータが0件です。」と「ファイル出力できませんでした」を続けて出す
            return $this->messages($svc->messages);
        }
        $body = $svc->csv;

        return response()->streamDownload(function () use ($body) {
            echo $body;
        }, $svc->fileName, ['Content-Type' => 'text/csv; charset=Shift_JIS']);
    }

    /** @param list<array{title: string, message: string, icon: string}> $messages */
    private function messages(array $messages): JsonResponse
    {
        return response()->json(['messages' => array_map(fn ($m) => ['title' => $m['title'], 'message' => $m['message']], $messages)], 422);
    }
}
