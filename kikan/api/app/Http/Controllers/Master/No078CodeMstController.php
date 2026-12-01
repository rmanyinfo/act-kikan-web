<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No078CodeMstRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.78 コードマスタ メンテナンス（現行 マスターメンテナンス/codeMst）
 *
 *   GET    /api/master/no078/cdsyu            コード種別の一覧
 *   GET    /api/master/no078/codes?cdsyu=     コード種別ごとのコード一覧（pass は返さず has_pass だけ）
 *   POST   /api/master/no078/codes            新規登録
 *   PUT    /api/master/no078/codes            更新（最終更新日はシステム日付。パスワードは入力されたときだけ）
 *   DELETE /api/master/no078/codes            削除
 *
 * 現行の入力チェック：画面での必須・形式チェックはなく、DB で失敗したら
 * 「表示データの新規登録失敗しました。」などを出していた。文言はそのまま使う。
 * 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
 */
class No078CodeMstController extends Controller
{
    private const TITLE = 'コードマスタ メンテナンス';

    public function __construct(private readonly No078CodeMstRepository $repo)
    {
    }

    public function cdsyu(): JsonResponse
    {
        return response()->json(['rows' => $this->repo->cdsyuList()]);
    }

    public function codes(Request $request): JsonResponse
    {
        $v = $request->validate(['cdsyu' => ['required', 'string', 'max:6']]);

        return response()->json(['rows' => $this->repo->codeList($v['cdsyu'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $this->input($request, true);
        $v['rewymd'] = $v['rewymd_input'];

        return $this->write(fn () => $this->repo->insert($v), '表示データを新規登録しました。', '表示データの新規登録失敗しました。');
    }

    public function update(Request $request): JsonResponse
    {
        $v = $this->input($request, false);
        // 現行：2018.01.31[016] 最終更新日をシステム日付にする
        $v['rewymd'] = (int) now()->format('Ymd');

        return $this->write(
            fn () => $this->repo->update($v, $v['pass']),
            '表示データを更新しました。',
            '表示データの更新失敗しました。',
            ['rewymd' => $v['rewymd']],
        );
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate([
            'cdsyu' => ['required', 'string', 'max:6'],
            'cd'    => ['required', 'string', 'max:10'],
        ]);

        return $this->write(fn () => $this->repo->delete($v['cdsyu'], $v['cd']), '表示データを削除しました。', '表示データの削除失敗しました。');
    }

    /**
     * 入力を受け取る（桁数は現行の画面の MaxLength と同じ）
     *
     * @return array<string, mixed>
     */
    private function input(Request $request, bool $isNew): array
    {
        $v = $request->validate([
            'cdsyu'  => ['required', 'string', 'max:6'],
            'cd'     => ['required', 'string', 'max:10'],
            'cdsynm' => ['nullable', 'string', 'max:40'],
            'nihong' => ['nullable', 'string', 'max:40'],
            'eisukn' => ['nullable', 'string', 'max:20'],
            'suuji'  => ['nullable', 'string', 'max:20'],
            'pass'   => ['nullable', 'string', 'max:20'],
            'entymd' => ['required', 'regex:/^\d{8}$/'],
            'rewymd' => [$isNew ? 'required' : 'nullable', 'regex:/^\d{8}$/'],
        ]);

        return [
            'cdsyu'  => $v['cdsyu'],
            'cd'     => $v['cd'],
            'cdsynm' => $v['cdsynm'] ?? '',
            'nihong' => $v['nihong'] ?? '',
            'eisukn' => $v['eisukn'] ?? '',
            'suuji'  => self::otoI($v['suuji'] ?? ''),
            'pass'   => $isNew ? ($v['pass'] ?? '') : (($v['pass'] ?? '') === '' ? null : $v['pass']),
            'entymd' => (int) $v['entymd'],
            'rewymd_input' => isset($v['rewymd']) ? (int) $v['rewymd'] : null,
        ];
    }

    /**
     * 現行 clsCommon.OtoI と同じ変換（, や / を取り、Val で数にして CInt で整数にする。だめなら 0）
     * CInt は「偶数への丸め」なので、PHP でも HALF_EVEN にする。
     */
    public static function otoI(string $s): int
    {
        if (str_contains($s, ',')) {
            $s = str_replace(',', '', $s);
        } elseif (str_contains($s, '/')) {
            $s = str_replace('/', '', $s);
        }
        // VB の Val：先頭から数として読めるところまで（空白は飛ばす）
        if (! preg_match('/^[+-]?\d*\.?\d+/', str_replace(' ', '', $s), $m)) {
            return 0;
        }

        return (int) round((float) $m[0], 0, PHP_ROUND_HALF_EVEN);
    }

    /**
     * 書き込みを実行し、現行と同じ完了・失敗のメッセージを返す
     *
     * @param array<string, mixed> $extra
     */
    private function write(callable $fn, string $okMessage, string $ngMessage, array $extra = []): JsonResponse
    {
        try {
            $fn();
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            // 現行は DB のエラーの中身は出さず、失敗のメッセージだけ（エラーはログ）
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ngMessage]], 'focus' => null], 500);
        }

        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $okMessage]]] + $extra);
    }
}
