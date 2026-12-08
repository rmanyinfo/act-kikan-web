<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No006_007MemoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.7 台帳メモ照会（現行 Act.Yoyaku.MemoSyokai の FormMemoSyokai）
 *
 *   GET  /api/yoyaku/no007/combos  ＊担当者・種別のコンボ（担当者・施設・部屋は No.19 と同じ /api/yoyaku/no019/combos・heya）
 *   POST /api/yoyaku/no007/search  検索
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
 */
class No007MemoSyokaiController extends Controller
{
    private const TITLE = 'メモ照会';

    public function __construct(private readonly No006_007MemoRepository $repo)
    {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'tantoA' => array_map(fn ($r) => ['cd' => $r['cd'], 'name' => $r['nihong']], $this->repo->codeList('OPECD', 'A')),
            'syubetu' => array_map(fn ($r) => ['cd' => (string) $r['種別cd'], 'name' => (string) ($r['種別名'] ?? '')], $this->repo->syubetu()),
        ]);
    }

    /** 検索（現行 Search_Syori） */
    public function search(Request $r): JsonResponse
    {
        $g = (bool) $r->input('gozen', false);
        $p = (bool) $r->input('gogo', false);
        $n = (bool) $r->input('yakan', false);
        if ($g && ! $p && $n) {
            throw new KikanMessageException(self::TITLE, '時間帯が正しくありません。');
        }
        $s = fn (string $k) => (string) $r->input($k, '');
        $ymd = fn (string $v) => str_replace('-', '', $v);
        $w = [];
        $add = function (string $sql, array $v = []) use (&$w) {
            $w[] = [$sql, $v];
        };
        // 対象年月日（現行：文字の「yyyy/MM/dd」で比べる）
        $range = $r->input('taisyo');
        if (is_array($range) && count($range) === 2) {
            $add("(:t_st <= 対象日 AND 対象日 <= :t_ed)", ['t_st' => str_replace('-', '/', (string) $range[0]), 't_ed' => str_replace('-', '/', (string) $range[1])]);
        }
        // 時間帯
        $ks = array_keys(array_filter(['A' => $g, 'P' => $p, 'N' => $n]));
        if ($ks !== []) {
            $add('(' . implode(' OR ', array_map(fn ($k) => "時間帯 = '$k'", $ks)) . ')');
        }
        if ($s('sisecd') !== '') {
            $add('(施設 = :sisecd)', ['sisecd' => $s('sisecd')]);
        }
        if ($s('heyacd') !== '') {
            $add('(部屋 = :heyacd)', ['heyacd' => $s('heyacd')]);
        }
        if ($s('entTanto') !== '') {
            $add('(入力担当CD = :ent)', ['ent' => $s('entTanto')]);
        }
        if ($s('updTanto') !== '') {
            $add('(更新担当CD = :upd)', ['upd' => $s('updTanto')]);
        }
        if ($s('tanto') !== '') {
            $add('(担当者CD1 = :tn1 or 担当者CD2 = :tn2 or 担当者CD3 = :tn3)', ['tn1' => $s('tanto'), 'tn2' => $s('tanto'), 'tn3' => $s('tanto')]);
        }
        if ($s('syubetu') !== '') {
            $add('(種別CD1 = :sy1 or 種別CD2 = :sy2 or 種別CD3 = :sy3)', ['sy1' => $s('syubetu'), 'sy2' => $s('syubetu'), 'sy3' => $s('syubetu')]);
        }
        // 登録年月日・最新更新年月日（現行：'yyyyMMdd000000' 〜 'yyyyMMdd999999'）
        foreach (['ent' => '入力日時', 'upd' => '更新日時'] as $k => $col) {
            $rg = $r->input($k);
            if (is_array($rg) && count($rg) === 2) {
                $add("(:{$k}_st <= $col AND $col <= :{$k}_ed)", ["{$k}_st" => (int) ($ymd((string) $rg[0]) . '000000'), "{$k}_ed" => (int) ($ymd((string) $rg[1]) . '999999')]);
            }
        }
        // ＊担当者
        if ($s('astTanto') !== '') {
            $a = $s('astTanto');
            $add('((入力担当CD = :a1) OR (更新担当CD = :a2) OR (担当者CD1 = :a3 or 担当者CD2 = :a4 or 担当者CD3 = :a5))', ['a1' => $a, 'a2' => $a, 'a3' => $a, 'a4' => $a, 'a5' => $a]);
        }
        // メモ内容（入れた言葉すべてが、メモ①〜③のどれかに含まれる）
        $i = 0;
        foreach (['memo1', 'memo2', 'memo3'] as $k) {
            if ($s($k) !== '') {
                $i++;
                $v = '%' . $s($k) . '%';
                $add("( メモ1 LIKE :m{$i}a OR メモ2 LIKE :m{$i}b OR メモ3 LIKE :m{$i}c )", ["m{$i}a" => $v, "m{$i}b" => $v, "m{$i}c" => $v]);
            }
        }

        $rows = $this->repo->search($w);

        return response()->json([
            'rows' => $rows,
            'messages' => $rows === [] ? [['title' => '検索結果', 'message' => '条件に合うデータが見つかりませんでした']] : [],
        ]);
    }
}
