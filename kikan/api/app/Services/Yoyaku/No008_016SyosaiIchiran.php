<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

/**
 * No.8 施設予約・No.16 見積作成の「予約詳細の一覧」の行の作り方（2 画面で同じもの）
 *
 * 2026-12-08 ソース整理：No008ShisetuYoyakuController・No016MitumoriSakuseiController に同じ並びで書いてあったのをここにまとめた。
 * 中身は前のまま（違うのはメモの列だけなので、呼ぶ側で決めて渡す）。
 */
final class No008_016SyosaiIchiran
{
    /**
     * 予約詳細（現行 ReadYoyaku の一覧の 1 行）を、画面の一覧の行にする
     *
     * @param array<string, mixed> $r
     * @param string $memo メモの列（No.8 は台帳メモの有無の印、No.16 は予約詳細の印のまま）
     * @return array<string, mixed>
     */
    public static function row(array $r, string $memo): array
    {
        return [
            'eda' => (string) $r['枝番'], 'yoyeda' => (int) $r['処理枝番'],
            'sisecd' => trim((string) $r['施設コード']), 'sisenm' => (string) ($r['使用施設'] ?? ''),
            'heyacd' => trim((string) $r['部屋コード']), 'heyanm' => (string) ($r['使用部屋'] ?? ''),
            'siyou' => (string) $r['使用日'], 'siyoub' => (int) $r['処理日付'], 'youbi' => (string) ($r['曜日'] ?? ''),
            'h1' => trim((string) ($r['時間帯1'] ?? '')), 'h2' => trim((string) ($r['時間帯2'] ?? '')),
            'sta' => (string) ($r['開始時刻'] ?? ''), 'end' => (string) ($r['終了時刻'] ?? ''),
            'torflg' => (int) $r['取消'], 'torDisp' => (string) $r['表示取消'], 'biko' => (string) ($r['備考'] ?? ''),
            'uchi' => (string) $r['打合'], 'syo' => (string) $r['諸室'], 'bih' => (string) $r['備品'], 'zatu' => (string) $r['雑収'],
            'ryo' => trim((string) ($r['使用料'] ?? '')), 'memo' => $memo, 'can' => (string) $r['キャン中'], 'work' => false,
        ];
    }

    /**
     * 作業用の詳細（現行 btnNew_Click で一覧に足す行）を足して、処理枝番の順に並べる
     *   この予約番号のもので、一覧にまだ無い処理枝番だけ。打合・諸室・備品・雑収・メモ・キャン中は空、使用料は 0
     *
     * @param list<array<string, mixed>> $syosai row() で作った行
     * @param iterable<array<string, mixed>> $work 作業用の詳細（読まないときは空）
     * @return array{0: list<array<string, mixed>>, 1: bool} 一覧と、作業用の詳細を足したか
     */
    public static function addWork(array $syosai, iterable $work, int $yn, int $yr): array
    {
        $hasWork = false;
        $have = array_column($syosai, 'yoyeda');
        $youbi = ['日', '月', '火', '水', '木', '金', '土'];
        foreach ($work as $w) {
            if ((int) $w['ynendo'] !== $yn || (int) $w['yrenbn'] !== $yr || in_array((int) $w['yoyeda'], $have, true)) {
                continue;
            }
            $d = (int) $w['siyoub'];
            $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $d));
            $hasWork = true;
            $syosai[] = [
                'eda' => sprintf('%03d', (int) $w['yoyeda']), 'yoyeda' => (int) $w['yoyeda'],
                'sisecd' => trim((string) $w['sisecd']), 'sisenm' => (string) ($w['sisenm'] ?? ''),
                'heyacd' => trim((string) $w['heyacd']), 'heyanm' => (string) ($w['heyanm'] ?? ''),
                'siyou' => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100), 'siyoub' => $d,
                'youbi' => $dt === false ? '' : $youbi[(int) $dt->format('w')],
                'h1' => trim((string) $w['siyouh1']), 'h2' => trim((string) $w['siyouh2']),
                'sta' => (string) $w['statim'], 'end' => (string) $w['endtim'],
                'torflg' => (int) $w['torflg'], 'torDisp' => '', 'biko' => '',
                'uchi' => '', 'syo' => '', 'bih' => '', 'zatu' => '', 'ryo' => '0', 'memo' => '', 'can' => '', 'work' => true,
            ];
        }
        usort($syosai, static fn ($a, $b) => $a['yoyeda'] <=> $b['yoyeda']);

        return [$syosai, $hasWork];
    }

    /**
     * 使用開始日・終了日の表示（現行 btnNew_Click：詳細を足したら一覧の取消でない詳細の最小・最大。足していなければ読込のとき）
     *
     * @param list<array<string, mixed>> $syosai
     * @return array{0:int,1:int}
     */
    public static function staEndDisp(array $syosai, bool $hasWork, int $sta, int $end): array
    {
        if (! $hasWork) {
            return [$sta, $end];
        }
        $s = 0;
        $e = 0;
        foreach ($syosai as $r) {
            if ((int) $r['torflg'] === 2) {
                continue;
            }
            $d = (int) $r['siyoub'];
            $s = $s === 0 || $d < $s ? $d : $s;
            $e = $d > $e ? $d : $e;
        }

        return $s === 0 ? [$sta, $end] : [$s, $e];
    }
}
