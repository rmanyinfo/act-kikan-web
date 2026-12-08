<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Web予約の API の共通の返し方
 *
 * 現行の画面は、エラーを 2 通りで出していた。
 *   ・jAlert(文言, "エラー")：入力の間違いなど（画面はそのまま）→ messages で返す（画面が jAlert と同じ形で出す）
 *   ・dispErrorPage(文言)：エラー画面（error_wm.tpl）に切り替える → errorPage で返す
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
 */
abstract class WebYoyakuController extends Controller
{
    protected function alert(string $message, string $title = 'エラー', int $status = 422): JsonResponse
    {
        return response()->json(['messages' => [['title' => $title, 'message' => $message]], 'focus' => null], $status);
    }

    protected function errorPage(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['errorPage' => $message], $status);
    }

    /** 入力を文字列で受け取る（現行は $_POST の値をそのまま使っていた。空・未送信は空文字） */
    protected function str(\Illuminate\Http\Request $r, string $key): string
    {
        $v = $r->input($key);

        return is_scalar($v) ? (string) $v : '';
    }
}
