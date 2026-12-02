<?php

declare(strict_types=1);

namespace App\Services\Common\Seikyu;

use App\Services\Common\Ryokin\VbMath;

/**
 * 請求明細の組み立て（現行 FormSeikyuNyuryoku の FuncYoyakuSyosaiHensyu とその下の関数）
 *
 *   FuncYoyakuSyosaiHensyu → 予約詳細ごとに FuncSeikyuMeisaiHensyu（施設・市負担・直前割引・ペナルティ・延長・
 *   備品 FuncBihinHensyu・諸室 FuncSyoshituHensyu・冷暖房・電気・水道・電話・駐車場・その他 FuncSonotaHensyu・調整額）
 *   → FuncSeikyuMeisaiHensyu2（精算でサポートサービスがあれば FuncSupportHensyu）
 *   → FuncAddSeikyuShori の最後：備考に「割引」「割増」があり「減免」がなければ使用料を10円未満切り捨て（FuncBikoCheck）
 *
 * 名前・式の順番・文字は現行のまま（くせも直さない。docs/画面/No023_請求情報.md）。DB は読まず、必要なものは $src から受け取る。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
 */
class SeikyuMeisaiBuilder
{
    /** 現行 _YMD_OVER */
    private const YMD_OVER = 21000101;

    /** @var array<string, mixed> 予約共通 */
    private array $K;

    private string $seisyu;

    private int $entymd;

    private int $rec = 0;

    /** @var list<array<string, mixed>> */
    private array $out = [];

    /**
     * @param array<string, callable> $src 読み込み：
     *   heya(sisecd, heyacd): ?array, heyashiyoryo(sisecd, heyacd): ?array,
     *   bihin(ynendo, yrenbn, yoyeda, type 1=備品/2=その他): list, syositu(ynendo, yrenbn, yoyeda): list,
     *   supports(ynendo, yrenbn): list, bihsybName(cd): ?string, bihinkyotu(syosyb, daibun, chubun, syobun, kikacd, hsiscd, hheycd): ?array,
     *   bihfki3(daibun, chubun, syobun): ?string, syosituSiyour(ynendo, yrenbn, yoyeda, syosis, syohey): ?int
     */
    public function __construct(private readonly array $src)
    {
    }

    /**
     * @param array<string, mixed>       $kyotu  予約共通
     * @param list<array<string, mixed>> $syosai 予約詳細（ReadYoyakuSyosaiListSisetu の順：使用日・施設・部屋）
     * @param int                        $encho  使わない（互換のため）
     * @return list<array<string, mixed>> 明細（seieda は保存のときに付ける）
     */
    public function build(string $seisyu, array $kyotu, array $syosai, int $entymd): array
    {
        $this->K = $kyotu;
        $this->seisyu = $seisyu;
        $this->entymd = $entymd;
        $this->rec = 0;
        $this->out = [];

        foreach ($syosai as $d) {
            if (self::i($d, 'kyaflg') === 1) {
                continue; // キャンセル待ち
            }
            $this->meisaiHensyu($d);
        }
        // FuncSeikyuMeisaiHensyu2
        if ($seisyu === 'S' && self::i($kyotu, 'sgokeir') !== 0) {
            $this->supportHensyu();
        }
        // 割引・割増の明細は10円未満切り捨て（現行 FuncAddSeikyuShori の FuncBikoCheck）
        foreach ($this->out as &$m) {
            if (self::bikoWari((string) $m['biko'])) {
                $m['siryo'] = intdiv((int) $m['siryo'], 10) * 10;
            }
        }

        return $this->out;
    }

    /** 現行 FuncBikoCheck：「割引」「割増」があれば割引、ただし「減免」があれば割引でない */
    public static function bikoWari(string $biko): bool
    {
        $w = str_contains($biko, '割引') || str_contains($biko, '割増');

        return $w && ! str_contains($biko, '減免');
    }

    // ───────────── FuncSeikyuMeisaiHensyu ─────────────
    private function meisaiHensyu(array $d): void
    {
        $saiji = self::i($this->K, 'saiji');
        $sisecd = self::s($d, 'sisecd');
        $heyacd = self::s($d, 'heyacd');
        $seisyu = $this->seisyu;

        if (($saiji === 1 || $saiji === 2) && $seisyu !== 'S') {
            // 大ホール・中ホールのリハーサル室は除く
            if (($sisecd === '02' && $heyacd === 'C001') || ($sisecd === '01' && $heyacd === 'B001') || ($sisecd === '01' && $heyacd === 'B002')) {
                return;
            }
        }
        $heyaM = ($this->src['heya'])($sisecd, $heyacd);
        $heyanm = $heyaM === null ? '' : (string) $heyaM['heyanm'];
        if ($heyaM !== null && (string) $heyaM['syucd'] === '0' && self::i($heyaM, 'syukbn') === 0
            && self::i($this->K, 'genmri') === 0 && self::i($d, 'genmri') === 0 && self::i($d, 'gokeir') === 0) {
            return;
        }
        $hs = ($this->src['heyashiyoryo'])($sisecd, $heyacd);
        $hsFlg = $hs !== null;
        $hs ??= [];

        // 使用施設（3割で全日を午前・午後・夜間で取ったときは「全日」1行）
        $lstRyoh = [];
        if (self::s($d, 'siyouh1') === 'Z' && self::s($d, 'ryoh1') === 'A' && self::s($d, 'ryoh2') === 'P' && self::s($d, 'ryoh3') === 'N' && $seisyu === '3') {
            $lstRyoh[] = 'Z';
        } else {
            foreach (['ryoh1', 'ryoh2', 'ryoh3'] as $c) {
                if (self::s($d, $c) !== '') {
                    $lstRyoh[] = self::s($d, $c);
                }
            }
        }

        if (self::i($d, 'torflg') !== 2) {
            foreach ($lstRyoh as $ryoh) {
                $m = $this->newMeisai(self::i($d, 'siyoub'), $sisecd, $heyacd, '');
                $m['mei1'] = $heyanm;
                $ymd = self::i($this->K, 'kyokab') === 0 ? self::i($d, 'siyoub') : self::i($this->K, 'kyokab');
                $by = static function (string $p) use ($hs, $ymd): int {
                    // 3割：許可日（なければ使用日）で、部屋使用料マスタの料金
                    $g = static fn (string $c): int => (int) ($hs[$c] ?? 0);
                    if ($ymd >= $g('tekib2')) {
                        if ($ymd >= $g('tekib3')) {
                            return $ymd >= $g('tekib4') ? $g("{$p}41") : $g("{$p}31");
                        }

                        return $g("{$p}21");
                    }

                    return $g("{$p}11");
                };
                switch ($ryoh) {
                    case 'A':
                        $m['mei2'] = '午前';
                        $m['tanka'] = self::i($d, 'atanka');
                        $m['siryo'] = $seisyu === '3' ? $by('aryo') : self::i($d, 'akijun');
                        $m['biko'] = $hsFlg ? $this->bikoHensyu($ryoh, $d, $hs) : '';
                        break;
                    case 'P':
                        $m['mei2'] = '午後';
                        $m['tanka'] = self::i($d, 'ptanka');
                        $m['siryo'] = $seisyu === '3' ? $by('pryo') : self::i($d, 'pkijun');
                        $m['biko'] = $hsFlg ? $this->bikoHensyu($ryoh, $d, $hs) : '';
                        break;
                    case 'N':
                        $m['mei2'] = '夜間';
                        $m['tanka'] = self::i($d, 'ntanka');
                        $m['siryo'] = $seisyu === '3' ? $by('nryo') : self::i($d, 'nkijun');
                        $m['biko'] = $hsFlg ? $this->bikoHensyu($ryoh, $d, $hs) : '';
                        break;
                    case 'Z':
                        $m['mei2'] = '全日';
                        $m['tanka'] = (self::s($d, 'siyouh1') === 'Z' && $seisyu === '3') ? $by('zryo') : self::i($d, 'atanka');
                        $m['siryo'] = $seisyu === '3' ? $by('zryo') : self::i($d, 'skijyr');
                        $m['biko'] = $hsFlg ? $this->bikoHensyu($ryoh, $d, $hs) : '';
                        break;
                }
                $m['suryo'] = 1;
                $m['tani'] = '室';
                $this->out[] = $m;

                // 市負担（適用フラグ 1）：同じ行を写して、市負担の額の行を足す
                if (self::i($d, 'tekiflg') === 1) {
                    $c = $m;
                    $c['recno'] = ++$this->rec;
                    $c['mei1'] = $heyanm . ' ' . $m['mei2'];
                    $c['mei2'] = '浜松市負担額';
                    $c['suryo'] = 0;
                    $c['tani'] = '';
                    $c['tanka'] = 0;
                    $kg = self::i($d, 'kgritu');
                    $c['biko'] = '特別減免:' . $kg;
                    $base = match ($ryoh) { 'A' => self::i($d, 'akijun'), 'P' => self::i($d, 'pkijun'), 'N' => self::i($d, 'nkijun'), 'Z' => self::i($d, 'skijyr'), default => null };
                    if ($base !== null) {
                        $c['siryo'] = VbMath::cint(ceil(($base * $kg) / 100)) * -1;
                    }
                    $this->out[] = $c;
                }
            }
        }

        // 直前割引
        if (self::i($d, 'warikin') !== 0) {
            $m = $this->newMeisai(self::i($d, 'siyoub'), $sisecd, $heyacd, '');
            $m['mei1'] = '直前割引';
            $m['mei2'] = '';
            $m['tanka'] = 0;
            $m['siryo'] = self::i($d, 'warikin') - (self::i($d, 'warikin') * 2);
            $this->out[] = $m;
        }
        // ペナルティ
        if (self::i($d, 'penar') !== 0) {
            $m = $this->newMeisai(self::i($d, 'siyoub'), $sisecd, $heyacd, '');
            $m['mei1'] = $heyanm;
            $m['mei2'] = '変更';
            $m['tanka'] = self::i($d, 'penar');
            $m['siryo'] = self::i($d, 'penar');
            $this->out[] = $m;
        }
        // 延長（精算）
        if ($seisyu === 'S' && self::i($d, 'schokr') !== 0) {
            $this->enchoMeisai($d, $heyanm, $hs);
        }

        if ($seisyu === 'S') {
            $this->bihinHensyu($d, 1);
            $this->syoshituHensyu($d);
            if (self::i($d, 'reikbn') === 1) {
                $this->reiMeisai($d, $heyaM ?? [], $heyanm);
            }
            if (self::i($d, 'reihosei') !== 0) {
                $m = $this->newMeisai(self::i($d, 'siyoub'), $sisecd, $heyacd, '2');
                $m['suryo'] = 0;
                $m['tanka'] = 0;
                $m['mei1'] = $heyanm;
                $m['mei2'] = '冷暖房使用料';
                $m['siryo'] = self::i($d, 'reihosei');
                $m['penkbn'] = 9;
                $this->out[] = $m;
            }
            foreach ([['denkir', '1', '電気使用料'], ['suidor', '1', '水道使用料'], ['telr', '5', '電話使用料'], ['cyusyar', '7', '駐車場使用料']] as [$col, $kb, $nm]) {
                if (self::i($d, $col) !== 0) {
                    $m = $this->newMeisai(self::i($d, 'siyoub'), $sisecd, $heyacd, $kb);
                    $m['mei1'] = $heyanm;
                    $m['mei2'] = $nm;
                    $m['siryo'] = self::i($d, $col);
                    $m['penkbn'] = 9;
                    $this->out[] = $m;
                }
            }
            $this->bihinHensyu($d, 2); // その他
        }

        // 調整額（3割・7割・全額は出さない）
        if (! in_array($seisyu, ['3', '7', 'Z'], true)) {
            foreach ([1, 2] as $n) {
                $gk = self::i($d, "cyosgk{$n}");
                if ($gk === 0) {
                    continue;
                }
                $m = $this->newMeisai(self::i($d, 'siyoub'), '', '', '');
                $h = self::i($d, "hiyosyu{$n}");
                if (self::i($d, "kgflg{$n}") === 1) {
                    $m['bisykb'] = [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D'][$h] ?? '';
                    $m['siryo'] = $gk * -1;
                } else {
                    $m['bisykb'] = [1 => 'E', 2 => 'F', 3 => 'G', 4 => 'H'][$h] ?? '';
                    $m['siryo'] = $gk;
                }
                $m['tanka'] = 0;
                $m['mei1'] = self::s($d, "uchinm{$n}");
                $m['mei2'] = '';
                $m['suryo'] = 0;
                $this->out[] = $m;
            }
        }
    }

    /** 延長の明細（現行 FuncSeikyuMeisaiHensyu の「超過料明細追加」） */
    private function enchoMeisai(array $d, string $heyanm, array $hs): void
    {
        $m = $this->newMeisai(self::i($d, 'siyoub'), self::s($d, 'sisecd'), self::s($d, 'heyacd'), '3');
        $m['mei1'] = $heyanm;
        $m['mei2'] = '延長';
        $su = intdiv(self::i($d, 'enchob') + self::i($d, 'enchoa'), 30);
        $m['siryo'] = self::i($d, 'schokr');
        $m['suryo'] = $su;
        // 単価は延長料（2018.03.09 enchoInfoGet）。減免があっても単価はそのまま（2018.03.29）
        $tan = SeikyuKingakuCalc::enchoTanka($d, $hs === [] ? null : $hs);
        $gS = self::i($d, 'genmri');
        $gK = self::i($this->K, 'genmri');
        $biko = '';
        if ($gS === 0 && $gK === 0) {
            $m['tanka'] = $tan;
        } else {
            $ritu = $gS === 0 ? 100 - $gK : 100 - $gS;
            $m['tanka'] = $ritu === 0 ? 0 : $tan;
            $biko .= '特別減免:' . ($gK === 0 ? $gS : ($gS === 0 ? $gK : $gS));
        }
        $s = self::i($d, 'siyoub');
        $g = static fn (string $c): int => (int) ($hs[$c] ?? 0);
        $ix = 0;
        foreach ([1, 2, 3, 4] as $t) {
            if ($s >= $g("tekib{$t}") && $s < self::YMD_OVER) {
                $ix = $t;
            }
        }
        if (self::i($d, 'rihatan') !== 0 && $ix > 0) {
            if ($biko !== '') {
                $biko .= ' ';
            }
            if ($g("rihat{$ix}") !== 100) {
                $biko .= '割増:単独' . $g("rihat{$ix}");
            }
        }
        if (self::i($d, 'eiri') === 1 && $ix > 0) {
            if ($biko !== '') {
                $biko .= ' ';
            }
            if ($g("eritu{$ix}") !== 100) {
                $biko .= '割増:営利' . $g("eritu{$ix}");
            }
        }
        if (self::i($d, 'kyukbn') === 1) {
            if ($biko !== '') {
                $biko .= ' ';
            }
            $biko .= self::kyujitu($ix, $g);
        }
        // 延長の時刻（前延長・後延長だけ）
        $st = self::i($d, 'statim');
        $et = self::i($d, 'endtim');
        if ($biko !== '') {
            $biko .= ' ';
        }
        $bk = '';
        if (self::i($d, 'enchob') > 0) {
            $dt = self::sexa($st, self::i($d, 'enchob'));
            $bk .= intdiv($st, 100) . ':' . sprintf('%02d', $st % 100) . '～' . intdiv($dt, 100) . ':' . sprintf('%02d', $dt % 100);
        }
        if (self::i($d, 'enchoa') > 0) {
            $dt = self::sexa($et, self::i($d, 'enchoa') * -1);
            if (trim($bk) !== '') {
                $bk .= ',';
            }
            $bk .= intdiv($dt, 100) . ':' . sprintf('%02d', $dt % 100) . '～' . intdiv($et, 100) . ':' . sprintf('%02d', $et % 100);
        }
        $m['biko'] = $biko . $bk;
        $this->out[] = $m;
    }

    /** 休日の割増の備考（現行のくせ：3 は kritu4 を見て kritu3 を書く、4 は kritu1 を見て kritu4 を書く） */
    private static function kyujitu(int $ix, callable $g): string
    {
        return match ($ix) {
            1 => $g('kritu1') !== 100 ? '割増:休日' . $g('kritu1') : '',
            2 => $g('kritu2') !== 100 ? '割増:休日' . $g('kritu2') : '',
            3 => $g('kritu4') !== 100 ? '割増:休日' . $g('kritu3') : '',
            4 => $g('kritu1') !== 100 ? '割増:休日' . $g('kritu4') : '',
            default => '',
        };
    }

    /** 冷暖房の明細（数量は冷暖房1〜3の時間の切り上げの合計、単価は部屋マスタの使用日時点の料金） */
    private function reiMeisai(array $d, array $heyaM, string $heyanm): void
    {
        $s = self::i($d, 'siyoub');
        $g = static fn (string $c): int => (int) ($heyaM[$c] ?? 0);
        $tanka = $g('tekib2') <= $s ? ($g('tekib3') <= $s ? ($g('tekib4') <= $s ? $g('reiryo4') : $g('reiryo3')) : $g('reiryo2')) : $g('reiryo1');
        $su = 0;
        $biko = '';
        foreach ([1, 2, 3] as $n) {
            $a = self::i($d, "reista{$n}");
            $b = self::i($d, "reiend{$n}");
            $ah = intdiv($a, 100);
            $am = $a - $ah * 100;
            $bh = intdiv($b, 100);
            $bm = $b - $bh * 100;
            $mm = ($bh * 60 + $bm) - ($ah * 60 + $am);
            $hh = (int) floor($mm / 60);
            if (self::vbMod($mm, 60) > 0) {
                $hh++;
            }
            $su += $hh;
            $ts = ($ah + $am > 0) ? $ah . ':' . sprintf('%02d', $am) : '';
            $te = ($bh + $bm > 0) ? $bh . ':' . sprintf('%02d', $bm) : '';
            if ($ts !== '') {
                $biko .= $biko === '' ? $ts . '～' . $te : ',' . $ts . '～' . $te;
            }
        }
        $m = $this->newMeisai($s, self::s($d, 'sisecd'), self::s($d, 'heyacd'), '2');
        $m['suryo'] = $su;
        $m['tanka'] = $tanka;
        $m['mei1'] = $heyanm;
        $m['mei2'] = '冷暖房使用料';
        $m['siryo'] = self::i($d, 'reir');
        $m['penkbn'] = 0;
        $m['biko'] = $biko;
        $this->out[] = $m;
    }

    /** 現行 SubBikoHensyuShori */
    private function bikoHensyu(string $ryoh, array $d, array $hs): string
    {
        $g = static fn (string $c): int => (int) ($hs[$c] ?? 0);
        $s = self::i($d, 'siyoub');
        $ix = 0;
        foreach ([1, 2, 3, 4] as $t) {
            if ($s >= $g("tekib{$t}") && $s < self::YMD_OVER) {
                $ix = $t;
            }
        }
        $b = '';
        $rate = static function (string $col, string $label) use ($g, $ix): string {
            if ($ix === 0) {
                return '';
            }

            return $g("{$col}{$ix}") !== 100 ? $label . $g("{$col}{$ix}") : '';
        };
        if (str_contains(self::s($d, 'junbih'), $ryoh)) {
            $b .= $rate('junbi', '割引:準備リハ');
        }
        if (str_contains(self::s($d, 'rihah1'), $ryoh)) {
            $b .= $rate('riha', '割引:準備リハ');
        }
        if (str_contains(self::s($d, 'rihah2'), $ryoh)) {
            $b .= $rate('riha', '割引:準備リハ');
        }
        if (str_contains(self::s($d, 'tekyoh'), $ryoh)) {
            $b .= $rate('tekyo', '割引:撤去');
        }
        if (str_contains(self::s($d, 'sueokih'), $ryoh)) {
            $b .= $rate('sueo', '割引:据置');
        }
        if (self::i($d, 'hukkbn') === 1 && self::i($d, 'hukrit') !== 100) {
            $b .= '割引：複合' . self::i($d, 'hukrit');
        }
        if (self::i($d, 'eiri') === 1) {
            $b .= $rate('eritu', '割増:営利');
        }
        if (self::i($d, 'kyukbn') === 1) {
            $b .= self::kyujitu($ix, $g);
        }
        $gK = self::i($this->K, 'genmri');
        $gS = self::i($d, 'genmri');
        if (! ($gK === 0 && $gS === 0)) {
            $b .= '特別減免:' . ($gK === 0 ? $gS : ($gS === 0 ? $gK : $gS));
        }
        if (self::i($d, 'rihatan') !== 0) {
            $b .= $rate('rihat', '割増:単独');
        }
        if ($this->seisyu === '3') {
            $b = ''; // 3割は備考を出さない
        }

        return $b;
    }

    /** 現行 FuncBihinHensyu（type 1）・FuncSonotaHensyu（type 2） */
    private function bihinHensyu(array $d, int $type): void
    {
        foreach (($this->src['bihin'])(self::i($d, 'ynendo'), self::i($d, 'yrenbn'), self::i($d, 'yoyeda'), $type) as $b) {
            if (self::i($b, 'jitusu') <= 0) {
                continue;
            }
            $kb = $type === 1 ? '1' : ((self::s($b, 'daibun') === '88' && self::s($b, 'chubun') !== '05') ? '5' : '1');
            $m = $this->newMeisai(self::i($d, 'siyoub'), self::s($d, 'sisecd'), self::s($d, 'heyacd'), $kb);
            $m['hsiscd'] = self::s($b, 'hsiscd');
            $m['hheycd'] = self::s($b, 'hheycd');
            $m['mei1'] = ($this->src['bihsybName'])(self::s($b, 'daibun') . self::s($b, 'chubun') . self::s($b, 'syobun')) ?? '';
            $m['suryo'] = self::i($b, 'jitusu');
            $m['suryoa'] = self::i($b, 'kakina') === 0 ? 0 : self::i($b, 'gozen');
            $m['suryop'] = self::i($b, 'kakinp') === 0 ? 0 : self::i($b, 'gogo');
            $m['suryon'] = self::i($b, 'kakinn') === 0 ? 0 : self::i($b, 'yakan');
            $cz = self::i($b, 'chozen') + self::i($b, 'chogo');
            if (self::i($b, 'kakinc') === 0) {
                $m['suryoe'] = 0;
            } else {
                $sum = $m['suryoa'] + $m['suryop'] + $m['suryon'] + $cz;
                $m['suryoe'] = $sum > $m['suryo'] ? $cz - ($sum - $m['suryo']) : $cz;
            }
            $m['siryo'] = self::i($b, 'bihryo');
            $m['tanka'] = self::i($b, 'tanka');
            $biko = '';
            if ($type === 1) {
                // 備品共通マスタの備品付記（2018.04.18）
                $k = ($this->src['bihinkyotu'])(self::i($b, 'syosyb'), self::s($b, 'daibun'), self::s($b, 'chubun'), self::s($b, 'syobun'),
                    self::i($b, 'kikacd'), self::s($b, 'hsiscd'), self::s($b, 'hheycd'));
                if ($k !== null && trim((string) ($k['bihfki'] ?? '')) !== '') {
                    $biko .= (string) $k['bihfki'];
                }
            }
            if (self::i($b, 'genmri') !== 0) {
                $biko .= '特別減免:' . self::i($b, 'genmri');
            }
            $m['biko'] = $biko;
            $this->out[] = $m;
        }
    }

    /** 現行 FuncSyoshituHensyu */
    private function syoshituHensyu(array $d): void
    {
        foreach (($this->src['syositu'])(self::i($d, 'ynendo'), self::i($d, 'yrenbn'), self::i($d, 'yoyeda')) as $y) {
            $syosis = self::s($y, 'syosis');
            $syohey = self::s($y, 'syohey');
            $hm = ($this->src['heya'])($syosis, $syohey);
            $ok = $hm !== null;
            $heyanm = $ok ? (string) $hm['heyanm'] : '';
            $hs = ($this->src['heyashiyoryo'])($syosis, $syohey) ?? [];
            $g = static fn (string $c): int => (int) ($hs[$c] ?? 0);
            $s = self::i($d, 'siyoub');
            $t = $g('tekib2') <= $s ? ($g('tekib3') <= $s ? ($g('tekib4') <= $s ? '41' : '31') : '21') : '11';
            [$tA, $tP, $tN, $tZ, $tE] = [$g("aryo{$t}"), $g("pryo{$t}"), $g("nryo{$t}"), $g("zryo{$t}"), $g("enryo{$t}")];
            $st = self::i($y, 'statim');
            $et = self::i($y, 'endtim');
            $tanka = 0;
            $uA = $uP = $uN = $uE = 0;
            $fuku = false;
            if (! str_contains($heyanm, '延長')) {
                if ($st >= 900 && $st <= 1200 && $syosis !== '21') {
                    if ($et <= 1200) {
                        [$tanka, $uA] = [$tA, 1];
                    } elseif ($et <= 1700) {
                        [$tanka, $uA, $uP, $fuku] = [$tA + $tP, 1, 1, true];
                    } else {
                        [$tanka, $uA, $uP, $uN, $fuku] = [$tZ, 1, 1, 1, true];
                    }
                } elseif ($st >= 1300 && $st <= 1700) {
                    if ($et <= 1700) {
                        [$tanka, $uP] = [$tP, 1];
                    } else {
                        [$tanka, $uP, $uN, $fuku] = [$tP + $tN, 1, 1, true];
                    }
                } elseif ($st >= 1800 && $st <= 2200) {
                    [$tanka, $uN] = [$tN, 1];
                } elseif ($st >= 900 && $st <= 1230 && $syosis === '21') {
                    if ($et <= 1230) {
                        [$tanka, $uA] = [$tA, 1];
                    } elseif ($et <= 1700) {
                        [$tanka, $uA, $uP, $fuku] = [$tA + $tP, 1, 1, true];
                    } else {
                        [$tanka, $uA, $uP, $uN, $fuku] = [$tZ, 1, 1, 1, true];
                    }
                }
            } else {
                // 延長の諸室（単価 0 なら現行は 0 で割って止まる。ここでは 0 とする）
                $tanka = $tE;
                $uE = $tanka === 0 ? 0 : (int) floor(self::i($y, 'siyour') / $tanka);
            }

            $base = function (string $mei2, int $tk) use ($d, $syosis, $syohey, $heyanm, $fuku): array {
                $m = $this->newMeisai(self::i($d, 'siyoub'), self::s($d, 'sisecd'), self::s($d, 'heyacd'), '9');
                $m['hsiscd'] = $syosis;
                $m['hheycd'] = $syohey;
                $m['mei1'] = $heyanm;
                $m['suryo'] = 1;
                $m['tani'] = '室';
                $m['mei2'] = $mei2;

                return $this->tankaSiryoBiko($d, $syosis, $syohey, $tk, $fuku, $m);
            };
            if ($uA === 1 && $uP === 1 && $uN === 1) {
                $this->out[] = $base('全日', $tanka);
            } else {
                if ($uA === 1) {
                    $this->out[] = $base('午前', $tA);
                }
                if ($uP === 1) {
                    $this->out[] = $base('午後', $tP);
                }
                if ($uN === 1) {
                    $this->out[] = $base('夜間', $tN);
                }
                if ($uE !== 0) {
                    $m = $this->newMeisai(self::i($d, 'siyoub'), self::s($d, 'sisecd'), self::s($d, 'heyacd'), '4');
                    $m['hsiscd'] = $syosis;
                    $m['hheycd'] = $syohey;
                    $m['mei1'] = $heyanm;
                    $m['suryo'] = $uE;
                    $m['tani'] = '室';
                    $m['biko'] = self::syoEnchoBiko($st, $et, self::s($d, 'sisecd'));
                    $this->out[] = $this->tankaSiryoBiko($d, $syosis, $syohey, $tE, $fuku, $m);
                }
            }
        }
    }

    /** 延長の諸室の備考（前延長・後延長の時刻） */
    private static function syoEnchoBiko(int $st, int $et, string $sisecd): string
    {
        $toMin = static fn (int $hhmm): int => intdiv($hhmm, 100) * 60 + ($hhmm % 100); // 24時以降は翌日として足し上がる
        $s = $toMin($st);
        $e = $toMin($et);
        $mae = 0;
        $ato = 0;
        $after = static function (int $e) use ($sisecd, $toMin): int {
            if ($e >= $toMin(2200)) {
                return $e - $toMin(2200);
            }
            if ($e >= $toMin(1700)) {
                return $e - $toMin(1700);
            }
            if ($e >= $toMin(1230) && $sisecd === '21') {
                return $e - $toMin(1230);
            }
            if ($e >= $toMin(1200) && $sisecd !== '21') {
                return $e - $toMin(1200);
            }

            return -1;
        };
        if ($s <= $toMin(900)) {
            $mae = $toMin(900) - $s;
            $a = $after($e);
            $ato = $a >= 0 ? $a : ($e >= $toMin(900) ? $e - $toMin(900) : 0);
        } elseif ($s <= $toMin(1300)) {
            $mae = $toMin(1300) - $s;
            $ato = max(0, $after($e));
        } elseif ($s <= $toMin(1700)) {
            $mae = $toMin(1700) - $s;
            $ato = max(0, $after($e));
        } elseif ($s <= $toMin(1800)) {
            $mae = $toMin(1800) - $s;
            $ato = $e >= $toMin(2200) ? $e - $toMin(2200) : ($e >= $toMin(1700) ? $e - $toMin(1700) : 0);
        }
        $bk = '';
        if ($mae > 0) {
            $dt = self::sexa($st, $mae);
            $a = intdiv($st, 100) . ':' . sprintf('%02d', $st % 100);
            $b = intdiv($dt, 100) . ':' . sprintf('%02d', $dt % 100);
            if ($a !== $b) {
                $bk .= $a . '～' . $b;
            }
        }
        if ($ato > 0) {
            $dt = self::sexa($et, $ato * -1);
            $a = intdiv($et, 100) . ':' . sprintf('%02d', $et % 100);
            $b = intdiv($dt, 100) . ':' . sprintf('%02d', $dt % 100);
            if ($a !== $b) {
                if (trim($bk) !== '') {
                    $bk .= ',';
                }
                $bk .= $b . '～' . $a;
            }
        }

        return $bk;
    }

    /** 現行 tankaSiryoBikoSet（くせ：予約共通だけ減免のとき、単価を減免して使用料は 0 のまま） */
    private function tankaSiryoBiko(array $d, string $syosis, string $syohey, int $tanka, bool $fuku, array $m): array
    {
        $m['tanka'] = $tanka;
        $gS = self::i($d, 'genmri');
        $gK = self::i($this->K, 'genmri');
        if ($gS === 0 && $gK === 0) {
            $m['siryo'] = $m['tanka'];
            if (self::i($d, 'syoflg') !== 0 && ! $fuku) {
                $v = ($this->src['syosituSiyour'])(self::i($d, 'ynendo'), self::i($d, 'yrenbn'), self::i($d, 'yoyeda'), $syosis, $syohey);
                if ($v !== null) {
                    $m['siryo'] = $v;
                }
            }
        } else {
            if ($gS === 0) {
                $r = 100 - $gK;
                if ($r === 0) {
                    $m['siryo'] = 0;
                } else {
                    $m['tanka'] = VbMath::cint($m['tanka'] * ($r / 100.0));
                }
            } else {
                $r = 100 - $gS;
                $m['siryo'] = $r === 0 ? 0 : VbMath::cint($m['tanka'] * ($r / 100.0));
            }
            $m['biko'] .= '特別減免:' . ($gK === 0 ? $gS : ($gS === 0 ? $gK : $gS));
        }

        return $m;
    }

    /** 現行 FuncSupportHensyu */
    private function supportHensyu(): void
    {
        $y = self::i($this->K, 'ynendo');
        $r = self::i($this->K, 'yrenbn');
        $m = $this->newMeisai(self::i($this->K, 'endymd'), '', '', '6');
        $m['mei1'] = 'サポートサービス';
        $m['suryo'] = 0;
        $m['siryo'] = 0;
        $m['tanka'] = 0;
        $this->out[] = $m;
        foreach (($this->src['supports'])($y, $r) as $s) {
            if (self::i($s, 'torflg') !== 0) {
                continue;
            }
            $m = $this->newMeisai(self::i($s, 'tsymd'), self::s($s, 'hsiscd'), self::s($s, 'hheycd'), '6');
            $m['hsiscd'] = self::s($s, 'hsiscd');
            $m['hheycd'] = self::s($s, 'hheycd');
            $cd = self::s($s, 'cdsvn');
            $nm = ($this->src['bihsybName'])($cd);
            $m['mei1'] = $nm === null ? '' : '　' . $nm;
            $m['suryo'] = self::i($s, 'suryo');
            $m['siryo'] = self::i($s, 'servgk');
            $m['tanka'] = self::i($s, 'tanka');
            $f = ($this->src['bihfki3'])(substr($cd, 0, 2), substr($cd, 2, 2), substr($cd, 4, 2));
            $m['biko'] = ($f !== null && trim($f) !== '') ? $f : '';
            $this->out[] = $m;
        }
        $m = $this->newMeisai(0, '', '', '6');
        $m['mei1'] = '　サポートサービス手数料';
        $m['suryo'] = 1;
        $m['siryo'] = self::i($this->K, 'stesryo');
        $m['tanka'] = self::i($this->K, 'stesryo');
        $this->out[] = $m;
    }

    // ───────────── 道具 ─────────────

    /** @return array<string, mixed> */
    private function newMeisai(int $siyoym, string $sisecd, string $heyacd, string $bisykb): array
    {
        return [
            'recno' => ++$this->rec, 'siyoym' => $siyoym, 'mei1' => '', 'mei2' => '', 'suryo' => 0, 'tani' => '',
            'tanka' => 0, 'siryo' => 0, 'biko' => '', 'sisecd' => $sisecd, 'heyacd' => $heyacd, 'bisykb' => $bisykb,
            'hsiscd' => '', 'hheycd' => '', 'entymd' => $this->entymd, 'penkbn' => 0,
            'suryoa' => 0, 'suryop' => 0, 'suryon' => 0, 'suryoe' => 0,
        ];
    }

    /** 現行 FuncSexagesimalScale（時刻 hhmm に分を足す・引く） */
    public static function sexa(int $bTime, int $addMin): int
    {
        $h = intdiv($bTime, 100);
        $m = $bTime % 100;
        if ($addMin >= 0) {
            $v = $m + $addMin;
            if ($v >= 60) {
                $h += intdiv($v, 60);
                $m = $v % 60;
            } else {
                $m += $addMin;
            }
        } else {
            $r = -$addMin;
            if ($r % 60 === 0) {
                $h -= intdiv($r, 60);
            } else {
                $v = $m - $r;
                if ($v >= 0) {
                    $m = $v;
                } else {
                    $h -= intdiv($r, 60);
                    if (self::vbMod($v, 60) === 0) {
                        $m = 0;
                    } else {
                        $m = 60 + self::vbMod($v, 60);
                        $h -= 1;
                    }
                }
            }
        }

        return $h * 100 + $m;
    }

    /** VB の Mod（符号は割られる数に合わせる。PHP の % と同じ） */
    private static function vbMod(int $a, int $b): int
    {
        return $a % $b;
    }

    private static function i(array $r, string $c): int
    {
        $v = $r[$c] ?? 0;

        return $v === null || $v === '' ? 0 : VbMath::cint((float) $v);
    }

    private static function s(array $r, string $c): string
    {
        return (string) ($r[$c] ?? '');
    }
}
