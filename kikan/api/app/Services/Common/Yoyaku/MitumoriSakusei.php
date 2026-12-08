<?php

declare(strict_types=1);

namespace App\Services\Common\Yoyaku;

use App\Services\Common\Ryokin\VbMath;

/**
 * 見積データの組み立て（現行 SetMitumoriTable。No.8 施設予約・No.16 見積のみ登録の「見積作成」）
 *
 *   予約共通 → 見積（f_mitumori）1 行
 *   予約詳細（取消・キャンセル待ちはペナルティがあるときだけ）→ 見積明細（f_mitumorimeisai）
 *   見積明細ごとに → 見積書（f_mitumorisyo）：施設（午前・午後・夜間・全日）・浜松市負担額・直前割引・変更（ペナルティ）・延長・
 *     備品・諸室・冷暖房・冷暖房の補正・電気・水道・電話・駐車場・その他（雑収入）・調整額 1・2
 *   最後に → サポートサービス
 *
 * 名前・式の順番・文字は現行のまま（くせも直さない）。DB は読まず、必要なものは $src から受け取る。
 * 現行の No.8 と No.16 の写しの違い（見積の備品・雑収入・その他の金額の足し方、施設の金額の 10 円未満切り捨て、
 * 備考の「準備ﾘﾊ」「撤去」「据置」で使う料金率、メッセージの「予約詳細」「見積詳細」）は $variant で切り替える。
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class MitumoriSakusei
{
    public const TITLE = '見積出力';

    /** No.8 施設予約の写し */
    public const NO8 = 'no8';

    /** No.16 見積のみ登録の写し */
    public const NO16 = 'no16';

    private const CRLF = "\r\n";

    /** @var array<string, mixed> 予約共通 */
    private array $K = [];

    private int $mitubn = 0;

    private int $today = 0;

    private int $rec = 0;

    /** @var list<array{title: string, message: string}> 現行が出していたメッセージ（止めずに先へ進んだもの） */
    public array $messages = [];

    /**
     * @param array<string, callable> $src 読み込み：
     *   heya(sisecd, heyacd): ?array（現行 ReadHeya）, heya2(sisecd, heyacd, siyoub): ?array（ReadHeya2：使用日の部屋名）,
     *   heyashiyoryo(sisecd, heyacd): ?array（ReadHeyashiyoryo・入場料ランク用の m_heyashiyoryo）,
     *   bihin(yoyeda, type 1=備品/2=雑収入): list, syositu(yoyeda): list（syosis, syohey, redno の順）,
     *   supports(): list（f_supports_ReadList3：取消でないもの）, bihsybName(cd): ?string, bihinkyotu(syosyb, daibun, chubun, syobun, kikacd, hsiscd, hheycd): ?array
     */
    public function __construct(private readonly array $src, private readonly string $variant = self::NO8)
    {
    }

    /**
     * 組み立て
     *
     * @param array<string, mixed>       $kyotu  予約共通（f_yoyakukyotu の 1 行）
     * @param list<array<string, mixed>> $syosai 予約詳細（ynendo, yrenbn, siyoub, sisecd, heyacd, yoyeda の順）
     * @param bool                       $ssOnly サポートサービスだけの詳細（施設 99・部屋 9999）があるか
     * @return array{mitu: array<string, mixed>, mei: list<array<string, mixed>>, syo: list<array<string, mixed>>}
     *
     * @throws MitumoriSakuseiStop 現行が Return False で止めるところ
     */
    public function build(int $mitubn, array $kyotu, array $syosai, bool $ssOnly, int $today): array
    {
        $this->K = $kyotu;
        $this->mitubn = $mitubn;
        $this->today = $today;
        $this->rec = 0;
        $this->messages = [];
        $no16 = $this->variant === self::NO16;
        $K = $kyotu;
        $i = static fn (string $c): int => self::i($K, $c);

        if ($syosai === []) {
            throw new MitumoriSakuseiStop([self::msg($no16 ? '見積詳細情報が見つかりませんでした。' : '予約詳細情報が見つかりませんでした。')]);
        }

        // ── 見積Fへの登録 ──
        $mitu = [
            'mituno' => $mitubn,
            'ynendo' => $i('ynendo'),
            'yrenbn' => $i('yrenbn'),
            'moyonm' => self::q(self::s($K, 'moyonm')),
            'kokcd' => self::q(self::s($K, 'kokcd')),
            'kokkj' => self::q(self::s($K, 'kokkj')),
            'kokkn' => self::q(self::s($K, 'kokkn')),
            'kokpst' => self::q(self::s($K, 'kokpst')),
            'addr1' => self::q(self::s($K, 'addr1')),
            'addr2' => self::q(self::s($K, 'addr2')),
            'addr3' => self::q(self::s($K, 'addr3')),
            'daikj' => self::q(self::s($K, 'daikj')),
            'daikn' => self::q(self::s($K, 'daikn')),
            'daiyak' => self::q(self::s($K, 'daiyak')),
            'daiyra' => 0,
            'daikin' => '',
            'daitel' => self::q(self::s($K, 'daitel')),
            'daifax' => self::q(self::s($K, 'daifax')),
            'renkj' => self::q(self::s($K, 'renkj')),
            'renkn' => self::q(self::s($K, 'renkn')),
            'rensyo' => self::q(self::s($K, 'rensyo')),
            'rentel' => self::q(self::s($K, 'rentel')),
            'renfax' => self::q(self::s($K, 'renfax')),
            'renkei' => self::q(self::s($K, 'renkei')),
            'mail1' => self::q(self::s($K, 'mail1')),
            'mail2' => self::q(self::s($K, 'mail2')),
            'staymd' => $i('staymd'),
            'endtmd' => $i('endymd'),
            'genmri' => $i('genmri'),
            'siser' => ($i('skijyr') + $i('schokr') + $i('penar') - $i('warikin')) + $i('sschosgk'),
            'syosir' => $i('syosir') + $i('syochosgk') + $i('syoencho'),
            'bihinr' => 0,
            'reir' => $i('reir') + $i('reihosei'),
            'zatur' => 0,
            'cyusyar' => $i('cyusyar'),
            'sonotr' => 0,
            'gokeir' => 0,
            'entymd' => $today,
            'biko2' => self::q(self::t($K, 'biko3')),
            'memo' => self::q(self::t($K, 'memo')),
            'supkin' => $i('ssryo'),
            'rewymd' => $today,
            'dayvis' => 0,
            'syurui' => 0,
        ];
        if ($no16) {
            // No.16 の写しは 20201026 の見直しの前のまま
            $mitu['zatur'] = $i('zatur');
            $mitu['bihinr'] = $i('bihinr') + $i('bichosgk');
            $mitu['sonotr'] = $i('denkir') + $i('suidor') + $i('telr') + $i('zachosgk');
        } else {
            // 20201026(No035改)請求書と同じように：電気・水道は備品使用料へ、調整加減算額の雑収入は雑収入へ
            $mitu['bihinr'] = $i('bihinr') + $i('bichosgk') + $i('denkir') + $i('suidor');
            $mitu['zatur'] = $i('zatur') + $i('zachosgk');
            $mitu['sonotr'] = $i('telr');
        }
        // 20150223 市負担が設定されている場合
        if ($i('tekiflg') === 1) {
            $mitu['siser'] = $i('skijyr') + $i('schokr') + $i('penar') - $i('warikin') - $i('sftng') + $i('sschosgk');
            $mitu['gokeir'] = $i('kftng') + $i('ssryo');
        } else {
            $mitu['gokeir'] = $i('gokeir');
        }
        if ($ssOnly) {
            $mitu['syurui'] = 2;
        } elseif (self::s($K, 'dankai') === 'M') {
            $mitu['syurui'] = 1;
        }

        // ── 見積明細Fへの登録（見積書） ──
        $mei = [];
        foreach ($syosai as $d) {
            // 取消されているものなどは除外（ペナルティある場合は含める）
            if ((self::str($d, 'torflg') === '2' || self::str($d, 'kyaflg') === '1') && self::str($d, 'penar') === '0') {
                continue;
            }
            $nyu = ($this->src['heyashiyoryo'])(self::s($d, 'sisecd'), self::s($d, 'heyacd'));
            if ($nyu === null) {
                // 現行：LoadDataTable が 0 件で 1 を返し、そのまま Return False（メッセージなし）
                throw new MitumoriSakuseiStop([]);
            }
            // 入場料（現行は文字列で比べている）
            $n1 = self::str($d, 'nyujou1');
            $n2 = self::str($d, 'nyujou2');
            $n3 = self::str($d, 'nyujou3');
            if (strcmp($n1, $n2) > 0) {
                $nyujou = strcmp($n1, $n3) > 0 ? self::i($d, 'nyujou1') : self::i($d, 'nyujou3');
            } else {
                $nyujou = strcmp($n2, $n3) > 0 ? self::i($d, 'nyujou2') : self::i($d, 'nyujou3');
            }
            $nrank = 1;
            $siyoubS = self::str($d, 'siyoub');
            if (strcmp($siyoubS, self::str($nyu, 'tekib1')) >= 0) {
                if (strcmp($siyoubS, self::str($nyu, 'tekib2')) >= 0) {
                    if (strcmp(self::str($nyu, 'tekib1'), self::str($nyu, 'tekib2')) <= 0) {
                        self::nyujouRank($nrank, $nyujou, $nyu, 2);
                    }
                    self::nyujouRank($nrank, $nyujou, $nyu, 1);
                }
                self::nyujouRank($nrank, $nyujou, $nyu, 1);
            }
            $mei[] = [
                'mituno' => $mitubn,
                'mitued' => count($mei) + 1,
                'yoyeda' => self::str($d, 'yoyeda'),
                'siyoub' => self::str($d, 'siyoub'),
                'sisecd' => self::q(self::s($d, 'sisecd')),
                'heyacd' => self::q(self::s($d, 'heyacd')),
                'jikant1' => self::q(self::s($d, 'siyouh1')),
                'jikant2' => self::q(self::s($d, 'siyouh2')),
                'nyuran' => $nrank,
                'eiri' => self::str($d, 'eiri'),
                'bihkbn' => self::q(self::s($d, 'sisecd')),
                'ptnsis' => self::q(self::s($d, 'sisecd')),
                'ptnhey' => self::q(self::s($d, 'heyacd')),
                'ptnmok' => 0,
                'ptnno' => 0,
                'syokbn' => self::str($d, 'syoflg'),
                'syorit' => self::str($d, 'syoflg') === '1' ? 100 : 0,
                'reista1' => self::str($d, 'reista1'),
                'reiend1' => self::str($d, 'reiend1'),
                'reista2' => self::str($d, 'reista2'),
                'reiend2' => self::str($d, 'reiend2'),
                'siser' => self::i($d, 'skijyr') + self::i($d, 'schokr') + self::i($d, 'penar'),
                'syosir' => self::str($d, 'syosir'),
                'bihinr' => self::i($d, 'bihinr'),
                'reir' => self::i($d, 'reir') + self::i($d, 'reihosei'),
                'zatur' => self::str($d, 'zatur'),
                'cyusyar' => self::str($d, 'cyusyar'),
                'sonotr' => self::i($d, 'telr') + self::i($d, 'denkir') + self::i($d, 'suidor') + self::i($d, 'zatur') + self::i($d, 'cyusyar'),
                'gokeir' => self::str($d, 'gokeir'),
                'entymd' => (string) $today,
                'reista3' => self::str($d, 'reista3'),
                'reiend3' => self::str($d, 'reiend3'),
            ];
        }

        // ── 見積書Fへの登録（見積明細） ──
        $byEda = [];
        foreach ($syosai as $d) {
            $byEda[self::i($d, 'yoyeda')] = $d;
        }
        $syo = [];
        foreach ($mei as $m) {
            $t = $byEda[(int) $m['yoyeda']] ?? null;
            if ($t === null) {
                throw new MitumoriSakuseiStop([self::msg($no16 ? '見積詳細情報が見つかりませんでした。' : '予約詳細情報が見つかりませんでした。')]);
            }
            foreach ($this->syoOfMeisai($m, $t) as $r) {
                $syo[] = $r;
            }
        }

        // ── サポートサービス ──
        foreach (($this->src['supports'])() as $sp) {
            $cdsvn = self::s($sp, 'cdsvn');
            $name = ($this->src['bihsybName'])($cdsvn) ?? '';
            if (mb_strlen($cdsvn) < 6) {
                // 現行：Substring で落ちる
                throw new MitumoriSakuseiStop([]);
            }
            $fuki = '';
            $bk = ($this->src['bihinkyotu'])(3, substr($cdsvn, 0, 2), substr($cdsvn, 2, 2), substr($cdsvn, 4, 2), 1, '99', '9999');
            if ($bk === null) {
                $bk = ($this->src['bihinkyotu'])(3, substr($cdsvn, 0, 2), substr($cdsvn, 2, 2), substr($cdsvn, 4, 2), 1, '1', '9400');
            }
            if ($bk !== null) {
                $fuki = self::t($bk, 'bihfki');
            }
            $r = $this->newSyo(self::i($sp, 'tsymd'), '9', '　' . $name, 1, '', '', '');
            $r['suryo'] = self::i($sp, 'suryo');
            $r['tani'] = '';
            $r['tanka'] = self::i($sp, 'tanka');
            $r['mitgak'] = self::i($sp, 'servgk');
            $r['tesugk'] = self::i($sp, 'tesugk');
            $r['biko'] = $fuki . self::CRLF;
            $syo[] = $r;
        }

        return ['mitu' => $mitu, 'mei' => $mei, 'syo' => $syo];
    }

    /**
     * 見積明細 1 行分の見積書の行
     *
     * @param array<string, mixed> $m 見積明細
     * @param array<string, mixed> $t 予約詳細（現行 ReadYoyakuSyosai の tmpSyosai）
     * @return list<array<string, mixed>>
     */
    private function syoOfMeisai(array $m, array $t): array
    {
        $no16 = $this->variant === self::NO16;
        $out = [];
        $ti = static fn (string $c): int => self::i($t, $c);
        $siyoub = (int) $m['siyoub'];
        $mitued = (int) $m['mitued'];
        $sisecd = self::s($t, 'sisecd');
        $heyacd = self::s($t, 'heyacd');
        $add = function (string $meikbn, string $heyam, int|string $bisykb) use (&$out, $siyoub, $mitued, $sisecd, $heyacd): int {
            $out[] = $this->newSyo($siyoub, $meikbn, $heyam, $mitued, $sisecd, $heyacd, (string) $bisykb);

            return count($out) - 1;
        };

        // 部屋名（20261117 新部屋名：使用日の部屋名）
        $datHeya = ($this->src['heya2'])(self::s($m, 'sisecd'), self::s($m, 'heyacd'), $ti('siyoub')) ?? [];
        $heyanm = self::s($datHeya, 'heyanm');
        // 部屋使用料マスター
        $hsRow = ($this->src['heyashiyoryo'])(self::s($m, 'sisecd'), self::s($m, 'heyacd'));
        $blnHs = $hsRow !== null;
        $hs = $hsRow ?? [];

        $lstRyoh = [];
        foreach (['ryoh1', 'ryoh2', 'ryoh3'] as $c) {
            if (self::s($t, $c) !== '') {
                $lstRyoh[] = self::s($t, $c);
            }
        }

        // 取消されている場合は処理しない
        if ($ti('torflg') !== 2) {
            foreach ($lstRyoh as $ryoh) {
                $x = $add('1', '', '');
                $out[$x]['suryo'] = 1;
                $out[$x]['tani'] = '室';
                $kijun = ['A' => ['午前', 'atanka', 'akijun'], 'P' => ['午後', 'ptanka', 'pkijun'], 'N' => ['夜間', 'ntanka', 'nkijun'], 'Z' => ['全日', 'atanka', 'skijyr']][$ryoh] ?? null;
                if ($kijun !== null) {
                    $out[$x]['heyam'] = $heyanm . '　　' . $kijun[0];
                    $out[$x]['tanka'] = $ti($kijun[1]);
                    // No.16 の写しは 10 円未満を切り捨て（Math.Floor(x * 10^-1) / 10^-1）
                    $out[$x]['mitgak'] = $no16 ? self::dbl(floor($ti($kijun[2]) * VbMath::P) / VbMath::P) : $ti($kijun[2]);
                    $out[$x]['biko'] = $blnHs ? $this->bikoHensyu($ryoh, $t, $hs, 0) : '';
                }
                // 20150223 市負担が設定されている場合その金額を挿入する
                if ($ti('tekiflg') === 1) {
                    $y = $add('1', '', '');
                    $out[$y]['suryo'] = 0;
                    $out[$y]['tani'] = '';
                    $kk = ['A' => ['午前', 'akijun'], 'P' => ['午後', 'pkijun'], 'N' => ['夜間', 'nkijun'], 'Z' => ['全日', 'skijyr']][$ryoh] ?? null;
                    if ($kk !== null) {
                        $out[$y]['heyam'] = $heyanm . '　　' . $kk[0] . ' 浜松市負担額';
                        $out[$y]['mitgak'] = (int) (ceil(($ti($kk[1]) * $ti('kgritu')) / 100) * -1);
                    }
                    $out[$y]['tanka'] = 0;
                    $out[$y]['biko'] = ' 特別減免:' . $ti('kgritu');
                }
            }
        }

        // 直前割引
        if ($ti('wariflg') === 1) {
            $x = $add('1', '直前割引　', 1);
            $out[$x]['tani'] = '';
            $out[$x]['tanka'] = 0;
            $out[$x]['mitgak'] = $ti('warikin') - ($ti('warikin') * 2); // マイナスで印字
        }

        // ペナルティ
        if ($ti('penkbn') === 1) {
            $x = $add('1', $heyanm . '　　変更', 1);
            $out[$x]['suryo'] = 1;
            $out[$x]['tani'] = '';
            $out[$x]['tanka'] = $ti('penar');
            $out[$x]['mitgak'] = $ti('penar');
        }

        // 施設超過料（延長）
        if ($ti('schokr') !== 0) {
            $nyujou = max($ti('nyujou1'), $ti('nyujou2'));
            $nyujou = $nyujou >= $ti('nyujou3') ? $nyujou : $ti('nyujou3');
            $hi = static fn (string $c): int => self::i($hs, $c);
            // 適用日
            $siyoubT = $ti('siyoub');
            if ($siyoubT >= $hi('tekib2')) {
                $teki = $siyoubT >= $hi('tekib3') ? ($siyoubT >= $hi('tekib4') ? 4 : 3) : 2;
            } else {
                $teki = 1;
            }
            // 延長料単価（Select Case nyujou：Case nyus To nyue の最初に当たったもの）
            $idx = 0;
            for ($k = 1; $k <= 5; $k++) {
                if ($nyujou >= $hi("nyus{$teki}{$k}") && $nyujou <= $hi("nyue{$teki}{$k}")) {
                    $idx = $k;
                    break;
                }
            }
            $tanka = $idx === 0 ? 0 : $hi("enryo{$teki}{$idx}");

            $x = $add('1', $heyanm . '　　延長', 1);
            $out[$x]['suryo'] = 1;
            $out[$x]['tani'] = '室';
            $out[$x]['tanka'] = $tanka;
            $out[$x]['mitgak'] = $ti('schokr');
            if ($blnHs) {
                // 主室の延長：備考は延長の時刻
                $staH = intdiv($ti('statim'), 100);
                $staM = $ti('statim') - $staH * 100;
                $endH = intdiv($ti('endtim'), 100);
                $endM = $ti('endtim') - $endH * 100;
                $maeEn = $ti('enchob');
                $atoEn = $ti('enchoa');
                $enKoma = (int) floor(($ti('enchob') + $ti('enchoa')) / 30);
                $wk = '';
                if ($maeEn !== 0) {
                    $hm = $staH * 60 + $staM + $maeEn;
                    $hh = (int) floor($hm / 60);
                    $mm = $hm - $hh * 60;
                    $wk = $staH . ':' . self::d2($staM) . '～' . $hh . ':' . self::d2($mm);
                }
                $wk .= self::CRLF;
                if ($atoEn !== 0) {
                    $hm = $endH * 60 + $endM - $atoEn;
                    $hh = (int) floor($hm / 60);
                    $mm = $hm - $hh * 60;
                    $wk .= $hh . ':' . self::d2($mm) . '～' . $endH . ':' . self::d2($endM);
                }
                // 2018.02.19 [891] リハ単独延長割合
                if ($ti('rihatan') === 1) {
                    $wk = ($ti('rihatrit') >= 0 ? '割増' : '割引') . ':単独' . abs($ti('rihatrit')) . ' ' . $wk;
                }
                // 2018.02.19 [893] 営利目的
                if ($ti('eiri') === 1) {
                    $ix = self::ixz($siyoubT, $hi('tekib1'), $hi('tekib2'));
                    $er = $hi($ix === 1 ? 'eritu1' : 'eritu2');
                    $w = $er === 100 ? '' : ($er >= 0 ? '割増' : '割引') . ':営利' . abs($er) . ' ';
                    $wk = $w . $wk;
                }
                // 2018.02.21 [893] 土日祝祭（20261007 割増 100% は出さない）
                if ($ti('kyukbn') === 1 && $ti('kyurit') !== 100) {
                    $wk = ($ti('kyurit') >= 0 ? '割増' : '割引') . ': 休日' . abs($ti('kyurit')) . ' ' . $wk;
                }
                $out[$x]['biko'] = $wk;
                $out[$x]['suryo'] = $enKoma;
                $out[$x]['suryoe'] = 0;
                $out[$x]['tanka'] = $tanka;
            } else {
                $out[$x]['biko'] = '';
                $out[$x]['suryo'] = 1;
                $out[$x]['suryoe'] = 0;
            }
        }

        // 備品予約からセット
        foreach (($this->src['bihin'])($ti('yoyeda'), 1) as $b) {
            [$bihinName, $bihinFuki] = $this->bihinNameFuki($b);
            $bi = static fn (string $c): int => self::i($b, $c);
            $a = $bi('kakina');
            $p = $bi('kakinp');
            $n = $bi('kakinn');
            $c = $bi('kakinc');
            $ok01 = static fn (int $v): bool => $v === 0 || $v === 1;
            $ksuryo = 0;
            if ($ok01($a) && $ok01($p) && $ok01($n) && $ok01($c)) {
                $ksuryo = ($a ? $bi('gozen') : 0) + ($p ? $bi('gogo') : 0) + ($n ? $bi('yakan') : 0) + ($c ? $bi('chozen') + $bi('chogo') : 0);
                if ($a === 0 && $p === 0 && $n === 0 && $c === 0) {
                    $ksuryo = 0;
                }
            }
            if ($ksuryo === 0) {
                continue;
            }
            $x = $add('2', $bihinName, 1);
            $out[$x]['suryo'] = 0;
            if ($c === 0) {
                $out[$x]['suryo'] = ($a ? $bi('gozen') : 0) + ($p ? $bi('gogo') : 0) + ($n ? $bi('yakan') : 0);
                if ($a) {
                    $out[$x]['suryoa'] = $bi('gozen');
                }
                if ($p) {
                    $out[$x]['suryop'] = $bi('gogo');
                }
                if ($n) {
                    $out[$x]['suryon'] = $bi('yakan');
                }
            } else {
                $out[$x]['suryo'] = $bi('jitusu');
                if ($a) {
                    $out[$x]['suryoa'] = $bi('gozen');
                }
                if ($p) {
                    $out[$x]['suryop'] = $bi('gogo');
                }
                if ($n) {
                    $out[$x]['suryon'] = $bi('yakan');
                }
                $out[$x]['suryoe'] = $bi('chozen') + $bi('chogo') - ($ksuryo - $bi('jitusu'));
            }
            $out[$x]['tani'] = '';
            $out[$x]['tanka'] = $bi('tanka');
            $out[$x]['mitgak'] = $bi('bihryo');
            $out[$x]['biko'] = $bi('genmri') > 0 ? $bihinFuki . self::CRLF . '特別減免:' . $bi('genmri') : $bihinFuki . self::CRLF;
        }

        // 諸室
        foreach (($this->src['syositu'])($ti('yoyeda')) as $sj) {
            $this->syositu($sj, $t, $hs, $blnHs, $out, $add);
        }

        // 冷暖房
        if ($ti('reikbn') === 1) {
            $hv = static fn (string $c): int => self::i($datHeya, $c);
            if ($hv('tekib2') <= $ti('siyoub')) {
                $reiTanka = $hv('tekib3') <= $ti('siyoub') ? ($hv('tekib4') <= $ti('siyoub') ? $hv('reiryo4') : $hv('reiryo3')) : $hv('reiryo2');
            } else {
                $reiTanka = $hv('reiryo1');
            }
            $reiSuryo = 0;
            $seg = [];
            foreach ([1, 2, 3] as $k) {
                $sta = (int) $m["reista{$k}"];
                $end = (int) $m["reiend{$k}"];
                $sh = (int) floor($sta / 100);
                $sm = $sta - $sh * 100;
                $eh = (int) floor($end / 100);
                $em = $end - $eh * 100;
                $sum = ($eh * 60 + $em) - ($sh * 60 + $sm);
                $hh = (int) floor($sum / 60);
                $mm = $sum % 60; // VB の Mod（符号は割られる数）
                if (0 < $mm) {
                    $hh++;
                }
                $reiSuryo += $hh;
                $seg[$k] = [$sh, $sm, $eh, $em];
            }
            $x = $add('4', $heyanm . '　冷暖房使用料', 2);
            $out[$x]['suryo'] = $reiSuryo;
            $out[$x]['tani'] = '';
            $out[$x]['tanka'] = $reiTanka;
            $out[$x]['mitgak'] = $ti('reir');
            $wk = '';
            foreach ([1, 2, 3] as $k) {
                [$sh, $sm, $eh, $em] = $seg[$k];
                if ($eh === 0 && $em === 0) {
                    continue;
                }
                if ($k > 1 && $wk !== '') {
                    $wk .= ' , ';
                }
                $wk .= $sh . ':' . self::d2($sm) . '～' . $eh . ':' . self::d2($em);
            }
            $out[$x]['biko'] = $wk;
        }
        // 冷暖房の補正・電気・水道・電話・駐車場
        foreach ([['reihosei', '4', '　冷暖房使用料'], ['denkir', '5', '　電気使用料'], ['suidor', '5', '　水道使用料'], ['telr', '5', '　電話使用料'], ['cyusyar', '5', '　駐車場使用料']] as [$col, $kbn, $nm]) {
            if ($ti($col) !== 0) {
                $x = $add($kbn, $heyanm . $nm, 2);
                $out[$x]['tani'] = '';
                $out[$x]['tanka'] = 0;
                $out[$x]['mitgak'] = $ti($col);
            }
        }

        // その他（雑収入）
        foreach (($this->src['bihin'])($ti('yoyeda'), 2) as $b) {
            [$bihinName, $bihinFuki] = $this->bihinNameFuki($b);
            $bi = static fn (string $c): int => self::i($b, $c);
            $a = $bi('kakina');
            $p = $bi('kakinp');
            $n = $bi('kakinn');
            $x = $add('5', $bihinName, 2);
            if (($a === 0 || $a === 1) && ($p === 0 || $p === 1) && ($n === 0 || $n === 1) && ($a + $p + $n) > 0) {
                $out[$x]['suryo'] = ($a ? $bi('gozen') : 0) + ($p ? $bi('gogo') : 0) + ($n ? $bi('yakan') : 0);
                if ($a) {
                    $out[$x]['suryoa'] = $bi('gozen');
                }
                if ($p) {
                    $out[$x]['suryop'] = $bi('gogo');
                }
                if ($n) {
                    $out[$x]['suryon'] = $bi('yakan');
                }
            }
            $out[$x]['suryoe'] = 0;
            $out[$x]['tani'] = '';
            $out[$x]['tanka'] = $bi('tanka');
            $out[$x]['mitgak'] = $bi('bihryo');
            $out[$x]['biko'] = $bi('genmri') > 0 ? $bihinFuki . self::CRLF . '特別減免:' . $bi('genmri') : $bihinFuki . self::CRLF;
        }

        // 調整額 1・2
        foreach ([1, 2] as $k) {
            if ($ti("cyoflg{$k}") !== 0) {
                $x = $add('5', self::s($t, "uchinm{$k}"), 0);
                $out[$x]['tani'] = '';
                $out[$x]['tanka'] = 0;
                $out[$x]['mitgak'] = $ti("kgflg{$k}") === 0 ? $ti("cyosgk{$k}") : $ti("cyosgk{$k}") * -1;
            }
        }

        return $out;
    }

    /**
     * 諸室 1 行（現行 SetMitumoriTable の「諸室数」のループの中）
     *
     * @param array<string, mixed>       $sj  諸室予約
     * @param array<string, mixed>       $t   主室の予約詳細
     * @param array<string, mixed>       $hs  主室の部屋使用料マスタ（現行は諸室でも主室のものを備考に使う）
     * @param list<array<string, mixed>> $out
     */
    private function syositu(array $sj, array $t, array $hs, bool $blnHs, array &$out, callable $add): void
    {
        $syosis = self::s($sj, 'syosis');
        $syohey = self::s($sj, 'syohey');
        $heyaM = ($this->src['heya'])($syosis, $syohey);
        $heyaName = $heyaM === null ? '' : self::s($heyaM, 'heyanm');
        $hsS = ($this->src['heyashiyoryo'])($syosis, $syohey) ?? [];
        $g = static fn (string $c): int => self::i($hsS, $c);
        $siyoub = self::i($t, 'siyoub');
        if ($g('tekib2') <= $siyoub) {
            $sfx = $g('tekib3') <= $siyoub ? ($g('tekib4') <= $siyoub ? '41' : '31') : '21';
        } else {
            $sfx = '11';
        }
        $tA = $g("aryo{$sfx}");
        $tP = $g("pryo{$sfx}");
        $tN = $g("nryo{$sfx}");
        $tZ = $g("zryo{$sfx}");
        $tE = $g("enryo{$sfx}");
        $statim = self::i($sj, 'statim');
        $endtim = self::i($sj, 'endtim');
        $siyour = self::i($sj, 'siyour');
        $uA = $uP = $uN = $uE = 0;
        $heyaTanka = 0;
        $encho = mb_strpos($heyaName, '延長') !== false;
        if (! $encho) {
            if ($statim >= 900 && $statim <= 1200 && $syosis !== '21') {
                if ($endtim <= 1200) {
                    $heyaTanka = $tA;
                    $uA = 1;
                } elseif ($endtim <= 1700) {
                    $heyaTanka = $tA + $tP;
                    $uA = $uP = 1;
                } else {
                    $heyaTanka = $tZ;
                    $uA = $uP = $uN = 1;
                }
            } elseif ($statim >= 1300 && $statim <= 1700) {
                if ($endtim <= 1700) {
                    $heyaTanka = $tP;
                    $uP = 1;
                } else {
                    $heyaTanka = $tP + $tN;
                    $uP = $uN = 1;
                }
            } elseif ($statim >= 1800 && $statim <= 2200) {
                $heyaTanka = $tN;
                $uN = 1;
            } elseif ($statim >= 900 && $statim <= 1230 && $syosis === '21') {
                if ($endtim <= 1230) {
                    $heyaTanka = $tA;
                    $uA = 1;
                } elseif ($endtim <= 1700) {
                    $heyaTanka = $tA + $tP;
                    $uA = $uP = 1;
                } else {
                    $heyaTanka = $tZ;
                    $uA = $uP = $uN = 1;
                }
            }
        } else {
            $heyaTanka = $tE;
            if ($heyaTanka === 0) {
                // 現行：0 で割って CInt で落ちる
                throw new MitumoriSakuseiStop([]);
            }
            $uE = VbMath::cint(floor($siyour / $heyaTanka));
        }

        $one = function (string $nm, int $tanka, int|float $mitgak, int $suryo = 1) use (&$out, $add): int {
            $x = $add('3', $nm, 9);
            $out[$x]['suryo'] = $suryo;
            $out[$x]['tani'] = '室';
            $out[$x]['tanka'] = $tanka;
            $out[$x]['mitgak'] = $mitgak;

            return $x;
        };
        if ($uA === 1 && $uP === 1 && $uN === 1) {
            $one($heyaName . '　全日', $heyaTanka, $siyour);
        } elseif ($uA === 1 && $uP === 1) {
            $one($heyaName . '　午前', $tA, $tA);
            $one($heyaName . '　午後', $tP, $tP);
        } elseif ($uP === 1 && $uN === 1) {
            $one($heyaName . '　午後', $tP, $tP);
            $one($heyaName . '　夜間', $tN, $tN);
        } elseif ($uA === 1 && $uN === 1) {
            $one($heyaName . '　午前', $tA, $tA);
            $one($heyaName . '　夜間', $tN, $tN);
        } elseif ($uA === 1) {
            $one($heyaName . '　午前', $tA, $tA);
        } elseif ($uP === 1) {
            $one($heyaName . '　午後', $tP, $tP);
        } elseif ($uN === 1) {
            $one($heyaName . '　夜間', $tN, $tN);
        } elseif ($uE !== 0) {
            $one($heyaName, $tE, $siyour, $uE);
        } else {
            $one($heyaName, $heyaTanka, $siyour);
        }
        $last = count($out) - 1;

        if ($blnHs) {
            $out[$last]['biko'] = $this->bikoHensyu('APN', $t, $hs, 2);
            if ($encho) {
                $out[$last]['biko'] = self::syoEnchoBiko($statim, $endtim, $syosis);
            }
        } else {
            $out[$last]['biko'] = '';
        }

        // 特別減免のときは時間帯ごとの金額にする（20180423）
        $biko = (string) ($out[$last]['biko'] ?? '');
        $p = mb_strpos($biko, '特別減免:');
        if ($p !== false) {
            $two = mb_substr($biko, $p + 5, 2);
            if (mb_strlen($two) < 2 || ! is_numeric(trim($two))) {
                // 現行：Substring・CInt で落ちる
                throw new MitumoriSakuseiStop([]);
            }
            $w = VbMath::cint((float) $two);
            if ($uA === 1 && $uP === 1 && $uN === 1) {
                $out[$last]['mitgak'] = self::dbl(($siyour * $w) / 100);
            } elseif ($uA === 1 && $uP === 1) {
                $out[$last - 1]['biko'] = $biko;
                $out[$last - 1]['mitgak'] = self::dbl(($tA * $w) / 100);
                $out[$last]['mitgak'] = self::dbl(($tP * $w) / 100);
            } elseif ($uP === 1 && $uN === 1) {
                // 現行のまま：最後の行に午後・夜間を続けて入れ、番号を 1 つ飛ばす
                $out[$last - 1]['biko'] = $biko;
                $out[$last]['mitgak'] = self::dbl(($tP * $w) / 100);
                $this->rec++;
                $out[$last]['mitgak'] = self::dbl(($tN * $w) / 100);
            } elseif ($uA === 1 && $uN === 1) {
                $out[$last - 1]['biko'] = $biko;
                $out[$last]['mitgak'] = self::dbl(($tA * $w) / 100);
                $this->rec++;
                $out[$last]['mitgak'] = self::dbl(($tN * $w) / 100);
            } elseif ($uA === 1) {
                $out[$last]['mitgak'] = self::dbl(($tA * $w) / 100);
            } elseif ($uP === 1) {
                $out[$last]['mitgak'] = self::dbl(($tP * $w) / 100);
            } elseif ($uN === 1) {
                $out[$last]['mitgak'] = self::dbl(($tN * $w) / 100);
            } elseif ($uE !== 0) {
                $out[$last]['mitgak'] = self::dbl(($siyour * $w) / 100);
            }
        }
    }

    /** 延長の諸室の備考（延長の時刻。現行は DateTime で 9:00・12:00・12:30・13:00・17:00・18:00・22:00 と比べる） */
    private static function syoEnchoBiko(int $statim, int $endtim, string $syosis): string
    {
        $bsh = intdiv($statim, 100);
        $bsm = $statim - $bsh * 100;
        $aeh = intdiv($endtim, 100);
        $aem = $endtim - $aeh * 100;
        if ($bsh >= 24 || $bsm >= 60 || $aem >= 60) {
            // 現行：DateTime を作れずに落ちる
            throw new MitumoriSakuseiStop([]);
        }
        $sta = $bsh * 60 + $bsm;
        $end = $aeh * 60 + $aem; // 24 時を超えるときは翌日（分で数えると同じ）
        $d900 = 540;
        $d1200 = 720;
        $d1230 = 750;
        $d1300 = 780;
        $d1700 = 1020;
        $d1800 = 1080;
        $d2200 = 1320;
        $mae = 0;
        $ato = 0;
        $is21 = $syosis === '21';
        $tail = static function (bool $with900) use ($end, $is21, $d900, $d1200, $d1230, $d1700, $d2200): int {
            if ($end >= $d2200) {
                return $end - $d2200;
            }
            if ($end >= $d1700) {
                return $end - $d1700;
            }
            if ($end >= $d1230 && $is21) {
                return $end - $d1230;
            }
            if ($end >= $d1200 && ! $is21) {
                return $end - $d1200;
            }
            if ($with900 && $end >= $d900) {
                return $end - $d900;
            }

            return 0;
        };
        if ($sta <= $d900) {
            $mae = $d900 - $sta;
            $ato = $tail(true);
        } elseif ($sta <= $d1300) {
            $mae = $d1300 - $sta;
            $ato = $tail(false);
        } elseif ($sta <= $d1700) {
            $mae = $d1700 - $sta;
            $ato = $tail(false);
        } elseif ($sta <= $d1800) {
            $mae = $d1800 - $sta;
            if ($end >= $d2200) {
                $ato = $end - $d2200;
            } elseif ($end >= $d1700) {
                $ato = $end - $d1700;
            }
        }
        $wk = '';
        if ($mae !== 0) {
            $bhm = $bsh * 60 + $bsm + $mae;
            $bhh = (int) floor($bhm / 60);
            $bmm = $bhm - $bhh * 60;
            if (! ($bsh === $bhh && $bsm === $bmm)) {
                $wk = $bsh . ':' . self::d2($bsm) . '～' . $bhh . ':' . self::d2($bmm);
            }
        }
        if ($ato !== 0) {
            if ($mae !== 0) {
                $wk .= self::CRLF;
            }
            $ahm = $aeh * 60 + $aem - $ato;
            $ahh = (int) floor($ahm / 60);
            $amm = $ahm - $ahh * 60;
            if (! ($ahh === $aeh && $amm === $aem)) {
                if ($wk !== '') {
                    $wk .= ',';
                }
                $wk .= $ahh . ':' . self::d2($amm) . '～' . $aeh . ':' . self::d2($aem);
            }
        }

        return $wk;
    }

    /**
     * 備考の編集（現行 BikoHensyuShori。pass 0：施設、2：諸室）
     *
     * @param array<string, mixed> $t  予約詳細
     * @param array<string, mixed> $hs 部屋使用料マスタ
     */
    private function bikoHensyu(string $ryoh, array $t, array $hs, int $pass): string
    {
        $no16 = $this->variant === self::NO16;
        $h = static fn (string $c): int => self::i($hs, $c);
        $ti = static fn (string $c): int => self::i($t, $c);
        $ixz = self::ixz($ti('siyoub'), $h('tekib1'), $h('tekib2'));
        $wb = '';
        $wm = '';
        $has = static fn (string $c): bool => str_contains(self::s($t, $c), $ryoh);
        // No.16 の写しは 2 つ目の料金率のところも 1 つ目を見ている
        $r2 = static fn (string $base): string => $base . ($no16 ? '1' : '2');
        if ($has('junbih')) {
            $v = $h($ixz === 1 ? 'junbi1' : 'junbi2');
            if ($v !== 100) {
                $wb .= '準備ﾘﾊ' . $v;
            }
        }
        foreach (['rihah1', 'rihah2'] as $c) {
            if ($has($c)) {
                $v = $h($ixz === 1 ? 'riha1' : $r2('riha'));
                if ($v !== 100) {
                    $wb .= '準備ﾘﾊ' . $v;
                }
            }
        }
        if ($has('tekyoh')) {
            $v = $h($ixz === 1 ? 'tekyo1' : $r2('tekyo'));
            if ($v !== 100) {
                $wb .= ($wb !== '' ? ' ' : '') . '撤去' . $v;
            }
        }
        if ($has('sueokih')) {
            $v = $h($ixz === 1 ? 'sueo1' : $r2('sueo'));
            if ($v !== 100) {
                $wb .= ($wb !== '' ? ' ' : '') . '据置' . $v;
            }
        }
        if ($pass === 0 && $ti('hukkbn') === 1 && $ti('hukrit') !== 100) {
            $wb .= ($wb !== '' ? ' ' : '') . '複合' . $ti('hukrit');
        }
        if ($pass === 0 && $ti('eiri') === 1) {
            $v = $h($ixz === 1 ? 'eritu1' : 'eritu2');
            if ($v !== 100) {
                $wm .= '営利' . $v;
            }
        }
        if ($ti('kyukbn') === 1 && $ti('kyurit') !== 100) {
            $wm .= ($wm !== '' ? ' ' : '') . '休日' . $ti('kyurit');
        }
        $gn = '';
        if ($pass !== 2) {
            $kg = self::i($this->K, 'genmri');
            $sg = $ti('genmri');
            if (! ($kg === 0 && $sg === 0)) {
                $gn = '特別減免:' . ($kg === 0 ? $sg : ($sg === 0 ? $kg : $sg));
            }
        } elseif ($ti('tgenmri') !== 0) {
            $gn = '特別減免:' . $ti('tgenmri');
        }
        if ($ti('rihatan') === 1) {
            $wm .= ($wm !== '' ? ' ' : '') . '単独' . $ti('rihatrit');
        }
        if ($wm !== '') {
            $wm = '割増:' . $wm;
        }
        if ($wb !== '') {
            $wb = '割引:' . $wb;
        }
        if ($wm !== '') {
            return $wb !== '' ? $wm . ' ' . $wb . ' ' . $gn : $wm . ' ' . $gn;
        }

        return $wb !== '' ? $wb . ' ' . $gn : $gn;
    }

    /** 料金率の 1・2 のどちらか（現行 BikoHensyuShori の IXZ。延長の営利も同じ決め方） */
    private static function ixz(int $siyoub, int $tekib1, int $tekib2): int
    {
        if ($siyoub >= $tekib1) {
            if ($siyoub >= $tekib2) {
                return $tekib1 <= $tekib2 ? 2 : 1;
            }

            return 1;
        }
        if ($siyoub >= $tekib2) {
            return 2;
        }

        return $tekib1 <= $tekib2 ? 2 : 1;
    }

    /**
     * 備品の名前と付記
     *
     * @param array<string, mixed> $b
     * @return array{0: string, 1: string}
     */
    private function bihinNameFuki(array $b): array
    {
        $name = ($this->src['bihsybName'])(self::s($b, 'daibun') . self::s($b, 'chubun') . self::s($b, 'syobun')) ?? '';
        $bk = ($this->src['bihinkyotu'])(self::i($b, 'syosyb'), self::s($b, 'daibun'), self::s($b, 'chubun'), self::s($b, 'syobun'),
            self::i($b, 'kikacd'), self::s($b, 'hsiscd'), self::s($b, 'hheycd'));

        return [$name, $bk === null ? '' : self::t($bk, 'bihfki')];
    }

    /** 入場料ランク（現行 GetNyujouRank1・2：nyus < 入場料 < nyue） */
    private static function nyujouRank(int &$rank, int $nyujou, array $nyu, int $k): void
    {
        for ($j = 1; $j <= 5; $j++) {
            if (self::i($nyu, "nyus{$k}{$j}") < $nyujou && $nyujou < self::i($nyu, "nyue{$k}{$j}")) {
                $rank = $j;

                return;
            }
        }
    }

    /**
     * 見積書の 1 行（現行の各ブロックで最初に入れている値。入れていない列は null＝現行の DBNull）
     *
     * @return array<string, mixed>
     */
    private function newSyo(int $siyoub, string $meikbn, string $heyam, int $mitued, string $sisecd, string $heyacd, string $bisykb): array
    {
        return [
            'mituno' => $this->mitubn, 'recno' => ++$this->rec, 'siyoub' => $siyoub, 'meikbn' => $meikbn, 'heyam' => $heyam,
            'suryo' => 0, 'tani' => null, 'tanka' => null, 'mitgak' => null, 'biko' => null, 'entymd' => $this->today,
            'mitued' => $mitued, 'sisecd' => $sisecd, 'heyacd' => $heyacd, 'bisykb' => $bisykb, 'biko1' => '',
            'suryoa' => 0, 'suryop' => 0, 'suryon' => 0, 'suryoe' => 0, 'rewymd' => $this->today, 'tesugk' => 0,
        ];
    }

    /** @return array{title: string, message: string} */
    public static function msg(string $m): array
    {
        return ['title' => self::TITLE, 'message' => $m];
    }

    /** 現行は見積・見積明細に書く文字の「'」を「’」に変えていた */
    private static function q(string $s): string
    {
        return str_replace("'", '’', $s);
    }

    /** VB の割り算の結果（Double）：整数ならそのまま整数、そうでなければ小数のまま（書くときに現行と同じく失敗する） */
    private static function dbl(float $v): int|float
    {
        $r = round($v, 9);

        return floor($r) === $r ? (int) $r : $v;
    }

    private static function d2(int $v): string
    {
        return sprintf('%02d', $v);
    }

    /** 数値の列（null は 0） */
    private static function i(array $r, string $c): int
    {
        $v = $r[$c] ?? 0;

        return $v === null || $v === '' ? 0 : VbMath::cint((float) $v);
    }

    /** 数値の列を文字にしたもの（現行 .ToString） */
    private static function str(array $r, string $c): string
    {
        $v = $r[$c] ?? '';

        return $v === null ? '' : rtrim((string) $v, ' ');
    }

    /** char の列（後ろの空白は付けない） */
    private static function s(array $r, string $c): string
    {
        return rtrim((string) ($r[$c] ?? ''), ' ');
    }

    /** text の列（そのまま） */
    private static function t(array $r, string $c): string
    {
        return (string) ($r[$c] ?? '');
    }
}
