<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\KikanMessageException;
use App\Repositories\Yoyaku\No011SubRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\VbMath;
use App\Services\Common\Yoyaku\YoyakuSyosaiKoshinService;

/**
 * No.11 予約詳細の子画面「設備／備品予約一覧」（現行 FormSubBihin）
 *
 * ・開くとき：ほかの端末で使用中（予約詳細の bihuse = 1）なら「強制的に画面を開きますか？」を聞き、開いたら bihuse を 1 にする（雑収入と同じ）
 * ・一覧：設備備品（m_bihinkyotu の大分類 88 以外・備品区分 7 以外）に、登録済みの数を重ねる。単価は使用日で選ぶ
 *   料金は現行 AllGokeiCalc どおり「単価 × 登録済みの実数量 ×（100 − 減免率）÷ 100」で出し直す
 * ・セット（大分類 00）で内訳マスタが無い行は入力できない（現行 CheckUtiwake）
 * ・受付担当は開いた人（現行どおり。登録済みの受付担当ではない）。最終担当・減免は登録済みの最後の行の値
 * ・登録：現行 btnTouroku_Click（ロック解除の確認 → ErrorCheck → 利用時間帯外の確認 → TourokuShori（UpdateBihinYoyaku の 1：備品））
 *   料金・数量計・実数量はサーバーで計算し直す。触っていない登録済みの行は、現行どおり登録済みの数量計・実数量のまま
 *   課金の印（kakina 等）は、再計算を押していれば計算し直し（SetBihinYoyakuData）、押していなければ数が同じ行は登録済みのまま（SetBihinYoyakuData2）
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）設備備品」
 */
class BihinService
{
    private const T = '備品予約';

    /** 時間帯の列（越前・午前・午後・夜間・越後） */
    private const SLOTS = ['chozen', 'gozen', 'gogo', 'yakan', 'chogo'];

    private int $today;

    public function __construct(
        private readonly No011SubRepository $repo,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
        private readonly YoyakuSyosaiKoshinService $koshin,
        private readonly ZatuService $zatu,
    ) {
        $this->today = (int) date('Ymd');
    }

    /**
     * 開く（FormSubBihin_Load）。使用中で force でなければ確認を返す
     *
     * @return array<string, mixed>
     */
    public function open(int $yn, int $yr, int $ye, bool $force, int $loginId): array
    {
        return $this->repo->tx(function () use ($yn, $yr, $ye, $force, $loginId) {
            $S = $this->read($yn, $yr, $ye);
            if ((int) $S['bihuse'] === 1 && ! $force) {
                return ['confirm' => ['id' => 'inUse', 'title' => self::T, 'message' => "他の端末で使用中です。\n強制的に画面を開きますか？", 'yesNo' => true, 'defaultCancel' => true]];
            }
            $this->repo->setBihuse($yn, $yr, $ye, 1);

            return $this->listData($S, $yn, $yr, $ye, $loginId, false);
        });
    }

    /**
     * 一覧と入力欄の値（現行 FormSubBihin_Load・FormSubBihinIdou_Load の ReadBihinList 〜 AllGokeiCalc）
     *
     * 備品移動では $S は登録しようとしている新しい予約詳細（使用日・部屋・時間で一覧と時間帯を決める）。登録済みの数は今の（前の）予約から読む
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）設備備品・備品移動」
     *
     * @param array<string, mixed> $S 予約詳細
     * @return array<string, mixed>
     */
    public function listData(array $S, int $yn, int $yr, int $ye, int $loginId, bool $idou): array
    {
        [$kakin, $edit] = $this->zatu->flags($S, true, $idou);
        $saisyu = '';
        $genmcd = '';
        $genmri = 0;
        $saved = [];
        // 登録済み（現行 SetBihinData。最終担当・減免は最後の行の値）
        foreach ($this->repo->bihinYoyakuList($yn, $yr, $ye) as $b) {
            $saved[self::key($b)] = $b;
            if ((int) $b['saisyu'] !== 0) {
                $saisyu = sprintf('%05d', (int) $b['saisyu']);
            }
            if ((int) $b['genmcd'] !== 0) {
                $genmcd = sprintf('%02d', (int) $b['genmcd']);
            }
            $genmri = (int) $b['genmri'];
        }

        $rows = [];
        $total = 0;
        foreach ($this->repo->bihinList((int) $S['siyoub']) as $m) {
            $key = self::key($m);
            $b = $saved[$key] ?? null;
            $n = array_map(static fn (string $c) => $b === null ? 0 : (int) $b[$c], self::SLOTS);
            // AllGokeiCalc（登録済みの実数量で料金を出し直す）
            $jit = $b === null ? 0 : (int) $b['jitusu'];
            $gokei = self::ryokin((int) $m['tanka'], $jit, $genmri);
            $total += $gokei;
            $ro = false;
            if ((string) $m['daibun'] === '00') {
                // セットは内訳マスタが無ければ入力できない（現行 CheckUtiwake）
                $ro = count($this->koshinRepo->setuchiwake((int) $m['syosyb'], (string) $m['daibun'], (string) $m['chubun'], (string) $m['syobun'],
                    (int) $m['kikacd'], (string) $m['hsiscd'], (string) $m['hheycd'])) === 0;
            }
            $rows[] = [
                'key' => $key,
                'basho' => (string) ($m['basho'] ?? ''), 'bihkbnnm' => (string) ($m['bihkbnnm'] ?? ''), 'bihinm' => (string) ($m['bihinm'] ?? ''),
                'hheyanm' => (string) ($m['hheyanm'] ?? ''), 'kikanm' => (string) ($m['kikanm'] ?? ''),
                'tanka' => (int) $m['tanka'], 'zaiko' => (int) $m['zaiko'], 'ssicd1' => (string) ($m['ssicd1'] ?? ''), 'bihkbn' => (int) $m['bihkbn'],
                // 0 は空で出す（現行は 0 でない時間帯だけ入れる）
                'q' => array_map(static fn (int $v) => $v === 0 ? '' : (string) $v, $n),
                'sukei' => $b === null ? '' : self::fmtBlank((int) $b['gokei']),
                'jitusu' => $b === null ? '' : self::fmtBlank($jit),
                'gokeir' => array_sum($n) === 0 ? '' : self::fmtBlank($gokei),
                'ro' => $ro,
            ];
        }

        // 受付担当は開いた人（現行 cmbUketuk.SelectedValue = LoginId。担当者の一覧に無ければ画面で空にする）
        return ['rows' => $rows, 'kakin' => $kakin, 'edit' => $edit, 'uketuk' => sprintf('%05d', $loginId), 'saisyu' => $saisyu, 'genmcd' => $genmcd, 'genmri' => $genmri,
            'total' => number_format($total)];
    }

    /** 閉じる（現行 FormClosed：予約詳細の備品使用中をはずす） */
    public function close(int $yn, int $yr, int $ye): void
    {
        $this->zatu->close($yn, $yr, $ye);
    }

    /**
     * 登録（btnTouroku_Click）。確認が要れば確認を返す
     *
     * @param array<string, mixed> $in      画面の値（build を参照）
     * @param array<string, bool>  $answers 確認の答え
     * @return array<string, mixed>
     */
    public function touroku(int $opecd, int $yn, int $yr, int $ye, array $in, array $answers): array
    {
        return $this->repo->tx(function () use ($opecd, $yn, $yr, $ye, $in, $answers) {
            $S = $this->read($yn, $yr, $ye);
            if ((int) $S['bihuse'] === 0 && ! ($answers['unlocked'] ?? false)) {
                return ['confirm' => ['id' => 'unlocked', 'title' => self::T, 'yesNo' => true, 'defaultCancel' => true,
                    'message' => "他の端末で備品予約のロックが強制解除されました。\nこのまま登録するとデータの不整合が発生する可能性があります。\n登録を続行しますか？"]];
            }
            $b = $this->build($S, $yn, $yr, $ye, $in, $answers, false);
            if (isset($b['confirm'])) {
                return $b;
            }
            $this->koshin->bihinUpdate($opecd, $yn, $yr, $ye, $b['list'], $b['del'], 1);
            // 閉じたときに備品使用中をはずす（現行 FormClosed）
            $this->repo->setBihuse($yn, $yr, $ye, 0);

            return ['ok' => true];
        });
    }

    /**
     * 登録する行と、数を消した行を作る（現行 ErrorCheck・HasOutTimeValue・SetBihinYoyakuData(2)・SetDelBihinYoyakuData）。確認が要れば確認を返す
     *
     * $in の中身：
     *   q（行のキー → 越前〜越後の数。画面の文字）・dirty（数を変えた行のキー。現行 RowGokeiCalc で数量計・実数量を出し直した行）
     *   all（全部の行を出し直した。再計算・全クリア・時間外クリア。現行 SaikeisanShori）・keisan（再計算を押した。現行 S_KEISAN）
     *   uketuk・saisyu・genmcd・genmri
     * 備品移動（$idou）は使用料合計の上限を見る（現行 FormSubBihinIdou は合計の「,」を外して数にしているので止まる）。設備備品は見ない（確認事項 42）
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）設備備品・備品移動」
     *
     * @param array<string, mixed> $S       予約詳細（備品移動では新しい予約詳細）
     * @param array<string, mixed> $in      画面の値
     * @param array<string, bool>  $answers 確認の答え
     * @return array{confirm?: array<string, mixed>, list?: list<array<string, mixed>>, del?: list<array<string, mixed>>}
     */
    public function build(array $S, int $yn, int $yr, int $ye, array $in, array $answers, bool $idou): array
    {
        $q = (array) ($in['q'] ?? []);
        $dirtySet = array_flip(array_map('strval', (array) ($in['dirty'] ?? [])));
        $all = (bool) ($in['all'] ?? false);
        $keisan = (bool) ($in['keisan'] ?? false);
        $uketuk = trim((string) ($in['uketuk'] ?? ''));
        $saisyu = trim((string) ($in['saisyu'] ?? ''));
        $genmcd = trim((string) ($in['genmcd'] ?? ''));
        $genmri = (int) ($in['genmri'] ?? 0);

        // ErrorCheck
        if ($uketuk === '') {
            throw new KikanMessageException(self::T, '受付担当が入力されていません。');
        }
        if ($genmcd === '' && $genmri > 0) {
            throw new KikanMessageException(self::T, '減免率が入力されていますが、減免理由が選択されていません。');
        }
        if ($genmcd !== '' && $genmri === 0) {
            throw new KikanMessageException(self::T, '減免理由が選択されていますが、減免率が入力されていません。');
        }

        [$kakin, $edit] = $this->zatu->flags($S, true, $idou);
        $saved = [];
        $entymd = $this->today;
        foreach ($this->repo->bihinYoyakuList($yn, $yr, $ye) as $b) {
            $saved[self::key($b)] = $b;
            $entymd = (int) $b['entymd'];
        }

        $list = [];
        $del = [];
        $bihtbn = 1;
        $total = 0;
        $outTime = false;
        foreach ($this->repo->bihinList((int) $S['siyoub']) as $m) {
            $key = self::key($m);
            $n = [];
            foreach ((array) ($q[$key] ?? ['', '', '', '', '']) as $v) {
                $v = trim((string) $v);
                if ($v !== '' && ! preg_match('/^\d{1,9}$/', $v)) {
                    throw new KikanMessageException(self::T, '数値が正しくありません。');
                }
                $n[] = (int) $v;
            }
            $n = array_pad(array_slice($n, 0, 5), 5, 0);
            foreach ($n as $i => $v) {
                // HasOutTimeValue：入力できない時間帯（灰色の列）に数がある
                if (! $edit[$i] && $v !== 0) {
                    $outTime = true;
                }
            }

            $old = $saved[$key] ?? null;
            $calc = $all || isset($dirtySet[$key]) || $old === null;
            if ($calc) {
                // 出し直した行：数量計は合計（0 なら空で登録しない）、実数量は課金の時間帯の合計
                $sukei = array_sum($n);
                $jitusu = 0;
                foreach ($n as $i => $v) {
                    if ($kakin[$i]) {
                        $jitusu += $v;
                    }
                }
                $put = $sukei !== 0;
            } else {
                // 触っていない登録済みの行：登録済みの数量計・実数量のまま（数量計が 0 でも空ではないので登録する。現行どおり）
                $sukei = (int) $old['gokei'];
                $jitusu = (int) $old['jitusu'];
                $put = true;
            }
            if ($put) {
                $tanka = (int) $m['tanka'];
                $r = [
                    'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye, 'bihtbn' => $bihtbn++,
                    'syosyb' => (int) $m['syosyb'], 'daibun' => (string) $m['daibun'], 'chubun' => (string) $m['chubun'], 'syobun' => (string) $m['syobun'],
                    'kikacd' => (int) $m['kikacd'], 'hsiscd' => (string) $m['hsiscd'], 'hheycd' => (string) $m['hheycd'],
                    'chozen' => $n[0], 'gozen' => $n[1], 'gogo' => $n[2], 'yakan' => $n[3], 'chogo' => $n[4],
                    'gokei' => $sukei, 'bihryo' => self::ryokin($tanka, $jitusu, $genmri),
                    'uketuk' => (int) $uketuk, 'saisyu' => $saisyu === '' ? 0 : (int) $saisyu,
                    'jitflg' => 0, 'bihkbn' => (int) $m['bihkbn'], 'jitusu' => $jitusu,
                    'genmcd' => $genmcd === '' ? 0 : (int) $genmcd, 'genmri' => $genmri, 'tanka' => $tanka,
                    'rewymd' => $this->today, 'entymd' => $entymd,
                ];
                $total += $r['bihryo'];
                $same = $old !== null && ! $keisan && (int) $old['gokei'] === $sukei && (int) $old['jitusu'] === $jitusu;
                foreach (self::SLOTS as $i => $c) {
                    $same = $same && (int) $old[$c] === $n[$i];
                }
                // 課金の印（SetBihinYoyakuData2：再計算を押していなくて数が同じなら登録済みのまま）
                $r += $same
                    ? ['kakina' => (int) $old['kakina'], 'kakinp' => (int) $old['kakinp'], 'kakinn' => (int) $old['kakinn'], 'kakinc' => (int) $old['kakinc']]
                    : self::kakinFlags($n, $sukei, $jitusu, $kakin, $S);
                $list[] = $r;
            } elseif ($old !== null && (int) $old['gokei'] !== 0) {
                // 数を消した行（現行 SetDelBihinYoyakuData：前の数を予約状況から引く）
                $del[] = ['syosyb' => (int) $m['syosyb'], 'daibun' => (string) $m['daibun'], 'chubun' => (string) $m['chubun'], 'syobun' => (string) $m['syobun'],
                    'kikacd' => (int) $m['kikacd'], 'hsiscd' => (string) $m['hsiscd'], 'hheycd' => (string) $m['hheycd']]
                    + array_combine(self::SLOTS, array_map(static fn (string $s) => (int) $old[$s], self::SLOTS));
            }
        }
        if ($idou && $total > 99999999) {
            throw new KikanMessageException(self::T, '使用料合計が制限を越えています。');
        }
        if ($outTime && ! ($answers['outTime'] ?? false)) {
            return ['confirm' => ['id' => 'outTime', 'title' => '確認', 'message' => '利用時間帯外で備品予約設定されています', 'yesNo' => false, 'defaultCancel' => true]];
        }

        return ['list' => $list, 'del' => $del];
    }


    /** 料金（現行 AllGokeiCalc・RowGokeiCalc・SaikeisanShori：単価 × 実数量 ×（100 − 減免率）÷ 100 を CInt） */
    public static function ryokin(int $tanka, int $jitusu, int $genmri): int
    {
        return VbMath::cint($tanka * $jitusu * (100 - $genmri) / 100);
    }

    /**
     * 課金の印（現行 SetBihinYoyakuData の kakinc・kakina・kakinp・kakinn）
     *
     * @param list<int>            $n     越前〜越後の数
     * @param list<bool>           $kakin 課金の時間帯（FG_*_H）
     * @param array<string, mixed> $S     予約詳細
     * @return array{kakina:int,kakinp:int,kakinn:int,kakinc:int}
     */
    public static function kakinFlags(array $n, int $sukei, int $jitusu, array $kakin, array $S): array
    {
        [$cz, $gz, $gg, $yk, $cg] = $n;
        $f = ['kakina' => 0, 'kakinp' => 0, 'kakinn' => 0, 'kakinc' => 0];
        if (($cz !== 0 || $cg !== 0) && $sukei === $jitusu) {
            if ($cz > 0 || $cg > 0) {
                $f['kakinc'] = 1;
            }
            $f['kakina'] = $gz > 0 ? 1 : 0;
            $f['kakinp'] = $gg > 0 ? 1 : 0;
            $f['kakinn'] = $yk > 0 ? 1 : 0;

            return $f;
        }
        $f['kakina'] = (int) $kakin[1];
        $f['kakinp'] = (int) $kakin[2];
        $f['kakinn'] = (int) $kakin[3];
        if ($kakin[0] || $kakin[4]) {
            $f['kakinc'] = 1;
        }
        if ((int) $S['t_sta'] !== 0 || (int) $S['t_end'] !== 0) {
            $f['kakinc'] = 1;
        }
        $chk = ($f['kakina'] === 1 ? $gz : 0) + ($f['kakinp'] === 1 ? $gg : 0) + ($f['kakinn'] === 1 ? $yk : 0);
        if ($sukei - $jitusu === 0 && ($cz > 0 || $cg > 0)) {
            $f['kakinc'] = 1;
        } elseif ($sukei - $jitusu === 0 && ($cz === 0 || $cg === 0)) {
            $f['kakinc'] = 0;
        } elseif ($sukei - $jitusu > 0 && ($cz > 0 || $cg > 0)) {
            $f['kakinc'] = $chk === $jitusu ? 0 : 1;
        }

        return $f;
    }

    /** @return array<string, mixed> 予約詳細（予約共通も無ければ止める） */
    private function read(int $yn, int $yr, int $ye): array
    {
        $K = $this->koshinRepo->kyotu($yn, $yr);
        $S = $this->koshinRepo->syosai($yn, $yr, $ye);
        if ($K === null || $S === null) {
            throw new KikanMessageException(self::T, '該当の予約番号は未登録です。');
        }

        return $S;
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
