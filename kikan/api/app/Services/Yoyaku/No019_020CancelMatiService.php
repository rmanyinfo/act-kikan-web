<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

use App\Repositories\Yoyaku\No019_020CancelMatiRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;

/**
 * キャンセル待ちの共通の処理（現行 FormCancelMatiNyuryoku・FormCancelMatiSyokai の GetSiyouh・CheckYoyaku・GetCancelMatisu）
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
 */
class No019_020CancelMatiService
{
    public function __construct(
        private readonly No019_020CancelMatiRepository $repo,
        private readonly No008ShisetuYoyakuRepository $y8,
    ) {
    }

    /**
     * 使用時間帯（現行 GetSiyouh）：午前・午後・夜間 → 時間帯１・２
     *
     * @return array{0: string, 1: string}
     */
    public static function siyouh(bool $gozen, bool $gogo, bool $yakan): array
    {
        return match (true) {
            $gozen && $gogo && $yakan => ['Z', ''],
            $gozen && $gogo => ['A', 'P'],
            $gogo && $yakan => ['P', 'N'],
            $gozen => ['A', ''],
            $gogo => ['P', ''],
            $yakan => ['N', ''],
            default => ['', ''],
        };
    }

    /**
     * その日・施設・部屋の予約（現行 CheckYoyaku の checkTable）
     *   その部屋 → その部屋を分けた部屋（buncd01〜30）→ その部屋を含む部屋 の順に読んで足す（現行 LoadInsertDataTable）
     *
     * @return list<array<string, mixed>>
     */
    public function yoyakuRows(int $siyoub, string $sisecd, string $heyacd): array
    {
        $rows = $this->repo->checkYoyaku($siyoub, $sisecd, $heyacd);
        $b = $this->y8->bunkatu($sisecd, $heyacd);
        for ($i = 1; $i <= 30; $i++) {
            $cd = (string) ($b[sprintf('buncd%02d', $i)] ?? '');
            if ($cd !== '') {
                array_push($rows, ...$this->repo->checkYoyaku($siyoub, $sisecd, $cd));
            }
        }
        foreach ($this->y8->bunkatuList($sisecd) as $row) {
            for ($i = 1; $i <= 30; $i++) {
                if ((string) ($row[sprintf('buncd%02d', $i)] ?? '') === $heyacd) {
                    array_push($rows, ...$this->repo->checkYoyaku($siyoub, $sisecd, (string) $row['heyacd']));
                }
            }
        }

        return $rows;
    }

    /**
     * 時間帯が重なる予約のうち、最後に見つかったもの（現行 CheckYoyaku の For Each。最後に当てはまった行の値が残る）
     *   予約が 1 件もなければ null。予約はあるが時間帯が重ならなければ年度・連番・枝番が 0 のもの
     *
     * @param list<array<string, mixed>> $rows
     * @return array{ynendo: int, yrenbn: int, yoyeda: int, dankai: string}|null
     */
    public static function lastMatch(array $rows, string $h1, string $h2): ?array
    {
        if ($rows === []) {
            return null;
        }
        $s1 = $h1 === '' ? '-' : $h1;
        $s2 = $h2 === '' ? '-' : $h2;
        $hit = ['ynendo' => 0, 'yrenbn' => 0, 'yoyeda' => 0, 'dankai' => ''];
        foreach ($rows as $r) {
            $a = (string) ($r['使用時間帯１'] ?? '');
            $b = (string) ($r['使用時間帯２'] ?? '');
            if ($s1 === 'Z' || $a === $s1 || $b === $s1 || $a === $s2 || $b === $s2 || $a === 'Z') {
                $hit = ['ynendo' => (int) $r['予約年度'], 'yrenbn' => (int) $r['予約連番'], 'yoyeda' => (int) $r['予約枝番'], 'dankai' => (string) $r['段階']];
            }
        }

        return $hit;
    }

    /**
     * 同じ日・施設・部屋で時間帯が重なるキャンセル待ちの数（現行 GetCancelMatisu。時間帯１が空のときの「-」は時間帯２だけ）
     */
    public function matiCount(int $siyoub, string $sisecd, string $heyacd, string $h1, string $h2): int
    {
        $s2 = $h2 === '' ? '-' : $h2;
        $n = 0;
        foreach ($this->repo->sameRoom($siyoub, $sisecd, $heyacd) as $r) {
            $a = (string) ($r['使用時間帯１'] ?? '');
            $b = (string) ($r['使用時間帯２'] ?? '');
            if ($a === $h1 || $b === $h1 || $a === $s2 || $b === $s2 || $a === 'Z') {
                $n++;
            }
        }

        return $n;
    }
}
