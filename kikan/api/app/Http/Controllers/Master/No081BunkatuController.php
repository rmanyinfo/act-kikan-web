<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No080HeyaRepository;
use App\Repositories\Master\No081BunkatuRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.81 分割部屋マスタ メンテナンス（現行 マスターメンテナンス/bnktHeyaMst の frmBnktHeyaMst）
 *
 *   GET    /api/master/no081/rooms?sisecd=            施設の部屋（一覧と、分割部屋コード30個のコンボ）
 *   GET    /api/master/no081/bunkatu?sisecd=&heyacd=  分割部屋設定（なければ null）
 *   POST   /api/master/no081/bunkatu                  新規登録
 *   PUT    /api/master/no081/bunkatu                  更新
 *   DELETE /api/master/no081/bunkatu                  削除
 *
 * 文言の「「施設」　「部屋コード 部屋名」 」は画面から受け取る（label）。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No081BunkatuController extends Controller
{
    private const TITLE = '分割部屋マスタ メンテナンス';

    public function __construct(
        private readonly No081BunkatuRepository $repo,
        private readonly No080HeyaRepository $heya,
    ) {
    }

    public function rooms(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2']]);
        $rows = array_map(static fn ($r) => ['heyacd' => (string) $r['heyacd'], 'heyanm' => (string) ($r['heyanm'] ?? '')], $this->heya->list($v['sisecd']));

        return response()->json(['rows' => $rows]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['required', 'string', 'max:4']]);

        return response()->json(['row' => $this->repo->read($v['sisecd'], $v['heyacd'])]);
    }

    public function store(Request $request): JsonResponse
    {
        [$row, $label] = $this->input($request);

        return $this->write(fn () => $this->repo->insert($row), "{$label} の部屋構成を新規登録しました。", "{$label} の部屋構成の新規登録失敗しました。");
    }

    public function update(Request $request): JsonResponse
    {
        [$row, $label] = $this->input($request);

        return $this->write(fn () => $this->repo->update($row), "{$label} の部屋構成を更新しました。", "{$label} の部屋構成の更新失敗しました。");
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['required', 'string', 'max:4'], 'label' => ['nullable', 'string']]);
        $label = (string) ($v['label'] ?? '');

        return $this->write(fn () => $this->repo->delete($v['sisecd'], $v['heyacd']), "{$label} の部屋構成を削除しました。", "{$label} の部屋構成の削除失敗しました。", true);
    }

    /** @return array{0: array<string, int|string>, 1: string} */
    private function input(Request $request): array
    {
        $rules = ['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['required', 'string', 'max:4'], 'label' => ['nullable', 'string'],
            'biko' => ['nullable', 'string', 'max:20'], 'entymd' => ['required', 'integer'], 'rewymd' => ['required', 'integer']];
        for ($i = 1; $i <= 30; $i++) {
            $rules[sprintf('buncd%02d', $i)] = ['nullable', 'string', 'max:4'];
        }
        $v = $request->validate($rules);
        $row = ['sisecd' => $v['sisecd'], 'heyacd' => $v['heyacd']];
        for ($i = 1; $i <= 30; $i++) {
            $k = sprintf('buncd%02d', $i);
            $row[$k] = trim((string) ($v[$k] ?? '')); // 現行 OtoS（前後の空白を取る）
        }
        $row['biko'] = trim((string) ($v['biko'] ?? ''));
        $row['entymd'] = (int) $v['entymd'];
        $row['rewymd'] = (int) $v['rewymd'];

        return [$row, (string) ($v['label'] ?? '')];
    }

    private function write(callable $fn, string $ok, string $ng, bool $zeroIsNg = false): JsonResponse
    {
        try {
            $n = $fn();
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ng]], 'focus' => null], 500);
        }
        if ($zeroIsNg && $n === 0) {
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ng]], 'focus' => null], 500);
        }

        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ok]]]);
    }
}