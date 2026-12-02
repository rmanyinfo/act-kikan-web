<?php

declare(strict_types=1);

namespace App\Services\Common\Ryokin;

use DateTimeImmutable;

/**
 * ペナルティ料の計算（現行 Act.Yoyaku.SubModule.ModulePenaCalc を移したもの）
 *
 * 現行の呼ばれ方（FormShisetuYoyakuSyosai）：
 *   ・入力チェックのとき（「ペナルティ」にチェック、許可日あり、ペナルティ料を手で変えていない）に INCHGKBN 1 で呼び、
 *     「計算結果 ＋ 今のペナルティ料」を画面のペナルティ料に出す
 *   ・登録のときは INCHGKBN 2 で呼ぶが、2 では計算しない（OUTPENAR は 0）。画面のペナルティ料がそのまま保存される
 *
 * 計算（INCHGKBN 1 のとき）：
 *   ・部屋の時間区分（m_heya.timkbn。日付による切替はしない。施設03・部屋0003 は 1 として扱う）
 *   ・時間区分 1：使用日まで（今から使用日の 0 時までの日数を切り捨て。1月4日は＋5）が 7 日以内なら、基準料（skijyr）全額
 *   ・時間区分 2：使用日の3か月前～1か月前は「使用料 × 減免 × 30%」を出すが、続けて「形態率で計算」で上書きする。
 *     現行は形態率を一時的な配列に入れていて元の変数に戻らないため、形態率は 0 のままで、結果は 0 になる。
 *     さらに3つ目の時間帯（夜間）と同じ時間帯の形態があると、配列の範囲外で例外になる（このクラスでは RET 1）。
 *   ・時間区分 3：計算しない（0）
 *   （確認事項 15：時間区分 2 のペナルティが 0 になる件）
 *
 * 2026-12-02 古屋さん依頼「料金計算の共通部分（ペナルティ）」
 */
final class PenaCalc
{
    private const CONG_S = '03';
    private const CONG_H = '0003';

    /**
     * @param array<string, mixed> $kyotu   f_yoyakukyotu（genmri を使う）
     * @param array<string, mixed> $syosai  f_yoyakusyosai の1行
     * @param array<string, mixed> $heya    m_heya
     * @param array<string, int>   $hs      m_heyashiyoryo
     * @return array{RET: int, OUTPENAR: int}
     */
    public static function main(int $chgkbn, array $kyotu, array $syosai, array $heya, array $hs, DateTimeImmutable $now): array
    {
        if ($chgkbn !== 1 || (int) $syosai['yoyeda'] === 0) {
            return ['RET' => 0, 'OUTPENAR' => 0];
        }
        $timkbn = (int) ($heya['timkbn'] ?? 0);
        if ((string) $syosai['sisecd'] === self::CONG_S && (string) $syosai['heyacd'] === self::CONG_H) {
            $timkbn = 1;
        }

        $penar = 0;
        $siyoub = DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', (int) $syosai['siyoub']));
        if ($siyoub === false) {
            return ['RET' => 1, 'OUTPENAR' => 0];
        }

        if ($timkbn === 1) {
            // DateDiff(DateInterval.Day, Now, 使用日)：経過時間の日数を 0 の方へ切り捨て
            $kikan = (int) VbMath::fix(($siyoub->getTimestamp() - $now->getTimestamp()) / 86400);
            if ((int) $now->format('n') === 1 && (int) $now->format('j') === 4) {
                $kikan += 5;
            }
            if ($kikan <= 7) {
                $penar = (int) $syosai['skijyr'];
            }
        } elseif ($timkbn === 2) {
            $r1 = trim((string) $syosai['ryoh1']);
            $r2 = trim((string) $syosai['ryoh2']);
            $r3 = trim((string) $syosai['ryoh3']);
            $wk1 = self::addMonths($siyoub, -3);
            $wk2 = self::addMonths($siyoub, -1);
            // 使用料の表
            $ymd = (int) $syosai['siyoub'];
            $t = $ymd >= (int) ($hs['tekib2'] ?? 0) ? ($ymd >= (int) ($hs['tekib3'] ?? 0) ? ($ymd >= (int) ($hs['tekib4'] ?? 0) ? 4 : 3) : 2) : 1;
            $tb = static function () use ($hs, $t, $r1, $r2, $r3): array {
                $g = static fn (string $k): int => (int) ($hs["{$k}{$t}1"] ?? 0);

                return match (true) {
                    $r1 === 'A' && $r2 === '' && $r3 === '' => [$g('aryo'), 0, 0],
                    $r1 === 'P' && $r2 === '' && $r3 === '' => [$g('pryo'), 0, 0],
                    $r1 === 'N' && $r2 === '' && $r3 === '' => [$g('nryo'), 0, 0],
                    $r1 === 'Z' && $r2 === '' && $r3 === '' => [$g('zryo'), 0, 0],
                    $r1 === 'A' && $r2 === 'P' && $r3 === '' => [$g('aryo'), $g('pryo'), 0],
                    $r1 === 'P' && $r2 === 'N' && $r3 === '' => [$g('pryo'), $g('nryo'), 0],
                    $r1 === 'A' && $r2 === 'P' && $r3 === 'N' => [$g('aryo'), $g('pryo'), $g('nryo')],
                    default => [0, 0, 0],
                };
            };
            $genmri = (int) $syosai['genmri'] === 0 ? 100 - (int) ($kyotu['genmri'] ?? 0) : 100 - (int) $syosai['genmri'];
            $one = in_array($r1, ['A', 'P', 'N', 'Z'], true) && $r2 === '' && $r3 === '';
            $two = ($r1 === 'A' && $r2 === 'P' && $r3 === '') || ($r1 === 'P' && $r2 === 'N' && $r3 === '');
            $three = $r1 === 'A' && $r2 === 'P' && $r3 === 'N';

            // KEISAN1_SEC：3か月前 < 今 ≦ 1か月前
            if ($wk1 < $now && $wk2 >= $now) {
                [$a, $b, $c] = $tb();
                if ($one) {
                    $penar = VbMath::cint($a * $genmri * 0.3 / 100);
                } elseif ($two) {
                    $penar = VbMath::cint(($a + $b) * $genmri * 0.3 / 100);
                } elseif ($three) {
                    $penar = VbMath::cint(($a + $b + $c) * $genmri * 0.3 / 100);
                }
            }
            // KEISAN2_SEC：3か月前 < 今 ≦ 使用日（形態率が 0 のまま → 0）
            if ($wk1 < $now && $siyoub >= $now) {
                if (self::keitaiThrows($syosai, $r1, $r2, $r3)) {
                    return ['RET' => 1, 'OUTPENAR' => 0];
                }
                if ($one || $two || $three) {
                    $penar = 0;
                }
            }
        }

        return ['RET' => 0, 'OUTPENAR' => $penar];
    }

    /** VB の DateAdd(DateInterval.Month, n, d)：月末を超える日はその月の末日にする（PHP の modify は翌月へずれる） */
    private static function addMonths(DateTimeImmutable $d, int $n): DateTimeImmutable
    {
        $first = $d->modify('first day of this month')->modify(sprintf('%+d months', $n));
        $day = min((int) $d->format('j'), (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
    }

    /**
     * 現行 KEITAI_EDT_SEC → KEITAI_SET_SEC → KEITAn_EDT_SEC で、3つ目の時間帯の形態率を入れようとして例外になるか
     * （WK2_RYOH2 は呼ぶたびに戻さないので、前の形態の値が残る）
     *
     * @param array<string, mixed> $s
     */
    private static function keitaiThrows(array $s, string $r1, string $r2, string $r3): bool
    {
        $v = static fn (string $k): string => trim((string) ($s[$k] ?? ''));
        $honh1 = $v('honh1');
        $honh2 = $v('honh2');
        if ($v('junbih') === '' && $v('rihah1') === '' && $v('rihah2') === '' && $honh1 === '' && $honh2 === '' && $v('tekyoh') === '' && $v('sueokih') === '') {
            $honh1 = $v('ryoh1');
            $honh2 = $v('ryoh2');
        }
        $w2r1 = '';
        $w2r2 = '';
        $calls = [['r1', $v('junbih')], ['r1', $v('rihah1')], ['r2', $v('rihah2')], ['r1', $honh1], ['r2', $honh2], ['r1', $v('tekyoh')], ['r1', $v('sueokih')]];
        foreach ($calls as [$which, $val]) {
            if ($which === 'r1') {
                $w2r1 = $val;
            } else {
                $w2r2 = $val;
            }
            if ($w2r1 === '') {
                continue;
            }
            if ($r3 !== '' && ($r3 === $w2r1 || $r3 === $w2r2)) {
                return true; // WK_KEITAI(3) は配列の範囲外
            }
        }

        return false;
    }
}
