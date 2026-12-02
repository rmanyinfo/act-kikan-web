<?php

declare(strict_types=1);

namespace App\Services\Common\Ryokin;

/**
 * VB.NET と同じ丸め・切り捨て（料金計算を現行と1円もずれずに移すための部品）
 *
 *   CInt(x)        … 偶数への丸め（0.5 は近い偶数へ）。整数のときはそのまま
 *   Math.Floor(x)  … 切り下げ
 *   Math.Ceiling(x)… 切り上げ
 *   Fix(x)         … 0 の方向へ切り捨て
 *   a \ b          … 整数の割り算（0 の方向へ切り捨て）
 *   Math.Pow(10,-1)… 0.1（「× 0.1 → Floor → / 0.1」の形のまま使う。10 で割る形に変えると誤差で結果が変わることがある）
 *
 * PHP の round() は内部で事前の丸めをするため、2進の値そのもので判定するよう自前で書いている。
 * 2026-12-02 古屋さん依頼「料金計算の共通部分」（docs/解析/料金計算.md 3-5）
 */
final class VbMath
{
    /** Math.Pow(10, -1) */
    public const P = 0.1;

    /** CInt：偶数への丸め */
    public static function cint(int|float $x): int
    {
        if (is_int($x)) {
            return $x;
        }
        $f = floor($x);
        $d = $x - $f; // |x| < 2^52 なら誤差なく求まる
        if ($d > 0.5) {
            $f += 1.0;
        } elseif ($d === 0.5) {
            // ちょうど半分：偶数の方へ
            if (fmod($f, 2.0) !== 0.0) {
                $f += 1.0;
            }
        }

        return (int) $f;
    }

    /** Math.Floor（整数のときはそのまま） */
    public static function floor(int|float $x): int|float
    {
        return is_int($x) ? $x : floor($x);
    }

    /** Math.Ceiling（整数のときはそのまま） */
    public static function ceil(int|float $x): int|float
    {
        return is_int($x) ? $x : ceil($x);
    }

    /** Fix：0 の方向へ切り捨て */
    public static function fix(int|float $x): int|float
    {
        if (is_int($x)) {
            return $x;
        }

        return $x < 0 ? ceil($x) : floor($x);
    }

    /** a \ b：整数の割り算 */
    public static function idiv(int $a, int $b): int
    {
        return intdiv($a, $b);
    }
}
