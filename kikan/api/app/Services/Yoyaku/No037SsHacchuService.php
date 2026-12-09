<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Yoyaku\No037SsHacchuRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.37 サポートサービス発注の、書き込みの包み・選んだ行・帳票（発注書・確認書）・値の変換（2026-12-09 ソース整理：No037SsHacchuController から中身はそのまま移した）
 */
final class No037SsHacchuService
{
    /** 1 ページの行数（現行 intDefRowCount＝6） */
    public const ROWS = 6;

    public function __construct(
        private readonly No037SsHacchuRepository $repo,
    ) {
    }

    // ---------- 中で使うもの ----------

    /** 書けない環境（閲覧用）では書かずに帳票だけ出す */
    public function write(callable $fn): void
    {
        try {
            $this->repo->tx(DbException::UPDATE, $fn);
        } catch (WriteDisabledException) {
            // 閲覧用
        }
    }

    /**
     * 予約のサポートを読み、画面の一覧の行にする（現行 Read_f_Suports）
     *   ・発注No は「発注番号の 10 けたの頭 7 けた − 予約番号のあとの通番 3 けた」
     *   ・今の発注通番（_intHactubn）は、発注番号のいちばん大きい行の、予約番号のあとの数
     *   ・提携企業名は、見つからないときは前の行の名前のまま（現行どおり）
     *
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    public function rowsOf(int $yn, int $yr): array
    {
        $src = $this->repo->supports($yn, $yr);
        if ($src === []) {
            return [[], 0];
        }
        $yoyaku = $yn . sprintf('%05d', $yr);
        $max = '0';
        foreach ($src as $s) {
            if ((int) $s['hacyuno'] > (int) $max) {
                $max = (string) $s['hacyuno'];
            }
        }
        $len = 0;
        $tubn = 0;
        if ((int) $max > 0) {
            $len = strlen($yoyaku);
            $tubn = (int) substr($max, $len);
        }
        $tkigyo = [];
        foreach ($this->repo->tkigyoList() as $t) {
            $tkigyo[(string) $t['cd']] ??= (string) ($t['nihong'] ?? '');
        }
        $memo = [];
        $m = function (string $key, callable $f) use (&$memo) {
            return array_key_exists($key, $memo) ? $memo[$key] : ($memo[$key] = $f());
        };
        $rows = [];
        $tkiName = '';
        foreach ($src as $s) {
            $hacyuno = (int) $s['hacyuno'];
            $no = '';
            if ($hacyuno !== 0) {
                $hs = (string) $hacyuno;
                $no = substr(sprintf('%010d', $hacyuno), 0, 7) . '-' . sprintf('%03d', (int) substr($hs, $len));
            }
            $tcd = (string) ($s['tkigyo'] ?? '');
            if (array_key_exists($tcd, $tkigyo)) {
                $tkiName = $tkigyo[$tcd];
            }
            $cd = (string) self::val((string) ($s['cdsvn'] ?? ''));
            $sv = $m("sv|$cd", fn () => $this->repo->serviceName($cd)) ?? '';
            $hs = (string) ($s['hsiscd'] ?? '');
            $hh = (string) ($s['hheycd'] ?? '');
            $d = static fn ($x) => (int) $x === 0 ? '' : (string) (int) $x;
            $rows[] = [
                '予約年度' => $yn, '予約連番' => $yr, 'サポート通番' => (int) $s['suppno'],
                '発注No' => $no, '更新日' => $d($s['rewymd']), '提携企業cd' => $tcd, '提携企業名' => $tkiName,
                '提供日' => (string) ($s['tsymd'] ?? ''), '時刻' => (int) $s['tstime'], '回収日' => (int) $s['kstime'], '回収時刻' => (int) $s['ketime'],
                '変更締切日' => (int) $s['heymd'], '団体名' => (string) ($s['kokkj'] ?? ''), '担当者名' => (string) ($s['renkj'] ?? ''),
                '都道府県' => (string) ($s['addr1'] ?? ''), '市町村郡' => (string) ($s['addr2'] ?? ''), '市町村以下' => (string) ($s['addr3'] ?? ''),
                '方書き' => (string) ($s['addr4'] ?? ''), '電話番号' => (string) ($s['rentel'] ?? ''), 'FAX' => (string) ($s['renfax'] ?? ''),
                'サービス名' => $sv, '単価' => (string) (int) $s['tanka'], '数量' => number_format((int) $s['suryo']),
                'サービス料' => number_format((int) $s['servgk']), '手数料' => number_format((int) $s['tesugk']),
                '提供施設' => $m("si|$hs", fn () => $this->repo->shisetuName($hs)), '提供場所' => $m("he|$hs|$hh", fn () => $this->repo->heyaName($hs, $hh)),
                '発注書備考' => (string) ($s['biko'] ?? ''), '確認書備考' => (string) ($s['kakbiko'] ?? ''),
                '発注日' => $d($s['hacymd']), '確認日' => $d($s['hakymd']), '変更日' => $d($s['hahymd']), '取消フラグ' => (int) $s['torflg'],
                '_tanka' => (int) $s['tanka'], '_suryo' => (int) $s['suryo'], '_servgk' => (int) $s['servgk'], '_tesugk' => (int) $s['tesugk'],
                '_hakymd' => (int) $s['hakymd'],
            ];
        }

        return [$rows, $tubn];
    }

    /**
     * 画面で選んだ行（サポート通番。並びは一覧の順）
     *
     * @param array<int, mixed> $suppnos
     * @return list<array<string, mixed>>
     */
    public function selected(int $yn, int $yr, array $suppnos): array
    {
        $want = array_flip(array_map('intval', $suppnos));
        $rows = array_values(array_filter($this->rowsOf($yn, $yr)[0], static fn ($r) => isset($want[$r['サポート通番']])));
        if ($rows === []) {
            throw new KikanMessageException('サポートサービス', 'この予約番号にはサポートサービスは登録されていません');
        }

        return $rows;
    }

    /**
     * 現行のページの分け方（行数が 6 でなければ「行数 ÷ 6 ＋ 1」ページ。6 の倍数は最後のページが空。ちょうど 6 行なら 1 ページ）
     *
     * @return list<array{0:int,1:int}> ページごとの [始め, 終わり)
     */
    public static function pages(int $n): array
    {
        $d = self::ROWS;
        $pages = $n !== $d ? intdiv($n, $d) + 1 : 1;
        $r = [];
        for ($i = 0; $i < $pages; $i++) {
            if ($i === 0 && $i === $pages - 1) {
                $r[] = [0, $n !== $d ? $n % $d : $n];
            } elseif ($i === 0) {
                $r[] = [0, $d];
            } elseif ($i < $pages - 1) {
                $r[] = [$i * $d, $i * $d + $d];
            } else {
                $r[] = [$i * $d, $i * $d + $n % $d];
            }
        }

        return $r;
    }

    /**
     * 現行 OutputHacchu（発注書.xlsx。1 ページ 6 行）
     *   ・上の欄（提携企業・FAX・団体名・提供日など）は「ページ番号の行」の値（現行どおり。1 ページ目は 1 行目、2 ページ目は 2 行目）
     *   ・アクト担当者はコンボの「:」のあと。回収時間は選んだ行のいちばん遅いもの（maxKestime）
     *   ・合計金額・合計数量は最後のページ
     *
     * @param list<array<string, mixed>> $rows
     */
    public function hacchuReport(array $rows, int $yn, int $yr, int $tubn, string $tanto): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Yoyaku/発注書.xlsx'));
        $fax = [];
        foreach ($this->repo->bihinFax() as $b) {
            $fax[(string) ($b['tkigyo'] ?? '')] = (int) self::val((string) ($b['tkifax'] ?? ''));
        }
        [$ks, $ke] = self::maxKestime($rows);
        $kstr = match ($ks) {
            0 => ['不要', ''],
            1 => ['翌日　可', ''],
            2 => ['催事終了後', ''],
            default => [self::nenGappi($ks), self::hhmm($ke, ':')],
        };
        $pages = self::pages(count($rows));
        $tantonm = '';
        $intFax = 0;
        $serv = $sury = 0;
        foreach ($pages as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart('発注書');
            $y = 0;
            // 現行：コンボの文字が 2 文字以上なら「:」のあと（「:」の後ろの空白も残る）
            if (mb_strlen($tanto) > 1) {
                $p = mb_strpos($tanto, ':');
                $tantonm = mb_substr($tanto, $p === false ? 0 : $p + 1);
            }
            $h = $rows[$i];
            if (array_key_exists($h['提携企業cd'], $fax)) {
                $intFax = $fax[$h['提携企業cd']];
            }
            $x->cell('**枚数', count($pages));
            $x->text('**発注番号', $yn . sprintf('%05d', $yr) . '-' . sprintf('%03d', $tubn));
            $this->put($x, '**アクト担当者', $tantonm);
            $this->put($x, '**担当者名', $h['担当者名']);
            $this->put($x, '**提携企業名', $h['提携企業名'] . '　御中');
            $this->put($x, '**FAX', $intFax === 0 ? '' : self::fax($intFax));
            $this->put($x, '**団体名', $h['団体名']);
            $this->put($x, '**提供日', self::nenGappiStr($h['提供日']));
            $this->put($x, '**提供時間', self::hhmm($h['時刻'], '：'));
            $this->put($x, '**回収時間', $kstr[0] . "\n" . $kstr[1]);
            $x->text('**頁', ($i + 1) . '/' . count($pages));
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $this->put($x, '**サービス名', $r['サービス名'], $y);
                $this->put($x, '**単価', number_format($r['_tanka']), $y);
                $this->put($x, '**数量', $r['数量'], $y);
                $this->put($x, '**金額', number_format($r['_servgk']), $y);
                $this->put($x, '**施設', $r['提供施設'] . "\n" . $r['提供場所'], $y);
                $this->put($x, '**備考', $r['発注書備考'], $y);
                $serv += $r['_servgk'];
                $sury += $r['_suryo'];
                $y++;
            }
        }
        $x->text('**合計金額', number_format($serv));
        $x->text('**合計数量', number_format($sury));
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 OutputKakunin（確認書・変更確認書・取消確認書。1 ページ 6 行）
     *   ・上の欄は「ページ番号の行」の値（現行どおり）。変更締切日は選んだ行のいちばん早い日（各ページ）
     *   ・回収時間は maxKestimekak（「翌日　可」は数えない）
     *   ・手数料・合計金額（サービス料＋手数料）・合計数量は最後のページ
     *
     * @param list<array<string, mixed>> $rows
     */
    public function kakuninReport(array $rows, string $sheet): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Yoyaku/' . $sheet . '.xlsx'));
        $hey = $rows[0]['変更締切日'];
        foreach ($rows as $r) {
            $hey = min($hey, $r['変更締切日']);
        }
        [$ks, $ke] = self::maxKestimekak($rows);
        $kstr = match ($ks) {
            0 => ['', ''],
            2 => ['催事終了後', ''],
            default => [self::nenGappi($ks), self::hhmm($ke, ':')],
        };
        $pages = self::pages(count($rows));
        $serv = $sury = $tesu = 0;
        foreach ($pages as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart($sheet);
            $y = 0;
            $h = $rows[$i];
            $this->put($x, '**発注番号', $h['発注No']);
            $this->put($x, '**客先名', $h['団体名'] . '　' . $h['担当者名'] . '　様');
            $this->put($x, '**客先FAX', $h['FAX']);
            $this->put($x, '**担当者名', $h['担当者名']);
            $this->put($x, '**電話', $h['電話番号']);
            $this->put($x, '**FAX', $h['FAX']);
            $this->put($x, '**住所', $h['都道府県'] . $h['市町村郡'] . $h['市町村以下'] . "\n" . $h['方書き']);
            $this->put($x, '**団体名', $h['団体名']);
            $this->put($x, '**提供日', self::nenGappiStr($h['提供日']));
            $this->put($x, '**提供時間', self::hhmm($h['時刻'], '：'));
            $this->put($x, '**回収時間', $kstr[0] . "\n" . $kstr[1]);
            $x->text('**頁数', ($i + 1) . '/' . count($pages));
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $this->put($x, '**サービス名', $r['サービス名'], $y);
                $this->put($x, '**単価', number_format($r['_tanka']), $y);
                $this->put($x, '**数量', $r['数量'], $y);
                $this->put($x, '**金額', number_format($r['_servgk']), $y);
                $this->put($x, '**場所', $r['提供施設'] . "\n" . $r['提供場所'], $y);
                $this->put($x, '**備考', $r['確認書備考'], $y);
                $serv += $r['_servgk'];
                $sury += $r['_suryo'];
                $tesu += $r['_tesugk'];
                $y++;
            }
            // 現行：Integer の ToString("0000/00/00")（0 は「0000/00/00」）
            $hs = sprintf('%08d', $hey);
            $hs = substr($hs, 0, -4) . '/' . substr($hs, -4, 2) . '/' . substr($hs, -2);
            if ($hey === 0 || \DateTimeImmutable::createFromFormat('!Y/m/d', $hs)?->format('Y/m/d') !== $hs) {
                $x->text('**変更締切日', $hs);
            } else {
                KanriService::put($x, '**変更締切日', $hs);
            }
        }
        $x->text('**手数料', number_format($tesu));
        $x->text('**合計金額', number_format($serv + $tesu));
        $x->text('**合計数量', number_format($sury));
        $x->pageEnd();

        return $x->finish();
    }

    /** 文字を書く（空は書かない。現行の VBReport と同じく、無い名前には何もしない） */
    public function put(CellReport $x, string $name, string $v, int $dy = 0): void
    {
        if ($v !== '') {
            $x->text($name, $v, 0, $dy);
        }
    }

    /**
     * 現行 maxKestime（回収日：0 不要・1 翌日可・2 催事終了後・それ以外は日付。翌日可は 2 と日付のあいだとして比べる）
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0:int,1:int}
     */
    public static function maxKestime(array $rows): array
    {
        $k1 = $e1 = $ks = $ke = 0;
        foreach ($rows as $r) {
            $k2 = $r['回収日'] === 1 ? 3 : $r['回収日'];
            $e2 = $r['回収時刻'];
            if ($k1 < $k2 || ($k1 === $k2 && $e1 < $e2)) {
                [$k1, $e1, $ks, $ke] = [$k2, $e2, $k2, $e2];
            }
        }

        return [$ks === 3 ? 1 : $ks, $ke];
    }

    /**
     * 現行 maxKestimekak（翌日可の行は、それより大きいときに選ばない）
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0:int,1:int}
     */
    public static function maxKestimekak(array $rows): array
    {
        $k1 = $e1 = $ks = $ke = 0;
        foreach ($rows as $r) {
            $k2 = $r['回収日'];
            $e2 = $r['回収時刻'];
            if (($k1 < $k2 && $k2 !== 1) || ($k1 === $k2 && $e1 < $e2)) {
                [$k1, $e1, $ks, $ke] = [$k2, $e2, $k2, $e2];
            }
        }

        return [$ks, $ke];
    }

    /** yyyymmdd（数）→「yyyy年M月d日」（日付でなければ空） */
    public static function nenGappi(int $ymd): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));

        return $d !== false && $d->format('Ymd') === sprintf('%08d', $ymd) ? $d->format('Y年n月j日') : '';
    }

    /** 提供日（文字）→「yyyy年M月d日」（現行は Substring と CInt） */
    public static function nenGappiStr(string $s): string
    {
        if (strlen($s) < 8) {
            return $s;
        }

        return substr($s, 0, 4) . '年' . (int) substr($s, 4, 2) . '月' . (int) substr($s, 6, 2) . '日';
    }

    /** 時刻（数）→ 4 けたにして「HH」＋区切り＋「MM」 */
    public static function hhmm(int $t, string $sep): string
    {
        $s = sprintf('%04d', $t);

        return substr($s, 0, 2) . $sep . substr($s, 2, 2);
    }

    /** 現行の Integer.ToString("0##-###-####")（頭の「0」から右は全部のけたを出すので、10 けたに 0 を足して 3・3・4 に分ける。多いけたは頭の欄に入る） */
    public static function fax(int $n): string
    {
        $d = sprintf('%010d', abs($n));

        return substr($d, 0, -7) . '-' . substr($d, -7, 3) . '-' . substr($d, -4);
    }

    /** VB の Val（空白を除いて、頭の数字だけ） */
    public static function val(string $s): int
    {
        $s = preg_replace('/\s+/u', '', $s) ?? '';
        if (preg_match('/^[+-]?\d+/', $s, $m) !== 1) {
            return 0;
        }

        return (int) $m[0];
    }
}
