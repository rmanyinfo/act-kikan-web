<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No079ShisetuRepository;
use App\Repositories\Master\No085KiseiRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.85「音注意」規制設定（現行 マスターメンテナンス/Kisei の Kiseifrm）
 *
 *   GET    /api/master/no085/combos   施設と貸出の部屋
 *   GET    /api/master/no085/list     規制情報の一覧
 *   POST   /api/master/no085          新規登録（時間帯の組み合わせごとに1行。同じ行があれば飛ばす）
 *   PUT    /api/master/no085          更新（選んだ行を書き換える）
 *   DELETE /api/master/no085          削除
 *
 * 現行の登録の組み合わせ：規制元・規制先の時間帯が全部（午前・午後・夜間）チェックなら、午前-午前・午後-午後・夜間-夜間の3行。
 * それ以外は、チェックした規制元の時間帯 × チェックした規制先の時間帯 の全部。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No085KiseiController extends Controller
{
    private const KEYS = ['msisecd', 'mheyacd', 'msiyouh', 'ksisecd', 'kheyacd', 'ksiyouh'];

    public function __construct(
        private readonly No085KiseiRepository $repo,
        private readonly No079ShisetuRepository $shisetu,
    ) {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'sisetsu' => array_map(static fn ($r) => ['cd' => (string) $r['sisecd'], 'nm' => (string) ($r['sisenm'] ?? '')], $this->shisetu->list()),
            'heya'    => $this->repo->heyaList(),
        ]);
    }

    public function list(): JsonResponse
    {
        return response()->json(['rows' => $this->repo->list()]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'msisecd' => ['required', 'string', 'size:2'], 'mheyacd' => ['required', 'string', 'size:4'],
            'ksisecd' => ['required', 'string', 'size:2'], 'kheyacd' => ['required', 'string', 'size:4'],
            'y' => ['required', 'array', 'size:3'], 'k' => ['required', 'array', 'size:3'],
        ]);
        $t = ['A', 'P', 'N'];
        $y = array_values(array_map('boolval', $v['y']));
        $k = array_values(array_map('boolval', $v['k']));
        $pairs = [];
        if ($y === [true, true, true] && $k === [true, true, true]) {
            foreach ($t as $x) {
                $pairs[] = [$x, $x];
            }
        } else {
            foreach ($t as $i => $mx) {
                foreach ($t as $j => $kx) {
                    if ($y[$i] && $k[$j]) {
                        $pairs[] = [$mx, $kx];
                    }
                }
            }
        }
        $rows = array_map(static fn ($p) => [
            'msisecd' => $v['msisecd'], 'mheyacd' => $v['mheyacd'], 'msiyouh' => $p[0],
            'ksisecd' => $v['ksisecd'], 'kheyacd' => $v['kheyacd'], 'ksiyouh' => $p[1],
        ], $pairs);

        $this->repo->insertAll($rows);

        return response()->json(['messages' => [['title' => '登録', 'message' => '登録が完了しました']]]);
    }

    public function update(Request $request): JsonResponse
    {
        $rules = [];
        foreach (self::KEYS as $c) {
            $rules[$c] = ['required', 'string', 'max:4'];
            $rules["o_{$c}"] = ['required', 'string', 'max:4'];
        }
        $v = $request->validate($rules);
        $this->repo->update(array_map('strval', $v));

        return response()->json(['messages' => [['title' => '更新', 'message' => '更新が完了しました']]]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $rules = [];
        foreach (self::KEYS as $c) {
            $rules[$c] = ['required', 'string', 'max:4'];
        }
        $v = $request->validate($rules);
        try {
            $n = $this->repo->delete(array_map('strval', $v));
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            $n = 0;
        }

        // 現行：消えなかったときはメッセージを出さない（一覧を読み直すだけ）
        return response()->json(['messages' => $n > 0 ? [['title' => '削除', 'message' => '削除が完了しました']] : []]);
    }
}