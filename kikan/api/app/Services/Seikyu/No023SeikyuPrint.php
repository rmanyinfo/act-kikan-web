<?php

declare(strict_types=1);

namespace App\Services\Seikyu;

use App\Repositories\Seikyu\No023SeikyuJohoRepository;
use App\Services\Common\CellReport;
use App\Services\Common\Jan13Barcode;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * 請求書発行（現行 FormSeikyuSyuturyoku：FuncSeikyuInfoDisp・FuncSeikyuMeisaiDisp・FuncPrintSeikyu3・FuncPrintSeikyu・barcodeOutput）
 *
 *   ・3割は「請求書３割」、それ以外は「請求書」シート。印刷は2部（2部目は「(控)」のシート）、Excel・PDF は1部だけ
 *   ・明細は1ページ目の「明細最大行数1」行を超えると「明細」シートへ（以降は「明細最大行数2」行ごと）
 *   ・合計請求額が 999,999 円以下ならバーコード（JAN13：20＋支払コード0001＋金額6桁）
 *   ・ページは現行の書き方のまま「1／3」の形（現行は String.Format("{0:000}／…", 文字列) なので0埋めされない）
 *
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
 */
class No023SeikyuPrint
{
    private const BAR_MAX = 999999;

    private const BAR_INSTORE = '20';

    /** 現行 _BAR_WIDTH・_BAR_HEIGHT（VBReport の AddImage の幅・高さ。mm として扱う） */
    private const BAR_W = 45.0;

    private const BAR_H = 15.0;

    public function __construct(private readonly No023SeikyuJohoRepository $repo)
    {
    }

    /** 現行 CInt(Val(x)) */
    private static function v(mixed $x): int
    {
        if ($x === null || $x === '') {
            return 0;
        }

        return \App\Http\Controllers\Seikyu\No023SeikyuJohoController::valInt((string) $x);
    }

    private static function n0(int $v): string
    {
        return number_format($v);
    }

    /** "2026/12/02" → 日付（現行 IsDate → CDate）。0000/00/00 などは null */
    private static function date(mixed $s): ?\DateTimeImmutable
    {
        $s = trim((string) $s);
        if (! preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $s, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return new \DateTimeImmutable("{$m[1]}-{$m[2]}-{$m[3]}");
    }

    /** 現行 FuncStrMerge：合わせて len 文字に満たなければ、間を全角空白で埋める */
    public static function strMerge(string $a, string $b, int $len): string
    {
        $l = mb_strlen($a) + mb_strlen($b);

        return $l >= $len ? $a . $b : $a . str_repeat('　', $len - $l) . $b;
    }

    /** 現行 FuncBikoCheck：割引・割増があれば true（減免があれば false） */
    public static function wari(string $biko): bool
    {
        $w = str_contains($biko, '割引') || str_contains($biko, '割増');

        return str_contains($biko, '減免') ? false : $w;
    }

    /**
     * 請求書発行の画面に出すもの（現行 FuncSeikyuInfoDisp・FuncSeikyuMeisaiDisp）
     *
     * @return array<string, mixed>|null
     */
    public function info(string $seino): ?array
    {
        $r = $this->repo->printSeikyu($seino);
        if ($r === null) {
            return null;
        }
        $seisyu = trim((string) $r['請求種類']);
        $bunkbn = self::v($r['分割区分']);
        [$no] = explode('-', $seino);
        $kokcd = $bunkbn === 0
            ? $this->repo->printKyotuKokcd(self::v(substr($no, 0, 2)), self::v(substr($no, 2, 5)))
            : (string) ($r['分割先顧客コード'] ?? '');

        // 施設使用料（2020-12-16 の統合後の計算）
        if ($bunkbn === 0) {
            if (in_array($seisyu, ['3', '7', 'Z'], true)) {
                $sisetu = self::v($r['skijyr']) + self::v($r['penar']);
            } else {
                $sisetu = self::v($r['skijyr']) + self::v($r['schokr']) + self::v($r['sschosgk']) + self::v($r['penar']) - self::v($r['warikin']);
                // 現行：sftnflg も sftng を読んでいる（SQL の別名）。0 でなければ市負担を引く
                $sisetu -= self::v($r['sftnflg']) === 0 ? 0 : self::v($r['sftng']);
            }
            $syositu = self::v($r['syosir']) + self::v($r['syoencho']) + self::v($r['syochosgk']);
            $bihin = self::v($r['bihinr']) + self::v($r['bichosgk']) + self::v($r['denkir']) + self::v($r['suidor']);
            $sonota = self::v($r['その他使用料']);
        } else {
            $sisetu = self::v($r['施設使用料']);
            $syositu = self::v($r['諸室使用料']);
            $bihin = self::v($r['備品使用料']);
            // 2026-12-10 太田さんのご質問（No.50 の預り金が 0）からの点検：PostgreSQL は英字の別名を小文字で返す（その他使用料S → その他使用料s）。前は分割した請求の請求書がエラーで止まっていた
            $sonota = self::v($r['その他使用料S'] ?? $r['その他使用料s'] ?? null) + self::v($r['駐車場使用料']);
        }
        $meisai = $this->repo->printMeisai($seino);
        if ($bunkbn === 1) {
            // 2020-09-18 備品諸室区分の細分化：分割先は明細の加算・減算を各使用料に足す
            foreach ($meisai as $m) {
                $k = self::v($m['金額']);
                match (trim((string) $m['備品諸室区分'])) {
                    'A', 'E' => $sisetu += $k,
                    'B', 'F' => $syositu += $k,
                    'C', 'G' => $bihin += $k,
                    'D', 'H' => $sonota += $k,
                    default => null,
                };
            }
        }
        $s = $seisyu === 'S';
        $seigaku = self::v($r['請求額']);
        $kabusk = self::v($r['過不足額']);
        $bunsei = self::v($r['今回分割先請求額']);
        if ($kabusk > 0) {
            $seigaku += $kabusk;
        }
        if ($bunsei !== 0) {
            $seigaku += $bunsei;
        }

        // 明細の一覧（現行 FuncSeikyuMeisaiDisp）
        $rows = [];
        $prev = null;
        foreach ($meisai as $i => $m) {
            $siyou = (string) $m['使用日'];
            $siyou = self::v(str_replace('/', '', $siyou)) <= 0 ? '' : $siyou;
            $biko = (string) ($m['備考'] ?? '');
            $kin = self::v($m['金額']);
            if (self::wari($biko)) {
                $kin = intdiv($kin, 10) * 10;
            }
            $suryo = self::v($m['数量']);
            $tanka = (trim((string) $m['ペナルティ区分']) === '9' || (string) $m['名称１'] === '直前割引') ? 0 : self::v($m['単価']);
            $rows[] = [
                'no' => $i + 1, 'recno' => self::v($m['レコード番号']),
                'siyou' => $siyou, 'siyouSame' => $siyou === $prev, // 同じ日は白字（現行：見えなくする）
                'name' => self::strMerge((string) ($m['名称１'] ?? ''), (string) ($m['名称２'] ?? ''), 15),
                'suryo' => $suryo <= 0 ? '' : self::n0($suryo),
                'a' => self::v($m['午前']) !== 0 ? self::n0(self::v($m['午前'])) : '',
                'p' => self::v($m['午後']) !== 0 ? self::n0(self::v($m['午後'])) : '',
                'n' => self::v($m['夜間']) !== 0 ? self::n0(self::v($m['夜間'])) : '',
                'e' => self::v($m['延長']) !== 0 ? self::n0(self::v($m['延長'])) : '',
                'tanka' => $tanka <= 0 ? '' : self::n0($tanka),
                'kin' => self::n0($kin), 'biko' => $biko,
            ];
            if ($siyou !== $prev) {
                $prev = $siyou;
            }
        }

        return [
            'seino' => (string) $r['請求番号'], 'seikyb' => (string) $r['請求日'], 'nouki' => (string) $r['納期'],
            'siyobs' => (string) $r['使用開始日'], 'siyobe' => (string) $r['使用終了日'],
            'kokcd' => $kokcd, 'kokkj' => (string) ($r['請求者名漢字'] ?? ''), 'moyonm' => (string) ($r['催物名称'] ?? ''),
            'seisyu' => $seisyu, 'bunkbn' => $bunkbn,
            'sisetu' => $sisetu, 'bihin' => $s ? $bihin : 0, 'sonota' => $s ? $sonota : 0, 'syositu' => $s ? $syositu : 0,
            'rei' => $s ? self::v($r['冷暖房使用料']) : 0,
            'ssryo' => $s ? ($bunkbn === 0 ? self::v($r['ssryo']) : self::v($r['サポートサービス料'])) : 0,
            'seigaku' => $seigaku, 'gokeis' => self::v($r['合計請求額']),
            'meisai' => $rows,
        ];
    }

    /**
     * 請求書を作る（現行 btnOutput_Click → FuncPrintSeikyu3／FuncPrintSeikyu）
     *
     * @param  bool  $twoCopies  印刷のとき true（控えも作る）。Excel・PDF は false（現行：ファイルは1部分のみ）
     * @param  int  $mikanpu  未還付金（現行：一覧の「還付」で「未納」の請求の請求金額の合計×−1）
     */
    public function build(string $seino, bool $withMeisai, bool $twoCopies, int $mikanpu, string $tmpDir): Spreadsheet
    {
        $info = $this->info($seino);
        if ($info === null) {
            throw new \App\Exceptions\KikanMessageException('請求入力', '請求データがありません', 404);
        }
        $template = resource_path('templates/Seikyu/請求書.xlsx');
        $x = new CellReport($template);
        $work = $this->repo->printSeikyu($seino);
        $meisai = $this->repo->printMeisai($seino);
        $unyo = $this->repo->printUnyo() ?? [];
        $san = $info['seisyu'] === '3';
        $sheet = $san ? '請求書３割' : '請求書';
        [$no] = explode('-', $seino);
        $nyukinZ = $san ? 0 : $this->repo->printSumNyukinZ(self::v(substr($no, 0, 2)), self::v(substr($no, 2)));

        $max1 = $x->var('**明細最大行数1', 0);
        $dan1 = $x->var('**明細段数1', 1);
        $max2 = $x->var('**明細最大行数2', 0);
        $dan2 = $x->var('**明細段数2', 1);

        // 明細の行数の見込み（ページの分母。2024-06-12 の数え方）
        $yy = 0;
        $tmp = null;
        $spEx = true;
        foreach ($meisai as $m) {
            if ($yy === 0) {
                $tmp = $m;
                $yy = 1;
            }
            if ((string) $m['名称１'] === 'サポートサービス' && self::v($m['数量']) === 0) {
                $spEx = false;
                $yy++;
            }
            if ((string) $m['使用日'] !== (string) $tmp['使用日'] && $spEx) {
                $yy++;
            }
            $n1 = (string) ($m['名称１'] ?? '');
            $n2 = (string) ($m['名称２'] ?? '');
            if (! (self::v($m['金額']) < 0) || str_contains($n1, '浜松市負担額') || str_contains($n1, '直前割引') || str_contains($n2, '浜松市負担額') || str_contains($n2, '直前割引')) {
                $yy++;
            }
            $tmp = $m;
        }
        $yy += 3; // 使用料計・請求済額・今回請求額
        $pp = ($yy - $max1) < 0 ? 1 : (int) ceil(($yy - $max1) / max(1, $max2)) + 1;

        // 非3割：明細の合計（2017-06-05）
        $gokeiMeisai = 0;
        foreach ($meisai as $m) {
            $gokeiMeisai += self::v($m['金額']);
        }

        $bar = null;
        $copies = $twoCopies ? 2 : 1;
        for ($busu = 1; $busu <= $copies; $busu++) {
            $hikae = $busu === 2 ? '(控)' : '';
            $row = $work;
            $x->pageStart($sheet . $hikae);
            $p = 1;
            $y = 0;
            $breakFlg = false;
            $kp = false;
            $x->cell('**発行日', new \DateTimeImmutable());
            $x->cell('**ページ', "{$p}／{$pp}");
            if ($d = self::date($row['請求日'])) {
                $x->cell('**請求日', $d);
            }
            $x->cell('**請求番号', $row['請求番号']);
            $x->cell('**請求種類名称', $row['請求種類名称']);
            $x->cell('**顧客コード', $info['kokcd']);
            $yubin = trim((string) ($row['請求先郵便番号'] ?? ''));
            $x->cell('**郵便記号', mb_strlen($yubin) >= 8 ? '〒' : '');
            $x->cell('**請求先郵便番号', mb_strlen($yubin) >= 8 ? $yubin : '');
            $x->cell('**住所', str_replace("\n", '', (string) ($row['住所'] ?? '')));
            $x->cell('**住所方書', str_replace("\n", '', (string) ($row['住所方書'] ?? '')));
            $x->cell('**請求者名漢字', $row['請求者名漢字']);
            $x->cell('**予約番号', $row['予約番号']);
            $x->cell('**催物名称', $row['催物名称']);
            foreach (['使用開始日', '使用終了日', '納期'] as $k) {
                if ($d = self::date($row[$k])) {
                    $x->cell("**{$k}", $d);
                }
            }

            if ($san) {
                $gokei = self::v($row['合計請求額']);
                $x->cell('**合計請求額', $gokei);
                $x->cell('**内消費税額', (int) floor($gokei * 10 / 110));
                if ((string) $row['請求区分'] === '0') {
                    foreach (['諸室使用料', '施設使用料', '備品使用料', '冷暖房使用料', 'その他使用料', 'サポートサービス料'] as $k) {
                        $x->cell("**{$k}", $row[$k]);
                    }
                    $sg = self::v($row['過不足額']) > 0 ? self::v($row['請求額']) + self::v($row['過不足額']) : self::v($row['請求額']);
                    if (self::v($row['今回分割先請求額']) !== 0) {
                        $sg += self::v($row['今回分割先請求額']);
                    }
                    $x->cell('**請求額', $sg);
                } else {
                    $x->cell('**施設使用料', $row['合計請求額']);
                    foreach (['諸室使用料', '備品使用料', '冷暖房使用料', 'その他使用料', '請求額', 'サポートサービス料'] as $k) {
                        $x->cell("**{$k}", 0);
                    }
                }
                $barValue = $gokei;
                $prnGokei = $gokei;
            } else {
                // 現行は画面の表示（カンマ付きの文字）をそのまま書いている
                $x->cell('**諸室使用料', self::n0($info['syositu']));
                $x->cell('**施設使用料', self::n0($info['sisetu']));
                $x->cell('**備品使用料', self::n0($info['bihin']));
                $x->cell('**冷暖房使用料', self::n0($info['rei']));
                $x->cell('**その他使用料', self::n0($info['sonota']));
                $x->cell('**サポートサービス料', self::n0($info['ssryo']));
                $x->cell('**請求額', self::n0($info['seigaku']));
                // 2017-07-26：合計請求額は画面の合計請求額（明細から計算しない）
                $prnGokei = $info['gokeis'];
                $x->cell('**合計請求額', self::n0($prnGokei));
                $x->cell('**内消費税額', (int) floor($prnGokei * 10 / 110));
                $barValue = $prnGokei;
            }
            // 口座・財団（現行：運用条件）
            $x->cell('**金融機関名称1', $unyo['kinnm1'] ?? '');
            $x->cell('**金融機関支店名称1', $unyo['sitenm1'] ?? '');
            $x->cell('**口座種別1', (string) ($unyo['kouzsy1'] ?? '0') === '0' ? '普通' : '当座');
            $x->cell('**口座番号1', $unyo['kouzno1'] ?? '');
            $x->cell('**口座名義漢字1', $unyo['kouzkj1'] ?? '');
            if (trim((string) ($unyo['kinnm2'] ?? '')) !== '') {
                $x->cell('**金融機関名称2', $unyo['kinnm2']);
                $x->cell('**金融機関支店名称2', $unyo['sitenm2'] ?? '');
                $x->cell('**口座種別2', (string) ($unyo['kouzsy2'] ?? '0') === '0' ? '普通' : '当座');
                $x->cell('**口座番号2', $unyo['kouzno2'] ?? '');
                $x->cell('**口座名義漢字2', $unyo['kouzkj2'] ?? '');
            }
            $x->cell('**財団郵便番号', $unyo['zapost'] ?? '');
            $x->cell('**財団住所', $unyo['zaaddr'] ?? '');
            $x->cell('**財団名漢字', $unyo['zaikj'] ?? '');
            $x->cell('**財団理事長漢字', $unyo['rijikj'] ?? '');
            // バーコード（999,999 円以下のときだけ）
            if ($barValue <= self::BAR_MAX && $barValue >= 0) {
                if ($bar === null) {
                    $bar = $tmpDir . DIRECTORY_SEPARATOR . 'barcode_' . bin2hex(random_bytes(6)) . '.png';
                    Jan13Barcode::png(self::BAR_INSTORE . '0001' . sprintf('%06d', $barValue), $bar);
                }
                $x->image('**バーコード', $bar, self::BAR_W, self::BAR_H);
            }

            if ($withMeisai) {
                // 改ページ（現行の「改頁判定」）
                $brk = function () use ($x, &$y, &$p, &$breakFlg, &$kp, $max1, $max2, $row, &$pp): void {
                    $max = $breakFlg ? $max2 : $max1;
                    if ($y > 0 && $y > $max - 1) {
                        $x->pageEnd();
                        $breakFlg = true;
                        $x->pageStart('明細');
                        $p++;
                        $y = 0;
                        $x->cell('**請求番号', $row['請求番号']);
                        $x->cell('**ページ', "{$p}／{$pp}");
                        $kp = true;
                    }
                };
                $line = function (string $name, mixed $kin, ?string $biko = null) use ($x, &$y): void {
                    $x->cell('**名称', $name, 0, $y);
                    $x->cell('**金額', $kin, 0, $y);
                    if ($biko !== null) {
                        $x->cell('**備考', $biko, 0, $y);
                    }
                };
                $next = function () use (&$y, &$breakFlg, $dan1, $dan2): void {
                    $y += $breakFlg ? $dan2 : $dan1;
                };
                $gokei = 0;
                $shokei = 0;
                $zenkai = '';
                if ($san) {
                    $this->meisai3($x, $meisai, $row, $brk, $line, $next, $y, $p, $kp, $gokei, $shokei, $zenkai, $breakFlg, $dan1, $dan2);
                } else {
                    $this->meisaiEtc($x, $meisai, $row, $brk, $line, $next, $y, $p, $kp, $gokei, $shokei, $zenkai, $breakFlg, $dan1, $dan2, $info, $nyukinZ, $mikanpu, $prnGokei);
                }
            }
            $x->pageEnd();
        }

        return $x->finish();
    }

    /** 明細の使用日（現行：0000/00/00 は空。改ページ直後は必ず書く） */
    private static function siyou(CellReport $x, array $m, int $y, bool &$kp, string $zenkai): void
    {
        $s = (string) $m['使用日'];
        if ($kp) {
            $x->cell('**使用日', $s === '0000/00/00' ? '' : self::date($s), 0, $y);
            $kp = false;
        } elseif ($zenkai !== $s) {
            if ($s === '0000/00/00') {
                $x->cell('**使用日', '', 0, $y);
            } elseif ($d = self::date($s)) {
                $x->cell('**使用日', $d, 0, $y);
            }
        }
    }

    /** 3割の明細（現行 FuncPrintSeikyu3 の明細の部分） */
    private function meisai3(CellReport $x, array $meisai, array $row, callable $brk, callable $line, callable $next, int &$y, int &$p, bool &$kp, int &$gokei, int &$shokei, string &$zenkai, bool &$breakFlg, int $dan1, int $dan2): void
    {
        $pena = 0;
        foreach ($meisai as $m) {
            $brk();
            // 小計（使用日が変わったら）
            if ($zenkai !== (string) $m['使用日']) {
                if (! ($y === 0 && $p === 1)) {
                    $line('小　　計', $shokei);
                    $gokei += $shokei;
                    $shokei = 0;
                    $y++;
                    $brk();
                }
            }
            self::siyou($x, $m, $y, $kp, $zenkai);
            $x->cell('**名称', self::strMerge((string) ($m['名称１'] ?? ''), (string) ($m['名称２'] ?? ''), 15), 0, $y);
            $suryo = self::v($m['数量']);
            $x->cell('**数量', $suryo === 0 ? '' : self::n0($suryo), 0, $y);
            if ($suryo === 0 && (string) $m['名称２'] === '浜松市負担額') {
                $x->cell('**数量', '', 0, $y);
            }
            foreach (['午前', '午後', '夜間', '延長'] as $k) {
                if (self::v($m[$k]) !== 0) {
                    $x->cell("**{$k}", $m[$k], 0, $y);
                }
            }
            $x->cell('**単価', (trim((string) $m['ペナルティ区分']) === '9' || (string) $m['名称１'] === '直前割引') ? '' : $m['単価'], 0, $y);
            $x->cell('**金額', $m['金額'], 0, $y);
            $x->cell('**備考', self::biko3((string) ($m['備考'] ?? '')), 0, $y, true);
            $shokei += self::v($m['金額']);
            if (trim((string) $m['ペナルティ区分']) === '1') {
                $pena += self::v($m['金額']);
            }
            $zenkai = (string) $m['使用日'];
            $next();
        }
        $brk();
        if ($meisai === []) {
            $shokei = self::v($row['合計請求額']);
        }
        $line('小　　計', $shokei);
        $gokei += $shokei;
        $shokei = 0;
        $next();
        if ((string) $row['分割区分'] === '0' && (string) $row['請求区分'] === '0') {
            $brk();
            $line('使　用　料　計', $gokei);
            $next();
            if ($pena !== 0) {
                $brk();
                $line('ペナルティ合計', $pena);
                $next();
            }
            $brk();
            $line('今回請求額(使用料＊30％)', (int) floor((($gokei - $pena) * 0.3) + $pena));
            $next();
            if ((string) $row['今回分割先請求額'] !== '0') {
                $brk();
                $line('分割先請求額', $row['今回分割先請求額']);
                $next();
                $brk();
                $line('今回請求額', $row['合計請求額']);
                $next();
            }
        } else {
            if ($meisai === []) {
                $shokei = self::v($row['合計請求額']);
            }
            $brk();
            $line('今回請求額', $shokei);
        }
    }

    /** 3割の明細の備考（2017-11-27：カンマ2つごとに改行。割増と時刻で長いときは空白で改行） */
    private static function biko3(string $biko): string
    {
        $sp = explode(',', $biko);
        $w = '';
        $syo = intdiv(count($sp), 2);
        $amari = count($sp) % 2;
        $l = 0;
        for ($l = 0; $l < $syo; $l++) {
            if ($l > 0) {
                $w .= "\r\n";
            }
            $w .= $sp[$l * 2] . ',' . $sp[$l * 2 + 1];
        }
        if ($amari !== 0) {
            $w .= ($syo === 0 ? '' : "\r\n") . $sp[$l * 2];
        }
        if (str_contains($w, ':') && str_contains($w, ',') && mb_strlen($w) > 25) {
            $i = mb_strpos($w, ' ');
            if ($i !== false) {
                $w = mb_substr($w, 0, $i) . "\r\n" . mb_substr($w, $i + 1);
            }
        }

        return $w;
    }

    /** 3割以外の明細（現行 FuncPrintSeikyu の明細の部分） */
    private function meisaiEtc(CellReport $x, array $meisai, array $row, callable $brk, callable $line, callable $next, int &$y, int &$p, bool &$kp, int &$gokei, int &$shokei, string &$zenkai, bool &$breakFlg, int $dan1, int $dan2, array $info, int $nyukinZ, int $mikanpu, int $prnGokei): void
    {
        $support = false;   // サポートサービス手数料があった
        $ssf = false;       // サポートサービスの明細に入った
        $ssfOne = false;
        $ssCnt = 0;
        $adj = ['施設使用料加算', '施設使用料減算', '諸室使用料加算', '諸室使用料減算', '備品使用料加算', '備品使用料減算', '雑収入加算', '雑収入減算'];
        foreach ($meisai as $m) {
            $brk();
            $siyou = (string) $m['使用日'];
            if (! $ssf && $zenkai !== $siyou && $siyou !== '0000/00/00' && ! ($y === 0 && $p === 1)) {
                $line('小　　計', $shokei);
                $gokei += $shokei;
                $shokei = 0;
                $y++;
                $brk();
            }
            // サポートサービスの明細の始まり（備品諸室区分 6 の最初）
            if (! $ssfOne && trim((string) $m['備品諸室区分']) === '6') {
                $ssfOne = true;
                $ssf = true;
                if (! ($y === 0 && $p === 1)) {
                    $line('小　　計', $shokei);
                    $gokei += $shokei;
                    $shokei = 0;
                    $y++;
                    $brk();
                }
            }
            $n1 = (string) ($m['名称１'] ?? '');
            if (trim($n1) === 'サポートサービス手数料') {
                $support = true;
                if (! ($y === 0 && $p === 1) && $ssCnt !== 0) {
                    $line('　小計', $shokei);
                    $gokei += $shokei;
                    $shokei = 0;
                    $y++;
                    $brk();
                }
            }
            self::siyou($x, $m, $y, $kp, $zenkai);
            $x->cell('**名称', self::strMerge($n1, (string) ($m['名称２'] ?? ''), 15), 0, $y);
            if ($n1 !== 'サポートサービス') {
                if (trim($n1) === 'サポートサービス手数料') {
                    $x->cell('**金額', $m['金額'], 0, $y);
                } else {
                    if (! in_array($n1, $adj, true)) {
                        $suryo = self::v($m['数量']);
                        $x->cell('**数量', $suryo === 0 ? '' : self::n0($suryo), 0, $y);
                    }
                    if (self::v($m['数量']) === 0 && (string) $m['名称２'] === '浜松市負担額') {
                        $x->cell('**数量', '', 0, $y);
                    }
                    foreach (['午前', '午後', '夜間', '延長'] as $k) {
                        if (self::v($m[$k]) !== 0) {
                            $x->cell("**{$k}", $m[$k], 0, $y);
                        }
                    }
                    if (trim((string) $m['ペナルティ区分']) === '9' || $n1 === '直前割引' || (string) $m['名称２'] === '浜松市負担額' || in_array($n1, $adj, true)) {
                        $x->cell('**単価', '', 0, $y);
                    } elseif ((string) $m['単価'] !== '0') {
                        $x->cell('**単価', $m['単価'], 0, $y);
                    }
                    $biko = (string) ($m['備考'] ?? '');
                    $kin = self::v($m['金額']);
                    if (self::wari($biko)) {
                        $kin = intdiv($kin, 10) * 10;
                    }
                    $x->cell('**金額', $kin < 0 ? '▲' . self::n0(-$kin) : $kin, 0, $y);
                    $x->cell('**備考', $biko, 0, $y, true);
                }
            }
            $shokei += (int) (is_numeric((string) $m['金額']) ? $m['金額'] : 0);
            $zenkai = $siyou;
            $next();
            if (trim((string) $m['備品諸室区分']) === '6') {
                $ssCnt++;
            }
        }
        $brk();
        if ($meisai === []) {
            $shokei = self::v($row['合計請求額']);
        }
        if (! $support) {
            $line('小　　計', $shokei);
        } else {
            $y--;
        }
        $next();
        if ((string) $row['分割区分'] === '0') {
            $brk();
            $gokei += $shokei;
            $line('使　用　料　計', $gokei);
            $next();
            if ((string) $row['今回分割先請求額'] !== '0') {
                $brk();
                $line('分割先請求額', $row['今回分割先請求額']);
                $next();
            }
            $brk();
            // 精算の請求は、入金済に市負担を含めない（未還付金を引く）
            $nougak = $info['seisyu'] === 'S' ? $nyukinZ - $mikanpu : self::v($row['納入済額']);
            $sg = self::v($row['過不足額']) > 0 ? self::v($row['請求額']) + self::v($row['過不足額']) : self::v($row['請求額']);
            $line('請求済額', $sg, $nougak !== 0 ? '入金済　' . number_format($nougak) : '入金済 0');
            $next();
            $brk();
            $line('今回請求額', $prnGokei < 0 ? '▲' . self::n0(-$prnGokei) : $prnGokei);
            $next();
        } else {
            if ($meisai === []) {
                $shokei = self::v($row['合計請求額']);
            }
            $brk();
            $line('今回請求額', $prnGokei);
        }
    }
}
