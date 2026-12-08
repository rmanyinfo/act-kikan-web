<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.51 入金確定情報・No.52 収入確定情報の共通（現行 FormNyukinKakuteiJoho・FormSyunyuKakuteiJoho。管理帳票 FormKanri）
 *
 *   init    テンプレートの一覧・列
 *   list    表示（Shiborikomi(0)：上の期間、Shiborikomi(1)：下の期間）。kind=0 は現行の起動時（WHERE 0 = 1）
 *   output  CSV書出（印刷・Excel・PDF のボタンは現行で見えない）。見出しあり
 *   check   チェック出力（CSVout_Click）：期間の日ごとに 1 ファイル。2 日以上あれば zip にまとめる
 *
 * 2026-12-04 古屋さん依頼「お金：No.51 入金確定情報・No.52 収入確定情報」
 */
abstract class No051_052KakuteiJohoController extends Controller
{
    /** 現行のプログラムID */
    abstract protected function program(): string;

    /** メッセージのタイトル */
    abstract protected function title(): string;

    /** 表示の条件（kind 1：上の期間、2：下の期間） */
    abstract protected function where(int $kind): string;

    /** チェック出力の SQL（resources/sql からの名前）・ファイル名の頭・書かない列（0 から数えた位置） */
    abstract protected function check(): array;

    /** DB が小文字にした列の名前を現行の名前に戻す */
    protected function rename(): array
    {
        return [];
    }

    public function __construct(
        protected readonly KanriRepository $repo,
        protected readonly KanriService $kanri,
        protected readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates($this->program());

        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll($this->program(), $t, $this->rename())]);
    }

    /** 現行 Shiborikomi → ShiborikomiExecute（並びは無い） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'kind' => ['required', 'in:0,1,2'],
            's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer'],
        ]);
        $this->kanri->path($this->program(), $v['tpl']);
        if ((int) $v['kind'] === 0) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $rows = $this->repo->read($this->program(), pathinfo($v['tpl'], PATHINFO_FILENAME), $this->where((int) $v['kind']),
            ['s' => (int) ($v['s'] ?? 0), 'e' => (int) ($v['e'] ?? 0)], '');

        return response()->json(['rows' => $this->renameRows($rows)]);
    }

    /** 現行 OutPutShori：CSV だけ（見出しはいつも書く） */
    public function output(Request $request): Response
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'rows' => ['present', 'array']]);
        $this->kanri->path($this->program(), $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException($this->title(), '該当データがありません');
        }

        return $this->report->csvResponse($rows, pathinfo($v['tpl'], PATHINFO_FILENAME), true);
    }

    /** 現行 CSVout_Click：期間の日ごとに読み、行のある日だけファイルにする */
    public function checkOutput(Request $request): Response
    {
        $v = $request->validate(['s' => ['required', 'integer'], 'e' => ['required', 'integer']]);
        [$sql, $prefix, $skip] = $this->check();
        $s = KanriService::date($v['s']);
        $e = KanriService::date($v['e']);
        if ($s === null || $e === null) {
            throw new KikanMessageException($this->title(), '日付が正しくありません。');
        }
        $files = [];
        // 現行 DateDiff（終了日が前なら 1 日も読まない）
        for ($d = $s; $d <= $e; $d = $d->modify('+1 day')) {
            $ymd = (int) $d->format('Ymd');
            $rows = $this->repo->rawSelect($sql, ['d' => $ymd]);
            if ($rows === []) {
                continue;
            }
            // 現行：決まった位置の列は書かない
            $rows = array_map(function ($r) use ($skip) {
                $out = [];
                $i = 0;
                foreach ($r as $k => $val) {
                    if (! in_array($i, $skip, true)) {
                        $out[$k] = $val;
                    }
                    $i++;
                }

                return $out;
            }, $rows);
            $files[$prefix . $ymd . '.csv'] = $this->report->csvText($rows, true);
        }
        if ($files === []) {
            throw new KikanMessageException($this->title(), '該当データがありません。');
        }
        if (count($files) === 1) {
            $name = array_key_first($files);
            $body = $files[$name];

            return response()->streamDownload(function () use ($body) {
                echo $body;
            }, $name, ['Content-Type' => 'text/csv; charset=Shift_JIS']);
        }

        return $this->report->zipResponse($files, $prefix . $v['s'] . '-' . $v['e'] . '.zip');
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function renameRows(array $rows): array
    {
        $map = $this->rename();
        if ($map === []) {
            return $rows;
        }

        return array_map(function ($r) use ($map) {
            $out = [];
            foreach ($r as $k => $v) {
                $out[$map[$k] ?? $k] = $v;
            }

            return $out;
        }, $rows);
    }
}
