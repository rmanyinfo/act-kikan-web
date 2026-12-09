<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * No.11 予約詳細の取消で、Web予約の申込（Web予約の DB の web_mousikomi）の状態を見て、キャンセルに変える。
 * 現行 FormShisetuYoyakuSyosai.btnTorikesi_Click（WebDB_ini_read → web_mousikomi の SELECT・UPDATE）と同じ SQL（値はバインドにした）。
 *
 * ・つなぎ先は Web予約と同じ pgsql_web（config/database.php。本物データのときも NASB では架空の Web予約 DB）。
 * ・書き込みは、基幹の書き込み（kikan.allow_write）と Web予約の書き込み（webyoyaku.allow_write）の両方が許されているときだけ。
 * 2026-12-09 太田さん回答（確認事項 29「web_moushikomi への更新は実装してもらったほうが良い」）
 */
class No011WebMousikomiRepository
{
    private const CONN = 'pgsql_web';

    /**
     * 申込の状態（現行 ustatus。2 = Webキャンセル受付中）。行が無いときは 0（現行も 0 のまま比べる）。読めないときは null
     */
    public function status(int $wentymd, int $wenthms, string $kokcd, int $wno): ?int
    {
        try {
            $r = DB::connection(self::CONN)->selectOne(
                'SELECT ustatus FROM web_mousikomi WHERE wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd AND wno = :wno',
                ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd, 'wno' => $wno],
            );
        } catch (\Throwable $e) {
            Log::warning('Web予約の申込の状態を読めない', ['error' => $e->getMessage()]);

            return null;
        }

        return $r === null ? 0 : (int) $r->ustatus;
    }

    /** 書いてよい環境か */
    public function canWrite(): bool
    {
        return (bool) config('kikan.allow_write') && (bool) config('webyoyaku.allow_write');
    }

    /** 申込の状態をキャンセル（ustatus = 1）にする（現行と同じ）。書いた行の数を返す */
    public function cancel(int $wentymd, int $wenthms, string $kokcd, int $wno): int
    {
        return DB::connection(self::CONN)->update(
            'UPDATE web_mousikomi SET ustatus = 1 WHERE wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd AND wno = :wno',
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd, 'wno' => $wno],
        );
    }
}
