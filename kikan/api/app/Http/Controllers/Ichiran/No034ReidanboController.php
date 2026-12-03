<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No034ReidanboRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Ichiran\No034Reidanbo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.34 Aゾーン冷暖房指示書（現行 Act.Zuizi.Reidanboshiji の ActZuiziReidansiji。汎用フォーム FormHanyo）
 *
 *   GET  /api/ichiran/no034/init    クリアしたときの欄の値（現行 Clear）
 *   GET  /api/ichiran/no034/read    表示（現行 btnRead_Click：Clear → ReadShori → SetData → SetColor）
 *   POST /api/ichiran/no034/output  印刷・Excel（現行 OutPutShori。画面の欄の値をそのまま書く）
 *
 * 画面の欄の値の入れ方・帳票の書き方は App\Services\Ichiran\No034Reidanbo（現行のコードを行ごとに写したもの）。
 * 2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」
 */
class No034ReidanboController extends Controller
{
    private const TITLE = 'Ａゾーン冷暖房指示書';

    public function __construct(
        private readonly No034ReidanboRepository $repo,
        private readonly KanriService $kanri,
    ) {
    }

    public function init(): JsonResponse
    {
        return response()->json(['t' => No034Reidanbo::cleared()]);
    }

    public function read(Request $request): JsonResponse
    {
        $v = $request->validate(['ymd' => ['required', 'date_format:Ymd']]);
        $t = No034Reidanbo::cleared();
        $show = [];
        $rows = $this->repo->read((int) $v['ymd']);
        if ($rows !== []) {
            No034Reidanbo::setData(array_map(fn ($r) => array_map(self::str(...), $r), $rows), $t, $show);
        }
        // 現行は 0 件でも SetColor を通る（Clear のあとはどれも「-」なので桃色にならない）
        $pink = No034Reidanbo::setColor($t);

        return response()->json(['count' => count($rows), 't' => $t, 'show' => (object) $show, 'pink' => $pink]);
    }

    public function output(Request $request): Response
    {
        $v = $request->validate([
            'ymd' => ['required', 'date_format:Ymd'], 'format' => ['required', 'in:html,xlsx'],
            't' => ['present', 'array'], 't.*' => ['nullable', 'string', 'max:1000'],
        ]);
        // 画面の欄の値（知らない名前は使わない。無い欄は空）
        $t = array_fill_keys(array_merge(No034Reidanbo::CLEAR_EMPTY, No034Reidanbo::CLEAR_DASH), '');
        foreach ($t as $k => $_) {
            $t[$k] = (string) ($v['t'][$k] ?? '');
        }
        $path = resource_path('templates/Ichiran/' . self::TITLE . '.xlsx');
        if (! is_file($path)) {
            throw new KikanMessageException(self::TITLE, $path . 'が存在しません。');
        }
        $d = \DateTimeImmutable::createFromFormat('!Ymd', $v['ymd']);
        $now = new \DateTimeImmutable();
        $x = new CellReport($path);
        $x->pageStart(self::TITLE);
        // 現行 Now.ToLongDateString（日本語の長い日付「2026年12月4日」）・予約年月日「yyyy年M月d日」
        No034Reidanbo::output($x, $t, $now->format('Y年n月j日'), $d->format('Y年n月j日'));
        $x->pageEnd();

        // 現行の Excel のファイル名は「yyyyMMdd」＋シート名
        return $this->kanri->output($x->finish(), $v['format'], $v['ymd'] . self::TITLE . '.xlsx');
    }

    /** 現行の .ToString（DBNull は空、数はそのまま） */
    private static function str(mixed $v): string
    {
        return match (true) {
            $v === null => '',
            is_bool($v) => $v ? 'True' : 'False',
            default => (string) $v,
        };
    }
}
