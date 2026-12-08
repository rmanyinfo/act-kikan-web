<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No011SubRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\VbMath;
use App\Services\Common\Yoyaku\YoyakuSyosaiKoshinService;

/**
 * No.11 予約詳細の子画面「雑収入一覧」（現行 FormSubZatu）
 *
 * ・開くとき：ほかの端末で使用中（予約詳細の bihuse = 1）なら「強制的に画面を開きますか？」を聞き、開いたら bihuse を 1 にする
 * ・一覧：雑収入（m_bihinkyotu の大分類 88）に、登録済みの数を重ねる。単価は使用日で選ぶ
 * ・入力できる時間帯（SIYOU_CHK_SEC）と、実数量に数える時間帯（KAKIN_CHK_SEC）を返す。計算は画面でもするが、登録のときにサーバーで計算し直す
 * ・登録：現行 TourokuShori（UpdateBihinYoyaku の 2：雑収入）。終わったら bihuse を 0 にする（現行の FormClosed）
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入」
 */
class ZatuService
{
    private const T = '雑収入';

    private const T_CELL = '備品予約';

    /** 時間帯の列（越前・午前・午後・夜間・越後） */
    private const SLOTS = ['chozen', 'gozen', 'gogo', 'yakan', 'chogo'];

    private int $today;

    public function __construct(
        private readonly No011SubRepository $repo,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
        private readonly YoyakuSyosaiKoshinService $koshin,
        private readonly RyokinMasterRepository $ryokin,
    ) {
        $this->today = (int) date('Ymd');
    }

    /**
     * 開く（FormSubZatu_Load）。使用中で force でなければ確認を返す
     *
     * @return array<string, mixed>
     */
    public function open(int $yn, int $yr, int $ye, bool $force): array
    {
        return $this->repo->tx(function () use ($yn, $yr, $ye, $force) {
            $K = $this->koshinRepo->kyotu($yn, $yr);
            $S = $this->koshinRepo->syosai($yn, $yr, $ye);
            if ($K === null || $S === null) {
                throw new KikanMessageException(self::T, '該当の予約番号は未登録です。');
            }
            if ((int) $S['bihuse'] === 1 && ! $force) {
                return ['confirm' => ['id' => 'inUse', 'title' => self::T, 'message' => "他の端末で使用中です。\n強制的に画面を開きますか？", 'yesNo' => true, 'defaultCancel' => true]];
            }
            $this->repo->setBihuse($yn, $yr, $ye, 1);

            [$kakin, $edit] = $this->flags($S);
            $rows = [];
            foreach ($this->repo->zatuList((int) $S['siyoub']) as $m) {
                $rows[] = [
                    'zatunm' => (string) ($m['zatunm'] ?? ''), 'tanka' => (int) $m['tanka'], 'key' => self::key($m),
                    'q' => ['', '', '', '', ''], 'sukei' => '', 'jitusu' => '', 'gokeir' => '',
                ];
            }
            $uketuk = '';
            $saisyu = '';
            $genmcd = '';
            $genmri = 0;
            // 登録済みの雑収入を重ねる（現行 SetZatuData。担当・減免は最後の行の値）
            foreach ($this->repo->zatuYoyakuList($yn, $yr, $ye) as $b) {
                foreach ($rows as &$r) {
                    if ($r['key'] === self::key($b)) {
                        $r['q'] = array_map(static fn (string $c) => (string) (int) $b[$c], self::SLOTS);
                        $r['sukei'] = self::fmtBlank((int) $b['gokei']);
                        $r['jitusu'] = self::fmtBlank((int) $b['jitusu']);
                        $r['gokeir'] = self::fmtBlank((int) $b['bihryo']);
                    }
                }
                unset($r);
                if ((int) $b['uketuk'] !== 0) {
                    $uketuk = sprintf('%05d', (int) $b['uketuk']);
                }
                if ((int) $b['saisyu'] !== 0) {
                    $saisyu = sprintf('%05d', (int) $b['saisyu']);
                }
                if ((int) $b['genmcd'] !== 0) {
                    $genmcd = sprintf('%02d', (int) $b['genmcd']);
                }
                $genmri = (int) $b['genmri'];
            }

            return ['rows' => $rows, 'kakin' => $kakin, 'edit' => $edit, 'uketuk' => $uketuk, 'saisyu' => $saisyu, 'genmcd' => $genmcd, 'genmri' => $genmri, 'total' => ''];
        });
    }

    /** 閉じる（現行 FormClosed：予約詳細の備品使用中をはずす） */
    public function close(int $yn, int $yr, int $ye): void
    {
        $this->repo->tx(function () use ($yn, $yr, $ye) {
            if ($this->koshinRepo->syosai($yn, $yr, $ye) !== null) {
                $this->repo->setBihuse($yn, $yr, $ye, 0);
            }
        });
    }

    /**
     * 登録（btnTouroku_Click）。ロックがはずされていて答えが無ければ確認を返す
     *
     * @param array<string, list<string>> $q       行のキー → 越前〜越後の数（画面の文字）
     * @param array<string, bool>         $answers 確認の答え
     * @return array<string, mixed>
     */
    public function touroku(int $opecd, int $yn, int $yr, int $ye, array $q, string $uketuk, string $saisyu, array $answers): array
    {
        return $this->repo->tx(function () use ($opecd, $yn, $yr, $ye, $q, $uketuk, $saisyu, $answers) {
            $K = $this->koshinRepo->kyotu($yn, $yr);
            $S = $this->koshinRepo->syosai($yn, $yr, $ye);
            if ($K === null || $S === null) {
                throw new KikanMessageException(self::T, '該当の予約番号は未登録です。');
            }
            if ((int) $S['bihuse'] === 0 && ! ($answers['unlocked'] ?? false)) {
                return ['confirm' => ['id' => 'unlocked', 'title' => self::T, 'yesNo' => true, 'defaultCancel' => true,
                    'message' => "他の端末で備品予約のロックが強制解除されました。\nこのまま登録するとデータの不整合が発生する可能性があります。\n登録を続行しますか？"]];
            }
            [$kakin] = $this->flags($S);

            // 登録済み（前の数・登録日・減免。減免の欄は現行の画面で隠れているので、読み込んだ値のまま）
            $saved = [];
            $entymd = $this->today;
            $genmcd = 0;
            $genmri = 0;
            foreach ($this->repo->zatuYoyakuList($yn, $yr, $ye) as $b) {
                $saved[self::key($b)] = $b;
                $entymd = (int) $b['entymd'];
                $genmcd = (int) $b['genmcd'];
                $genmri = (int) $b['genmri'];
            }

            // ErrorCheck
            if (trim($uketuk) === '') {
                throw new KikanMessageException(self::T, '受付担当が入力されていません。');
            }
            if ($genmcd === 0 && $genmri > 0) {
                throw new KikanMessageException(self::T, '減免率が入力されていますが、減免理由が選択されていません。');
            }
            if ($genmcd !== 0 && $genmri === 0) {
                throw new KikanMessageException(self::T, '減免理由が選択されていますが、減免率が入力されていません。');
            }

            $list = [];
            $del = [];
            $total = 0;
            $bihtbn = 1;
            foreach ($this->repo->zatuList((int) $S['siyoub']) as $m) {
                $key = self::key($m);
                $n = [];
                foreach ($q[$key] ?? ['', '', '', '', ''] as $v) {
                    $v = trim((string) $v);
                    if ($v !== '' && ! preg_match('/^\d+$/', $v)) {
                        throw new KikanMessageException(self::T_CELL, '数値が正しくありません。');
                    }
                    $n[] = (int) $v;
                }
                $n = array_pad(array_slice($n, 0, 5), 5, 0);
                $c = self::calc($n, $kakin, (int) $m['tanka'], $genmri);
                if ($c['gokeir'] > 99999999) {
                    throw new KikanMessageException(self::T, '最大料金の制限を越えています。');
                }
                $total += $c['gokeir'];
                $old = $saved[$key] ?? null;
                if ($c['sukei'] !== 0) {
                    $list[] = [
                        'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye, 'bihtbn' => $bihtbn++,
                        'syosyb' => (int) $m['syosyb'], 'daibun' => (string) $m['daibun'], 'chubun' => (string) $m['chubun'], 'syobun' => (string) $m['syobun'],
                        'kikacd' => (int) $m['kikacd'], 'hsiscd' => (string) $m['hsiscd'], 'hheycd' => (string) $m['hheycd'],
                        'chozen' => $n[0], 'gozen' => $n[1], 'gogo' => $n[2], 'yakan' => $n[3], 'chogo' => $n[4],
                        'gokei' => $c['sukei'], 'bihryo' => $c['gokeir'],
                        'uketuk' => (int) $uketuk, 'saisyu' => trim($saisyu) === '' ? 0 : (int) $saisyu,
                        'jitflg' => 0, 'bihkbn' => (int) $m['bihkbn'], 'jitusu' => $c['jitusu'],
                        'genmcd' => $genmcd, 'genmri' => $genmri, 'tanka' => (int) $m['tanka'],
                        'kakina' => (int) $kakin[1], 'kakinp' => (int) $kakin[2], 'kakinn' => (int) $kakin[3], 'kakinc' => 0,
                        'rewymd' => $this->today, 'entymd' => $entymd,
                    ];
                } elseif ($old !== null && (int) $old['gokei'] !== 0) {
                    // 数が 0 になった行（現行 SetDelBihinYoyakuData：前の数を予約状況から引く）
                    $del[] = ['syosyb' => (int) $m['syosyb'], 'daibun' => (string) $m['daibun'], 'chubun' => (string) $m['chubun'], 'syobun' => (string) $m['syobun'],
                        'kikacd' => (int) $m['kikacd'], 'hsiscd' => (string) $m['hsiscd'], 'hheycd' => (string) $m['hheycd']]
                        + array_combine(self::SLOTS, array_map(static fn (string $s) => (int) $old[$s], self::SLOTS));
                }
            }
            if ($total > 99999999) {
                throw new KikanMessageException(self::T, '使用料合計が制限を越えています。');
            }

            $this->koshin->bihinUpdate($opecd, $yn, $yr, $ye, $list, $del, 2);
            // 閉じたときに備品使用中をはずす（現行 FormClosed）
            $this->repo->setBihuse($yn, $yr, $ye, 0);

            return ['ok' => true];
        });
    }

    /**
     * 行の計算（現行 RowGokeiCalc）
     *
     * @param list<int>  $n     越前〜越後の数
     * @param list<bool> $kakin 実数量に数える時間帯
     * @return array{sukei:int,jitusu:int,gokeir:int}
     */
    public static function calc(array $n, array $kakin, int $tanka, int $genmri): array
    {
        $jitusu = 0;
        foreach ($n as $i => $v) {
            if ($kakin[$i]) {
                $jitusu += $v;
            }
        }

        return ['sukei' => array_sum($n), 'jitusu' => $jitusu, 'gokeir' => VbMath::cint($tanka * $jitusu * (100 - $genmri) / 100)];
    }

    /**
     * 実数量に数える時間帯（KAKIN_CHK_SEC）と入力できる時間帯（SIYOU_CHK_SEC）
     *
     * 設備備品（FormSubBihin）の KAKIN_CHK_SEC は、リハーサル・本番の 3 つ目の時間も見る（$third）。ほかは同じ
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）設備備品」で設備備品からも使えるようにした
     *
     * 備品移動（FormSubBihinIdou）は、リハ 3 つ目の夜間をまたぐ判定の開始がリハ 2 つ目の開始になっている（現行の写し違いのまま。$idou）
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）備品移動」
     *
     * @param array<string, mixed> $S 予約詳細
     * @return array{0: list<bool>, 1: list<bool>}
     */
    public function flags(array $S, bool $third = false, bool $idou = false): array
    {
        $heya = $this->koshinRepo->heya((string) $S['sisecd'], (string) $S['heyacd']);
        $uj = $this->ryokin->unyojyoken();
        if ($heya === null || $uj === null) {
            // 現行は部屋・運用条件が読めなければ、数える時間帯なし・どの時間帯も入力できる
            return [[false, false, false, false, false], [true, true, true, true, true]];
        }
        $t = (int) $heya['timkbn'];
        [$ASTA, $AEND, $PSTA, $PEND, $NSTA, $NEND] = in_array($t, [1, 2, 3], true)
            ? [$uj["asta{$t}"], $uj["aend{$t}"], $uj["psta{$t}"], $uj["pend{$t}"], $uj["nsta{$t}"], $uj["nend{$t}"]]
            : [0, 0, 0, 0, 0, 0];
        $i = static fn (string $c): int => (int) $S[$c];

        // KAKIN_CHK_SEC
        $k = [false, false, false, false, false];
        $times = [[$i('r_sta1'), $i('r_end1')], [$i('r_sta2'), $i('r_end2')], [$i('h_sta1'), $i('h_end1')], [$i('h_sta2'), $i('h_end2')]];
        if ($third) {
            $times = [[$i('r_sta1'), $i('r_end1')], [$i('r_sta2'), $i('r_end2')], [$i('r_sta3'), $i('r_end3')], [$i('h_sta1'), $i('h_end1')], [$i('h_sta2'), $i('h_end2')], [$i('h_sta3'), $i('h_end3')]];
        }
        $any = false;
        foreach ($times as [$s, $e]) {
            $any = $any || $s !== 0 || $e !== 0;
        }
        if ($t !== 0 && $any) {
            foreach ($times as [$s, $e]) {
                if ($s !== 0 && $s < $ASTA) {
                    $k[0] = true;
                }
                if ($e > $NEND) {
                    $k[4] = true;
                }
            }
            foreach ($times as $no => [$s, $e]) {
                if ($s === 0) {
                    continue;
                }
                foreach ([1 => [$ASTA, $AEND], 2 => [$PSTA, $PEND], 3 => [$NSTA, $NEND]] as $slot => [$a, $b]) {
                    // 備品移動のリハ 3 つ目（$times の 2 番）の夜間をまたぐ判定は、開始にリハ 2 つ目の開始を使う（現行どおり）
                    $s2 = ($idou && $third && $no === 2 && $slot === 3) ? $i('r_sta2') : $s;
                    if (($s >= $a && $s < $b) || ($e > $a && $e <= $b) || ($s2 < $a && $e > $b)) {
                        $k[$slot] = true;
                    }
                }
            }
        }

        // SIYOU_CHK_SEC
        $f = [false, false, false, false, false];
        switch ((string) $S['siyouh1']) {
            case 'Z':
                $f[1] = $f[2] = $f[3] = true;
                break;
            case 'A':
                $f[1] = true;
                break;
            case 'P':
                $f[2] = true;
                break;
            case 'N':
                $f[3] = true;
                break;
        }
        switch ((string) $S['siyouh2']) {
            case 'A':
                $f[1] = true;
                break;
            case 'P':
                $f[2] = true;
                break;
            case 'N':
                $f[3] = true;
                break;
        }
        $st = $i('statim');
        $en = $i('endtim');
        if ($i('enchob') !== 0) {
            if ($st < $ASTA) {
                $f[0] = true;
            }
            if ($st >= $ASTA && $st < $AEND) {
                $f[1] = true;
            }
            if ($st >= $PSTA && $st < $PEND) {
                $f[2] = true;
            }
        }
        if ($i('enchoa') !== 0) {
            if ($en > $NEND) {
                $f[4] = true;
            }
            if ($en >= $NSTA && $en < $NEND) {
                $f[3] = true;
            }
            if ($en >= $PSTA && $en < $PEND) {
                $f[2] = true;
            }
        }

        return [$k, $f];
    }

    /** @param array<string, mixed> $r */
    private static function key(array $r): string
    {
        return implode('|', [(int) $r['syosyb'], $r['daibun'], $r['chubun'], $r['syobun'], (int) $r['kikacd'], $r['hsiscd'], $r['hheycd']]);
    }

    /** 0 は空、ほかは 3 桁区切り（現行の書式 "#,###"） */
    private static function fmtBlank(int $v): string
    {
        return $v === 0 ? '' : number_format($v);
    }
}
