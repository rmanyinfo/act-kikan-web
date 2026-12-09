<?php

declare(strict_types=1);

namespace App\Services\Kingaku;

use App\Exceptions\KikanMessageException;
use App\Repositories\Kingaku\No050ZandakaCheckRepository;
use App\Services\Common\CellReport;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.50 残高チェック表（現行 Act.Kakutei.ZandakaCheck の FormZandakaCheck）
 *
 * 会計の総勘定元帳の CSV（前受金・未収金・預り金）を読み、日ごとに予約側（確定済の収入・入金・還付・サポート）の金額を並べて
 * チェック表（Excel）にする。現行の作りをそのまま写した：
 *   ・CSV_read：8 行目の残高を期首残高、9 行目からを明細にする（「","」以外の , は外す）
 *   ・btnChkOut1（前受金）・btnChkOut2（未収金）・btnChkOut3（預り金）：明細ごとに予約側を読み、
 *     前受金・未収金は CSV に無い日の行（*利用料金入金・*施設利用料金収入・*利用料金還付）を足す
 *   ・最後に予約残高を上から計算し、日付の無い行（月計など）に、その前までの予約収入・予約入金の合計を入れる
 *   ・PrintCheckReport：「前受金残高チェック表.xlsx」などのテンプレートに書く
 * 現行の DataTable は文字の列なので、値は文字（「#,0」の形）のまま持つ。
 *
 * 2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
 */
class No050ZandakaCheck
{
    /** mdtCsv の列 */
    public const CSV = ['年月日', '識別', '伝票番号', '摘要', '債権者CD', '債権者', '会計借方', '会計貸方', '会計残高', '予約収入', '予約入金', '予約残高', 'チェック'];

    /** mdtMAR の列（帳票に書く順） */
    public const MAR = ['年月日', '識別', '伝票番号', '摘要', '債権者', '会計借方', '会計貸方', '会計残高', '予約収入', '予約入金', '予約残高', 'チェック'];

    /** 前受金・未収金でそのまま写す列（現行は債権者を写さない） */
    private const COPY = ['年月日', '識別', '伝票番号', '摘要', '会計借方', '会計貸方', '会計残高', '予約収入', '予約入金', '予約残高', 'チェック'];

    public const NAMES = [1 => '前受金', 2 => '未収金', 3 => '預り金'];

    /** @var list<array<string, string|null>> mdtCsv */
    private array $csv = [];

    /** @var list<array<string, string|null>> mdtMAR */
    private array $mar = [];

    /** データ期間の始めの年（現行 StaYY = txtStaymd3.Text.Substring(0, 4)） */
    private string $staYY = '';

    public function __construct(private readonly No050ZandakaCheckRepository $repo)
    {
    }

    /**
     * 出力ボタン 1 つぶん（現行 btnChkOutN_Click → PrintCheckReport）
     *
     * @param int    $kind 1 前受金・2 未収金・3 預り金
     * @param string $text CSV の中身（Shift_JIS を読んだ文字）
     * @param string $sta  データ期間の始め（現行 txtStaymdN の文字。yyyy/MM/dd）
     */
    public function run(int $kind, string $text, string $sta, string $login, ?array $replay = null): Spreadsheet
    {
        $this->window = null;
        $this->replay = $replay;
        $zenzan = $this->walk($kind, $text, $sta);
        $zanYoy = $this->recalc($kind, $zenzan);

        return $this->print($kind, $zenzan, $zanYoy, $login);
    }

    /**
     * 1 年分を分けて読む（月ごと）：from〜to（yyyyMMdd。null は端まで）の日の SQL だけを読み、その結果を返す。
     * 全部の月の結果をまとめて run の $replay に渡すと、DB を読まずに同じチェック表ができる。
     *
     * 2026-12-08 太田さんの社内サーバーでの動作検証「1 年分は数分かかる」：現行と同じく 1 日ずつ SQL を読むので、
     * 架空データの 1 年分で約 260 秒かかり、サーバーの待ち時間（120 秒。延ばさない＝確認事項 103・99）を超える。
     * 読み方（どの日にどの SQL を読むか）は CSV だけで決まり、SQL の結果では変わらない。
     * そこで、期間の外の日の SQL は読まずに空として最後まで同じ手順を通し、期間の中の日の SQL の結果だけを集める。
     *
     * @return array<string, mixed> SQL の名前と値 → 結果
     */
    public function prefetch(int $kind, string $text, string $sta, ?string $from, ?string $to): array
    {
        $this->window = [$from ?? '00000000', $to ?? '99999999'];
        $this->replay = null;
        $this->rec = [];
        try {
            $this->walk($kind, $text, $sta);
        } finally {
            $this->window = null;
        }

        return $this->rec;
    }

    /** CSV を読み、予約側を並べる（現行 btnChkOutN_Click の、残高の計算と帳票の前まで）。返すのは期首残高 */
    private function walk(int $kind, string $text, string $sta): int
    {
        $zenzan = $this->readCsv($text, $sta);
        $this->staYY = substr($sta, 0, 4);
        if (count($this->csv) === 0) {
            // 現行は止まる（行が無いと mdtCsv.Rows(0) で例外）
            throw new KikanMessageException('残高チェック表', 'CSVに明細がありません');
        }
        match ($kind) {
            1 => $this->kind1($sta),
            2 => $this->kind2($sta),
            default => $this->kind3(),
        };

        return $zenzan;
    }

    /** SQL の結果のうち、このクラスが使う列（分けて読むときに送り返す量を小さくする） */
    // 2026-12-09：PostgreSQL は引用符の無い列名の英字を小文字にするので、S手数料・S料金・S精算 は s手数料 などで返ってくる（one で両方見る）
    private const USE = ['請求番号', '還付金', '前受金', '未収金', 'S手数料', 'S料金', '料金返金', '料金入金', 'S精算', 's手数料', 's料金', 's精算'];

    /** 日付の値の名前（どの日の SQL か） */
    private const DAY_VARS = ['syuymd', 'nyuymd', 'kanymd', 'nymd', 'kakymd', 'sihymd'];

    /** @var array{0:string,1:string}|null 分けて読むときの期間 */
    private ?array $window = null;

    /** @var array<string, mixed>|null 分けて読んだ結果（run で使う） */
    private ?array $replay = null;

    /** @var array<string, mixed> 分けて読んだ結果（prefetch で集める） */
    private array $rec = [];

    /**
     * SQL を読む（現行 DBUtil.LoadDataTable）。分けて読むときは期間の中の日だけ読み、まとめて作るときは読んだ結果を使う
     *
     * @param array<string, string> $vars
     * @param string|null $day どの日の SQL か（日付の値が無い SQL。省くと値の中の日付）
     * @return list<array<string, mixed>>
     */
    private function q(string $name, array $vars, ?string $day = null): array
    {
        $key = $name . '|' . json_encode($vars, JSON_UNESCAPED_UNICODE);
        if ($this->replay !== null && array_key_exists($key, $this->replay)) {
            $v = $this->replay[$key];
            if ($v === '__error') {
                throw new \RuntimeException("{$name} を読めませんでした");
            }

            return is_array($v) ? array_values($v) : [];
        }
        if ($this->window !== null) {
            if ($day === null) {
                foreach (self::DAY_VARS as $k) {
                    if (isset($vars[$k])) {
                        $day = (string) $vars[$k];
                        break;
                    }
                }
            }
            if ($day !== null && ($day < $this->window[0] || $day > $this->window[1])) {
                return [];
            }
            try {
                $rs = $this->repo->q($name, $vars);
            } catch (\Throwable $e) {
                $this->rec[$key] = '__error';
                throw $e;
            }
            $this->rec[$key] = array_map(fn ($r) => array_intersect_key($r, array_flip(self::USE)), $rs);

            return $rs;
        }

        return $this->repo->q($name, $vars);
    }

    /** @return list<array<string, string|null>> テスト用 */
    public function mar(): array
    {
        return $this->mar;
    }

    // ============ CSV_read ============

    /** 現行 CSV_read。返すのは期首残高（txtZanZenN） */
    private function readCsv(string $text, string $sta): int
    {
        $this->csv = [];
        $zen = 0;
        $year = (int) substr($sta, 0, 4);
        foreach (self::lines($text) as $i => $buf) {
            $buf = str_replace('","', '"|"', $buf);
            $buf = str_replace(',', '', $buf);
            $buf = str_replace('|', ',', $buf);
            $t = explode(',', $buf);
            $f = fn (int $n) => str_replace('"', '', $t[$n] ?? '');
            if ($i === 7) {
                $zen = self::cint($f(23));
            } elseif ($i > 7) {
                $r = array_fill_keys(self::CSV, null);
                if ($f(0) !== '') {
                    $md = $f(0);
                    // 現行：「"4/1"」の月が 3 より大きければデータ期間の始めの年、そうでなければ次の年
                    $p = strpos($t[0], '/');
                    $m = self::cint(substr($t[0], 1, $p === false ? 0 : $p - 1));
                    $r['年月日'] = self::ymd(($m > 3 ? $year : $year + 1) . '/' . $md);
                }
                $r['伝票番号'] = $f(1);
                $r['摘要'] = $f(12);
                $r['債権者CD'] = $f(13);
                $r['債権者'] = $f(14);
                $r['識別'] = str_contains($r['摘要'], '利用料金入金') ? '1' : (str_contains($r['摘要'], '施設利用料金収入') ? '2' : '3');
                $r['会計借方'] = self::numFmt($f(15));
                $r['会計貸方'] = self::numFmt($f(19));
                $r['会計残高'] = self::numFmt($f(23));
                $r['予約収入'] = '';
                $r['予約入金'] = '';
                $r['予約残高'] = '';
                $r['チェック'] = '';
                $this->csv[] = $r;
            }
        }

        return $zen;
    }

    // ============ btnChkOut1（前受金） ============

    private function kind1(string $sta): void
    {
        $n = count($this->csv);
        $last = '';
        for ($i = 0; $i <= $n - 2; $i++) {
            $c = &$this->csv[$i];
            if (self::s($c['年月日']) === '') {
                unset($c);
                continue;
            }
            if (self::s($c['会計借方']) !== '0') {
                if (str_contains(self::s($c['摘要']), '還付')) {
                    $rs = $this->q('maeuke_kanpu', ['kanpno' => self::after(self::s($c['摘要']), '還付')], self::s($c['年月日']));
                    if ($rs !== [] && self::s($rs[0]['還付金'] ?? null) !== '') {
                        $c['予約収入'] = self::fmt(self::cint($rs[0]['還付金']));
                    } else {
                        $c['予約収入'] = '0';
                    }
                    $c['予約入金'] = '0';
                } else {
                    $rs = $this->q('misyu_yoyakukakutei', ['syuymd' => self::s($c['年月日'])]);
                    $c['予約収入'] = $rs !== [] ? self::fmt(self::sum($rs, '前受金')) : '0';
                    $c['予約入金'] = '0';
                }
                if (self::s($c['会計借方']) !== self::s($c['予約収入'])) {
                    $c['チェック'] = '●';
                }
            }
            if (self::s($c['会計貸方']) !== '0') {
                $rs = $this->q('maeuke_nyuget', ['nyuymd' => self::s($c['年月日'])]);
                $c['予約入金'] = $rs !== [] ? self::fmt(self::sum($rs, '前受金')) : '0';
                $c['予約収入'] = '0';
                if (self::s($c['会計貸方']) !== self::s($c['予約入金'])) {
                    $c['チェック'] = '●';
                }
            }
            $last = self::s($c['年月日']);
            unset($c);
        }

        $this->mar = [];
        $d = self::dateOf($sta);
        $end = self::dateOf(self::slash($last));
        $k = 0;
        while ($d <= $end) {
            $c = $this->csvAt($k);
            if (self::s($c['年月日']) === '') {
                $this->copy($k++);
                continue;
            }
            $ymd = $d->format('Ymd');
            if ($ymd === self::s($c['年月日'])) {
                if (self::s($c['識別']) === '1') {
                    $this->copy($k++);
                    $c2 = $this->csvAt($k);
                    if ($ymd === self::s($c2['年月日']) && self::s($c2['識別']) === '2') {
                        $this->copy($k++);
                    } else {
                        $rs = $this->q('misyu_yoyakukakutei', ['syuymd' => $ymd]);
                        $sum = self::sum($rs, '前受金');
                        if ($rs !== [] && $sum !== 0) {
                            $this->add($ymd, '2', '*施設利用料金収入' . $d->format('n/j'), self::fmt($sum), '0', '●');
                        }
                    }
                    $this->kanpu($d);
                } elseif (self::s($c['識別']) === '2') {
                    $this->copy($k++);
                    $this->kanpu($d);
                    $c2 = $this->csvAt($k);
                    if ($ymd === self::s($c2['年月日']) && self::s($c2['識別']) === '1') {
                        $this->copy($k++);
                    } else {
                        $rs = $this->q('maeuke_nyuget', ['nyuymd' => $ymd]);
                        if ($rs !== []) {
                            $this->add($ymd, '1', '*利用料金入金' . $d->format('n/j'), '0', self::fmt(self::sum($rs, '前受金')), '');
                        }
                    }
                } else {
                    // 現行：その他の行は写して同じ日をもう一度見る
                    $this->copy($k++);
                    $d = $d->modify('-1 day');
                }
            } else {
                $this->mar[] = self::blank($ymd, '1');
                $this->mar[] = self::blank($ymd, '2');
                $this->kanpu($d);
            }
            $d = $d->modify('+1 day');
        }
        $this->copy($k);

        $this->dedupKanpu();
    }

    /** 現行：その日の還付（maeuke_kanget → maeuke_kanpu、2 行以上なら maeuke_kanpu_EX）を「*利用料金還付」の行で足す */
    private function kanpu(DateTimeImmutable $d): void
    {
        $ymd = $d->format('Ymd');
        foreach ($this->q('maeuke_kanget', ['kanymd' => $ymd]) as $t) {
            $no = self::s($t['請求番号'] ?? null);
            $rs = $this->q('maeuke_kanpu', ['kanpno' => $no], $ymd);
            if (count($rs) > 1) {
                $rs = $this->q('maeuke_kanpu_EX', ['nymd' => $ymd, 'kanpno' => $no]);
            }
            foreach ($rs as $t2) {
                $this->add($ymd, '3', '*利用料金還付' . self::s($t2['請求番号'] ?? null), self::fmt(self::cint($t2['還付金'] ?? null)), '0', '●');
            }
        }
    }

    /** 現行：会計側に還付（「利用料金還付」）がある請求番号は、予約側で足した「*利用料金還付」の行を消す */
    private function dedupKanpu(): void
    {
        $sno = [];
        foreach ($this->mar as $r) {
            $t = self::s($r['摘要']);
            if (str_contains($t, '利用料金還付') && ! str_contains($t, '*利用料金還付')) {
                $sno[] = self::after($t, '還付');
            }
        }
        if ($sno === []) {
            return;
        }
        $mmax = count($this->mar) - 1;
        $mcnt = 0;
        for ($i = 0; $i <= $mmax; $i++) {
            if (! isset($this->mar[$i])) {
                break;
            }
            $t = self::s($this->mar[$i]['摘要']);
            if (str_contains($t, '*利用料金還付')) {
                foreach ($sno as $s) {
                    if (str_contains($t, $s)) {
                        array_splice($this->mar, $i, 1);
                        $i--;
                        $mcnt++;
                        break;
                    }
                }
            }
            if ($i === $mmax - $mcnt) {
                break;
            }
        }
    }

    // ============ btnChkOut2（未収金） ============

    private function kind2(string $sta): void
    {
        $n = count($this->csv);
        $last = '';
        for ($i = 0; $i <= $n - 2; $i++) {
            $c = &$this->csv[$i];
            if (self::s($c['年月日']) === '') {
                unset($c);
                continue;
            }
            if (self::s($c['会計借方']) !== '0') {
                $rs = $this->q('misyu_yoyakukakutei', ['syuymd' => self::s($c['年月日'])]);
                $c['予約収入'] = $rs !== [] ? self::fmt(self::sum($rs, '未収金')) : '0';
                $c['予約入金'] = '0';
                if (self::s($c['会計借方']) !== self::s($c['予約収入'])) {
                    $c['チェック'] = '●';
                }
            }
            if (self::s($c['会計貸方']) !== '0') {
                $t = self::s($c['摘要']);
                if (! str_contains($t, '施設利用料') && ! str_contains($t, '利用料金')) {
                    // 現行：利用料以外の入金は会計の額をそのまま予約入金にする
                    $c['予約入金'] = self::s($c['会計貸方']);
                    $c['予約収入'] = '0';
                    $c['チェック'] = '';
                } else {
                    $rs = $this->q('maeuke_nyuget', ['nyuymd' => self::s($c['年月日'])]);
                    $c['予約入金'] = $rs !== [] ? self::fmt(self::sum($rs, '未収金')) : '0';
                    $c['予約収入'] = '0';
                    if (self::s($c['会計貸方']) !== self::s($c['予約入金'])) {
                        $c['チェック'] = '●';
                    }
                }
            }
            $last = self::s($c['年月日']);
            unset($c);
        }

        $this->mar = [];
        $d = self::dateOf($sta);
        $end = self::dateOf(self::slash($last));
        $k = 0;
        while ($d <= $end) {
            $c = $this->csvAt($k);
            if (self::s($c['年月日']) === '') {
                $this->copy($k++);
                continue;
            }
            $ymd = $d->format('Ymd');
            if ($ymd === self::s($c['年月日'])) {
                if (self::s($c['識別']) === '1') {
                    $this->copy($k++);
                    $c2 = $this->csvAt($k);
                    if ($ymd === self::s($c2['年月日']) && self::s($c2['識別']) === '2') {
                        $this->copy($k++);
                    } else {
                        $rs = $this->q('misyu_yoyakukakutei', ['syuymd' => $ymd]);
                        if ($rs !== []) {
                            $this->add($ymd, '2', '*施設利用料金収入' . $d->format('n/j'), self::fmt(self::sum($rs, '未収金')), '0', '');
                        }
                    }
                } elseif (self::s($c['識別']) === '2') {
                    $this->copy($k++);
                    $c2 = $this->csvAt($k);
                    if ($ymd === self::s($c2['年月日']) && self::s($c2['識別']) === '1') {
                        $this->copy($k++);
                    } else {
                        $rs = $this->q('maeuke_nyuget', ['nyuymd' => $ymd]);
                        if ($rs !== []) {
                            $this->add($ymd, '1', '*利用料金入金' . $d->format('n/j'), '0', self::fmt(self::sum($rs, '未収金')), '');
                        }
                    }
                } else {
                    $this->copy($k++);
                    $d = $d->modify('-1 day');
                }
            } else {
                $this->mar[] = self::blank($ymd, '1');
                $this->mar[] = self::blank($ymd, '2');
            }
            $d = $d->modify('+1 day');
        }
        $this->copy($k);
    }

    // ============ btnChkOut3（預り金） ============

    private function kind3(): void
    {
        $n = count($this->csv);
        $tk = null;
        for ($i = 0; $i <= $n - 2; $i++) {
            $c = &$this->csv[$i];
            $t = self::s($c['摘要']);
            $ymd = self::s($c['年月日']);
            $in = true;
            if (str_starts_with($t, 'ｻﾎﾟｰﾄｻｰﾋﾞｽ手数料')) {
                $v = $this->one('zan_stesuryoget', ['syuymd' => $ymd], 'S手数料');
                $c['予約収入'] = self::fmt($v);
                $c['予約入金'] = '0';
                if (self::s($c['会計借方']) !== self::s($c['予約収入'])) {
                    $c['チェック'] = '●';
                }
                $in = false;
            }
            if (str_starts_with($t, 'ｻﾎﾟｰﾄｻｰﾋﾞｽ料')) {
                // 現行：「ｻﾎﾟｰﾄｻｰﾋﾞｽ料N月分」の月の 1 日〜末日。年は行の年（5 月以降で行の年がデータ期間の始めの年と違えば始めの年）
                $m = self::cint(str_replace(['ｻﾎﾟｰﾄｻｰﾋﾞｽ料', '月分'], '', $t));
                $yy = substr($ymd, 0, 4);
                $y0 = $this->staYY;
                $year = ($m > 4 && $yy !== $y0) ? $y0 : $yy;
                $s = self::dateOf(sprintf('%s/%02d/01', $year, $m));
                $e = $s->modify('+1 month')->modify('-1 day');
                $v = $this->one('zan_nyukinkakutei', ['nyuymd' => $ymd, 'staymd' => $s->format('Ymd'), 'endymd' => $e->format('Ymd')], 'S料金');
                $c['予約収入'] = '0';
                $c['予約入金'] = self::fmt($v);
                if (self::s($c['会計貸方']) !== self::s($c['予約入金'])) {
                    $c['チェック'] = '●';
                }
                $in = false;
            }
            if (str_starts_with($t, '利用料金保留分返金')) {
                $v = $this->one('zan_henkinget', ['kakymd' => $ymd, 'seiban' => self::after($t, '返金')], '料金返金');
                $c['予約収入'] = self::fmt($v);
                $c['予約入金'] = '0';
                if (self::s($c['会計借方']) !== self::s($c['予約収入'])) {
                    $c['チェック'] = '●';
                }
                $in = false;
            }
            if (str_starts_with($t, '利用料金入金')) {
                $no = self::after($t, '入金');
                $c['予約収入'] = self::fmt($this->one('zan_henkinget', ['kakymd' => $ymd, 'seiban' => $no], '料金返金'));
                if (self::s($c['会計借方']) !== self::s($c['予約収入'])) {
                    $c['チェック'] = '●';
                }
                $c['予約入金'] = self::fmt($this->one('zan_ryoget', ['kakymd' => $ymd, 'seiban' => $no], '料金入金'));
                if (self::s($c['会計貸方']) !== self::s($c['予約入金'])) {
                    $c['チェック'] = '●';
                }
                $in = false;
            }
            if (str_starts_with($t, 'ｱｸﾄｼﾃｨ浜松ｻﾎﾟｰﾄｻｰﾋﾞｽ')) {
                $tk ??= $this->repo->tkigyo();
                foreach ($tk as $w) {
                    if (self::s($c['債権者CD']) === $w) {
                        $c['予約収入'] = self::fmt($this->one('zan_tkget', ['sihymd' => $ymd, 'word' => $w], 'S精算'));
                        $c['予約入金'] = '0';
                        if (self::s($c['会計借方']) !== self::s($c['予約収入'])) {
                            $c['チェック'] = '●';
                        }
                        break;
                    }
                }
                $in = false;
            }
            if ($in) {
                $c['予約収入'] = self::s($c['会計借方']);
                $c['予約入金'] = self::s($c['会計貸方']);
                $c['チェック'] = '';
            }
            unset($c);
        }

        $this->mar = [];
        for ($i = 0; $i <= $n - 2; $i++) {
            $r = array_fill_keys(self::MAR, null);
            foreach (self::MAR as $col) {
                $r[$col] = $this->csv[$i][$col];
            }
            $this->mar[] = $r;
        }
        $this->copy($n - 1);
    }

    // ============ 予約残高と小計（3 つ共通。違いは残高の足し引きと空の欄の 0） ============

    /** 返すのは予約残高の始め（txtZanYoyN の数） */
    private function recalc(int $kind, int $zenzan): int
    {
        $zan = $zenzan;
        $syu = 0.0;
        $nyu = 0.0;
        $cnt = count($this->mar);
        for ($x = 0; $x <= $cnt - 2; $x++) {
            $r = &$this->mar[$x];
            if (self::s($r['年月日']) === '') {
                if ($x !== 0) {
                    $r['予約収入'] = self::fmt($syu);
                    $r['予約入金'] = self::fmt($nyu);
                    $syu = 0.0;
                    $nyu = 0.0;
                }
            } else {
                if ($kind !== 3) {
                    $r['予約入金'] = self::s($r['予約入金']) === '' ? '0' : $r['予約入金'];
                    $r['予約収入'] = self::s($r['予約収入']) === '' ? '0' : $r['予約収入'];
                }
                $zan += $kind === 2
                    ? self::cint($r['予約収入']) - self::cint($r['予約入金'])
                    : self::cint($r['予約入金']) - self::cint($r['予約収入']);
                $r['予約残高'] = self::fmt($zan);
                $r['年月日'] = self::dateOf(self::slash(self::s($r['年月日'])))->format('Y/n/j');
                $syu += self::cdbl($r['予約収入']);
                $nyu += self::cdbl($r['予約入金']);
            }
            unset($r);
        }
        $x = max(0, $cnt - 1);
        if (isset($this->mar[$x])) {
            $this->mar[$x]['予約収入'] = self::fmt($syu);
            $this->mar[$x]['予約入金'] = self::fmt($nyu);
        }

        return $zenzan;
    }

    // ============ PrintCheckReport ============

    private function print(int $kind, int $zenzan, int $zanYoy, string $login): Spreadsheet
    {
        $sheet = self::NAMES[$kind] . '残高チェック表';
        $x = new CellReport(resource_path("templates/Kingaku/{$sheet}.xlsx"));
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $p = 1;
        $y = 0;
        $x->pageStart($sheet);
        $cnt = count($this->mar);
        foreach ($this->mar as $rc => $row) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($rc < $cnt - 1 && $y < $max - 1) {
                $x->rowCopy('**摘要', $y, $y + 1);
            }
            if ($y === 0) {
                $x->text('**タイトル', self::NAMES[$kind]);
                $x->text('**会計残高開始', self::fmt($zenzan), 0, $y);
                $x->text('**予約残高開始', self::fmt($zanYoy), 0, $y);
            }
            $x->text('**担当者名', $login, 0, $y);
            $x->cell('**発行日', new DateTimeImmutable(), 0, $y);
            $x->cell('**ページ', $p, 0, $y);
            foreach (self::MAR as $col) {
                $v = self::s($row[$col] ?? null);
                if ($v === '') {
                    continue;
                }
                if (preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', $v) === 1) {
                    $x->cell('**' . $col, self::dateOf($v), 0, $y);
                } else {
                    $x->text('**' . $col, $v, 0, $y);
                }
            }
            $y += $dansu;
        }
        $x->pageEnd();

        return $x->finish();
    }

    // ============ 小さな道具 ============

    /** 現行 mdtCsv.Rows(n)（現行は行が無いと例外で止まる。Web版は空の行として続ける） */
    private function csvAt(int $k): array
    {
        return $this->csv[$k] ?? array_fill_keys(self::CSV, '');
    }

    /** 現行：mdtCsv の行を mdtMAR に写す（前受金・未収金は債権者を写さない。最後の合計の行も） */
    private function copy(int $k): void
    {
        $c = $this->csvAt($k);
        $r = array_fill_keys(self::MAR, null);
        foreach (self::COPY as $col) {
            $r[$col] = $c[$col];
        }
        $this->mar[] = $r;
    }

    private function add(string $ymd, string $shiki, string $tekiyo, string $syu, string $nyu, string $chk): void
    {
        $r = array_fill_keys(self::MAR, null);
        $r['年月日'] = $ymd;
        $r['識別'] = $shiki;
        $r['摘要'] = $tekiyo;
        $r['予約収入'] = $syu;
        $r['予約入金'] = $nyu;
        $r['チェック'] = $chk;
        $this->mar[] = $r;
    }

    private static function blank(string $ymd, string $shiki): array
    {
        $r = array_fill_keys(self::MAR, null);
        $r['年月日'] = $ymd;
        $r['識別'] = $shiki;

        return $r;
    }

    /** 1 行だけ返す集計の SQL の値（現行 datSUM.Rows(0)(列)。読めなかったときは 0） */
    private function one(string $name, array $vars, string $col): int
    {
        try {
            $rs = $this->q($name, $vars);
        } catch (\Throwable) {
            return 0;
        }

        // 2026-12-09 太田さんの動作検証（No.50 預り金の比較：サポートサービス料・手数料・精算の行が現行と違う）：
        // SQL の「as S手数料」は PostgreSQL では s手数料 になる（現行の DataTable は大文字小文字を区別せずに読めた）。
        // 前は見つからずにいつも 0 になり、その行に ● が付いていた
        return self::cint($rs[0][$col] ?? $rs[0][strtolower($col)] ?? null);
    }

    /** @param list<array<string, mixed>> $rs */
    private static function sum(array $rs, string $col): int
    {
        $s = 0;
        foreach ($rs as $r) {
            $s += self::cint($r[$col] ?? null);
        }

        return $s;
    }

    /** 現行 摘要.Substring(摘要.IndexOf(word) + 2, 10)（請求番号） */
    private static function after(string $t, string $word): string
    {
        $p = mb_strpos($t, $word);

        return $p === false ? '' : mb_substr($t, $p + 2, 10);
    }

    /** @return list<string> 現行 StreamReader.ReadLine */
    private static function lines(string $text): array
    {
        $ls = preg_split('/\r\n|\r|\n/', $text) ?: [];
        if ($ls !== [] && end($ls) === '') {
            array_pop($ls);
        }

        return $ls;
    }

    /** 現行 CDate(...).ToString("yyyyMMdd") */
    private static function ymd(string $slash): string
    {
        return self::dateOf($slash)->format('Ymd');
    }

    private static function dateOf(string $slash): DateTimeImmutable
    {
        if (preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', trim($slash), $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new KikanMessageException('残高チェック表', "日付ではありません（{$slash}）");
        }

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]));
    }

    /** yyyyMMdd → yyyy/MM/dd（現行 .Insert(6, "/").Insert(4, "/")） */
    private static function slash(string $ymd): string
    {
        if (strlen($ymd) !== 8) {
            throw new KikanMessageException('残高チェック表', 'CSVに日付のある明細がありません');
        }

        return substr($ymd, 0, 4) . '/' . substr($ymd, 4, 2) . '/' . substr($ymd, 6, 2);
    }

    /** CSV の金額：数なら「#,0」、数でなければそのまま */
    private static function numFmt(string $v): string
    {
        return is_numeric(trim($v)) ? self::fmt((float) trim($v)) : $v;
    }

    private static function fmt(int|float $n): string
    {
        return number_format(round($n));
    }

    private static function s(mixed $v): string
    {
        return $v === null ? '' : (string) $v;
    }

    /** 現行 CIntEx（「,」を外して数なら整数、そうでなければ 0） */
    public static function cint(mixed $v): int
    {
        $t = str_replace(',', '', trim(self::s($v)));

        return is_numeric($t) ? (int) round((float) $t) : 0;
    }

    /** 現行 CDblEx */
    private static function cdbl(mixed $v): float
    {
        $t = str_replace(',', '', trim(self::s($v)));

        return is_numeric($t) ? (float) $t : 0.0;
    }
}
