<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No012YoyakuSyokaiRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.12 予約照会（現行 Act.Yoyaku.YoyakuSyokai の FormYoyakuSyokai）
 *
 *   GET  /api/yoyaku/no012/combos   担当者・＊担当者・施設・目的・内容・優先・減免・特記事項のコンボ
 *   GET  /api/yoyaku/no012/heya     部屋のコンボ（施設・使用日）
 *   POST /api/yoyaku/no012/search   検索（mode：search＝検索開始、tcut＝取消枝番 除く、yoyaku＝予約番号単位、load＝顧客コードを受け取って開いたとき）
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」
 */
class No012YoyakuSyokaiController extends Controller
{
    /** 現行：予約番号の数が 9999 を超えたら止める */
    private const MAX = 9999;

    public function __construct(private readonly No012YoyakuSyokaiRepository $repo)
    {
    }

    public function combos(): JsonResponse
    {
        return response()->json($this->repo->combos());
    }

    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate([
            'sisecd'  => ['required', 'string', 'max:10'],
            'siyoubi' => ['required', 'regex:/^\d{8}$/'],
        ]);

        return response()->json(['list' => $this->repo->heya($v['sisecd'], (int) $v['siyoubi'])]);
    }

    /**
     * 検索（現行 btnSearch_Click・btnTCut_Click・btnYoyaku_Click、Load の ReadShori(0)）
     *
     * 返すもの：ycount（予約番号数。load のときは null）、ecount（予約枝番数。予約番号単位・load のときは null）、rows、messages
     */
    public function search(Request $request): JsonResponse
    {
        $mode = (string) $request->input('mode', 'search');
        if (! in_array($mode, ['search', 'tcut', 'yoyaku', 'load'], true)) {
            $mode = 'search';
        }
        $c = $this->cond($request);

        // 現行 Load：顧客コードを受け取ったときは数えずに読むだけ（0 件でもメッセージなし。件数の欄は空）
        if ($mode === 'load') {
            return response()->json(['ycount' => null, 'ecount' => null, 'rows' => $this->rows($this->repo->read($c, 0)), 'messages' => []]);
        }

        // 現行 CountShori：検索開始は triflg 0、ほかは 1
        $y = $this->repo->count($c, $mode === 'search' ? 0 : 1);
        if ($y > self::MAX) {
            return response()->json([
                'ycount' => $y, 'ecount' => null, 'rows' => [],
                'messages' => [['title' => '検索結果', 'message' => '予約番号数が10000件を越えるため検索条件を設定してください。']],
            ]);
        }
        $rows = $this->rows($this->repo->read($c, ['search' => 0, 'tcut' => 1, 'yoyaku' => 2][$mode]));

        return response()->json([
            'ycount'   => $y,
            // 現行：予約番号単位のときは予約枝番数を空にする
            'ecount'   => $mode === 'yoyaku' ? null : count($rows),
            'rows'     => $rows,
            'messages' => $rows === [] ? [['title' => '検索結果', 'message' => '条件に合うデータが見つかりませんでした']] : [],
        ]);
    }

    /**
     * 画面の条件（現行 SetShori が見ている欄）
     *
     * @return array<string, mixed>
     */
    public function cond(Request $r): array
    {
        $code = fn (string $k) => preg_match('/^[0-9A-Za-z]{0,10}$/', (string) $r->input($k, '')) === 1 ? (string) $r->input($k, '') : '';
        $range = function (string $k) use ($r): ?array {
            $v = $r->input($k);
            if (! is_array($v) || count($v) !== 2) {
                return null;
            }
            $a = preg_replace('/\D/', '', (string) $v[0]);
            $b = preg_replace('/\D/', '', (string) $v[1]);

            return strlen($a) === 8 && strlen($b) === 8 ? [$a, $b] : null;
        };
        $chk = [];
        foreach (No012YoyakuSyokaiRepository::CHKS as $k) {
            $chk[$k] = (bool) $r->input("chk.{$k}", false);
        }
        $tokki = [];
        foreach ([0, 1, 2] as $i) {
            $t = (string) ($r->input('tokki')[$i] ?? '');
            $tokki[] = preg_match('/^\d{1,3}$/', $t) === 1 ? $t : '';
        }
        $kkg = (string) $r->input('kkg', 'all');

        return [
            // 現行は欄の文字をそのまま使う（前後の空白も）。空かどうかは Length > 0
            'kokcd'    => (string) $r->input('kokcd', ''),
            'koknm'    => (string) $r->input('koknm', ''),
            'tel'      => (string) $r->input('tel', ''),
            'saiji'    => (string) $r->input('saiji', ''),
            'rennm'    => (string) $r->input('rennm', ''),
            'chk'      => $chk,
            'today'    => now()->format('Ymd'),
            'useday'   => $range('useday'),
            'endday'   => $range('endday'),
            'kysymd'   => $range('kysymd'),
            'wari'     => (bool) $r->input('wari', false),
            'web'      => (bool) $r->input('web', false),
            'sftn'     => (bool) $r->input('sftn', false),
            'usen'     => (bool) $r->input('usen', false),
            'usenCd'   => $code('usenCd'),
            'gen'      => (bool) $r->input('gen', false),
            'genCd'    => $code('genCd'),
            'can'      => (bool) $r->input('can', false),
            'net'      => (bool) $r->input('net', false),
            'kkg'      => in_array($kkg, ['all', 'ari', 'nasi'], true) ? $kkg : 'all',
            'tokki'    => $tokki,
            'tanto'    => $code('tanto'),
            'shisetu'  => $code('shisetu'),
            'heya'     => $code('heya'),
            'mokuteki' => $code('mokuteki'),
            'naiyo'    => $code('naiyo'),
        ];
    }

    /**
     * 一覧の行（現行 CreateDataTableColumns の列。値は文字）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, string>>
     */
    private function rows(array $rows): array
    {
        $cols = ['予約番号', '枝番', '使用日', '曜日', '連絡者名', '電話番号', '催物名', '開始日', '終了日', '顧客名', '使用施設', '使用部屋', '予約段階', '請求状態', '仮予約締日', '予約担当者', '取消FLG'];

        return array_map(function (array $r) use ($cols) {
            // PostgreSQL は英字の別名を小文字にする（取消FLG → 取消flg）。DataTable は大文字・小文字を区別せず入れていた
            $l = [];
            foreach ($r as $k => $v) {
                $l[mb_strtolower((string) $k)] = $v;
            }
            $o = [];
            foreach ($cols as $c) {
                $v = $l[mb_strtolower($c)] ?? null;
                $o[$c] = $v === null ? '' : (string) $v;
            }

            return $o;
        }, $rows);
    }
}
