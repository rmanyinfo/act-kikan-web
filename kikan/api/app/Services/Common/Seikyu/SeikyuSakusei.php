<?php

declare(strict_types=1);

namespace App\Services\Common\Seikyu;

use App\Services\Common\Ryokin\VbMath;

/**
 * 請求書作成の計算と、保存する請求の行の組み立て
 * （現行 FormSeikyuNyuryoku の SubSeikyuKingakuCalc・SubKingakuCalcForKanpu・FuncAddSeikyuShori の前半）
 *
 *   calc()：請求種類を選んだときの画面の値（使用料金・請求済額・過不足額・今後請求額・預り残高・請求済市負担額・今回請求額・今回還付額）
 *   row()：保存する f_seikyu の行（枝番・請求者は保存のときに入れる）と、予約共通の請求済額
 *
 * SubKingakuCalcForKanpu は、請求区分から作った還付区分を同じ請求区分と比べていて、どの組み合わせでも何も変えない（現行のくせ）ので移していない。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
 */
class SeikyuSakusei
{
    /**
     * @param array<string, mixed>       $kyotu  予約共通
     * @param list<array<string, mixed>> $syosai 予約詳細（全部）
     * @param list<array<string, mixed>> $seikyu その予約の今までの請求（全部。分割を含む）
     * @param int                        $sftnSeikyuzumi 市負担の請求の使用料合計の合計（現行 SumSFTNNyukinZ）
     * @return array{ok: bool, disp: array<string, int>, out: array<string, float|int>, wk: array<string, int>}
     */
    public function calc(string $seisyu, int $seikbn, array $kyotu, array $syosai, array $seikyu, int $sftnSeikyuzumi, callable $heyashiyoryo): array
    {
        // 未還付金：還付の請求で未納のものの請求金額（マイナス）を足して符号を変える（2021-06-17）
        $mikanp = 0.0;
        foreach ($seikyu as $s) {
            if ((int) $s['seikbn'] === 1 && (int) $s['nyusta'] === 0) {
                $mikanp += (int) $s['gokeis'] * -1;
            }
        }
        $r = (new SeikyuKingakuCalc())->main($seikbn, $seisyu, trim((string) ($kyotu['seiinf'] ?? '')), $mikanp, $kyotu, $syosai, $heyashiyoryo);
        $o = $r['out'];
        // 2018.03.22 [973]：今までの請求の分を引く
        foreach ($seikyu as $s) {
            $o['OUTSISE'] -= (int) $s['kijuns'];
            $o['OUTBIHINS'] -= (int) $s['bihins'];
            $o['OUTSYOSIS'] -= (int) $s['syosis'];
            $o['OUTREIS'] -= (int) $s['reis'];
            $o['OUTSONOTS'] -= (int) $s['sonots'];
            $o['OUTCHOKAS'] -= (int) $s['chokas'];
            $o['OUTENCHOKAS'] -= (int) $s['syoencho'];
            $o['OUTMCHOKAS'] -= (int) $s['mchosgk'];
            $o['OUTKCHOKAS'] -= (int) $s['kchosgk'];
        }
        $c = static fn (float|int $v): int => VbMath::cint($v);
        if ($r['ok']) {
            $d = ['gokeir' => $c($o['OUTSIYOR']), 'seigaku' => $c($o['OUTSEIGAK']), 'kabusk' => $c($o['OUTKABUSK']), 'kongos' => $c($o['OUTKONGOS'] + (int) ($kyotu['ssryo'] ?? 0))];
        } else {
            $d = ['gokeir' => 0, 'seigaku' => 0, 'kabusk' => 0, 'kongos' => 0];
        }
        $sftng = (int) ($kyotu['sftng'] ?? 0);
        switch ($seisyu) {
            case 'S':
                $d['sftng'] = $sftnSeikyuzumi;
                $d['kabusk'] = $c($o['OUTKABUSK']);
                $d['kongos'] = $c($o['OUTKONGOS']);
                $g = $c($o['OUTGOKEIS']);
                [$d['konkas'], $d['konkak']] = $g >= 0 ? [$g, 0] : [0, $g];
                break;
            case 'C':
                $d['sftng'] = $sftnSeikyuzumi;
                [$d['konkas'], $d['konkak']] = $sftng >= $sftnSeikyuzumi ? [$sftng - $sftnSeikyuzumi, 0] : [0, $sftng - $sftnSeikyuzumi];
                break;
            default:
                $d['sftng'] = 0;
                $g = $c($o['OUTGOKEIS']);
                [$d['konkas'], $d['konkak']] = $g >= 0 ? [$g, 0] : [0, $g];
                $d['kongos'] = $c($o['OUTKONGOS']);
        }
        $d['azuzan'] = $c($o['OUTAZUZAN']);
        $wk = ['SSISER' => $c($o['OUTSISE']), 'SBIHIR' => $c($o['OUTBIHINS']), 'SSYOSR' => $c($o['OUTSYOSIS']), 'SREIR' => $c($o['OUTREIS']), 'SSONOR' => $c($o['OUTSONOTS']), 'SGOKER' => $c($o['OUTGOKEIS'])];

        return ['ok' => $r['ok'], 'disp' => $d, 'out' => $o, 'wk' => $wk];
    }

    /**
     * 保存する請求の行（現行 FuncAddSeikyuShori の「請求データセット」）と、予約共通の新しい請求済額
     *
     * @param array{disp: array<string, int>, out: array<string, float|int>, wk: array<string, int>} $calc
     * @param array<string, mixed> $kyotu
     * @return array{row: array<string, mixed>, seisum: int}
     */
    public function row(string $seisyu, int $seikbn, array $calc, array $kyotu, int $seikyb, int $nouki, int $today): array
    {
        $o = $calc['out'];
        $wk = $calc['wk'];
        $dp = $calc['disp'];
        $c = static fn (float|int $v): int => VbMath::cint($v);
        $btotal = 0; // 請求分割の合計（作成のときは分割先なし）
        $r = array_fill_keys(['sisetr', 'syosir', 'bihinr', 'reir', 'sonotr', 'gokeir', 'seigaku', 'bunsei', 'kabusk', 'kongos', 'azukin', 'azuzan',
            'kijuns', 'chokas', 'syosis', 'bihins', 'reis', 'denkis', 'sonots', 'gokeis', 'seiflg', 'hakosu', 'sisetn', 'syosin', 'bihinn', 'rein', 'sonotn',
            'gokein', 'nyusta', 'nougak', 'sazukin', 'sazuzan', 'sseencho', 'syoencho', 'cyusyar', 'zatusyu', 'ssryo', 'warikin', 'mchosgk', 'kchosgk', 'penar',
            'sseikyuz', 'sgokeir', 'kftng', 'sftng', 'bngrp', 'ssryor', 'ayoyano', 'ssrn', 'syozei'], 0);
        $r['seisyu'] = $seisyu;
        $r['seikbn'] = $seikbn;
        $r['bunkbn'] = 0;
        $r['bunkok'] = '';
        $r['gokeir'] = $c($o['OUTSIYOR']);
        $k = static fn (string $col): int => (int) ($kyotu[$col] ?? 0);
        switch ($seisyu) {
            case '3':
            case '7':
            case 'Z':
                $r['sisetr'] = $c($o['OUTSISE']);
                break;
            case 'S':
                $r['sisetr'] = $c($o['OUTSISE']);
                $r['syosir'] = $k('syosir');
                $r['syoencho'] = $c($o['OUTENCHOKAS']);
                $r['bihinr'] = $k('bihinr') + $k('denkir') + $k('suidor');
                $r['reir'] = $k('reir') + $k('reihosei');
                $r['sonotr'] = $k('zatur') + $k('cyusyar') + $k('telr');
                $r['cyusyar'] = $k('cyusyar');
                $r['ssryo'] = $k('sgokeir') + $k('stesryo');
                $r['ssryor'] = $r['ssryo'];
                $r['mchosgk'] = $c($o['OUTMCHOKAS']);
                $r['kchosgk'] = $c($o['OUTKCHOKAS']);
                $r['chokas'] = $c($o['OUTCHOKAS']);
                break;
            case 'C':
                $r['sisetr'] = $wk['SGOKER'] - $btotal;
                $r['gokeir'] = $dp['konkas'];
                break;
        }
        if ($seisyu === 'C') {
            $r['kijuns'] = $wk['SGOKER'] - $btotal;
            if ($dp['konkak'] < 0) {
                $r['gokeis'] = $dp['konkak'];
                $r['gokeir'] = $dp['konkak'];
            } else {
                $r['gokeis'] = $dp['konkas'];
            }
        } else {
            $r['kijuns'] = $wk['SSISER'];
            $r['bihins'] = $wk['SBIHIR'];
            $r['reis'] = $wk['SREIR'];
            $r['sonots'] = $wk['SSONOR'];
            $r['gokeis'] = $wk['SGOKER'] - $btotal;
            $r['syosis'] = $wk['SSYOSR'];
        }
        if ($r['gokeis'] === 0) {
            $r['nyusta'] = 3;
        }
        $r['seigaku'] = $dp['seigaku'];
        $r['bunsei'] = $btotal;
        $r['kabusk'] = $dp['kabusk'];
        $r['kongos'] = $dp['kongos'];
        $r['azuzan'] = $dp['azuzan'];
        $r['nougak'] = $k('nyukin');
        $r['seikyb'] = $seikyb;
        $r['nouki'] = $nouki;
        $r['entymd'] = $today;
        $r['rewymd'] = $today;
        $r['syozei'] = intdiv($r['gokeis'] * 10, 110);
        $seisum = $seisyu === 'C' ? $k('seisum') + $dp['konkas'] : $k('seisum') + $c($o['OUTGOKEIS']);

        return ['row' => $r, 'seisum' => $seisum];
    }

    /**
     * 納期（現行 共通 DLL の NOUKI_CALC_SEC）。請求日は、現行どおり今日の日付を渡す
     */
    public static function nouki(int $staymd, int $endymd, int $seikyb, string $seisyu): ?int
    {
        $d = static fn (int $ymd): \DateTimeImmutable => new \DateTimeImmutable(sprintf('%04d-%02d-%02d', intdiv($ymd, 10000), intdiv($ymd, 100) % 100, $ymd % 100));
        $f = static fn (\DateTimeImmutable $x): int => (int) $x->format('Ymd');
        switch ($seisyu) {
            case '3':
            case '7':
                return $f($d($seikyb)->modify('+30 days'));
            case 'Z':
                return $f($d($staymd)->modify('-14 days'));
            case 'S':
                return $f($d($seikyb)->modify('+14 days'));
            case 'C':
                $e = $d($endymd);
                $m = (int) $e->format('n');
                $y = (int) $e->format('Y');

                return match (true) {
                    $m >= 4 && $m <= 6 => $y * 10000 + 831,
                    $m >= 7 && $m <= 9 => $y * 10000 + 1130,
                    $m >= 10 => (int) (new \DateTimeImmutable(sprintf('%04d-03-01', $y + 1)))->modify('-1 day')->format('Ymd'),
                    default => $y * 10000 + 531,
                };
        }

        return null;
    }
}
