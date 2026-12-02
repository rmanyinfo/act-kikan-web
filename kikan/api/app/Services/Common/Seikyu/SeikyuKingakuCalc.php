<?php

declare(strict_types=1);

namespace App\Services\Common\Seikyu;

use App\Services\Common\Ryokin\VbMath;

/**
 * 請求金額の計算（現行 請求入力 Act.Seikyu.SeikyuNyuryoku/Source/Module/ModuleSeikyuKingakuCalc.vb を移したもの）
 *
 * ・現行は同じ名前の計算が3つの版に分かれている（docs/解析/請求.md 1 章）。これは**請求入力の版**（今の本番の計算）。
 * ・サブルーチン名・変数名は現行のまま。コメントの「VB 行」は現行ソースの行番号。
 * ・DB は読まない。予約共通の行・予約詳細の行（枝番順）・部屋別使用料を引く関数を渡す。
 * ・現行は予約詳細を枝番 1 から順に読み、**枝番が抜けているとそこで止まる**。detailsByEda() で同じにしている。
 *
 * 2026-12-02 古屋さん依頼「請求：請求入力の版を料金計算と同じやり方で移す」
 */
final class SeikyuKingakuCalc
{
    private const DAIH = '02';
    private const CHUH = '01';
    private const DAIH_R = 'C001';
    private const CHUH_R1 = 'B001';
    private const CHUH_R2 = 'B002';

    /** @var array<string, float|int> */
    private array $out = [];
    private int $RET = 0;
    private int $FG_ERR = 0;
    private int $FG_RIHA = 0;
    private float $WK_SIYOR = 0;
    private float $WK_SISE = 0;
    private float $WK_GOKEIS = 0;
    private float $WK_RIHA_H = 0;
    private float $WK_RIHA_J = 0;
    private float $WK_RIHA_P = 0;
    private int $CT_RECCNT = 0;

    private int $INSEIKBN = 0;
    private string $INSEISYU = '';
    private string $INSEIJYO = '';
    private float $INMIKANP = 0;
    /** @var array<string, mixed> */
    private array $K = [];
    /** @var list<array<string, mixed>> 枝番 1 から続いている予約詳細 */
    private array $S = [];
    /** @var callable(string, string): (array<string, int>|null) */
    private $hs;

    /**
     * 現行 MAIN_SEC
     *
     * @param array<string, mixed>                       $kyotu   f_yoyakukyotu の行
     * @param list<array<string, mixed>>                 $syosai  同じ予約の f_yoyakusyosai（全部）
     * @param callable(string, string): (array<string, int>|null) $heyashiyoryo 施設・部屋 → m_heyashiyoryo の行
     * @return array{ok: bool, RET: int, out: array<string, float|int>}
     */
    public function main(int $seikbn, string $seisyu, string $seijyo, float $mikanp, array $kyotu, array $syosai, callable $heyashiyoryo): array
    {
        $this->INSEIKBN = $seikbn;
        $this->INSEISYU = $seisyu;
        $this->INSEIJYO = $seijyo;
        $this->INMIKANP = $mikanp;
        $this->K = $kyotu;
        $this->S = self::detailsByEda($syosai);
        $this->hs = $heyashiyoryo;
        $this->RET = 0;

        $this->INT_SEC();
        if ($this->FG_ERR !== 0) {
            return ['ok' => false, 'RET' => $this->RET, 'out' => $this->out];
        }
        $this->EDT_SEC();

        return ['ok' => true, 'RET' => $this->RET, 'out' => $this->out];
    }

    /**
     * 現行の「枝番 1 から ReadYoyakuSyosai を続け、読めなくなったら止める」と同じ並び
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function detailsByEda(array $rows): array
    {
        $by = [];
        foreach ($rows as $r) {
            $by[(int) $r['yoyeda']] = $r;
        }
        $list = [];
        for ($e = 1; isset($by[$e]); $e++) {
            $list[] = $by[$e];
        }

        return $list;
    }

    private function k(string $c): int
    {
        return (int) ($this->K[$c] ?? 0);
    }

    private static function s(array $r, string $c): string
    {
        return (string) ($r[$c] ?? '');
    }

    // ───────────── VB 120 INT_SEC ─────────────
    private function INT_SEC(): void
    {
        $this->out = array_fill_keys(['OUTSIYOR', 'OUTSEIGAK', 'OUTKABUSK', 'OUTKONGOS', 'OUTKANPU', 'OUTGOKEIS', 'OUTAZUZAN', 'OUTSISE', 'OUTBIHINS',
            'OUTSYOSIS', 'OUTREIS', 'OUTSONOTS', 'OUTCHOKAS', 'OUTTANKA', 'OUTENCHOKAS', 'OUTMCHOKAS', 'OUTKCHOKAS'], 0);
        $this->FG_ERR = 0;
        $this->FG_RIHA = 0;
        $this->WK_SIYOR = $this->WK_SISE = $this->WK_GOKEIS = 0;
        $this->WK_RIHA_H = $this->WK_RIHA_J = $this->WK_RIHA_P = 0;
        $this->CT_RECCNT = 0;

        if ($this->INSEIKBN !== 0 && $this->INSEIKBN !== 1) {
            $this->FG_ERR = 1;

            return;
        }
        if ($this->K === []) {
            $this->FG_ERR = 1; // 予約共通が読めない

            return;
        }
        $j = $this->INSEIJYO;
        if (! in_array($j, ['', '3', '7', 'Z', 'C', 'S'], true) || ! in_array($this->INSEISYU, ['3', '7', 'Z', 'C', 'S'], true)) {
            $this->FG_ERR = 1;

            return;
        }
        $ng = match ($this->INSEISYU) {
            '3' => $j !== '' && $j !== '3',
            '7' => $j !== '3' && $j !== '7',
            'Z' => $j !== '' && $j !== 'Z',
            default => false,
        };
        if ($ng) {
            $this->FG_ERR = 1;
        }
    }

    // ───────────── VB 249 EDT_SEC ─────────────
    private function EDT_SEC(): void
    {
        if ($this->INSEIKBN === 0) {
            match ($this->INSEISYU) {
                '3' => $this->SEIK3_EDT_SEC2(),
                '7' => $this->SEIK7_EDT_SEC(),
                'Z' => $this->SEIKZ_EDT_SEC(),
                'C' => $this->SEIKC_EDT_SEC(),
                'S' => $this->SEIKS_EDT_SEC(),
                default => null,
            };
        } else {
            match ($this->INSEISYU) {
                '3' => $this->KANP3_EDT_SEC(),
                '7' => $this->KANP7_EDT_SEC(),
                'Z' => $this->KANPZ_EDT_SEC(),
                'C' => $this->SEIKC_EDT_SEC(),
                default => $this->SEIKS_EDT_SEC(),
            };
        }
    }

    /** 部屋別使用料の表から 午前・午後・夜間・全日（表は 許可日、無ければ使用日で選ぶ） @return array{0: array<int, int>, 1: int}|null */
    private function ryoOf(array $d): ?array
    {
        $hs = ($this->hs)(self::s($d, 'sisecd'), self::s($d, 'heyacd'));
        if ($hs === null) {
            return null;
        }
        $ymd = $this->k('kyokab') === 0 ? (int) $d['siyoub'] : $this->k('kyokab');
        $g = static fn (string $c): int => (int) ($hs[$c] ?? 0);
        $t = $ymd >= $g('tekib2') ? ($ymd >= $g('tekib3') ? ($ymd >= $g('tekib4') ? 4 : 3) : 2) : 1;

        return [[1 => $g("aryo{$t}1"), 2 => $g("pryo{$t}1"), 3 => $g("nryo{$t}1"), 4 => $g("zryo{$t}1")], $g("eritu{$t}")];
    }

    /** 時間帯1・2 の単価を足す（VB 464～485） */
    private static function addKihon(int $kihon, array $d, array $ryo): int
    {
        foreach (['siyouh1', 'siyouh2'] as $c) {
            $kihon += match (self::s($d, $c)) {
                'A' => $ryo[1],
                'P' => $ryo[2],
                'N' => $ryo[3],
                'Z' => $ryo[4],
                default => 0,
            };
        }

        return $kihon;
    }

    // ───────────── VB 388 SEIK3_EDT_SEC2（3割の前納） ─────────────
    private function SEIK3_EDT_SEC2(): void
    {
        $kihon0 = 0;
        $o = &$this->out;
        if ($this->INSEIJYO === '') {
            foreach ($this->S as $d) {
                if ((int) $d['torflg'] !== 2) {
                    $r = $this->ryoOf($d);
                    if ($r === null) {
                        $this->FG_ERR = 1;

                        return;
                    }
                    $kihon0 = self::addKihon($kihon0, $d, $r[0]);
                }
            }
            $o['OUTSIYOR'] = $kihon0 + $this->k('penar') - $this->k('warikin');
            $o['OUTSISE'] = floor($kihon0 * 0.3 + $this->k('penar') - $this->k('warikin') * 0.3);
            $o['OUTGOKEIS'] = floor($kihon0 * 0.3 + $this->k('penar') - $this->k('warikin') * 0.3);
            $o['OUTKONGOS'] = $this->k('gokeir') - $o['OUTGOKEIS'];
            if ($this->k('saiji') === 1 || $this->k('saiji') === 2) {
                if (! $this->RIHA_SUM_SEC2()) {
                    return;
                }
                if ($this->WK_RIHA_H != 0 || $this->WK_RIHA_P != 0) {
                    $o['OUTSIYOR'] = $o['OUTSIYOR'] - $this->WK_RIHA_H - $this->WK_RIHA_P;
                    $o['OUTSISE'] = floor($o['OUTSISE'] - ($this->WK_RIHA_H * 0.3) - $this->WK_RIHA_P);
                    $o['OUTGOKEIS'] = floor($o['OUTGOKEIS'] - ($this->WK_RIHA_H * 0.3) - $this->WK_RIHA_P);
                    $o['OUTKONGOS'] = $this->k('gokeir') - $o['OUTGOKEIS'];
                }
            }
        } else {
            foreach ($this->S as $d) {
                if ((int) $d['torflg'] !== 2) {
                    $r = $this->ryoOf($d);
                    if ($r === null) {
                        $this->FG_ERR = 1;

                        return;
                    }
                    // 現行：基本料を詳細ごとに戻さず足し続ける（docs/解析/請求.md 3 章）
                    $kihon0 = self::addKihon($kihon0, $d, $r[0]);
                    $this->RIHA_CHK_SEC($d);
                    if (self::s($d, 'seiinf') === '' && $this->FG_RIHA === 0) {
                        $this->WK_SIYOR = $this->WK_SIYOR + $kihon0 + (int) $d['penar'] - (int) $d['warikin'];
                        $this->WK_SISE = floor($this->WK_SISE + ($kihon0 * 0.3) + (int) $d['penar'] - (int) $d['warikin'] * 0.3);
                        $this->WK_GOKEIS = floor($this->WK_GOKEIS + ($kihon0 * 0.3) + (int) $d['penar'] - (int) $d['warikin'] * 0.3);
                        $this->CT_RECCNT++;
                    }
                }
            }
            $this->afterLoop();
            if ($o['OUTKABUSK'] > 0) {
                $o['OUTKONGOS'] = $o['OUTKONGOS'] - $o['OUTKABUSK'];
            }
        }
    }

    /** 詳細を足したあとの共通部分（SEIK3・SEIK7 の請求状態ありのとき） */
    private function afterLoop(): void
    {
        $o = &$this->out;
        $o['OUTSEIGAK'] = $this->k('seisum');
        $o['OUTSIYOR'] = $this->WK_SIYOR;
        $o['OUTSISE'] = $this->WK_SISE;
        $o['OUTGOKEIS'] = $this->WK_GOKEIS - $this->k('seisum');
        $o['OUTKABUSK'] = $this->k('nyukin') - $this->k('seisum');
        $o['OUTKONGOS'] = $this->k('gokeir') - $this->k('seisum') - $o['OUTGOKEIS'];
        if ($this->CT_RECCNT === 0) {
            $this->RET = 4;
        }
    }

    /** 基準料（skijyr）で足す（SEIK7・SEIKZ の請求状態ありのとき） */
    private function sumSkijyr(): void
    {
        foreach ($this->S as $d) {
            $this->RIHA_CHK_SEC($d);
            if (self::s($d, 'seiinf') === '' && $this->FG_RIHA === 0) {
                $v = (int) $d['skijyr'] + (int) $d['penar'] - (int) $d['warikin'];
                $this->WK_SIYOR += $v;
                $this->WK_SISE += $v;
                $this->WK_GOKEIS += $v;
                $this->CT_RECCNT++;
            }
        }
    }

    // ───────────── VB 661 SEIK7_EDT_SEC（7割） ─────────────
    private function SEIK7_EDT_SEC(): void
    {
        $o = &$this->out;
        if ($this->INSEIJYO === '3') {
            $o['OUTKABUSK'] = $this->k('nyukin') - $this->k('seisum');
            $o['OUTSIYOR'] = $this->k('skijyr') + $this->k('penar') - $this->k('warikin');
            if ($this->k('saiji') === 1 || $this->k('saiji') === 2) {
                $this->RIHA_SUM_SEC();
                if ($this->WK_RIHA_J != 0 || $this->WK_RIHA_P != 0) {
                    $o['OUTSIYOR'] = $o['OUTSIYOR'] - $this->WK_RIHA_J - $this->WK_RIHA_P;
                }
            }
            $o['OUTSISE'] = $o['OUTSIYOR'];
            $o['OUTGOKEIS'] = $o['OUTSIYOR'] - $this->k('seisum');
            $o['OUTSEIGAK'] = $this->k('seisum');
            if ($o['OUTKABUSK'] > 0) {
                $o['OUTSISE'] = $o['OUTSISE'] - $o['OUTKABUSK'];
                $o['OUTGOKEIS'] = $o['OUTGOKEIS'] - $o['OUTKABUSK'];
            }
            $o['OUTKONGOS'] = $this->k('gokeir') - $o['OUTSEIGAK'] - $o['OUTGOKEIS'];
            if ($o['OUTKABUSK'] > 0) {
                $o['OUTKONGOS'] = $o['OUTKONGOS'] - $o['OUTKABUSK'];
            }
            if ($o['OUTGOKEIS'] < 0) {
                $o['OUTAZUZAN'] = $o['OUTGOKEIS'] * (-1);
                $o['OUTGOKEIS'] = 0;
                $o['OUTSISE'] = 0;
                $o['OUTKONGOS'] = $this->k('gokeir') - $this->k('seisum');
            }
        } else {
            $this->sumSkijyr();
            $this->afterLoop();
            if ($o['OUTKABUSK'] > 0) {
                $o['OUTKONGOS'] = $o['OUTKONGOS'] - $o['OUTKABUSK'];
            }
        }
    }

    /** 使用料の合計（VB 767～771 など。2017-05-29 諸室延長料を足す） */
    private function zenSiyor(): int
    {
        return $this->k('skijyr') + $this->k('schokr') + $this->k('syosir') + $this->k('bihinr')
            + $this->k('reir') + $this->k('denkir') + $this->k('suidor')
            + $this->k('telr') + $this->k('penar') - $this->k('warikin') + $this->k('zatur')
            + $this->k('cyusyar') + $this->k('reihosei') + $this->k('ssryo') - $this->k('mchosgk') + $this->k('kchosgk')
            + $this->k('syoencho');
    }

    // ───────────── VB 762 SEIKZ_EDT_SEC（全額） ─────────────
    private function SEIKZ_EDT_SEC(): void
    {
        $o = &$this->out;
        if ($this->INSEIJYO === '') {
            $o['OUTSIYOR'] = $this->zenSiyor();
            if ($this->k('saiji') === 1 || $this->k('saiji') === 2) {
                $this->RIHA_SUM_SEC();
                if ($this->WK_RIHA_J != 0 || $this->WK_RIHA_P != 0) {
                    $o['OUTSIYOR'] = $o['OUTSIYOR'] - $this->WK_RIHA_J - $this->WK_RIHA_P;
                }
            }
            $o['OUTSISE'] = $this->k('skijyr') + $this->k('penar') - $this->k('warikin');
            $o['OUTGOKEIS'] = $o['OUTSISE'];
            $o['OUTKONGOS'] = $this->k('gokeir') - $o['OUTGOKEIS'];
        } else {
            $this->sumSkijyr();
            $o['OUTSEIGAK'] = $this->k('seisum');
            $o['OUTSIYOR'] = $this->zenSiyor();
            $o['OUTSISE'] = $this->WK_SISE;
            $o['OUTGOKEIS'] = $this->WK_GOKEIS - $this->k('seisum');
            $o['OUTKABUSK'] = $this->k('nyukin') - $this->k('seisum');
            $o['OUTKONGOS'] = $this->k('gokeir') - $this->k('seisum') - $o['OUTGOKEIS'];
            if ($o['OUTKABUSK'] > 0) {
                $o['OUTKONGOS'] = $o['OUTKONGOS'] - $o['OUTKABUSK'] + $this->k('ssryo');
            }
            if ($this->CT_RECCNT === 0) {
                $this->RET = 4;
            }
        }
    }

    // ───────────── VB 841 SEIKC_EDT_SEC（市負担） ─────────────
    private function SEIKC_EDT_SEC(): void
    {
        $o = &$this->out;
        $o['OUTSEIGAK'] = 0;
        $o['OUTKABUSK'] = 0;
        $o['OUTKONGOS'] = 0;
        $o['OUTSIYOR'] = $this->k('kftng') + $this->k('sftng');
        $o['OUTSISE'] = $this->k('skijyr') + $this->k('schokr') + $this->k('penar') - $this->k('warikin');
        $o['OUTSYOSIS'] = $this->k('syosir');
        $o['OUTBIHINS'] = $this->k('bihinr') + $this->k('denkir') + $this->k('suidor');
        $o['OUTREIS'] = $this->k('reir') + $this->k('reihosei');
        $o['OUTSONOTS'] = $this->k('telr') + $this->k('zatur');
        $o['OUTGOKEIS'] = $this->k('sftng');
        $o['OUTKANPU'] = 0;
        $o['OUTCHOKAS'] = 0;
        $o['OUTENCHOKAS'] = 0;
        $o['OUTMCHOKAS'] = 0;
        $o['OUTKCHOKAS'] = 0;
    }

    // ───────────── VB 873 SEIKS_EDT_SEC（精算） ─────────────
    private function SEIKS_EDT_SEC(): void
    {
        $o = &$this->out;
        $o['OUTSEIGAK'] = $this->k('seisum') - $this->k('sftng');
        $o['OUTKABUSK'] = $this->k('nyukin') - $o['OUTSEIGAK'] - $this->k('sftng') - $this->INMIKANP;
        $o['OUTTANKA'] = $this->tankaGet();
        $o['OUTSIYOR'] = $this->zenSiyor();
        $o['OUTCHOKAS'] = $this->k('schokr');
        $o['OUTENCHOKAS'] = $this->k('syoencho');
        $o['OUTMCHOKAS'] = $this->k('mchosgk');
        $o['OUTKCHOKAS'] = $this->k('kchosgk');
        $o['OUTSISE'] = $this->k('skijyr') + $this->k('schokr') + $this->k('penar') - ($this->k('wariflg') === 0 ? 0 : $this->k('warikin'));
        if ($o['OUTKABUSK'] > 0) {
            $o['OUTSISE'] = $o['OUTSISE'] - $o['OUTKABUSK'];
        }
        $o['OUTSYOSIS'] = $this->k('syosir');
        $o['OUTBIHINS'] = $this->k('bihinr') + $this->k('denkir') + $this->k('suidor');
        $o['OUTREIS'] = $this->k('reir') + $this->k('reihosei');
        $o['OUTSONOTS'] = $this->k('telr') + $this->k('zatur');
        $o['OUTGOKEIS'] = $o['OUTSISE'] + $o['OUTSYOSIS'] + $o['OUTBIHINS'] + $o['OUTREIS'] + $o['OUTSONOTS'] + $this->k('cyusyar') + $this->k('ssryo') - $this->k('mchosgk')
            + $this->k('kchosgk') + $this->k('syoencho') - ($this->k('sftnflg') === 0 ? 0 : $this->k('sftng'));
        $o['OUTSISE'] = $o['OUTSISE'] - $this->k('schokr');
        if ($o['OUTSEIGAK'] > 0) {
            $o['OUTGOKEIS'] -= $o['OUTSEIGAK'];
        }
        if ($o['OUTGOKEIS'] < 0) {
            $o['OUTKANPU'] = $o['OUTGOKEIS'] * (-1);
        }
        $o['OUTKONGOS'] = $o['OUTSIYOR'] - $this->k('sftng') - $o['OUTSEIGAK'];
        if ($o['OUTGOKEIS'] >= 0) {
            $o['OUTKONGOS'] -= $o['OUTGOKEIS'];
        }
    }

    // ───────────── VB 979 / 1015 / 1052 還付 ─────────────
    private function kanpu(float $siyor, float $sise, bool $clearExtra): void
    {
        $o = &$this->out;
        $o['OUTSIYOR'] = $siyor;
        $o['OUTSISE'] = $sise;
        $o['OUTGOKEIS'] = $sise;
        $o['OUTKANPU'] = $sise;
        $o['OUTSEIGAK'] = $this->k('seisum');
        $o['OUTKABUSK'] = $this->k('nyukin') - $this->k('seisum');
        if ($o['OUTKANPU'] >= 0) {
            $this->RET = 3;
        }
        $o['OUTKANPU'] = $o['OUTKANPU'] * (-1);
        if ($clearExtra) {
            $o['OUTCHOKAS'] = $o['OUTENCHOKAS'] = $o['OUTMCHOKAS'] = $o['OUTKCHOKAS'] = 0;
        }
    }

    private function rihaReset(): void
    {
        $this->WK_RIHA_H = $this->WK_RIHA_J = $this->WK_RIHA_P = 0;
        if ($this->k('saiji') === 1 || $this->k('saiji') === 2) {
            $this->RIHA_SUM_SEC();
        }
    }

    private function KANP3_EDT_SEC(): void
    {
        $this->rihaReset();
        $siyor = $this->k('kihonr') + $this->k('penar') - $this->k('warikin') - $this->WK_RIHA_H - $this->WK_RIHA_P;
        $sise = floor(($this->k('kihonr') - $this->WK_RIHA_H) * 0.3 + $this->k('penar') - $this->k('warikin') - $this->WK_RIHA_P - $this->k('nyukin'));
        $this->kanpu($siyor, $sise, true);
    }

    private function KANP7_EDT_SEC(): void
    {
        $this->rihaReset();
        $v = $this->k('skijyr') + $this->k('penar') - $this->k('warikin') - $this->WK_RIHA_J - $this->WK_RIHA_P;
        $this->kanpu($v, $v - $this->k('nyukin'), true);
    }

    private function KANPZ_EDT_SEC(): void
    {
        $this->rihaReset();
        $v = $this->k('skijyr') + $this->k('penar') - $this->k('warikin') - $this->WK_RIHA_J - $this->WK_RIHA_P;
        $this->kanpu($v, $v - $this->k('nyukin'), false); // 現行：全額の還付は延長料などを 0 にしない
    }

    private static function isRiha(array $d): bool
    {
        $s = self::s($d, 'sisecd');
        $h = self::s($d, 'heyacd');

        return ($s === self::DAIH && $h === self::DAIH_R) || ($s === self::CHUH && $h === self::CHUH_R1) || ($s === self::CHUH && $h === self::CHUH_R2);
    }

    // ───────────── VB 1082 RIHA_SUM_SEC（大・中ホールのリハーサル室の合計） ─────────────
    private function RIHA_SUM_SEC(): void
    {
        $this->WK_RIHA_H = $this->WK_RIHA_J = $this->WK_RIHA_P = 0;
        foreach ($this->S as $d) {
            if (self::isRiha($d)) {
                $this->WK_RIHA_H += (int) $d['kihonr'];
                $this->WK_RIHA_J += (int) $d['skijyr'];
                $this->WK_RIHA_P += (int) $d['penar'] - (int) $d['warikin'];
            }
        }
    }

    // ───────────── VB 1114 RIHA_SUM_SEC2（3割の前納：単価から。基本料を戻さず足し続ける） ─────────────
    private function RIHA_SUM_SEC2(): bool
    {
        $this->WK_RIHA_H = $this->WK_RIHA_J = $this->WK_RIHA_P = 0;
        $kihon0 = 0;
        foreach ($this->S as $d) {
            $r = $this->ryoOf($d);
            if ($r === null) {
                $this->FG_ERR = 1;

                return false;
            }
            $kihon0 = self::addKihon($kihon0, $d, $r[0]);
            if (self::isRiha($d)) {
                $this->WK_RIHA_H += $kihon0;
                $this->WK_RIHA_J += (int) $d['skijyr'];
                $this->WK_RIHA_P += (int) $d['penar'] - (int) $d['warikin'];
            }
        }

        return true;
    }

    // ───────────── VB 1216 RIHA_CHK_SEC ─────────────
    private function RIHA_CHK_SEC(array $d): void
    {
        $this->FG_RIHA = (($this->k('saiji') === 1 || $this->k('saiji') === 2) && self::isRiha($d)) ? 1 : 0;
    }

    // ───────────── VB 1265 tankaGet / 1292 enchoInfoGet（最後の枝番の詳細の延長単価） ─────────────
    private function tankaGet(): int
    {
        $last = null;
        foreach ($this->S as $d) {
            if ((int) $d['yoyeda'] === $this->k('maxeda')) {
                $last = $d;
            }
        }
        if ($last === null) {
            // 現行は maxeda の詳細を直接読む（枝番の抜けに関係なく読める）
            return (int) ($this->K['__maxeda_encyo'] ?? 0);
        }

        return self::enchoTanka($last, ($this->hs)(self::s($last, 'sisecd'), self::s($last, 'heyacd')));
    }

    /**
     * 現行 enchoInfoGet の延長料（入場料は 1～3 の最大。区分に当たらなければ 0）
     *
     * @param array<string, mixed>     $d
     * @param array<string, int>|null  $hs
     */
    public static function enchoTanka(array $d, ?array $hs): int
    {
        if ($hs === null) {
            return 0;
        }
        $ymd = (int) $d['siyoub'];
        $g = static fn (string $c): int => (int) ($hs[$c] ?? 0);
        $t = $ymd >= $g('tekib2') ? ($ymd >= $g('tekib3') ? ($ymd >= $g('tekib4') ? 4 : 3) : 2) : 1;
        $n1 = (int) $d['nyujou1'];
        $n2 = (int) $d['nyujou2'];
        $n3 = (int) ($d['nyujou3'] ?? 0);
        $ny = $n1 >= $n2 ? $n1 : $n2;
        $ny = $ny >= $n3 ? $ny : $n3;
        foreach ([1, 2, 3, 4, 5] as $b) {
            if ($g("nyus{$t}{$b}") <= $ny && $ny <= $g("nyue{$t}{$b}")) {
                return $g("enryo{$t}{$b}");
            }
        }

        return 0;
    }

    /** 帳票などで使う丸め（現行の CInt） */
    public static function cint(float|int $v): int
    {
        return VbMath::cint($v);
    }
}
