<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

/**
 * No.52 収入確定情報（現行 Act.Zuizi.SyunyuKakuteiJoho の FormSyunyuKakuteiJoho）
 *
 *   GET  /api/kingaku/no052/init・list   POST /api/kingaku/no052/output・check
 *   表示：収入確定期間（使用終了日・確定FLG = 2）かチェック期間（使用終了日）。チェック出力はチェック期間の日ごとに「syunyukakutei日付.csv」
 *
 * 2026-12-04 古屋さん依頼「お金：No.52 収入確定情報」
 */
class No052SyunyuKakuteiJohoController extends No051_052KakuteiJohoController
{
    protected function program(): string
    {
        return 'Act.Zuizi.SyunyuKakuteiJoho';
    }

    protected function title(): string
    {
        return '収入確定情報';
    }

    protected function where(int $kind): string
    {
        return $kind === 1 ? '使用終了日 >= :s AND 使用終了日 <= :e AND 確定FLG = 2' : '使用終了日 >= :s AND 使用終了日 <= :e';
    }

    protected function check(): array
    {
        // 現行：8 列目（0 から数えて 7）は書かない
        return ['Kingaku/No052/f_seikyu_readnikkei', 'syunyukakutei', [7]];
    }

    /** DB が小文字にする「確定FLG」を現行の名前に戻す */
    protected function rename(): array
    {
        return ['確定flg' => '確定FLG'];
    }
}
