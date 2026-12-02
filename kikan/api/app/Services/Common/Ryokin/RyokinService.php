<?php

declare(strict_types=1);

namespace App\Services\Common\Ryokin;

use App\Repositories\Common\RyokinMasterRepository;

/**
 * 料金計算の入口（予約詳細1行の使用料）
 *
 * 現行 FormShisetuYoyakuSyosai.SiyouCalcShori と同じ入力で SiyouryoCalc を呼ぶ。
 *   ・本番の開始は会場時刻（kaijou1/2）があればそれ
 *   ・リハ2・本番2の終了は、3回目（r_end3/h_end3）があればそれ（2025-09-22 の3本番対応）
 *   ・入場料は nyujou1 と nyujou2 の大きい方（nyujou3 は見ない。現行どおり）
 *   ・時間区分（INKEITAI）は部屋マスタの timkbn～timkbn4 を使用日と btekib2～4 で選ぶ（2026-01-26 改修）
 *   ・＊部屋は部屋名（heyanm）が「＊」で始まる部屋
 *
 * 2026-12-02 古屋さん依頼「料金計算の共通部分」
 */
class RyokinService
{
    public function __construct(private readonly RyokinMasterRepository $master)
    {
    }

    /** 時間区分（現行 IXA の選び方） @param array<string, mixed> $heya */
    public static function jikanKubun(array $heya, int $ymd): int
    {
        $i = static fn (string $k): int => (int) ($heya[$k] ?? 0);
        if ($ymd >= $i('btekib2')) {
            if ($ymd >= $i('btekib3')) {
                return $ymd >= $i('btekib4') ? $i('timkbn4') : $i('timkbn3');
            }

            return $i('timkbn2');
        }

        return $i('timkbn');
    }

    /**
     * 予約詳細1行の入力（SiyouryoCalc::main の $in）
     *
     * @param array<string, mixed> $s  f_yoyakusyosai の1行
     * @return array<string, int|string>
     */
    public function inputFromSyosai(array $s, string $dankai, int $keitai, int $kyukbn): array
    {
        $i = static fn (string $k): int => (int) ($s[$k] ?? 0);

        return [
            'indankai' => $dankai,
            'insisecd' => (string) $s['sisecd'],
            'inheyacd' => (string) $s['heyacd'],
            'insiyoymd' => $i('siyoub'),
            'insyukbn' => 0,
            'injtai1' => trim((string) ($s['siyouh1'] ?? '')),
            'injtai2' => trim((string) ($s['siyouh2'] ?? '')),
            'instat' => $i('statim'),
            'inendt' => $i('endtim'),
            'injstat' => $i('j_sta'),
            'injendt' => $i('j_end'),
            'inrstat1' => $i('r_sta1'),
            'inrendt1' => $i('r_end1'),
            'inrstat2' => $i('r_sta2'),
            'inrendt2' => $i('r_end3') !== 0 ? $i('r_end3') : $i('r_end2'),
            'inhstat1' => $i('kaijou1') !== 0 ? $i('kaijou1') : $i('h_sta1'),
            'inhendt1' => $i('h_end1'),
            'inhstat2' => $i('kaijou2') !== 0 ? $i('kaijou2') : $i('h_sta2'),
            'inhendt2' => $i('h_end3') !== 0 ? $i('h_end3') : $i('h_end2'),
            'intstat' => $i('t_sta'),
            'intendt' => $i('t_end'),
            'insstat' => $i('s_sta'),
            'insendt' => $i('s_end'),
            'innyujou' => $i('nyujou1') > $i('nyujou2') ? $i('nyujou1') : $i('nyujou2'),
            'ingenmri' => $i('genmri'),
            'ineiri' => $i('eiri'),
            'inhukugo' => $i('hukkbn'),
            'insyukud' => $kyukbn,
            'inkeitai' => $keitai,
            'intandok' => $i('rihatan'),
        ];
    }

    /**
     * 予約詳細1行の使用料を計算する
     *
     * @param array<string, mixed> $s f_yoyakusyosai の1行
     * @return array{in: array<string, int|string>, out: array<string, int|string>}
     */
    public function calcSyosai(array $s, string $dankai, SiyouryoCalc $calc): array
    {
        $sisecd = (string) $s['sisecd'];
        $heyacd = (string) $s['heyacd'];
        $heya = $this->master->heya($sisecd, $heyacd) ?? [];
        $in = $this->inputFromSyosai($s, $dankai, self::jikanKubun($heya, (int) $s['siyoub']), (int) ($s['kyukbn'] ?? 0));
        $asterisk = str_starts_with((string) ($heya['heyanm'] ?? ''), '＊');

        return ['in' => $in, 'out' => $calc->main($in, $this->master->heyashiyoryo($sisecd, $heyacd), $this->master->unyojyoken(), $asterisk)];
    }

    /**
     * 予約詳細1行の市負担額（現行：市負担の適用（tekiflg）があるとき MAIN_SEC_SFTN を市負担率（kgritu）で呼んだ OUTSFTN）
     *
     * @param array<string, mixed>      $s
     * @param array<string, int|string> $in calcSyosai の入力
     */
    public function sftnSyosai(array $s, array $in, SiyouryoCalc $calc): int
    {
        if ((int) ($s['tekiflg'] ?? 0) !== 1) {
            return 0;
        }
        $sisecd = (string) $s['sisecd'];
        $heyacd = (string) $s['heyacd'];
        $heya = $this->master->heya($sisecd, $heyacd) ?? [];
        $out = $calc->mainSftn($in + ['insftnri' => (int) ($s['kgritu'] ?? 0)], $this->master->heyashiyoryo($sisecd, $heyacd), $this->master->unyojyoken(),
            str_starts_with((string) ($heya['heyanm'] ?? ''), '＊'));

        return VbMath::cint($out['OUTSFTN']);
    }
}
