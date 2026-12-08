<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

use App\Repositories\WebYoyaku\Batch\No093KokyakuSyncKikanRepository;
use App\Repositories\WebYoyaku\Batch\No093KokyakuSyncWebRepository;

/**
 * No.93 顧客同期（現行 Web管理バッチ他/顧客同期/CusSyncProg の FrmMain.vb）
 *
 * 基幹の顧客（m_kokyaku・担当者 1 番）を Web予約の会員（web_kokyaku）に合わせる。向きは基幹 → Web だけ。
 *   1 基幹 DB の web_kokyaku（Web予約の会員の写し）を全部消し、Web予約の会員を全部写す（パスワードも。現行のまま）
 *   2 基幹にあって Web に無い顧客を、会員に足す（パスワードは空）
 *   3 名前漢字・カナ・メール・電話のどれかが違う会員を、基幹の値で上書きする
 *   4 基幹に無い（削除済みの）顧客を、会員から消す
 *
 * 現行と変えた所（2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」）：
 *   ・1 回分を 1 つのトランザクションにした（Web予約 DB の中で基幹 DB。基幹（写し）を確定 → Web予約を確定）。
 *   ・2〜4 の差は、現行は基幹 DB で写しと JOIN して出していた。Web版は同じ比べ方を PHP で行う（--dry-run で基幹に書かずに差を出せるように）。
 *     「違う」は SQL の <> と同じ：どちらかが NULL の項目は違うと見ない（担当者 1 番が無い顧客は、メール・電話では上書きされない＝現行のくせ 2）。
 */
class No093KokyakuSyncService
{
    /** 比べる項目（現行 3 の WHERE） */
    private const COLS = ['kokkj', 'kokkn', 'mail1_1', 'daitel'];

    public function __construct(
        private readonly No093KokyakuSyncWebRepository $web,
        private readonly No093KokyakuSyncKikanRepository $kikan,
    ) {
    }

    /** 1 回分の処理（現行 CusSyncProg の FrmMain） */
    public function run(BatchLog $log, bool $dry): void
    {
        $webRows = $this->web->readAll();
        $kokyaku = $this->kikan->kokyaku();
        [$add, $upd, $del] = self::diff($webRows, $kokyaku);
        $log->info(sprintf('会員 %d 件・基幹の顧客（削除していないもの）%d 件 → 足す %d・上書き %d・消す %d',
            count($webRows), count($kokyaku), count($add), count($upd), count($del)));
        // 顧客の中身はログに出さない（顧客 CD だけ。多いときは先頭 20 件）
        foreach (['足す' => array_column($add, 'kokcd'), '上書き' => array_column($upd, 'kokcd'), '消す' => $del] as $what => $cds) {
            if ($cds !== []) {
                $log->info("{$what}：" . implode(',', array_slice($cds, 0, 20)) . (count($cds) > 20 ? ' ほか ' . (count($cds) - 20) . ' 件' : ''));
            }
        }

        if ($dry) {
            $log->info('（dry-run）基幹の写し（web_kokyaku）を ' . count($webRows) . ' 件で作り直し、上の足す・上書き・消すを Web予約に書く');

            return;
        }

        $this->web->tx(function () use ($webRows, $add, $upd, $del) {
            $this->kikan->tx(function () use ($webRows, $add, $upd, $del) {
                $this->kikan->deleteCopy();
                foreach ($webRows as $k) {
                    $this->kikan->insertCopy($k);
                }
                foreach ($add as $k) {
                    $this->web->insert($k);
                }
                foreach ($upd as $k) {
                    $this->web->update($k);
                }
                foreach ($del as $cd) {
                    $this->web->delete($cd);
                }
            });
        });
        $log->info('書きました');
    }

    /**
     * 現行 2〜4 の差を出す（写しとの JOIN と同じ結果）
     *
     * @param list<array<string, mixed>> $webRows 会員（＝写し）
     * @param list<array<string, mixed>> $kokyaku 基幹の顧客（担当者 1 番が 2 人いる顧客は 2 行。現行の JOIN と同じ）
     * @return array{0:list<array<string, mixed>>, 1:list<array<string, mixed>>, 2:list<string>} 足す・上書き・消す顧客 CD
     */
    public static function diff(array $webRows, array $kokyaku): array
    {
        /** @var array<string, list<array<string, mixed>>> $byCd */
        $byCd = [];
        foreach ($webRows as $w) {
            $byCd[(string) $w['kokcd']][] = $w;
        }
        $active = [];
        $add = [];
        $upd = [];
        foreach ($kokyaku as $m) {
            $cd = (string) $m['kokcd'];
            $active[$cd] = true;
            if (! isset($byCd[$cd])) {
                $add[] = $m;
                continue;
            }
            foreach ($byCd[$cd] as $w) {
                if (self::differs($m, $w)) {
                    $upd[] = $m;
                    break;
                }
            }
        }
        $del = [];
        foreach ($webRows as $w) {
            if (! isset($active[(string) $w['kokcd']])) {
                $del[] = (string) $w['kokcd'];
            }
        }

        return [$add, $upd, $del];
    }

    /**
     * SQL の「a <> b OR …」が真になるか。NULL が混ざる項目は「違う」にならない
     *
     * @param array<string, mixed> $m
     * @param array<string, mixed> $w
     */
    private static function differs(array $m, array $w): bool
    {
        foreach (self::COLS as $c) {
            if ($m[$c] !== null && $w[$c] !== null && (string) $m[$c] !== (string) $w[$c]) {
                return true;
            }
        }

        return false;
    }
}
