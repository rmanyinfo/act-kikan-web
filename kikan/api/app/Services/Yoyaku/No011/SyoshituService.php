<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No011SubRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\SiyouryoCalc;
use App\Services\Common\Ryokin\VbMath;
use App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService;
use App\Services\Yoyaku\No011\YoyakuSubModule;
use App\Services\Common\Yoyaku\YoyakuSyosaiKoshinService;

/**
 * No.11 予約詳細の子画面「諸室予約一覧」（現行 FormSubSyoshitu）
 *
 * 開く（FormSubSyoshitu_Load）：予約共通・予約詳細を読み、主室の施設・部屋に属する諸室の一覧（m_heya）に、登録済みの諸室予約を重ねる。
 *   ・大ホール中規模（02-0002）と中規模（02-0004）は、もう一方の諸室も一覧に足す
 *   ・大ホール（02-0002）で中ホールが空いていれば中ホール（01-0001）の諸室も、中ホール（01-0001）で同じ予約が大ホールにあれば大ホール（02-0002）の諸室も足す
 *     （「大中混在」。登録のときもう一方のホールの予約状況も入れる／はずす）
 * 一覧の操作（現行のグリッドのイベント）は、画面から一覧の今の値を受け取り、現行と同じ判定をして、直した一覧とメッセージを返す（cell）：
 *   ・予約のチェック（CellValueChanged）：入力時間を開始・終了に入れる（標準部屋・延長部屋の時間の決まりを見る）。外すと時間を消す。そのあと使用料を計算
 *   ・開始・終了の入力（CellValidating → CellValidated）：時間の決まりを見て、よければ使用料を計算
 *   ・全クリア（AllTimeClear）・再計算（btnCalc：減免適用なら主室減免率を諸室減免率へ → AllGokeiCalc）
 * 登録（TourokuShori）：諸室予約を消して入れ直し（UpdateSyoshitu）、予約詳細の諸室減免率を書く（UpdateYoyakuSyosaiMain）。
 *
 * 現行との違い（docs/画面/No011_予約詳細.md 区切り5）：
 *   ・現行は一覧の「料金」の値をそのまま保存する。Web版は登録のときに同じ計算をし直した値を保存する
 *     （「減免適用」を変えて「再計算」を押さずに登録したときだけ値が変わる。確認事項）
 *   ・行を離れるときの開始・終了のチェック（RowValidating）は、登録のときに全部の行で行う
 *   ・現行は諸室予約の更新と予約詳細の更新を別々に確定する。Web版は1つのトランザクション
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）諸室」
 */
class SyoshituService
{
    private const T_SYOSAI = '予約詳細';
    private const T_SYOSHITU = '諸室予約';

    /** 延長の諸室（現行 UpdateSyoshituTrn の「諸室の延長料金の分配」） */
    private const ENCHO_HEYA = ['2011', '2022', '2033', '2044', '2055', '2066', '2077', '2088', '2099', '2110'];

    private SiyouryoCalc $calc;

    private int $today;

    public function __construct(
        private readonly No011SubRepository $repo,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
        private readonly YoyakuSyosaiKoshinService $koshin,
        private readonly YoyakuJyokyoSyosaiService $jyokyo,
        private readonly RyokinMasterRepository $master,
    ) {
        $this->calc = new SiyouryoCalc();
        $this->today = (int) date('Ymd');
    }

    // ================================================================ 開く（FormSubSyoshitu_Load）

    /**
     * @return array<string, mixed>
     */
    public function load(int $yn, int $yr, int $ye): array
    {
        if ($this->koshinRepo->kyotu($yn, $yr) === null) {
            throw new KikanMessageException(self::T_SYOSAI, '該当の予約番号は未登録です。');
        }
        $S = $this->koshinRepo->syosai($yn, $yr, $ye);
        if ($S === null) {
            throw new KikanMessageException(self::T_SYOSAI, '該当の予約番号は未登録です。');
        }
        [$rows, $daichu] = $this->heyaRows($S);

        // 登録済みの諸室予約を重ねる（現行 SetSyoshituData）
        $total = 0;
        foreach ($this->koshinRepo->syoshituList($yn, $yr, $ye) as $s) {
            foreach ($rows as &$r) {
                if ((string) $s['syosis'] === $r['syosis'] && (string) $s['syohey'] === $r['syohey']) {
                    $r['yoyaku'] = true;
                    $r['statim'] = (string) (int) $s['statim'];
                    $r['endtim'] = (string) (int) $s['endtim'];
                    $r['siyour'] = number_format((int) $s['siyour']);
                    $r['gaisen'] = (int) $s['gaisen'];
                    $r['gaisnm'] = match ((int) $s['gaisen']) { 0 => '不可', 1 => '使用可', 2 => '外線無', default => '' };
                    $total += (int) $s['siyour'];
                }
            }
            unset($r);
        }

        return [
            'statim' => (string) (int) $S['statim'], 'endtim' => (string) (int) $S['endtim'],
            'intim' => (string) (int) $S['statim'], 'outtim' => (string) (int) $S['endtim'],
            'genmri' => (string) (int) $S['genmri'], 'tgenmri' => (string) (int) $S['tgenmri'], 'chkGT' => (int) $S['tgenmri'] !== 0,
            'rows' => $rows, 'total' => number_format($total), 'daichu' => $daichu,
        ];
    }

    /**
     * 一覧の部屋（現行 AddReadSyoshituList を呼ぶ順）と大中混在の印
     *
     * @param array<string, mixed> $S 予約詳細
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function heyaRows(array $S): array
    {
        $sise = trim((string) $S['sisecd']);
        $hey = trim((string) $S['heyacd']);
        $keys = [[$sise, $hey]];
        // 大ホール中規模利用の諸室兼用
        if ($sise === '02' && $hey === '0002') {
            $keys[] = ['02', '0004'];
        }
        if ($sise === '02' && $hey === '0004') {
            $keys[] = ['02', '0002'];
        }
        // 大／中ホールの諸室兼用
        $daichu = false;
        if ($sise === '02' && $hey === '0002' && $this->checkYoyakuChuh($S)) {
            $keys[] = ['01', '0001'];
            $daichu = true;
        }
        if ($sise === '01' && $hey === '0001' && $this->checkYoyakuDaih($S)) {
            $keys[] = ['02', '0002'];
            $daichu = true;
        }
        $rows = [];
        foreach ($keys as [$s, $h]) {
            foreach ($this->repo->syoshituHeyaList($s, $h) as $r) {
                $rows[] = [
                    'yoyaku' => false, 'heyanm' => (string) $r['heyanm'], 'syohey' => trim((string) $r['syohey']), 'kai' => (string) ($r['kai'] ?? ''),
                    'statim' => '', 'endtim' => '', 'siyour' => '', 'gaisen' => (int) $r['gaisen'], 'gaisnm' => (string) $r['gaisnm'],
                    'timkbn' => (int) $r['timkbn'], 'syosis' => trim((string) $r['syosis']), 'syucd' => trim((string) $r['syucd']),
                    'heyakbn' => (int) $r['heyakbn'],
                ];
            }
        }

        return [$rows, $daichu];
    }

    /** 今日から1か月後（現行 DateAdd(Month, 1, Now)。月末は丸める） */
    private function after1Month(): int
    {
        $y = (int) date('Y');
        $m = (int) date('n') + 1;
        $d = (int) date('j');
        if ($m > 12) {
            $m = 1;
            $y++;
        }
        $last = (int) date('t', mktime(0, 0, 0, $m, 1, $y));

        return $y * 10000 + $m * 100 + min($d, $last);
    }

    /** 使用時間帯が「A だけ・Z だけ」などのどれか（現行の (h1 = X And h2 = "") Or (h1 = "" And h2 = X) Or Z の判定） */
    private static function slotHit(array $S, string $t): bool
    {
        $h1 = trim((string) $S['siyouh1']);
        $h2 = trim((string) $S['siyouh2']);

        return ($h1 === $t && $h2 === '') || ($h1 === '' && $h2 === $t) || ($h1 === 'Z' && $h2 === '') || ($h1 === '' && $h2 === 'Z');
    }

    /** 現行 CheckYoyakuChuh（中ホールが、この予約以外で使われていない） */
    private function checkYoyakuChuh(array $S): bool
    {
        if ($this->after1Month() < (int) $S['siyoub']) {
            return false;
        }
        $no = (int) $S['ynendo'] * 100000 + (int) $S['yrenbn'];
        $ye = (int) $S['yoyeda'];
        foreach ($this->repo->jyokyoListBySise((int) $S['siyoub'], '01') as $j) {
            if (trim((string) $j['yoyflg1']) === '' && trim((string) $j['yoyflg2']) === '' && trim((string) $j['yoyflg3']) === '') {
                continue;
            }
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $t) {
                if (self::slotHit($S, $t) && trim((string) $j["yoyflg{$n}"]) !== ''
                    && ((int) $j["yoyano{$n}"] !== $no || (int) $j["yoyeda{$n}"] !== $ye)) {
                    return false;
                }
            }
        }

        return true;
    }

    /** 現行 CheckYoyakuDaih（大ホールにこの予約が入っている。2020-10-15 No033 の版） */
    private function checkYoyakuDaih(array $S): bool
    {
        if ($this->after1Month() < (int) $S['siyoub']) {
            return false;
        }
        $no = (int) $S['ynendo'] * 100000 + (int) $S['yrenbn'];
        $ye = (int) $S['yoyeda'];
        foreach ($this->repo->jyokyoListBySise((int) $S['siyoub'], '02') as $j) {
            if (trim((string) $j['yoyflg1']) === '' && trim((string) $j['yoyflg2']) === '' && trim((string) $j['yoyflg3']) === '') {
                continue;
            }
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $t) {
                if (self::slotHit($S, $t) && trim((string) $j["yoyflg{$n}"]) !== ''
                    && (int) $j["yoyano{$n}"] === $no && (int) $j["yoyeda{$n}"] === $ye) {
                    return true;
                }
            }
        }

        return false;
    }

    // ================================================================ 一覧の操作（グリッドのイベント）

    /**
     * @param array<string, mixed>           $st  画面の値（intim・outtim・statim・endtim・genmri・tgenmri・chkGT・rows・total）
     * @param string                         $act check（予約のチェック）・sta・end（開始・終了の入力）・clear・calc
     * @return array{state: array<string, mixed>, messages: list<array{title:string,message:string}>}
     */
    public function cell(int $yn, int $yr, int $ye, array $st, string $act, int $idx, mixed $value): array
    {
        $S = $this->koshinRepo->syosai($yn, $yr, $ye);
        if ($S === null) {
            throw new KikanMessageException(self::T_SYOSAI, '該当の予約番号は未登録です。');
        }
        $msgs = [];
        $rows = &$st['rows'];
        $msg = static function (string $m, string $t = self::T_SYOSAI) use (&$msgs): void {
            $msgs[] = ['title' => $t, 'message' => $m];
        };
        if ($act === 'inout') {
            // 入力時間（現行 txtINtim・txtOUTtim の Validating）。両方入っているときだけ、入れた方の時間を確かめる
            // 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）諸室」
            $v = trim((string) $value);
            $other = trim((string) ($idx === 0 ? $st['outtim'] : $st['intim']));
            if ($v !== '' && $other !== '' && YoyakuSubModule::checkTime($v) !== 0) {
                $msg('入力が正しくありません');
            } else {
                $st[$idx === 0 ? 'intim' : 'outtim'] = $v;
            }
        } elseif ($act === 'clear') {
            foreach ($rows as &$r) {
                $r['yoyaku'] = false;
                $r['statim'] = '';
                $r['endtim'] = '';
                $r['siyour'] = '';
            }
            unset($r);
        } elseif ($act === 'calc') {
            if (! empty($st['chkGT'])) {
                $st['tgenmri'] = (string) $st['genmri'];
            }
            $total = 0;
            foreach ($rows as &$r) {
                $p = $this->siyouCalc($S, $r, (string) $st['tgenmri']);
                $r['siyour'] = '';
                $v = 0;
                if ($p !== null && $r['yoyaku']) {
                    $v = $p;
                    $r['siyour'] = number_format($p);
                }
                $total += $v;
            }
            unset($r);
            $st['total'] = number_format($total);
        } elseif (isset($rows[$idx])) {
            $r = &$rows[$idx];
            if ($act === 'check') {
                $this->checkChanged($S, $st, $idx, (bool) $value, $msg);
            } elseif ($act === 'sta') {
                if ($this->staValidating($r, (string) $value, $msg)) {
                    $r['statim'] = trim((string) $value);
                    $this->rowCalc($S, $r, (string) $st['tgenmri']);
                }
            } elseif ($act === 'end') {
                if ($this->endValidating($st, $idx, (string) $value, $msg)) {
                    $rows[$idx]['endtim'] = trim((string) $value);
                    $this->rowCalc($S, $rows[$idx], (string) $st['tgenmri']);
                }
            }
            unset($r);
        }
        unset($rows);

        return ['state' => $st, 'messages' => $msgs];
    }

    /** 標準の時間（開始 900・1300・1800、終了 1200・1700・2200） */
    private static function stdIn(int $t): bool
    {
        return $t === 900 || $t === 1300 || $t === 1800;
    }

    private static function stdOut(int $t): bool
    {
        return $t === 1200 || $t === 1700 || $t === 2200;
    }

    private static function cint(string $v): int
    {
        $v = trim($v);

        return is_numeric($v) ? VbMath::cint((float) $v) : 0;
    }

    /** 予約のチェックを外す（現行：時間・予約のチェックを消し、もう一度 CellValueChanged が走って料金を消す） */
    private function resetRow(array &$r): void
    {
        $r['statim'] = '';
        $r['endtim'] = '';
        $r['yoyaku'] = false;
        $r['siyour'] = '';
    }

    /** 現行 dgvSyoshitu_CellValueChanged（予約のチェック） */
    private function checkChanged(array $S, array &$st, int $idx, bool $on, callable $msg): void
    {
        $r = &$st['rows'][$idx];
        $r['yoyaku'] = $on;
        if ($on) {
            if ((string) $st['statim'] !== '' && (string) $st['endtim'] !== '') {
                $in = self::cint((string) $st['intim']);
                $out = self::cint((string) $st['outtim']);
                $kbn = (int) $r['heyakbn'];
                $bad = '入力された時間が正しくありません';
                if ($kbn === 0 && ! (self::stdIn($in) && self::stdOut($out))) {
                    $msg($bad);
                    $this->resetRow($r);

                    return;
                }
                if ($kbn === 1 && self::stdIn($in) && self::stdOut($out)) {
                    $msg('延長部屋に対して通常時間は設定できません');
                    $this->resetRow($r);

                    return;
                }
                if ($kbn === 1) {
                    [$sta, $end, $moto] = $this->orgTimeGet($st['rows'], (string) $r['heyanm']);
                    if (! $moto) {
                        $msg('標準部屋に時間を設定後、延長部屋の入力を行ってください');
                        $this->resetRow($r);

                        return;
                    }
                    if (($in < $sta && $out > $end) || ($in < $sta && $out === $end) || ($in === $sta && $out > $end)) {
                        $ng = ($sta === 1300 && ! ($in === 1230 || $in === 1300))
                            || ($sta === 1800 && ! ($in === 1730 || $in === 1800))
                            || ($end === 1200 && ! ($out === 1200 || $out === 1230))
                            || ($end === 1700 && ! ($out === 1700 || $out === 1730));
                        $sIn = sprintf('%04d', $in);
                        $sOut = sprintf('%04d', $out);
                        $ng = $ng || ($sta === 900 && ! in_array(substr($sIn, -2), ['00', '30'], true))
                            || ($end === 2200 && ! in_array(substr($sOut, -2), ['00', '30'], true));
                        if ($ng) {
                            $msg($bad);
                            $this->resetRow($r);

                            return;
                        }
                    } else {
                        $msg($bad);
                        $this->resetRow($r);

                        return;
                    }
                }
                $r['statim'] = (string) $st['intim'];
                $r['endtim'] = (string) $st['outtim'];
            }
        } else {
            $r['statim'] = '';
            $r['endtim'] = '';
        }
        $this->rowCalc($S, $r, (string) $st['tgenmri']);
    }

    /**
     * 現行 ORG_TimeGet（延長部屋の元の部屋＝名前から「延長　」をはずした部屋の、開始・終了・予約のチェック）
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0:int, 1:int, 2:bool}
     */
    private function orgTimeGet(array $rows, string $name): array
    {
        $wSta = 0;
        $wEnd = 0;
        $wMoto = false;
        $moto = str_replace('延長　', '', $name);
        foreach ($rows as $row) {
            if ((string) $row['heyanm'] === $moto) {
                $wMoto = (bool) $row['yoyaku'];
                $wSta = $wMoto ? self::cint((string) $row['statim']) : 0;
                $wEnd = $wMoto ? self::cint((string) $row['endtim']) : 0;
            }
            if ((string) $row['heyanm'] === $name) {
                return [$wSta, $wEnd, $wMoto];
            }
        }

        return [0, 0, false];
    }

    /** 現行 dgvSyoshitu_CellValidating（開始） */
    private function staValidating(array $r, string $v, callable $msg): bool
    {
        $v = trim($v);
        if ($v === '') {
            return true;
        }
        if (! $r['yoyaku']) {
            $msg('予約にチェックが入っていません。', self::T_SYOSHITU);

            return false;
        }
        if (! is_numeric($v)) {
            $msg('数値が正しくありません。', self::T_SYOSHITU);

            return false;
        }
        if (YoyakuSubModule::checkTime($v) !== 0) {
            $msg('入力が正しくありません');

            return false;
        }
        if ((int) $r['heyakbn'] === 0 && ! self::stdIn(self::cint($v))) {
            $msg('標準部屋に対して入力時間が延長を含んでおります');

            return false;
        }

        return true;
    }

    /** 現行 dgvSyoshitu_CellValidating（終了） */
    private function endValidating(array &$st, int $idx, string $v, callable $msg): bool
    {
        $r = &$st['rows'][$idx];
        $v = trim($v);
        if ($v === '') {
            return true;
        }
        if (! $r['yoyaku']) {
            $msg('予約にチェックが入っていません。', self::T_SYOSHITU);

            return false;
        }
        if (! is_numeric($v)) {
            $msg('数値が正しくありません。', self::T_SYOSHITU);

            return false;
        }
        $sSta = (string) $r['statim'];
        if (YoyakuSubModule::checkTime($v) !== 0) {
            $msg('入力が正しくありません');

            return false;
        }
        $kbn = (int) $r['heyakbn'];
        // 現行は文字のまま比べる
        $sIn = in_array($sSta, ['900', '1300', '1800'], true);
        $sOut = in_array($v, ['1200', '1700', '2200'], true);
        if ($kbn === 0 && ! ($sIn && $sOut)) {
            $msg('標準部屋に対して延長時間は設定できません');
            $r['statim'] = '';
            $r['endtim'] = '';

            return false;
        }
        if ($kbn === 1 && $sIn && $sOut) {
            $msg('延長部屋に対して入力時間が延長を含んでおりません');
            $r['statim'] = '';
            $r['endtim'] = '';

            return false;
        }
        if ($sSta === '') {
            $sSta = '0000';
        }
        if ($kbn === 1) {
            [$sta, $end, $moto] = $this->orgTimeGet($st['rows'], (string) $r['heyanm']);
            if (! $moto) {
                $msg('標準部屋に時間を設定後、延長部屋の入力を行ってください');
                $this->resetRow($r);

                return false;
            }
            $bad = '入力された時間が正しくありません';
            $s = self::cint($sSta);
            $e = self::cint($v);
            if (! ($s <= $sta && $e >= $end)) {
                $msg($bad);

                return false;
            }
            // 現行はここで画面上の「入力時間」（txtINtim・txtOUTtim）を見ている（現行どおり）
            $in = self::cint((string) $st['intim']);
            $out = self::cint((string) $st['outtim']);
            if (($sta === 1300 && $in !== 1230 && ! ($out > $end)) || ($sta === 1800 && $in !== 1730 && ! ($out > $end))) {
                $msg($bad);
                $r['statim'] = '';

                return false;
            }
            if (($end === 1200 && $out !== 1230 && ! ($in < $sta)) || ($end === 1700 && $out !== 1730 && ! ($in < $sta))) {
                $msg($bad);
                $r['endtim'] = '';

                return false;
            }
            if ($sta === 900 && ! in_array(substr(sprintf('%04d', $s), -2), ['00', '30'], true)) {
                $msg($bad);
                $r['statim'] = '';

                return false;
            }
            if ($end === 2200 && ! in_array(substr(sprintf('%04d', $e), -2), ['00', '30'], true)) {
                $msg($bad);
                $r['endtim'] = '';

                return false;
            }
        }

        return true;
    }

    /** 現行 SiyouCalc（1行。計算前に料金を消し、予約にチェックがあれば入れる） */
    private function rowCalc(array $S, array &$r, string $tgenmri): void
    {
        $r['siyour'] = '';
        $p = $this->siyouCalc($S, $r, $tgenmri);
        if ($p !== null && $r['yoyaku']) {
            $r['siyour'] = number_format($p);
        }
    }

    /**
     * 諸室1行の使用料（現行 ModuleSiyouryoCalc.MAIN_SEC の OUTSKHRYO。失敗は null）
     * 施設コードは主室の施設（現行どおり。大中混在のもう一方のホールの諸室も主室の施設で計算する）
     */
    private function siyouCalc(array $S, array $r, string $tgenmri): ?int
    {
        $sise = trim((string) $S['sisecd']);
        $hey = (string) $r['syohey'];
        $nyujou = max((int) $S['nyujou1'], (int) $S['nyujou2']);
        $in = [
            'indankai' => '', 'insisecd' => $sise, 'inheyacd' => $hey, 'insiyoymd' => (int) $S['siyoub'], 'insyukbn' => 1, 'injtai1' => '', 'injtai2' => '',
            'instat' => self::cint((string) $r['statim']), 'inendt' => self::cint((string) $r['endtim']),
            'injstat' => 0, 'injendt' => 0, 'inrstat1' => 0, 'inrendt1' => 0, 'inrstat2' => 0, 'inrendt2' => 0,
            'inhstat1' => 0, 'inhendt1' => 0, 'inhstat2' => 0, 'inhendt2' => 0, 'intstat' => 0, 'intendt' => 0, 'insstat' => 0, 'insendt' => 0,
            'innyujou' => $nyujou, 'ingenmri' => self::cint($tgenmri), 'ineiri' => 0, 'inhukugo' => 0, 'insyukud' => 0,
            'inkeitai' => (int) $r['timkbn'], 'intandok' => 0,
        ];
        $heya = $this->koshinRepo->heya($sise, $hey);
        $out = $this->calc->main($in, $this->master->heyashiyoryo($sise, $hey), $this->master->unyojyoken(),
            str_starts_with((string) ($heya['heyanm'] ?? ''), '＊'));

        return (int) $out['RET'] === 0 ? VbMath::cint($out['OUTSKHRYO']) : null;
    }

    // ================================================================ 登録（btnTouroku_Click → TourokuShori）

    /**
     * @param array<string, mixed> $st 画面の値
     * @return array{message:string}
     */
    public function touroku(int $opecd, int $yn, int $yr, int $ye, array $st): array
    {
        return $this->repo->tx(function () use ($opecd, $yn, $yr, $ye, $st) {
            $K = $this->koshinRepo->kyotu($yn, $yr);
            $D = $this->koshinRepo->syosai($yn, $yr, $ye);
            if ($K === null || $D === null) {
                throw new KikanMessageException(self::T_SYOSAI, '該当の予約番号は未登録です。');
            }
            // 現行の行を離れるときのチェック（RowValidating）
            foreach ($st['rows'] as $r) {
                if ((string) $r['statim'] !== '' || (string) $r['endtim'] !== '') {
                    $s = self::cint((string) $r['statim']);
                    $e = self::cint((string) $r['endtim']);
                    if ($s > $e || ($s === 0 && $e !== 0) || ($s !== 0 && $e === 0)) {
                        throw new KikanMessageException(self::T_SYOSAI, '開始時間と終了時間が正しくありません。');
                    }
                }
            }
            [$heyaRows, $daichu] = $this->heyaRows($D);

            // 登録日（現行：読み込んだ諸室予約の登録日。無ければ今日）
            $entymd = $this->today;
            foreach ($this->koshinRepo->syoshituList($yn, $yr, $ye) as $s) {
                foreach ($heyaRows as $h) {
                    if ((string) $s['syosis'] === $h['syosis'] && (string) $s['syohey'] === $h['syohey']) {
                        $entymd = (int) $s['entymd'];
                    }
                }
            }
            // 現行 SetSyoshituData（予約にチェックのある行）
            $list = [];
            $redno = 1;
            foreach ($st['rows'] as $r) {
                if (! $r['yoyaku']) {
                    continue;
                }
                $p = $this->siyouCalc($D, $r, (string) $st['tgenmri']);
                if ((string) $r['statim'] === '' || (string) $r['endtim'] === '' || $p === null) {
                    // 現行は時間・料金が空だと CInt で例外になり、登録しない
                    throw new KikanMessageException(self::T_SYOSHITU, '登録できませんでした。');
                }
                $list[] = [
                    'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye, 'redno' => $redno++, 'syosis' => (string) $r['syosis'], 'syohey' => (string) $r['syohey'],
                    'statim' => self::cint((string) $r['statim']), 'endtim' => self::cint((string) $r['endtim']), 'gaisen' => (int) $r['gaisen'],
                    'siyour' => $p, 'rewymd' => $this->today, 'entymd' => $entymd,
                ];
            }
            $this->updateSyoshitu($opecd, $daichu, $yn, $yr, $ye, $list);

            // 摘要減免率（諸室減免率）の更新（現行は開いたときの予約詳細に諸室減免率だけ入れて UpdateYoyakuSyosaiMain）
            $D['tgenmri'] = self::cint((string) $st['tgenmri']);
            $this->koshin->main($opecd, $D);

            return ['message' => ''];
        });
    }

    /**
     * 現行 f_syoshituyoyakuDAO.UpdateSyoshituTrn
     *
     * @param list<array<string, mixed>>|null $list null は「全部はずす」（現行 Nothing）
     */
    public function updateSyoshitu(int $opecd, bool $daichu, int $yn, int $yr, int $ye, ?array $list): void
    {
        $K = $this->koshinRepo->kyotu($yn, $yr);
        $S = $this->koshinRepo->syosai($yn, $yr, $ye);
        if ($K === null || $S === null) {
            throw new KikanMessageException('登録エラー', '諸室予約の登録に失敗しました。');
        }
        if (trim((string) $K['dankai']) !== 'M' && $daichu) {
            $other = match (trim((string) $S['sisecd'])) { '02' => ['01', '0001'], '01' => ['02', '0004'], default => null };
            if ($other !== null) {
                $kaijyo = true;
                foreach ($list ?? [] as $s) {
                    if ((string) $s['syosis'] === $other[0]) {
                        $kaijyo = false;
                        break;
                    }
                }
                if ($this->jyokyo->checkTrn((int) $S['siyoub'], $other[0], $other[1], $yn, $yr, $ye, $kaijyo, false, $other[1], 0) !== 0) {
                    throw new KikanMessageException('登録エラー', '諸室予約の登録に失敗しました。');
                }
            }
        }
        $this->koshinRepo->syoshituDelete($yn, $yr, $ye);
        $gokei = 0;
        $encho = 0;
        foreach ($list ?? [] as $s) {
            $this->repo->syoshituInsert($s);
            $gokei += (int) $s['siyour'];
            if (in_array((string) $s['syohey'], self::ENCHO_HEYA, true)) {
                $encho += (int) $s['siyour'];
            }
        }
        $S['syosir'] = $gokei;
        $S['syoflg'] = count($list ?? []) > 0 ? 1 : 0;
        $S['sskijyg'] = $gokei - $encho;
        $S['sschokg'] = $encho;
        $S['gokeir'] = (int) $S['skijyr'] + (int) $S['schokr'] + (int) $S['syosir'] + (int) $S['bihinr'] + (int) $S['reir'] + (int) $S['denkir']
            + (int) $S['suidor'] + (int) $S['telr'] + (int) $S['reihosei'] + (int) $S['cyusyar'] + (int) $S['zatur'] + (int) $S['penar'];
        $S['rewymd'] = $this->today;
        $this->koshin->syosaiAndRireki($opecd, $S);
        $this->koshin->kyotuAndRireki($opecd, '82', $K);
    }
}
