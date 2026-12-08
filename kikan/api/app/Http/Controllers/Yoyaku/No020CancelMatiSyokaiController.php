<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No019_020CancelMatiRepository;
use App\Services\Common\CellReport;
use App\Services\Common\ReportService;
use App\Services\Yoyaku\No019_020CancelMatiService;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.20 キャンセル待ち照会（現行 Act.Yoyaku.CancelMatiSyokai の FormCancelMatiSyokai）
 *
 *   POST /api/yoyaku/no020/search   検索（状態＝予約可能／キャンセル待ち を付けて返す）
 *   POST /api/yoyaku/no020/print    キャンセル待ち印刷（キャンセル待ち一覧表。format：xlsx／html）
 *   コンボは No.19 と同じ（/api/yoyaku/no019/combos・heya）
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
 */
class No020CancelMatiSyokaiController extends Controller
{
    private const TITLE = 'キャンセル待ち照会';

    /** 現行 CreateDataTableColumns の列（印刷もこの列） */
    public const COLS = ['状態', '入力日時', '担当者コード', '担当者名', '予約番号', '予約枝番', '施設コード', '施設名', '部屋コード', '部屋名', '使用日',
        '使用時間帯１', '使用時間帯２', '顧客コード', '顧客名', '連絡者名漢字', '連絡者電話番号', '備考'];

    public function __construct(private readonly No019_020CancelMatiRepository $repo, private readonly No019_020CancelMatiService $svc)
    {
    }

    public function search(Request $request): JsonResponse
    {
        $rows = $this->rows($request);

        return response()->json([
            'rows' => $rows,
            'messages' => $rows === [] ? [['title' => '検索結果', 'message' => '条件に合うデータが見つかりませんでした']] : [],
        ]);
    }

    /** キャンセル待ち印刷（現行 PrintCancelMati：表示対象の絞り込みに関係なく、検索した全部の行） */
    public function print(Request $request, ReportService $report): Response
    {
        $format = (string) $request->input('format', 'xlsx') === 'html' ? 'html' : 'xlsx';
        $rows = $this->rows($request);
        if ($rows === []) {
            throw new KikanMessageException(self::TITLE, '対象データがありません。');
        }
        $x = new CellReport(resource_path('templates/Yoyaku/キャンセル待ち一覧表.xlsx'));
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $now = new DateTimeImmutable();
        // ログイン中の人（AuthController が login_id・login_name に入れている）
        $user = ['id' => (string) $request->session()->get('login_id', ''), 'name' => (string) $request->session()->get('login_name', '')];
        $p = 1;
        $y = 0;
        $x->pageStart('キャンセル待ち一覧表');
        foreach ($rows as $row) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart('キャンセル待ち一覧表');
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**[発行日]', $now);
                $x->cell('**[ページ]', $p);
                $x->text('**[担当者]', (string) ($user['id'] ?? ''));
                $x->text('**[担当者名]', (string) ($user['name'] ?? ''));
                $this->put($x, $row, '**[', ']', 0);
            }
            $x->cell('**発行日', $now, 0, $y);
            $x->cell('**ページ', $p, 0, $y);
            $this->put($x, $row, '**', '', $y);
            $y += $dansu;
        }
        $book = $x->finish();

        return $format === 'html' ? $report->htmlResponse($book, true) : $report->xlsxResponse($book, 'キャンセル待ち一覧表');
    }

    /** 1 行の値を書く（現行：空は書かない。「/」のある日付は日付で、ほかは文字で） */
    private function put(CellReport $x, array $row, string $pre, string $post, int $y): void
    {
        foreach (self::COLS as $c) {
            $v = (string) ($row[$c] ?? '');
            if ($v === '') {
                continue;
            }
            $d = str_contains($v, '/') ? self::date($v) : null;
            if ($d !== null) {
                $x->cell($pre . $c . $post, $d, 0, $y);
            } else {
                $x->text($pre . $c . $post, $v, 0, $y);
            }
        }
    }

    private static function date(string $v): ?DateTimeImmutable
    {
        foreach (['Y/m/d H:i:s', 'Y/m/d'] as $f) {
            $d = DateTimeImmutable::createFromFormat('!' . $f, $v);
            if ($d !== false && $d->format($f) === $v) {
                return $d;
            }
        }

        return null;
    }

    /**
     * 検索（現行 Search_Syori）
     *
     * @return list<array<string, string>>
     */
    private function rows(Request $r): array
    {
        $g = (bool) $r->input('gozen', false);
        $p = (bool) $r->input('gogo', false);
        $n = (bool) $r->input('yakan', false);
        if ($g && ! $p && $n) {
            throw new KikanMessageException(self::TITLE, '使用時間帯が正しくありません。');
        }
        $s = fn (string $k) => (string) $r->input($k, '');
        $w = [];
        $add = function (string $sql, array $v = []) use (&$w) {
            $w[] = [$sql, $v];
        };
        if ($s('yoyano') !== '') {
            $add('(予約番号 = :yoyano)', ['yoyano' => $s('yoyano')]);
        }
        if ($s('eda') !== '') {
            $add('(予約枝番 = :eda)', ['eda' => $s('eda')]);
        }
        if ($s('tanto') !== '') {
            $add('(担当者コード = :tanto)', ['tanto' => $s('tanto')]);
        }
        if ($s('kokcd') !== '') {
            $add('(顧客コード = :kokcd)', ['kokcd' => $s('kokcd')]);
        }
        if ($s('koknm') !== '') {
            $add('(顧客名 LIKE :koknm)', ['koknm' => '%' . $s('koknm') . '%']);
        }
        $range = $r->input('siyoub');
        if (is_array($range) && count($range) === 2) {
            // 現行：「yyyy/MM/dd」の文字で比べる
            $f = fn ($d) => preg_match('/^(\d{4})-?(\d{2})-?(\d{2})$/', (string) $d, $m) ? "{$m[1]}/{$m[2]}/{$m[3]}" : '';
            $add("(:sta <= 使用日 AND 使用日 <= :end)", ['sta' => $f($range[0]), 'end' => $f($range[1])]);
        }
        [$h1, $h2] = No019_020CancelMatiService::siyouh($g, $p, $n);
        if ($h1 === 'Z') {
            $add("(使用時間帯１ = 'Z')");
        } elseif ($h1 !== '') {
            $add('(使用時間帯１ = :h1' . ($h2 !== '' ? ' AND 使用時間帯２ = :h2)' : ')'), ['h1' => $h1] + ($h2 !== '' ? ['h2' => $h2] : []));
        }
        if ($s('sisecd') !== '') {
            $add('(施設コード = :sisecd)', ['sisecd' => $s('sisecd')]);
        }
        if ($s('heyacd') !== '') {
            $add('(部屋コード = :heyacd)', ['heyacd' => $s('heyacd')]);
        }
        if ($s('rennm') !== '') {
            $add('(連絡者名漢字 LIKE :rennm)', ['rennm' => '%' . $s('rennm') . '%']);
        }

        return array_map(function (array $row) {
            $o = [];
            foreach (self::COLS as $c) {
                $o[$c] = (string) ($row[$c] ?? '');
            }
            // 現行 CheckYoyaku：その日・施設・部屋（分けた部屋・含む部屋も）に時間帯が重なる予約があれば「キャンセル待ち」、なければ「予約可能」
            $hit = No019_020CancelMatiService::lastMatch(
                $this->svc->yoyakuRows((int) str_replace('/', '', $o['使用日']), $o['施設コード'], $o['部屋コード']),
                $o['使用時間帯１'],
                $o['使用時間帯２'],
            );
            $o['状態'] = $hit === null || $hit['dankai'] === '' ? '予約可能' : 'キャンセル待ち';

            return $o;
        }, $this->repo->list($w));
    }
}
