<?php

declare(strict_types=1);

namespace App\Services\Common\Ryokin;

/**
 * 土日祝の判定・複合利用の判定・予約詳細の休日区分（現行 ModuleSyukubiHantei・ModuleHukugoHantei と、
 * FormShisetuYoyakuSyosai の 2029/10/01 までの複数日の扱い）
 *
 * DB は読まない（カレンダの行・同じ予約の詳細の行は呼ぶ側が渡す）。
 * 2026-12-02 古屋さん依頼「料金計算の共通部分」（docs/解析/料金計算.md 2 章）
 */
final class HanteiService
{
    /** 土日祝料金率を使う施設（展示イベントホール・大ホール・中ホール） */
    private const TEKI_SISECD = ['11', '02', '01'];

    /** 展示イベントホール */
    public const TENJ = '11';

    /** 複数日の扱いが変わる日（この日より前は、展示イベントホールの複数日を平日扱い） */
    public const FUKUSUBI_KIRIKAE = 20291001;

    /** 複合利用になる部屋（施設・部屋） */
    private const HUKUGO_HEYA = [['02', '0002'], ['02', '0004'], ['01', '0001'], ['03', '0003']];

    /**
     * 現行 ModuleSyukubiHantei.CHK_SEC
     *
     * @param array<string, mixed>|null $calendar m_calendar の行（施設・年月）。無ければ null → RET 9
     * @return array{RET: int, DAYKBN: int, TEKIKBN: int}
     */
    public static function syukubi(?array $calendar, string $sisecd, int $ymd): array
    {
        if ($calendar === null) {
            return ['RET' => 9, 'DAYKBN' => 0, 'TEKIKBN' => 0];
        }
        $dd = sprintf('%02d', $ymd % 100);
        if ((int) $dd < 1 || (int) $dd > 31) {
            return ['RET' => 1, 'DAYKBN' => 0, 'TEKIKBN' => 0];
        }
        if ((int) ($calendar["kyukan{$dd}"] ?? 0) === 1) {
            $day = 3;
        } else {
            $toubi = (int) ($calendar["toubi{$dd}"] ?? 0);
            $sitei = (string) ($calendar["sitei{$dd}"] ?? '');
            $day = ($toubi !== 1 && $toubi !== 7 && $sitei !== '#') ? 1 : 2;
        }
        $teki = (in_array($sisecd, self::TEKI_SISECD, true) && $day === 2) ? 1 : 0;

        return ['RET' => 0, 'DAYKBN' => $day, 'TEKIKBN' => $teki];
    }

    /**
     * 現行 ModuleHukugoHantei.MAIN_SEC
     *
     * 展示イベントホールの詳細で、同じ予約・同じ使用日に、取消・キャンセル待ちでない決まった部屋の詳細があれば複合利用（区分 1）。
     *
     * @param list<array<string, mixed>> $syosai 同じ予約の詳細（yoyeda 順）
     * @return array{RET: int, OUTHKBN: int, OUTHRITU: int}
     */
    public static function hukugo(array $syosai, int $yoyeda, int $ymd, string $sisecd, int $hukugo1): array
    {
        if ($sisecd !== self::TENJ) {
            return ['RET' => 0, 'OUTHKBN' => 0, 'OUTHRITU' => 0];
        }
        foreach ($syosai as $r) {
            if ((int) $r['yoyeda'] === $yoyeda || (int) $r['siyoub'] !== $ymd || (int) $r['kyaflg'] !== 0 || (int) $r['torflg'] !== 0) {
                continue;
            }
            foreach (self::HUKUGO_HEYA as [$s, $h]) {
                if ((string) $r['sisecd'] === $s && (string) $r['heyacd'] === $h) {
                    return ['RET' => 0, 'OUTHKBN' => 1, 'OUTHRITU' => $hukugo1];
                }
            }
        }

        return ['RET' => 0, 'OUTHKBN' => 0, 'OUTHRITU' => 0];
    }

    /**
     * 予約詳細の休日区分（現行 FormShisetuYoyakuSyosai：TEKIKBN と、2029/10/01 より前の複数日の扱い）
     *
     * 使用日が 2029/10/01 より前で土日祝料金率を使う日でも、同じ予約の展示イベントホールの詳細（自分以外、キャンセル待ちでなく
     * 取消でない）が別の日にあれば 0（平日扱い）にする。
     *
     * @param list<array<string, mixed>> $tenj 同じ予約の展示イベントホールの詳細（yoyeda 順）
     */
    public static function kyukbn(int $tekikbn, int $ymd, array $tenj, int $yoyeda): int
    {
        if ($ymd >= self::FUKUSUBI_KIRIKAE || $tekikbn !== 1) {
            return $tekikbn;
        }
        $kyuymd = 0;
        foreach ($tenj as $r) {
            if ((int) $r['kyaflg'] !== 0 || ! in_array((int) $r['torflg'], [0, 1], true) || (int) $r['yoyeda'] === $yoyeda) {
                continue;
            }
            if ($kyuymd === 0) {
                $kyuymd = (int) $r['siyoub'];
            }
            if ((int) $r['siyoub'] !== $kyuymd) {
                return 0;
            }
        }
        if ($kyuymd !== 0 && $ymd !== $kyuymd) {
            return 0;
        }

        return $tekikbn;
    }
}
