<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

/**
 * No.51 入金確定情報（現行 Act.Zuizi.NyukinKakuteiJoho の FormNyukinKakuteiJoho）
 *
 *   GET  /api/kingaku/no051/init・list   POST /api/kingaku/no051/output・check
 *   表示：入金確定期間（確定処理日）か使用終了日の期間。チェック出力は入金確定期間の日ごとに「nyukinkakutei日付.csv」
 *
 * 2026-12-04 古屋さん依頼「お金：No.51 入金確定情報」
 */
class No051NyukinKakuteiJohoController extends No051_052KakuteiJohoController
{
    protected function program(): string
    {
        return 'Act.Zuizi.NyukinKakuteiJoho';
    }

    protected function title(): string
    {
        return '入金確定情報';
    }

    protected function where(int $kind): string
    {
        return $kind === 1 ? '確定処理日 >= :s AND 確定処理日 <= :e' : '使用終了日 >= :s AND 使用終了日 <= :e';
    }

    protected function check(): array
    {
        // 現行：7・12・20 列目（0 から数えて 6・11・19）は書かない
        return ['Kingaku/No051/f_nyukin_readnikkei', 'nyukinkakutei', [6, 11, 19]];
    }
}
