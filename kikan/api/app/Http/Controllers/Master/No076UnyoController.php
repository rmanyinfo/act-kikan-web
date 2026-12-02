<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No076UnyoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.76 運用条件マスタ メンテナンス（現行 マスターメンテナンス/unyoJknMst の frmMain）
 *
 *   GET /api/master/no076        運用条件（1行）
 *   PUT /api/master/no076        更新（確認なし。最終更新日はシステム日付）
 *
 * 現行は入力をそのまま SQL に入れていたので、数の欄（口座番号・複合率・消費税・税率）が数でないと SQL が失敗して
 * 「表示データの更新失敗しました。」になる。Web版は DB に送る前に同じメッセージを返す。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No076UnyoController extends Controller
{
    private const TITLE = '運用条件マスタ メンテナンス';

    /** 文字の列と最大長 */
    private const TEXT = [
        'sichkj' => 20, 'sichkn' => 80, 'zaikj' => 40, 'zaikn' => 60, 'rijikj' => 20, 'rijikn' => 40, 'renkj' => 20, 'renkn' => 40,
        'zapost' => 10, 'zaaddr' => 60, 'zaitel' => 12, 'zaifax' => 12, 'kinnm1' => 20, 'sitenm1' => 30, 'kouzkj1' => 40, 'kouzkn1' => 60,
        'kinnm2' => 20, 'sitenm2' => 30, 'kouzkj2' => 40, 'kouzkn2' => 60, 'biko' => 40,
    ];

    public function __construct(private readonly No076UnyoRepository $repo)
    {
    }

    public function show(): JsonResponse
    {
        return response()->json(['row' => $this->repo->read()]);
    }

    public function update(Request $request): JsonResponse
    {
        $v = $request->validate(['recno' => ['required', 'integer'], 'values' => ['required', 'array']]);
        $in = (array) $v['values'];
        $row = ['recno' => (int) $v['recno']];
        foreach (No076UnyoRepository::WRITE_COLUMNS as $c) {
            $x = trim((string) ($in[$c] ?? ''));
            if (isset(self::TEXT[$c])) {
                $row[$c] = mb_substr((string) ($in[$c] ?? ''), 0, self::TEXT[$c]);
            } elseif ($c === 'syhzei') {
                if (! is_numeric($x)) {
                    return $this->ng();
                }
                $row[$c] = (float) $x;
            } else {
                if (! preg_match('/^-?\d+$/', $x)) {
                    return $this->ng();
                }
                $row[$c] = (int) $x;
            }
        }
        // 2018.1.31[015] 最終更新日をシステム日付にする
        $row['rewymd'] = (int) now()->format('Ymd');

        try {
            $this->repo->update($row);
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return $this->ng();
        }

        return response()->json(['messages' => [['title' => self::TITLE, 'message' => '表示データを更新しました。']], 'rewymd' => $row['rewymd']]);
    }

    private function ng(): JsonResponse
    {
        return response()->json(['messages' => [['title' => self::TITLE, 'message' => '表示データの更新失敗しました。']], 'focus' => null], 500);
    }
}