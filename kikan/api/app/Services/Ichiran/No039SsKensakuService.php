<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

use App\Repositories\Ichiran\No039SsKensakuRepository;
use App\Services\Common\CellReport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.39 サポートサービス検索の、読んだサポートから一覧の行を作る処理・帳票・値の変換（2026-12-09 ソース整理：No039SsKensakuController から中身はそのまま移した）
 */
final class No039SsKensakuService
{
    /** 帳票のテンプレート（サポートサービス一覧.xlsx） */
    public const TPL = 'サポートサービス一覧';

    public function __construct(
        private readonly No039SsKensakuRepository $repo,
    ) {
    }

    /**
     * 読んだサポートから一覧の行と下の欄を作る（現行 Read_supp・Read_supp_yoyakutani・Read_supp_hacytani_kensaku）
     *
     * @param  list<array<string, mixed>>  $src
     * @return array<string, mixed>
     */
    public function rowsOf(array $src, int $mode, bool $byYoyaku, bool $dankaiflag): array
    {
        $tant = $this->codeMap('OPECD');
        $serv = $this->codeMap('BIHSYB');
        $tki = $this->codeMap('TKIGYO');
        $heya = [];
        foreach ($this->repo->heya() as $r) {
            $heya[$r['sisecd'] . "\t" . $r['heyacd']] ??= (string) $r['heyanm'];
        }
        $sise = [];
        foreach ($this->repo->shisetu() as $r) {
            $sise[(string) $r['sisecd']] ??= (string) $r['sisenm'];
        }

        $out = [];
        $servgk = 0;
        $tesugk = 0;
        // 現行は予約ごとに Read_supp を呼ぶ。名前・発注の無い行の印・予約番号単位の前の予約は呼ぶごとに空に戻る
        $st = null;
        $group = null;
        $hacyNone = 0;
        $prevYoyakuNo = 0;
        $labelsAt = null;
        $n = count($src);
        for ($i = 0; $i < $n; $i++) {
            $r = $src[$i];
            $s = fn (string $k) => (string) ($r[$k] ?? '');
            $ynendo = (int) $s('ynendo');
            $yrenbn = (int) $s('yrenbn');
            $g = $byYoyaku ? $ynendo . '-' . $yrenbn : 'all';
            if ($g !== $group) {
                $group = $g;
                $st = ['saijinm' => '', 'kokkj' => '', 'tantcd' => 0, 'tantonm' => '', 'servnm' => '', 'heyanm' => '', 'hsisnm' => '', 'tkigyonm' => ''];
                $hacyNone = 0;
                $prevYoyakuNo = 0;
            }
            // 段階の読み直し（見積のみでないとき、段階 M の予約の行は出さない。予約が無い行は出す）
            $skip = $dankaiflag && $s('y_dankai') === 'M';
            if (! $skip) {
                // select_Yoyaku（予約が無いときは前の値のまま）・select_Tnato・select_Servnm・read_Heyanm・select_Sisnm
                if ($r['y_found'] !== null) {
                    $st['saijinm'] = $s('y_moyonm');
                    $st['kokkj'] = $s('y_kokkj');
                    $st['tantcd'] = (int) self::val($s('y_tantcd1'));
                }
                $key = sprintf('%05d', $st['tantcd']);
                if (array_key_exists($key, $tant)) {
                    $st['tantonm'] = $tant[$key];
                }
                if (array_key_exists($s('cdsvn'), $serv)) {
                    $st['servnm'] = $serv[$s('cdsvn')];
                }
                $hk = $s('hsiscd') . "\t" . $s('hheycd');
                if (array_key_exists($hk, $heya)) {
                    $st['heyanm'] = $heya[$hk];
                }
                $hacyno = (int) self::val($s('hacyuno'));
                $yoyakuNo = sprintf('%02d', $ynendo) . sprintf('%05d', $yrenbn);
                $hacymd = $s('hacymd') === '0' ? '' : $s('hacymd');
                $hakymd = $s('hakymd') === '0' ? '' : $s('hakymd');
                if ($mode === 1) {
                    if (array_key_exists($s('hsiscd'), $sise)) {
                        $st['hsisnm'] = $sise[$s('hsiscd')];
                    }
                    if ($hacyno === 0) {
                        $hacyNone = 1;
                    }
                    $servgk += (int) self::val($s('servgk'));
                    $tesugk += (int) self::val($s('tesugk'));
                    if (array_key_exists($s('tkigyo'), $tki)) {
                        $st['tkigyonm'] = $tki[$s('tkigyo')];
                    }
                    $out[] = [
                        '予約番号' => $yoyakuNo, '予約担当者' => $st['tantonm'], '顧客名' => $st['kokkj'], '催事名' => $st['saijinm'],
                        '団体名' => $s('kokkj'), '担当者名' => $s('renkj'), '提供日' => self::itoDS(self::otoI($s('tsymd'))), '時刻' => self::itoTS((int) $s('tstime')),
                        'サービス名' => $st['servnm'], '数量' => $s('suryo'), '提携企業名' => $st['tkigyonm'], '提供施設' => $st['hsisnm'], '提供場所' => $st['heyanm'],
                        '備考' => $s('biko'), '発注No' => $hacyno !== 0 ? self::hacyNo($ynendo, (string) $hacyno) : '',
                        '発注日' => self::itoDS(self::otoI($hacymd)), '確認日' => self::itoDS(self::otoI($hakymd)), '取消フラグ' => (string) (int) self::val($s('torflg')),
                    ];
                } elseif ($mode === 2) {
                    // 提携企業名・提供施設は名前を読まないため空（現行どおり）
                    if ($hacyno === 0) {
                        $hacyNone = 1;
                    }
                    $no = (int) self::val($ynendo . sprintf('%05d', $yrenbn));
                    $servgk += (int) self::val($s('servgk'));
                    $tesugk += (int) self::val($s('tesugk'));
                    if ($prevYoyakuNo !== $no) {
                        $out[] = [
                            '予約番号' => sprintf('%07d', $no), '予約担当者' => $st['tantonm'], '顧客名' => $st['kokkj'], '催事名' => $st['saijinm'],
                            '団体名' => $s('kokkj'), '担当者名' => $s('renkj'), '提供日' => self::itoDS((int) $s('tsymd')), '時刻' => self::itoTS((int) $s('tstime')),
                            'サービス名' => $st['servnm'], '数量' => (string) (int) self::val($s('suryo')), '提携企業名' => '', '提供施設' => '', '提供場所' => $st['heyanm'],
                            '備考' => $s('biko'), '発注No' => $hacyno !== 0 ? self::hacyNo($ynendo, (string) $hacyno) : '',
                            '発注日' => self::itoDS(self::otoI($hacymd)), '確認日' => self::itoDS(self::otoI($hakymd)), '取消フラグ' => (string) (int) self::val($s('torflg')),
                        ];
                        $prevYoyakuNo = $no;
                    }
                } else {
                    // 発注書単位：発注番号が 0 でない行。提携企業名は名前を読まないため空、取消フラグは 0（現行どおり）。提供施設は名前を読む
                    if (array_key_exists($s('hsiscd'), $sise)) {
                        $st['hsisnm'] = $sise[$s('hsiscd')];
                    }
                    if ($s('hacyuno') !== '0') {
                        $servgk += (int) self::val($s('servgk'));
                        $tesugk += (int) self::val($s('tesugk'));
                        $no = (int) self::val($ynendo . sprintf('%05d', $yrenbn));
                        $out[] = [
                            '予約番号' => sprintf('%07d', $no), '予約担当者' => $st['tantonm'], '顧客名' => $st['kokkj'], '催事名' => $st['saijinm'],
                            '団体名' => $s('kokkj'), '担当者名' => $s('renkj'), '提供日' => self::itoDS((int) $s('tsymd')), '時刻' => self::itoTS((int) $s('tstime')),
                            'サービス名' => $st['servnm'], '数量' => (string) (int) self::val($s('suryo')), '提携企業名' => '', '提供施設' => $st['hsisnm'], '提供場所' => $st['heyanm'],
                            '備考' => $s('biko'), '発注No' => $s('hacyuno'),
                            '発注日' => self::itoDS(self::otoI($hacymd)), '確認日' => self::itoDS(self::otoI($hakymd)), '取消フラグ' => '0',
                        ];
                    }
                }
            }
            // 呼ぶごとの終わり（次の行が別の予約か、最後の行）で下の欄を出し直す（現行は読んだ行が 1 行でもあれば出し直す）
            $last = $i === $n - 1;
            $nextG = $last ? null : ($byYoyaku ? (int) $src[$i + 1]['ynendo'] . '-' . (int) $src[$i + 1]['yrenbn'] : 'all');
            if ($last || $nextG !== $group) {
                $labelsAt = $hacyNone;
            }
        }

        if ($mode === 3) {
            // 発注Noの順に並べ（文字の順）、同じ発注Noが続くときは最初の行だけ。発注Noを「予約番号-通番」にする
            // 現行は発注番号が大きい（2147483647 を超える）と落ちる。Web版は落ちないようにした（確認事項 83）
            $idx = array_keys($out);
            usort($idx, fn ($a, $b) => strcmp((string) $out[$a]['発注No'], (string) $out[$b]['発注No']) ?: $a <=> $b);
            $dedup = [];
            $prev = '0';
            foreach ($idx as $k) {
                $h = (string) $out[$k]['発注No'];
                if ($prev !== $h) {
                    $dedup[] = $out[$k];
                }
                $prev = $h;
            }
            foreach ($dedup as &$row) {
                $no = (string) $row['予約番号'];
                $yn = strlen($no) === 7 ? (int) substr($no, 0, 2) : (int) substr($no, 0, 1);
                $row['発注No'] = self::hacyNo($yn, (string) (int) $row['発注No']);
            }
            unset($row);
            $out = $dedup;
        }

        if ($labelsAt === null) {
            return [];
        }
        $hacy = count(array_unique(array_map(fn ($r) => (string) $r['発注No'], $out)));
        $yoya = count(array_unique(array_map(fn ($r) => (string) $r['予約番号'], $out)));

        return [
            'rows' => $out,
            'labels' => [
                'lbDatakensu' => $mode === 3 ? (string) count($out) : number_format(count($out)),
                'lbYoyakusu' => number_format($yoya),
                'lbHacygk' => (string) ($mode === 3 ? $hacy : $hacy - $labelsAt),
                'lbServgk' => number_format($servgk),
                'lbTesugk' => number_format($tesugk),
            ],
        ];
    }

    /**
     * 帳票（現行 OutpuKensaku）
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function report(array $rows): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL . '.xlsx'));
        $x->pageStart(self::TPL);
        $def = 36;
        $total = count($rows);
        $pages = $total !== $def ? intdiv($total, $def) + 1 : 1;
        $start = 0;
        $end = 0;
        for ($i = 0; $i < $pages; $i++) {
            if ($pages > 1 && $i >= 1) {
                $x->pageEnd();
                $x->pageStart(self::TPL);
            }
            $x->text('**総頁', ($i + 1) . '/' . $pages);
            if ($i === 0 && $i === $pages - 1) {
                $start = 0;
                $end = $total !== $def ? $total % $def : $def;
            } elseif ($i === 0) {
                $start = 0;
                $end = $def;
            } elseif ($i < $pages - 1) {
                $start = $i * $def;
                $end = $def + $start;
            } else {
                $start = $i * $def;
                $end = $total % $def + $start;
            }
            $y = 0;
            for ($j = $start; $j < $end; $j++) {
                $r = $rows[$j];
                $g = fn (string $k) => (string) ($r[$k] ?? '');
                $x->text('**予約番号', (string) (int) self::val($g('予約番号')), 0, $y);
                $x->text('**予約担当者', $g('予約担当者'), 0, $y);
                $x->text('**顧客名', $g('顧客名'), 0, $y);
                $x->text('**催事名', $g('催事名'), 0, $y);
                $x->text('**申込団体名', $g('団体名'), 0, $y);
                $x->text('**担当者名', $g('担当者名'), 0, $y);
                $x->text('**提供日', self::fmtYmd(self::otoI(str_replace('/', '', $g('提供日')))), 0, $y);
                $x->text('**提供時刻', self::fmtHm(self::otoI(str_replace(':', '', $g('時刻')))), 0, $y);
                $x->text('**サービス名', $g('サービス名'), 0, $y);
                $x->cell('**数量', (int) self::val($g('数量')), 0, $y);
                $x->text('**提携企業名', $g('提携企業名'), 0, $y);
                $x->text('**提供施設', $g('提供施設'), 0, $y);
                $x->text('**提供場所', $g('提供場所'), 0, $y);
                $x->text('**備考', $g('備考'), 0, $y);
                $x->text('**発注No', $g('発注No'), 0, $y);
                $x->text('**発注日', $g('発注日'), 0, $y);
                $x->text('**確認日', $g('確認日'), 0, $y);
                $y++;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /** 発注番号を「予約番号 7 桁-通番 3 桁」にする（現行：年度の桁数＋5 桁で分ける） */
    public static function hacyNo(int $ynendo, string $h): string
    {
        $len = strlen((string) $ynendo) + 5;

        return sprintf('%07d', (int) substr($h, 0, $len)) . '-' . sprintf('%03d', (int) substr($h, $len));
    }

    /** .NET の ToString("0000/00/00")（数の書式。「/」はそのまま） */
    public static function fmtYmd(int $n): string
    {
        $d = sprintf('%08d', abs($n));
        $s = substr($d, 0, strlen($d) - 4) . '/' . substr($d, -4, 2) . '/' . substr($d, -2);

        return ($n < 0 ? '-' : '') . $s;
    }

    /** .NET の ToString("#0:00") */
    public static function fmtHm(int $n): string
    {
        $d = sprintf('%03d', abs($n));

        return ($n < 0 ? '-' : '') . substr($d, 0, strlen($d) - 2) . ':' . substr($d, -2);
    }

    /** 現行 ItoDS：8 桁を yyyy/MM/dd にする（日付でなければ空） */
    public static function itoDS(int $v): string
    {
        $w = $v < 0 ? '-' . sprintf('%08d', -$v) : sprintf('%08d', $v);
        $ret = substr($w, 0, 4) . '/' . substr($w, 4, 2) . '/' . substr($w, 6, 2);
        if (! preg_match('/^(\d{4})\/(\d{2})\/(\d{2})$/', $ret, $m) || (int) $m[1] < 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }

        return $ret;
    }

    /** 現行 ItoTS：4 桁を HH:mm にする（時刻でなければ空） */
    public static function itoTS(int $v): string
    {
        $w = $v < 0 ? '-' . sprintf('%04d', -$v) : sprintf('%04d', $v);
        $ret = substr($w, 0, 2) . ':' . substr($w, 2, 2);
        if (! preg_match('/^(\d{2}):(\d{2})$/', $ret, $m) || (int) $m[1] > 23 || (int) $m[2] > 59) {
            return '';
        }

        return $ret;
    }

    /** 現行 OtoI：「,」を外して Val、整数にする */
    public static function otoI(string $s): int
    {
        return (int) round(self::val(str_replace(',', '', $s)));
    }

    /** 数の文字（業種コードの比べ方：数として読めなければ -1 にして何も合わないようにする） */
    public static function intText(string $s): int
    {
        return preg_match('/^\s*[+-]?\d+\s*$/', $s) ? (int) $s : -1;
    }

    /** @return array<string, string> コード → 名前（現行 GetCodeList2。名前が「*」で始まるものは入らない） */
    public function codeMap(string $cdsyu): array
    {
        $map = [];
        foreach ($this->repo->codes($cdsyu) as $r) {
            $map[(string) $r['cd']] ??= (string) $r['nihong'];
        }

        return $map;
    }

    /** VB の Val：前から読める数だけ（空白は飛ばす。読めなければ 0） */
    public static function val(string $s): float
    {
        $s = str_replace([' ', "\t", "\n", "\r"], '', $s);

        return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?/', $s, $m) ? (float) $m[0] : 0.0;
    }
}
