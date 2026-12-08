<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

use App\Repositories\WebYoyaku\Batch\No091_092AkisuuKikanRepository;
use App\Repositories\WebYoyaku\Batch\No091_092AkisuuWebRepository;
use Carbon\CarbonImmutable;

/**
 * No.91 空き状況更新・No.92 空き状況前後更新（現行 Web管理バッチ他/空き状況更新/ResInfCnvProc・空き状況前後更新/ResInfCnvBAProc の FrmMain.vb）
 *
 * 直前割引（DC）の空き室数 web_akisuu を、基幹の予約状況（施設 21・部屋 3001〜3005 の空いている部屋の数）から作る。
 *   No.91 rebuild：明日〜7 日後を全部作り直す。未処理の直前割引の申込があれば何もしない（現行 2019-08-20 からの仕様）。
 *                  No.21 直前割引予約管理の「現在数で更新」もこれを呼ぶ（Web管理に画面を作るとき）。
 *   No.92 shift：今日以前を消し、7 日後の行を作り直す。明日〜6 日後（手で直した数）はさわらない。
 * 同じ表を作るので、コマンドは 2 本でもロックは同じ名前（akisuu）にして重ねて動かさない。
 *
 * 現行と変えた所（2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」）：
 *   ・1 回分を 1 つのトランザクションにした（現行は消したあとで落ちると web_akisuu が空のまま＝DC が全部 × になった）。
 *   ・SQL はバインド（No.91 の未処理チェックが PostgreSQL 15 から文法エラーになる件もこれで直る）。
 *   ・数えるのは 1 本の SELECT（午前・午後・夜をまとめて）。書く数は現行と同じ。
 */
class No091_092AkisuuService
{
    /** 作る日数（明日〜7 日後） */
    private const DAYS = 7;

    public function __construct(
        private readonly No091_092AkisuuWebRepository $web,
        private readonly No091_092AkisuuKikanRepository $kikan,
    ) {
    }

    /** No.91：明日〜7 日後を作り直す（現行 ResInfCnvProc） */
    public function rebuild(BatchLog $log, bool $dry, CarbonImmutable $today): void
    {
        $t = (int) $today->format('Ymd');
        $dc = $this->web->dcMisyori($t);
        if ($dc > 0) {
            // 未処理の直前割引の申込がある間は、作り直すと受けた分の数がずれるので何もしない（現行のまま）
            $log->info("未処理の直前割引の申込が {$dc} 件あるため、作り直しません");

            return;
        }

        $days = [];
        for ($i = 1; $i <= self::DAYS; $i++) {
            $days[] = (int) $today->addDays($i)->format('Ymd');
        }
        // 数える範囲は今日〜7 日後（現行のまま。今日の行は作らないので、今日の数は書かれない）
        $cnt = $this->kikan->akiCnt($t, (int) $today->addDays(self::DAYS)->format('Ymd'));

        $this->apply($log, $dry, '全部消して ' . $days[0] . '〜' . end($days) . ' を作り直す', function () use ($days, $cnt) {
            $this->web->deleteAll();
            foreach ($days as $d) {
                $this->web->insert($d);
                $this->writeCnt($d, $cnt);
            }
        });
        $this->logCnt($log, $days, $cnt);
    }

    /** No.92：今日以前を消し、7 日後を作り直す（現行 ResInfCnvBAProc） */
    public function shift(BatchLog $log, bool $dry, CarbonImmutable $today): void
    {
        $t = (int) $today->format('Ymd');
        $d7 = (int) $today->addDays(self::DAYS)->format('Ymd');
        $cnt = $this->kikan->akiCnt($d7, $d7);

        $this->apply($log, $dry, "{$t} 以前を消し、{$d7} を作り直す", function () use ($log, $t, $d7, $cnt) {
            $n = $this->web->deleteMade($t);
            $log->info("{$t} 以前の行を {$n} 行消しました");
            $this->web->deleteDay($d7);
            $this->web->insert($d7);
            $this->writeCnt($d7, $cnt);
        });
        $this->logCnt($log, [$d7], $cnt);
    }

    /** @param array<int, array{0:int,1:int,2:int}> $cnt */
    private function writeCnt(int $d, array $cnt): void
    {
        // 空いている部屋が無い時間帯・予約状況の行が無い日は 0 のまま（現行は行が返らないので書かなかった）
        if (isset($cnt[$d])) {
            $this->web->updateCnt($d, ...$cnt[$d]);
        }
    }

    /** 1 回分を 1 つのトランザクションで書く。dry-run なら書かずにログに出す */
    private function apply(BatchLog $log, bool $dry, string $what, callable $fn): void
    {
        if ($dry) {
            $log->info('（dry-run）' . $what);

            return;
        }
        $this->web->tx($fn);
        $log->info($what . '：書きました');
    }

    /**
     * @param list<int>                              $days
     * @param array<int, array{0:int,1:int,2:int}>   $cnt
     */
    private function logCnt(BatchLog $log, array $days, array $cnt): void
    {
        $parts = array_map(static fn (int $d) => $d . '=' . implode('/', $cnt[$d] ?? [0, 0, 0]), $days);
        $log->info('空き室数（午前/午後/夜）：' . implode(' ', $parts));
    }
}
