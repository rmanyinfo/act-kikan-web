<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No079ShisetuRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.79 施設マスタ メンテナンス（現行 マスターメンテナンス/sstMst の frmMain）
 *
 *   GET    /api/master/no079/list              施設マスタの一覧（施設コード順）
 *   GET    /api/master/no079/shisetu?sisecd=   1件（一覧の「選択」）
 *   POST   /api/master/no079/shisetu           施設基本情報の新規登録（休館情報は 0）
 *   PUT    /api/master/no079/shisetu           施設基本情報の更新（最終更新日はシステム日付）
 *   DELETE /api/master/no079/shisetu           施設基本情報の削除
 *   PUT    /api/master/no079/kyukan            休館情報の更新
 *
 * 現行の入力チェック：画面のキー入力の制限（数字だけ など）のほかはなく、DB で失敗したら
 * 「施設基本情報の新規登録失敗しました。」などを出していた。文言はそのまま使う。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No079ShisetuController extends Controller
{
    private const TITLE = '施設マスタ メンテナンス';

    public function __construct(private readonly No079ShisetuRepository $repo)
    {
    }

    public function list(): JsonResponse
    {
        return response()->json(['rows' => $this->repo->list()]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2']]);
        $row = $this->repo->read($v['sisecd']);

        // 現行：読めなかったときは何も起きない
        return response()->json(['row' => $row], $row === null ? 404 : 200);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $this->base($request);

        return $this->write(fn () => $this->repo->insert($v), '施設基本情報を新規登録しました。', '施設基本情報の新規登録失敗しました。');
    }

    public function update(Request $request): JsonResponse
    {
        $v = $this->base($request);
        // 2018.01.31[017] 最終更新日をシステム日付にする
        $v['rewymd'] = (int) now()->format('Ymd');

        return $this->write(fn () => $this->repo->update($v), '施設基本情報を更新しました。', '施設基本情報の更新失敗しました。', ['rewymd' => $v['rewymd']]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['nullable', 'string', 'max:2']]);

        // 現行 clsDbs.deleteData：消えた件数が 0 なら失敗
        return $this->write(fn () => $this->repo->delete((string) ($v['sisecd'] ?? '')), '施設基本情報を削除しました。', '施設基本情報の削除失敗しました。', [], true);
    }

    public function kyukan(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['nullable', 'string', 'max:2']] + array_fill_keys(self::KYUKAN, ['nullable']));
        $row = ['sisecd' => (string) ($v['sisecd'] ?? '')];
        foreach (self::KYUKAN as $k) {
            $s = trim((string) ($v[$k] ?? ''));
            // 現行は入力をそのまま SQL に入れていたので、数字でない（空など）と SQL が失敗して「休館情報の更新失敗しました。」
            if (! preg_match('/^-?\d+$/', $s)) {
                return $this->ng('休館情報の更新失敗しました。');
            }
            $row[$k] = (int) $s;
        }

        return $this->write(fn () => $this->repo->updateKyukan($row), '休館情報を更新しました。', '休館情報の更新失敗しました。');
    }

    /** 休館情報の24項目（休館指定1・2） */
    private const KYUKAN = [
        'kyubs11', 'kyube11', 'kyubs21', 'kyube21', 'kyubw11', 'kyubw21', 'kyubw31', 'kyubw41', 'kyubw51', 'kyubd11', 'kyubd21', 'tekib1',
        'kyubs12', 'kyube12', 'kyubs22', 'kyube22', 'kyubw12', 'kyubw22', 'kyubw32', 'kyubw42', 'kyubw52', 'kyubd12', 'kyubd22', 'tekib2',
    ];

    /**
     * 施設基本情報の入力（桁数は現行の画面の MaxLength と同じ）
     *
     * @return array<string, mixed>
     */
    private function base(Request $request): array
    {
        $v = $request->validate([
            'sisecd' => ['nullable', 'string', 'max:2'],
            'sisenm' => ['nullable', 'string', 'max:30'],
            'post'   => ['nullable', 'string', 'max:10'],
            'addr1'  => ['nullable', 'string', 'max:60'],
            'tel'    => ['nullable', 'string', 'max:12'],
            'entymd' => ['required', 'integer'],
            'rewymd' => ['nullable', 'integer'],
        ]);

        return [
            'sisecd' => (string) ($v['sisecd'] ?? ''),
            'sisenm' => (string) ($v['sisenm'] ?? ''),
            'post'   => (string) ($v['post'] ?? ''),
            'addr1'  => (string) ($v['addr1'] ?? ''),
            'tel'    => (string) ($v['tel'] ?? ''),
            'entymd' => (int) $v['entymd'],
            'rewymd' => (int) ($v['rewymd'] ?? $v['entymd']),
        ];
    }

    /**
     * 書き込みを実行し、現行と同じ完了・失敗のメッセージを返す（No.78 と同じ形）
     *
     * @param array<string, mixed> $extra
     */
    private function write(callable $fn, string $okMessage, string $ngMessage, array $extra = [], bool $zeroIsNg = false): JsonResponse
    {
        try {
            $n = $fn();
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return $this->ng($ngMessage);
        }
        if ($zeroIsNg && $n === 0) {
            return $this->ng($ngMessage);
        }

        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $okMessage]]] + $extra);
    }

    private function ng(string $message): JsonResponse
    {
        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $message]], 'focus' => null], 500);
    }
}
