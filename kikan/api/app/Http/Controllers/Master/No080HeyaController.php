<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No079ShisetuRepository;
use App\Repositories\Master\No080HeyaRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.80 部屋マスタ メンテナンス（現行 マスターメンテナンス/heyaMst の frmMain）
 *
 *   GET    /api/master/no080/combos           施設・所属主室コード・使用目的コード・使用形態コードの一覧
 *   GET    /api/master/no080/list?sisecd=     施設の部屋の一覧（全列）
 *   POST   /api/master/no080/heya             新規登録
 *   PUT    /api/master/no080/heya             更新（最終更新日はシステム日付）
 *   DELETE /api/master/no080/heya             削除（分割部屋設定も消す）
 *
 * 値は画面で現行と同じ形にしてから送る（コンボはコード、日付は yyyyMMdd、所属主室コードは4桁か空）。
 * 文字の数値（分割個数・収容人数・面積・冷暖房料）は現行の StoI（Val：先頭の数字だけ）と同じに数にする。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No080HeyaController extends Controller
{
    private const TITLE = '部屋マスタ メンテナンス';

    /** 文字の列（それ以外は整数） */
    private const TEXT_COLUMNS = ['heyanm', 'heyanm2', 'heyanm3', 'heyanm4', 'kikaku', 'kai', 'syucd', 'syukb2', 'telgai', 'telno1', 'telno2', 'biko'];

    /** 文字の最大長（m_heya の桁） */
    private const MAX = [
        'heyanm' => 30, 'heyanm2' => 30, 'heyanm3' => 30, 'heyanm4' => 30, 'kikaku' => 20, 'kai' => 2, 'syucd' => 4,
        'syukb2' => 1, 'telgai' => 9, 'telno1' => 4, 'telno2' => 4, 'biko' => 40,
    ];

    public function __construct(
        private readonly No080HeyaRepository $repo,
        private readonly No079ShisetuRepository $shisetu,
    ) {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'sisetsu' => array_map(static fn ($r) => ['cd' => (string) $r['sisecd'], 'nm' => (string) ($r['sisenm'] ?? '')], $this->shisetu->list()),
            'syucd'   => $this->repo->syucdList(),
            'mokucd'  => $this->repo->codeList('MOKUCD'),
            'keitai'  => $this->repo->codeList('REISYB'),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2']]);

        return response()->json(['rows' => $this->repo->list($v['sisecd'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $row = $this->input($request);
        $row['entymd'] = (int) $request->input('entymd', 0);
        $nm = $this->name($request);

        return $this->write(fn () => $this->repo->insert($row), "{$nm}　を新規登録しました。", "{$nm}　の新規登録失敗しました。");
    }

    public function update(Request $request): JsonResponse
    {
        $row = $this->input($request);
        $row['rewymd'] = (int) now()->format('Ymd');
        $nm = $this->name($request);

        return $this->write(fn () => $this->repo->update($row), "{$nm}　を更新しました。", "{$nm}　の更新失敗しました。");
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['nullable', 'string', 'max:4']]);
        $nm = $this->name($request);

        // 現行 clsDbs.deleteData：消えた件数が 0 なら失敗
        return $this->write(fn () => $this->repo->delete($v['sisecd'], (string) ($v['heyacd'] ?? '')), "{$nm}　を削除しました。", "{$nm}　の削除失敗しました。", true);
    }

    /**
     * 入力を、現行が SQL に入れていた値と同じ形にする
     *
     * @return array<string, int|string>
     */
    private function input(Request $request): array
    {
        $v = $request->validate([
            'sisecd' => ['required', 'string', 'max:2'],
            'heyacd' => ['nullable', 'string', 'max:4'],
            'values' => ['required', 'array'],
        ]);
        $in = (array) $v['values'];
        $row = ['sisecd' => $v['sisecd'], 'heyacd' => (string) ($v['heyacd'] ?? '')];
        foreach (No080HeyaRepository::WRITE_COLUMNS as $c) {
            $x = $in[$c] ?? '';
            if (in_array($c, self::TEXT_COLUMNS, true)) {
                $s = (string) ($x ?? '');
                if (mb_strlen($s) > (self::MAX[$c] ?? 255)) {
                    abort(response()->json(['messages' => [['title' => self::TITLE, 'message' => "{$c} が長すぎます。"]]], 422));
                }
                $row[$c] = $s;
            } else {
                $row[$c] = self::stoI((string) ($x ?? ''));
            }
        }

        return $row;
    }

    /** 現行 StoI（clsCommon.OtoI）：「,」か「/」を取り、Val（先頭の数字だけ）で数にする。だめなら 0 */
    public static function stoI(string $s): int
    {
        $s = str_contains($s, ',') ? str_replace(',', '', $s) : str_replace('/', '', $s);
        $s = ltrim($s, " \t");

        return preg_match('/^[+-]?\d+/', $s, $m) === 1 ? (int) $m[0] : 0;
    }

    /** 確認・結果の文言の「施設：「01 名称」　部屋：「0001 名称」」 */
    private function name(Request $request): string
    {
        return '施設：「' . (string) $request->input('siseText', '') . '」　部屋：「' . (string) $request->input('heyacd', '') . ' ' . (string) $request->input('values.heyanm', $request->input('heyanm', '')) . '」';
    }

    private function write(callable $fn, string $okMessage, string $ngMessage, bool $zeroIsNg = false): JsonResponse
    {
        try {
            $n = $fn();
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ngMessage]], 'focus' => null], 500);
        }
        if ($zeroIsNg && $n === 0) {
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ngMessage]], 'focus' => null], 500);
        }

        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $okMessage]]]);
    }
}
