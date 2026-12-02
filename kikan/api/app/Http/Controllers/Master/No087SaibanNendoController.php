<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Repositories\Master\No087SaibanNendoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.87 システム採番年度更新（現行 マスターメンテナンス/saibanNendoKoushin の frmMain）
 *
 *   GET  /api/master/no087        入金番号・領収書番号・予約番号・指令番号の使用年度と最新番号、更新後の値（今年・0）
 *   POST /api/master/no087        年度更新（管理パスワードが合えば、4つとも使用年度＝更新後の年、最新番号＝0）
 *
 * 現行は管理パスワードをプログラムの中に直接持ち、入力が一致すると「更新」が押せた。
 * Web版はパスワードをブラウザに渡さないので、.env（KIKAN_NENDO_PASSWORD）に置き、更新のときにサーバーで比べる。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No087SaibanNendoController extends Controller
{
    private const TITLE = 'システム採番年度更新';

    public function __construct(private readonly No087SaibanNendoRepository $repo)
    {
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'rows'      => $this->repo->list(),
            // 現行 Form1_Load：更新後は「今年」と「0」
            'newSiyouy' => (int) now()->format('Y'),
            'newNewno'  => 0,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $v = $request->validate([
            'password' => ['nullable', 'string', 'max:20'],
            'siyouy'   => ['required', 'integer', 'between:1900,2199'],
        ]);
        $pw = (string) config('kikan.nendo_password');
        if ($pw === '') {
            return $this->msg("管理パスワードが設定されていません。\n（.env の KIKAN_NENDO_PASSWORD）", 403);
        }
        if (! hash_equals($pw, (string) ($v['password'] ?? ''))) {
            return $this->msg('管理パスワードが違います。', 403);
        }
        $this->repo->update((int) $v['siyouy'], 0);

        return $this->msg('伝票番号 年度更新を実施しました。', 200);
    }

    private function msg(string $message, int $status): JsonResponse
    {
        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $message]]], $status);
    }
}