<?php

declare(strict_types=1);

namespace App\Services\Common\Nyukin;

/**
 * 入金の振り分け（現行 FormSeikyuNyuryoku.FuncNyukinDataSet・FuncNyukinTouroku の計算の部分）
 *
 * 入金額を、請求の内訳ごとの「請求額 − 入金済額」に順に当てる。DB は読まない（呼ぶ側が渡す）。
 * 現行のくせ（施設がもう入金済みのときの Stop、取消入金の備品の残金の扱いなど）は、そのまま再現する。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
 */
class NyukinFuriwake
{
    /** 2025-10-21 からサポートサービスを最初に当てる（それより前は最後） */
    public const SUPPORT_FIRST_FROM = 20251021;

    /**
     * @param array<string, mixed> $s 請求（f_seikyu の行。入金済額は入金の前の値）
     * @param array{ae:int,bf:int,cg:int,dh:int} $chos 請求明細の調整額（bisykb A・E／B・F／C・G／D・H の使用料の合計）
     * @param array<string, mixed>|null $orig 取消入金で取消理由があるとき、備考の入金番号の入金（無ければ null）
     * @return array{siskin:int,syokin:int,bihkin:int,reikin:int,takin:int,sazukin:int}
     */
    public static function calc(array $s, array $chos, int $gokkin, int $torkbn, ?array $orig, bool $supportFirst = true): array
    {
        $i = static fn (string $k) => (int) ($s[$k] ?? 0);
        $sisekin = $i('kijuns') + $i('chokas') + $chos['ae'];
        $syoskin = $i('syosis') + $i('syoencho') + $chos['bf'];
        $bihins = $i('bihins') + $chos['cg'];
        $sonots = $i('sonots') + $chos['dh'];
        $o = ['siskin' => 0, 'syokin' => 0, 'bihkin' => 0, 'reikin' => 0, 'takin' => 0, 'sazukin' => 0];
        $zan = $gokkin;

        if ($gokkin >= 0) {
            // 入金：請求額 − 入金済額 を順に当てる
            $take = static function (int $seikyu, int $nyukin) use (&$zan): int {
                $kin = $seikyu - $nyukin;
                if ($kin >= $zan) {
                    $r = $zan;
                    $zan = 0;

                    return $r;
                }
                $zan -= $kin;

                return $kin;
            };
            if ($supportFirst && $zan > 0 && $i('ssryo') > $i('ssrn')) {
                $o['sazukin'] = $take($i('ssryo'), $i('ssrn'));
            }
            // 施設は残金が 0 でも見る。施設がもう入金済みのとき、現行は Stop（確認事項 17：止めずに先へ）
            if ($sisekin > $i('sisetn')) {
                $o['siskin'] = $take($sisekin, $i('sisetn'));
            }
            if ($zan > 0 && $syoskin > $i('syosin')) {
                $o['syokin'] = $take($syoskin, $i('syosin'));
            }
            if ($zan > 0 && $bihins > $i('bihinn')) {
                $o['bihkin'] = $take($bihins, $i('bihinn'));
            }
            if ($zan > 0 && $i('reis') > $i('rein')) {
                $o['reikin'] = $take($i('reis'), $i('rein'));
            }
            if ($zan > 0 && $sonots > $i('sonotn')) {
                $o['takin'] = $take($sonots, $i('sonotn'));
            }
            if (! $supportFirst && $zan > 0 && $i('ssryo') > $i('ssrn')) {
                $o['sazukin'] = $take($i('ssryo'), $i('ssrn'));
            }
            // 余りは施設に足す
            if ($zan > 0) {
                $o['siskin'] += $zan;
            }

            return $o;
        }

        if ($torkbn !== 0) {
            // 取消入金：元の入金の内訳をそのままマイナスにする（元が無いときは 0）
            if ($orig !== null) {
                foreach (['siskin', 'syokin', 'bihkin', 'reikin', 'takin', 'sazukin'] as $k) {
                    $o[$k] = -(int) ($orig[$k] ?? 0);
                }
            }

            return $o;
        }

        // マイナスの入金で取消理由が無いとき（還付請求への入金など）：施設→その他→冷暖房→備品→諸室→サポート
        $takeM = static function (int $seikyu, int $nyukin, bool $bihinQuirk = false) use (&$zan): int {
            $kin = $seikyu - $nyukin;
            if ($kin <= $zan) {
                $r = $zan;
                $zan = 0;

                return $r;
            }
            // 現行のくせ：備品だけ「残金 − 残金」で残金を 0 にする
            $zan = $bihinQuirk ? 0 : $zan - $kin;

            return $kin;
        };
        if ($sisekin < $i('sisetn')) {
            $o['siskin'] = $takeM($sisekin, $i('sisetn'));
        }
        if ($zan < 0 && $i('sonots') < $i('sonotn')) {
            $o['takin'] = $takeM($i('sonots'), $i('sonotn'));
        }
        if ($zan < 0 && $i('reis') < $i('rein')) {
            $o['reikin'] = $takeM($i('reis'), $i('rein'));
        }
        if ($zan < 0 && $i('bihins') < $i('bihinn')) {
            $o['bihkin'] = $takeM($i('bihins'), $i('bihinn'), true);
        }
        if ($zan < 0 && $syoskin < $i('syosin')) {
            $o['syokin'] = $takeM($syoskin, $i('syosin'));
        }
        if ($zan < 0 && $i('ssryo') < $i('ssrn')) {
            $o['sazukin'] = $takeM($i('ssryo'), $i('ssrn'));
        }
        if ($zan < 0) {
            $o['siskin'] += $zan;
        }

        return $o;
    }

    /** 入金状態（0 未納・1 一部・2 過納・3 完納。現行の入金登録は処理モード 1 だけ） */
    public static function nyusta(int $gokeis, int $gokein): int
    {
        return match (true) {
            $gokein === 0 => 0,
            $gokeis > $gokein => 1,
            $gokeis < $gokein => 2,
            default => 3,
        };
    }

    /**
     * 税率（運用条件の適用日で選ぶ）。基準日は精算なら利用終了日、ほかは許可日（無ければ予約日）
     *
     * @param array<string, mixed> $unyo
     * @param array<string, mixed> $kyotu
     */
    public static function zei(array $unyo, array $kyotu, string $seisyu): int
    {
        $base = $seisyu === 'S' ? (int) $kyotu['endymd'] : ((int) $kyotu['kyokab'] !== 0 ? (int) $kyotu['kyokab'] : (int) $kyotu['yoyakb']);
        $u = static fn (string $k) => (int) ($unyo[$k] ?? 0);
        if ($u('tekib2') <= $base) {
            if ($u('tekib3') <= $base) {
                return $u('tekib4') <= $base ? $u('zei4') : $u('zei3');
            }

            return $u('zei2');
        }

        return $u('zei1');
    }

    /** うち消費税（現行 Math.Truncate(gokkin×10／110)。0 に向けて切り捨て） */
    public static function syozei(int $gokkin): int
    {
        return intdiv($gokkin * 10, 110);
    }
}
