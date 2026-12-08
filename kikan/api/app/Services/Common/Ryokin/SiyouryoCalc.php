<?php

declare(strict_types=1);

namespace App\Services\Common\Ryokin;

use Throwable;

/**
 * 使用料計算（現行 Act.Yoyaku.SubModule.ModuleSiyouryoCalc を1行ずつ移したもの）
 *
 * ・現行のサブルーチン名・変数名をそのまま使っている（突き合わせやすくするため）。コメントの「VB 行」は現行ソースの行番号。
 * ・式の括弧と順番は現行のまま（まとめると浮動小数点の誤差で1円ずれることがある）。丸めは VbMath。
 * ・DB は読まない。マスタ（部屋別使用料・運用条件・＊部屋かどうか）は呼ぶ側が渡す。
 * ・現行はモジュールの共有変数で、呼び出しのたびに INIT_SEC で初期化している。ただし WK1_WKEITAI(1)～(3) は
 *   初期化されず、一度 1 になるとプロセスが終わるまで 1 のまま（全日 Z の WK1_HKEITAI に効く）。
 *   このクラスも同じく、インスタンスの間は残す（$stickyWkeitai で最初から 1 にもできる。docs/解析/料金計算.md 8 章）。
 *
 * 2026-12-02 古屋さん依頼「料金計算の共通部分の解析と、検証できる範囲からの実装」
 */
final class SiyouryoCalc
{
    private const WK2_WARISU = 10000;
    private const WK3_WARISU = 1000000;
    private const WK4_WARISU = 100000000;
    private const WK5_WARISU = 10000000000;
    private const P = VbMath::P;

    // ___ 入力 ___
    private string $INDANKAI = '';
    private string $INSISECD = '';
    private string $INHEYACD = '';
    private int $INSIYOYMD = 0;
    private int $INSYUKBN = 0;
    private string $INJTAI1 = '';
    private string $INJTAI2 = '';
    private int $INSTAT = 0;
    private int $INENDT = 0;
    private int $INJSTAT = 0;
    private int $INJENDT = 0;
    private int $INRSTAT1 = 0;
    private int $INRENDT1 = 0;
    private int $INRSTAT2 = 0;
    private int $INRENDT2 = 0;
    private int $INHSTAT1 = 0;
    private int $INHENDT1 = 0;
    private int $INHSTAT2 = 0;
    private int $INHENDT2 = 0;
    private int $INTSTAT = 0;
    private int $INTENDT = 0;
    private int $INSSTAT = 0;
    private int $INSENDT = 0;
    private int $INNYUJOU = 0;
    private int $INGENMRI = 0;
    private int $INEIRI = 0;
    private int $INHUKUGO = 0;
    private int $INSYUKUD = 0;
    private int $INKEITAI = 0;
    private int $INTANDOK = 0;
    private int $INSFTNRI = 0;

    // ___ 出力 ___
    private string $OUTKJTAI1 = '';
    private string $OUTKJTAI2 = '';
    private string $OUTKJTAI3 = '';
    private int $OUTENCHOB = 0;
    private int $OUTENCHOA = 0;
    private int|float $OUTSKHRYO = 0;
    private int|float $OUTAKHRYO = 0;
    private int|float $OUTPKHRYO = 0;
    private int|float $OUTNKHRYO = 0;
    private int|float $OUTSKJRYO = 0;
    private int|float $OUTAKJRYO = 0;
    private int|float $OUTPKJRYO = 0;
    private int|float $OUTNKJRYO = 0;
    private int|float $OUTSCHORYO = 0;
    private int|float $OUTGOKEI = 0;
    private int|float $OUTATANKA = 0;
    private int|float $OUTPTANKA = 0;
    private int|float $OUTNTANKA = 0;
    private int|float $OUTZTANKA = 0;
    private string $OUTJJTAI = '';
    private string $OUTRJTAI1 = '';
    private string $OUTRJTAI2 = '';
    private string $OUTHJTAI1 = '';
    private string $OUTHJTAI2 = '';
    private string $OUTTJTAI = '';
    private string $OUTSJTAI = '';
    private int $OUTKRITU = 0;
    private int $OUTZRITU = 0;
    private int|float $OUTSFTN = 0;
    private int $OUTHRITU = 0;
    private int $OUTRIHATRIT = 0;
    private int $OUTENRYO = 0;
    private int $RET = 0;

    // ___ マスタ ___
    /** @var array<string, int> 部屋別使用料（m_heyashiyoryo の1行。無ければ全部 0） */
    private array $HS = [];
    /** @var array<string, int> 運用条件（m_unyojyoken recno 1） */
    private array $UJ = [];

    // ___ 作業領域 ___
    private int $FG_TBL = 0;
    private string $FG_JTAI = '';
    private string $FG_AKEITAI = '';
    private string $FG_PKEITAI = '';
    private string $FG_NKEITAI = '';
    private string $FG_ZKEITAI = '';
    private int $IXA = 0;
    private int $IXB = 0;
    private int $IXC = 0;
    private int $IXD = 0;
    private int $IXE = 0;
    /** @var array<int, string> */
    private array $TB1_KEICD = [];
    /** @var array<int, int> */
    private array $TB1_RYOR = [];
    /** @var array<int, int> */
    private array $TB1_JTAIA = [];
    /** @var array<int, int> */
    private array $TB1_JTAIP = [];
    /** @var array<int, int> */
    private array $TB1_JTAIN = [];
    /** @var array<int, int> */
    private array $TB1_JTAIZ = [];
    private string $WK1_SIYOUH = '';
    /** @var array<int, string> */
    private array $WK1_JTAI = [1 => '', 2 => ''];
    private string $WK1_KEICD = '';
    private int $WK1_RYOR = 0;
    private int $WK1_ASTA = 0;
    private int $WK1_AEND = 0;
    private int $WK1_PSTA = 0;
    private int $WK1_PEND = 0;
    private int $WK1_NSTA = 0;
    private int $WK1_NEND = 0;
    private int $WK1_STAT = 0;
    private int $WK1_ENDT = 0;
    private int $WK2_STAT = 0;
    private int $WK2_ENDT = 0;
    private int $WK1_JUNBI = 0;
    private int $WK1_RIHA = 0;
    private int $WK1_TEKYO = 0;
    private int $WK1_SUEO = 0;
    /** @var array<int, int> Long */
    private array $WK1_RYO = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    /** @var array<int, int> */
    private array $WK1_KEITAI = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    private int $WK1_HKEITAI = 0;
    /** @var array<int, int> 現行は (1)～(3) を初期化しない（クラスの説明） */
    private array $WK1_WKEITAI = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    private int $WK1_AKJRYO = 0;
    private int $WK1_PKJRYO = 0;
    private int $WK1_NKJRYO = 0;
    private int $WK1_AKHRYO = 0;
    private int $WK1_PKHRYO = 0;
    private int $WK1_NKHRYO = 0;
    private int $WK1_SKHRYO = 0;
    private int $WK1_RYOKIN = 0;
    private int $WK2_RYOKIN = 0;
    private int $WK3_RYOKIN = 0;
    private int $WK4_RYOKIN = 0;
    private int $WK1_SCHORYO = 0;
    private int $WK1_ENCHOB = 0;
    private int $WK1_ENCHOA = 0;
    private int $WK1_ENRYO = 0;
    private int $WK1_TIME = 0;
    private int $WK1_HH = 0;
    private int $WK1_MN = 0;
    private int $WK2_TIME = 0;
    private int $WK2_HH = 0;
    private int $WK2_MN = 0;
    private int $WK1_JKN = 0;
    private int $WK2_JKN = 0;
    private int $WK3_JKN = 0;
    private int $WK1_HUKUGO = 0;
    private int $WK1_GENMRI = 0;
    private int $WK1_ERITU = 0;
    private int $WK1_KRITU = 0;
    private int $WK1_RIHAT = 0;
    private int $WK_AST_F = 0;

    public function __construct(bool $stickyWkeitai = false)
    {
        if ($stickyWkeitai) {
            $this->WK1_WKEITAI = [1 => 1, 2 => 1, 3 => 1, 4 => 0];
        }
    }

    /**
     * 現行 MAIN_SEC（市負担率は 0）
     *
     * @param array<string, int|string> $in  入力（キーは現行の引数名から v を除いた小文字。例 indankai・insisecd・…・intandok）
     * @param array<string, int>|null   $heyaSiyoryo 部屋別使用料の1行（無ければ null → 現行の RET 1）
     * @param array<string, int>|null   $unyo        運用条件 recno 1（無ければ null → RET 1）
     * @param bool                      $asterisk    ＊部屋（部屋名が「＊」で始まる）か
     * @return array<string, int|string>
     */
    public function main(array $in, ?array $heyaSiyoryo, ?array $unyo, bool $asterisk): array
    {
        return $this->run($in, $heyaSiyoryo, $unyo, $asterisk, false);
    }

    /**
     * 現行 MAIN_SEC_SFTN（市負担率つき）
     *
     * 現行は＊部屋の判定をしない（前の計算の値が残る）。$asterisk には直前の main() と同じ値を渡す。
     * 最後の CInt（OUTAKJRYO など）と OUTHRITU の設定もしない（現行どおり）。
     *
     * @param array<string, int|string> $in
     * @param array<string, int>|null   $heyaSiyoryo
     * @param array<string, int>|null   $unyo
     * @return array<string, int|string>
     */
    public function mainSftn(array $in, ?array $heyaSiyoryo, ?array $unyo, ?bool $asterisk = null): array
    {
        return $this->run($in, $heyaSiyoryo, $unyo, $asterisk, true);
    }

    /**
     * @param array<string, int|string> $in
     * @param array<string, int>|null   $hs
     * @param array<string, int>|null   $uj
     * @return array<string, int|string>
     */
    private function run(array $in, ?array $hs, ?array $uj, ?bool $asterisk, bool $sftn): array
    {
        try {
            $s = static fn (string $k): string => (string) ($in[$k] ?? '');
            $i = static fn (string $k): int => (int) ($in[$k] ?? 0);
            $this->INDANKAI = $s('indankai');
            $this->INSISECD = $s('insisecd');
            $this->INHEYACD = $s('inheyacd');
            $this->INSIYOYMD = $i('insiyoymd');
            $this->INSYUKBN = $i('insyukbn');
            $this->INJTAI1 = $s('injtai1');
            $this->INJTAI2 = $s('injtai2');
            $this->INSTAT = $i('instat');
            $this->INENDT = $i('inendt');
            $this->INJSTAT = $i('injstat');
            $this->INJENDT = $i('injendt');
            $this->INRSTAT1 = $i('inrstat1');
            $this->INRENDT1 = $i('inrendt1');
            $this->INRSTAT2 = $i('inrstat2');
            $this->INRENDT2 = $i('inrendt2');
            $this->INHSTAT1 = $i('inhstat1');
            $this->INHENDT1 = $i('inhendt1');
            $this->INHSTAT2 = $i('inhstat2');
            $this->INHENDT2 = $i('inhendt2');
            $this->INTSTAT = $i('intstat');
            $this->INTENDT = $i('intendt');
            $this->INSSTAT = $i('insstat');
            $this->INSENDT = $i('insendt');
            $this->INNYUJOU = $i('innyujou');
            $this->INGENMRI = $i('ingenmri');
            $this->INEIRI = $i('ineiri');
            $this->INHUKUGO = $i('inhukugo');
            $this->INSYUKUD = $i('insyukud');
            $this->INKEITAI = $i('inkeitai');
            $this->INTANDOK = $i('intandok');
            $this->INSFTNRI = $sftn ? $i('insftnri') : 0;

            $this->INIT_SEC();
            $this->RET = 0;

            // 部屋使用料マスタ・運用条件マスタ（現行：読めなければ RET 1 にして、値は 0 のまま続ける）
            $this->HS = $hs ?? [];
            if ($hs === null) {
                $this->RET = 1;
            }
            $this->UJ = $uj ?? [];
            if ($uj === null) {
                $this->RET = 1;
            }
            if (! $sftn) {
                $this->WK_AST_F = $asterisk ? 1 : 0; // VB 383～395（MAIN_SEC_SFTN は判定しない）
            } elseif ($asterisk !== null) {
                $this->WK_AST_F = $asterisk ? 1 : 0;
            }

            $this->PARACHK_SEC();

            if ($this->RET === 0) {
                if ($this->INSYUKBN === 0) {
                    $this->SYUSITU_SEC();
                } elseif ($this->INSYUKBN === 1) {
                    $this->SYOSITU_SEC();
                }
            }
            if (! $sftn) {
                // VB 438～443
                $this->OUTAKJRYO = VbMath::cint($this->OUTAKJRYO);
                $this->OUTPKJRYO = VbMath::cint($this->OUTPKJRYO);
                $this->OUTNKJRYO = VbMath::cint($this->OUTNKJRYO);
                $this->OUTHRITU = $this->WK1_HUKUGO;
            }
        } catch (Throwable) {
            $this->RET = 1;
        }

        return $this->result();
    }

    /** @return array<string, int|string> */
    private function result(): array
    {
        $n = static fn (int|float $v): int|float => is_float($v) && floor($v) === $v && abs($v) < 9.0e15 ? (int) $v : $v;

        return [
            'RET' => $this->RET,
            'OUTKJTAI1' => $this->OUTKJTAI1, 'OUTKJTAI2' => $this->OUTKJTAI2, 'OUTKJTAI3' => $this->OUTKJTAI3,
            'OUTENCHOB' => $this->OUTENCHOB, 'OUTENCHOA' => $this->OUTENCHOA,
            'OUTSKHRYO' => $n($this->OUTSKHRYO), 'OUTAKHRYO' => $n($this->OUTAKHRYO), 'OUTPKHRYO' => $n($this->OUTPKHRYO), 'OUTNKHRYO' => $n($this->OUTNKHRYO),
            'OUTSKJRYO' => $n($this->OUTSKJRYO), 'OUTAKJRYO' => $n($this->OUTAKJRYO), 'OUTPKJRYO' => $n($this->OUTPKJRYO), 'OUTNKJRYO' => $n($this->OUTNKJRYO),
            'OUTSCHORYO' => $n($this->OUTSCHORYO), 'OUTGOKEI' => $n($this->OUTGOKEI),
            'OUTATANKA' => $n($this->OUTATANKA), 'OUTPTANKA' => $n($this->OUTPTANKA), 'OUTNTANKA' => $n($this->OUTNTANKA), 'OUTZTANKA' => $n($this->OUTZTANKA),
            'OUTJJTAI' => $this->OUTJJTAI, 'OUTRJTAI1' => $this->OUTRJTAI1, 'OUTRJTAI2' => $this->OUTRJTAI2, 'OUTHJTAI1' => $this->OUTHJTAI1,
            'OUTHJTAI2' => $this->OUTHJTAI2, 'OUTTJTAI' => $this->OUTTJTAI, 'OUTSJTAI' => $this->OUTSJTAI,
            'OUTKRITU' => $this->OUTKRITU, 'OUTZRITU' => $this->OUTZRITU, 'OUTSFTN' => $n($this->OUTSFTN), 'OUTHRITU' => $this->OUTHRITU,
            'OUTRIHATRIT' => $this->OUTRIHATRIT, 'OUTENRYO' => $this->OUTENRYO,
        ];
    }

    private function hs(string $k): int
    {
        return (int) ($this->HS[$k] ?? 0);
    }

    private function uj(string $k): int
    {
        return (int) ($this->UJ[$k] ?? 0);
    }

    /** 現行の WK1_HM プロパティ（時・分に分ける） */
    private function setWK1_HM(int $v): void
    {
        $this->WK1_HH = VbMath::cint(floor($v / 100));
        $this->WK1_MN = $v - ($this->WK1_HH * 100);
    }

    private function setWK2_HM(int $v): void
    {
        $this->WK2_HH = VbMath::cint(floor($v / 100));
        $this->WK2_MN = $v - ($this->WK2_HH * 100);
    }

    /** 運用条件の時刻（IXA の組） */
    private function t(string $name): int
    {
        return in_array($this->IXA, [1, 2, 3], true) ? $this->uj($name . $this->IXA) : 0;
    }

    // ───────────── VB 664 INIT_SEC ─────────────
    // 出力と作業用の値を空にする（呼ぶたびに）。WK1_WKEITAI(1)～(3) は現行どおり空にしない
    private function INIT_SEC(): void
    {
        $this->OUTKJTAI1 = $this->OUTKJTAI2 = $this->OUTKJTAI3 = '';
        $this->OUTENCHOB = $this->OUTENCHOA = 0;
        $this->OUTSKHRYO = $this->OUTAKHRYO = $this->OUTPKHRYO = $this->OUTNKHRYO = 0;
        $this->OUTSKJRYO = $this->OUTAKJRYO = $this->OUTPKJRYO = $this->OUTNKJRYO = 0;
        $this->OUTSCHORYO = $this->OUTGOKEI = 0;
        $this->OUTATANKA = $this->OUTPTANKA = $this->OUTNTANKA = $this->OUTZTANKA = 0;
        $this->OUTJJTAI = $this->OUTRJTAI1 = $this->OUTRJTAI2 = $this->OUTHJTAI1 = $this->OUTHJTAI2 = $this->OUTTJTAI = $this->OUTSJTAI = '';
        $this->OUTKRITU = $this->OUTZRITU = 0;
        $this->OUTSFTN = 0;
        $this->OUTHRITU = 0;
        $this->RET = 0;
        $this->OUTRIHATRIT = 0;
        $this->OUTENRYO = 0;
        $this->FG_TBL = 0;
        $this->FG_JTAI = $this->FG_AKEITAI = $this->FG_PKEITAI = $this->FG_NKEITAI = $this->FG_ZKEITAI = '';
        $this->IXA = $this->IXB = $this->IXC = $this->IXD = $this->IXE = 0;
        $this->INITIALIZE_TB1_RYORITU();
        $this->WK1_SIYOUH = '';
        $this->WK1_JTAI = [1 => '', 2 => ''];
        $this->WK1_KEICD = '';
        $this->WK1_RYOR = 0;
        $this->WK1_ASTA = $this->WK1_AEND = $this->WK1_PSTA = $this->WK1_PEND = $this->WK1_NSTA = $this->WK1_NEND = 0;
        $this->WK1_STAT = $this->WK1_ENDT = $this->WK2_STAT = $this->WK2_ENDT = 0;
        $this->WK1_JUNBI = $this->WK1_RIHA = $this->WK1_TEKYO = $this->WK1_SUEO = 0;
        $this->WK1_RYO = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $this->WK1_KEITAI = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $this->WK1_HKEITAI = 0;
        $this->WK1_WKEITAI[4] = 0; // 現行：(4) だけ初期化
        $this->WK1_AKJRYO = $this->WK1_PKJRYO = $this->WK1_NKJRYO = 0;
        $this->WK1_AKHRYO = $this->WK1_PKHRYO = $this->WK1_NKHRYO = $this->WK1_SKHRYO = 0;
        $this->WK1_RYOKIN = $this->WK2_RYOKIN = $this->WK3_RYOKIN = $this->WK4_RYOKIN = 0;
        $this->WK1_SCHORYO = $this->WK1_ENCHOB = $this->WK1_ENCHOA = 0;
        $this->WK1_ENRYO = 0;
        $this->WK1_TIME = 0;
        $this->setWK1_HM(0);
        $this->WK1_HH = $this->WK1_MN = 0;
        $this->WK2_TIME = 0;
        $this->setWK2_HM(0);
        $this->WK2_HH = $this->WK2_MN = 0;
        $this->WK1_JKN = $this->WK2_JKN = $this->WK3_JKN = 0;
        $this->WK1_HUKUGO = $this->WK1_GENMRI = $this->WK1_ERITU = $this->WK1_RIHAT = 0;
        // 現行は WK1_KRITU を初期化しない（SYUSITU_INT_SEC で必ず入れ直す）
    }

    // ───────────── VB 789 PARACHK_SEC ─────────────
    // 入力のチェック（主室区分・時刻の形など）。おかしければ RET = 1 で止める
    private function PARACHK_SEC(): void
    {
        if ($this->INSYUKBN !== 0 && $this->INSYUKBN !== 1) {
            $this->RET = 1;

            return;
        }
        if ($this->INTANDOK !== 0 && $this->INTANDOK !== 1) {
            $this->RET = 1;

            return;
        }

        // 使用料の表（2014-02-10 増設）
        if ($this->INSIYOYMD >= $this->hs('tekib2')) {
            if ($this->INSIYOYMD >= $this->hs('tekib3')) {
                $this->FG_TBL = $this->INSIYOYMD >= $this->hs('tekib4') ? 4 : 3;
            } else {
                $this->FG_TBL = 2;
            }
        } else {
            $this->FG_TBL = 1;
        }
        // 税率
        if ($this->INSIYOYMD >= $this->uj('tekib2')) {
            if ($this->INSIYOYMD >= $this->uj('tekib3')) {
                $this->OUTZRITU = $this->INSIYOYMD >= $this->uj('tekib4') ? $this->uj('zei4') : $this->uj('zei3');
            } else {
                $this->OUTZRITU = $this->uj('zei2');
            }
        } else {
            $this->OUTZRITU = $this->uj('zei1');
        }

        // 入場料の区分（VB 858～1046）
        $t = $this->FG_TBL;
        foreach ([1, 2, 3, 4, 5] as $b) {
            if ($this->hs("nyus{$t}{$b}") <= $this->INNYUJOU && $this->INNYUJOU <= $this->hs("nyue{$t}{$b}")) {
                $this->IXD = $b;
                break;
            }
        }
        if ($this->IXD >= 1) {
            $d = $this->IXD;
            $this->WK1_RYO[1] = $this->hs("aryo{$t}{$d}");
            $this->WK1_RYO[2] = $this->hs("pryo{$t}{$d}");
            $this->WK1_RYO[3] = $this->hs("nryo{$t}{$d}");
            $this->WK1_RYO[4] = $this->hs("zryo{$t}{$d}");
            $this->WK1_ENRYO = $this->hs("enryo{$t}{$d}");
        }

        // 使用形態（VB 1048～1082）
        if ($this->INKEITAI === $this->uj('keicd1')) {
            $this->IXA = 1;
        } elseif ($this->INKEITAI === $this->uj('keicd2')) {
            $this->IXA = 2;
        } elseif ($this->INKEITAI === $this->uj('keicd3')) {
            $this->IXA = 3;
        }
        if (in_array($this->IXA, [1, 2, 3], true)) {
            $this->WK1_ASTA = $this->t('asta');
            $this->WK1_AEND = $this->t('aend');
            $this->WK1_PSTA = $this->t('psta');
            $this->WK1_PEND = $this->t('pend');
            $this->WK1_NSTA = $this->t('nsta');
            $this->WK1_NEND = $this->t('nend');
        }
    }

    // ───────────── VB 1090 SYUSITU_SEC ─────────────
    // 主室の計算の流れ：準備（SYUSITU_INT_SEC）→ 形態の判定（HANTEI_SEC）→ 時間帯ごとの計算（KEISAN2_SEC）
    private function SYUSITU_SEC(): void
    {
        $this->SYUSITU_INT_SEC();
        if ($this->RET !== 0) {
            return;
        }
        $this->HANTEI_SEC();
        $this->KEISAN2_SEC();

        $this->OUTGOKEI = $this->OUTSKJRYO + $this->OUTSCHORYO;

        // 単価・時間帯（VB 1126～1163）
        for ($this->IXB = 1; $this->IXB <= 3; $this->IXB++) {
            $KJTAI = match ($this->IXB) {
                1 => $this->OUTKJTAI1,
                2 => $this->OUTKJTAI2,
                default => $this->OUTKJTAI3,
            };
            if ($KJTAI === '') {
                break;
            }
            switch ($KJTAI) {
                case 'A':
                    $this->OUTATANKA = $this->WK1_RYO[1];
                    $this->WK1_KEICD = $this->FG_AKEITAI;
                    $this->FG_JTAI = 'A';
                    break;
                case 'P':
                    $this->OUTPTANKA = $this->WK1_RYO[2];
                    $this->WK1_KEICD = $this->FG_PKEITAI;
                    $this->FG_JTAI = 'P';
                    break;
                case 'N':
                    $this->OUTNTANKA = $this->WK1_RYO[3];
                    $this->WK1_KEICD = $this->FG_NKEITAI;
                    $this->FG_JTAI = 'N';
                    break;
                case 'Z':
                    $this->OUTZTANKA = $this->WK1_RYO[4];
                    $this->WK1_KEICD = $this->FG_ZKEITAI;
                    $this->FG_JTAI = 'Z';
                    break;
            }
            $this->JTAISET_SEC();
        }

        if ($this->INSYUKUD !== 0) {
            $this->OUTKRITU = $this->WK1_KRITU;
        }
    }

    // ───────────── VB 1174 SYUSITU_INT_SEC ─────────────
    // 主室の準備：予約段階ごとの時間のチェック、形態別の料金率の表、率（複合・減免・営利・土日祝・リハ単独）を決める（料金計算.md 3-3）
    private function SYUSITU_INT_SEC(): void
    {
        if (! in_array($this->INDANKAI, ['1', '2', '3', '4', '5', '6', 'A', '9', 'M', 'H'], true)) {
            $this->RET = 1;

            return;
        }

        $this->WK1_JTAI[1] = $this->INJTAI1;
        $this->WK1_JTAI[2] = $this->INJTAI2;
        $this->WK1_SIYOUH = $this->WK1_JTAI[1] . $this->WK1_JTAI[2];
        if (! in_array($this->WK1_SIYOUH, ['A', 'P', 'N', 'Z', 'AP', 'PN'], true)) {
            $this->RET = 2;

            return;
        }

        if ($this->INKEITAI !== 1 && $this->INKEITAI !== 2 && $this->INKEITAI !== 3) {
            $this->RET = 1;

            return;
        }

        $ASTA = $this->t('asta');
        $PSTA = $this->t('psta');
        $NSTA = $this->t('nsta');
        $H = $this->WK1_SIYOUH;
        $S = $this->INSTAT;
        if (in_array($this->INDANKAI, ['1', '2', '3', '4', '5', 'M'], true)) {
            if (($H === 'A' && $S > $ASTA) || ($H === 'P' && ($S > $PSTA || $S < $ASTA)) || ($H === 'N' && ($S > $NSTA || $S < $PSTA))
                || ($H === 'Z' && $S > $ASTA) || ($H === 'AP' && $S > $ASTA) || ($H === 'PN' && ($S > $PSTA || $S < $ASTA))) {
                $this->RET = 2;

                return;
            }
        } else {
            if (($H === 'A' && $S > $ASTA) || ($H === 'P' && $S !== $PSTA) || ($H === 'N' && $S !== $NSTA)
                || ($H === 'Z' && $S > $ASTA) || ($H === 'AP' && $S > $ASTA) || ($H === 'PN' && $S !== $PSTA)) {
                $this->RET = 2;

                return;
            }
        }

        $AEND = $this->t('aend');
        $PEND = $this->t('pend');
        $NEND = $this->t('nend');
        $E = $this->INENDT;
        if (in_array($this->INDANKAI, ['1', '2', '3', '4', '5', 'M'], true)) {
            if (($H === 'A' && ($E < $AEND || $E > $PEND)) || ($H === 'P' && ($E < $PEND || $E > $NEND)) || ($H === 'N' && $E < $NEND)
                || ($H === 'Z' && $E < $NEND) || ($H === 'AP' && ($E < $PEND || $E > $NEND)) || ($H === 'PN' && $E < $NEND)) {
                $this->RET = 2;

                return;
            }
        } else {
            if (($H === 'A' && $E !== $AEND) || ($H === 'P' && $E !== $PEND) || ($H === 'N' && $E < $NEND)
                || ($H === 'Z' && $E < $NEND) || ($H === 'AP' && $E !== $PEND) || ($H === 'PN' && $E < $NEND)) {
                $this->RET = 2;

                return;
            }
        }

        if ($this->INEIRI !== 0 && $this->INEIRI !== 1) {
            $this->RET = 1;

            return;
        }
        if (! in_array($this->INHUKUGO, [0, 1, 2], true)) {
            $this->RET = 1;

            return;
        }
        if ($this->INSYUKUD !== 0 && $this->INSYUKUD !== 1) {
            $this->RET = 1;

            return;
        }

        // 作業領域（VB 1374～1429）
        if (in_array($this->FG_TBL, [1, 2, 3, 4], true)) {
            $t = $this->FG_TBL;
            $this->WK1_JUNBI = $this->hs("junbi{$t}");
            $this->WK1_RIHA = $this->hs("riha{$t}");
            $this->WK1_TEKYO = $this->hs("tekyo{$t}");
            $this->WK1_SUEO = $this->hs("sueo{$t}");
            $this->WK1_KRITU = $this->hs("kritu{$t}");
            $this->WK1_ERITU = $this->hs("eritu{$t}");
            $this->WK1_RIHAT = $this->hs("rihat{$t}");
            $this->OUTRIHATRIT = $this->WK1_RIHAT;
        }

        // 料金率テーブル（降順。H1・H2 は先頭のまま）
        $this->INITIALIZE_TB1_RYORITU();
        $this->TB1_KEICD = [1 => 'H1', 2 => 'H2', 3 => 'J', 4 => 'R1', 5 => 'R2', 6 => 'T', 7 => 'S'];
        $this->TB1_RYOR = [1 => 100, 2 => 100, 3 => $this->WK1_JUNBI, 4 => $this->WK1_RIHA, 5 => $this->WK1_RIHA, 6 => $this->WK1_TEKYO, 7 => $this->WK1_SUEO];
        for ($this->IXB = 3; $this->IXB <= 6; $this->IXB++) {
            for ($this->IXC = $this->IXB + 1; $this->IXC <= 7; $this->IXC++) {
                if ($this->TB1_RYOR[$this->IXB] < $this->TB1_RYOR[$this->IXC]) {
                    $this->WK1_KEICD = $this->TB1_KEICD[$this->IXB];
                    $this->WK1_RYOR = $this->TB1_RYOR[$this->IXB];
                    $this->TB1_KEICD[$this->IXB] = $this->TB1_KEICD[$this->IXC];
                    $this->TB1_RYOR[$this->IXB] = $this->TB1_RYOR[$this->IXC];
                    $this->TB1_KEICD[$this->IXC] = $this->WK1_KEICD;
                    $this->TB1_RYOR[$this->IXC] = $this->WK1_RYOR;
                }
            }
        }

        $this->WK1_HUKUGO = match ($this->INHUKUGO) {
            0 => 100,
            1 => $this->uj('hukugo1'),
            2 => $this->uj('hukugo2'),
        };
        $this->WK1_GENMRI = 100 - $this->INGENMRI;
        if ($this->INEIRI === 0) {
            $this->WK1_ERITU = 100;
        }
        if ($this->INSYUKUD === 0) {
            $this->WK1_KRITU = 100;
        }
        if ($this->INTANDOK === 0) {
            $this->WK1_RIHAT = 100;
        }
    }

    // ───────────── VB 1504 INITIALIZE_TB1_RYORITU ─────────────
    // 形態別の料金率の表（TB1_〜）を空にする
    private function INITIALIZE_TB1_RYORITU(): void
    {
        foreach (range(1, 7) as $k) {
            $this->TB1_KEICD[$k] = '';
            $this->TB1_RYOR[$k] = 0;
            $this->TB1_JTAIA[$k] = 0;
            $this->TB1_JTAIP[$k] = 0;
            $this->TB1_JTAIN[$k] = 0;
            $this->TB1_JTAIZ[$k] = 0;
        }
    }

    // ───────────── VB 1561 HANTEI_SEC ─────────────
    // 形態の判定：帯（午前・午後・夜間）ごとに、かかっている形態のいちばん高い率を WK1_KEITAI(1〜3) に入れる
    private function HANTEI_SEC(): void
    {
        $this->WK1_HKEITAI = 0;
        $this->WK1_KEITAI = [1 => 100, 2 => 100, 3 => 100, 4 => 100];

        if ($this->INJSTAT === 0 && $this->INJENDT === 0 && $this->INRSTAT1 === 0 && $this->INRENDT1 === 0 && $this->INRSTAT2 === 0 && $this->INRENDT2 === 0
            && $this->INHSTAT1 === 0 && $this->INHENDT1 === 0 && $this->INHSTAT2 === 0 && $this->INHENDT2 === 0 && $this->INTSTAT === 0 && $this->INTENDT === 0
            && $this->INSSTAT === 0 && $this->INSENDT === 0) {
            $this->WK1_HKEITAI = 100;

            return;
        }

        for ($this->IXB = 1; $this->IXB <= 7; $this->IXB++) {
            switch ($this->TB1_KEICD[$this->IXB]) {
                case 'H1':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INHSTAT1, $this->INHENDT1];
                    break;
                case 'H2':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INHSTAT2, $this->INHENDT2];
                    break;
                case 'R1':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INRSTAT1, $this->INRENDT1];
                    break;
                case 'R2':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INRSTAT2, $this->INRENDT2];
                    break;
                case 'J':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INJSTAT, $this->INJENDT];
                    break;
                case 'S':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INSSTAT, $this->INSENDT];
                    break;
                case 'T':
                    [$this->WK1_STAT, $this->WK1_ENDT] = [$this->INTSTAT, $this->INTENDT];
                    break;
            }
            $this->HANTEI_SUB_SEC();
        }

        foreach ([1 => [$this->TB1_JTAIA, 'FG_AKEITAI'], 2 => [$this->TB1_JTAIP, 'FG_PKEITAI'], 3 => [$this->TB1_JTAIN, 'FG_NKEITAI']] as $band => [$tbl, $fg]) {
            for ($k = 1; $k <= 7; $k++) {
                if ($tbl[$k] === 1) {
                    $this->WK1_KEITAI[$band] = $this->TB1_RYOR[$k];
                    $this->{$fg} = $this->TB1_KEICD[$k];
                    $this->WK1_WKEITAI[$band] = 1;
                    break;
                }
            }
        }
        $this->IXB = 8;

        if ($this->FG_AKEITAI === $this->FG_PKEITAI && $this->FG_AKEITAI === $this->FG_NKEITAI) {
            for ($k = 1; $k <= 7; $k++) {
                if ($this->TB1_KEICD[$k] === $this->FG_AKEITAI) {
                    $this->WK1_KEITAI[4] = $this->TB1_RYOR[$k];
                    $this->FG_ZKEITAI = $this->TB1_KEICD[$k];
                    $this->WK1_WKEITAI[4] = 1;
                    break;
                }
            }
        }

        $this->WK1_HKEITAI = $this->WK1_WKEITAI[1] === 1 ? $this->WK1_KEITAI[1] : 0;
        for ($this->IXE = 2; $this->IXE <= 4; $this->IXE++) {
            if ($this->WK1_WKEITAI[$this->IXE] === 1 && $this->WK1_HKEITAI < $this->WK1_KEITAI[$this->IXE]) {
                $this->WK1_HKEITAI = $this->WK1_KEITAI[$this->IXE];
            }
        }
    }

    // ───────────── VB 1702 HANTEI_SUB_SEC ─────────────
    // 1 つの形態の時間（WK1_STAT〜WK1_ENDT）が、どの帯にかかるかを調べる
    private function HANTEI_SUB_SEC(): void
    {
        $S = $this->WK1_STAT;
        $E = $this->WK1_ENDT;
        $k = $this->IXB;
        if ($S >= $this->WK1_ASTA && $S < $this->WK1_AEND) {
            $this->TB1_JTAIA[$k] = 1;
        }
        if ($S >= $this->WK1_PSTA && $S < $this->WK1_PEND) {
            $this->TB1_JTAIP[$k] = 1;
        }
        if ($S >= $this->WK1_NSTA && $S < $this->WK1_NEND) {
            $this->TB1_JTAIN[$k] = 1;
        }
        if ($E > $this->WK1_ASTA && $E <= $this->WK1_AEND) {
            $this->TB1_JTAIA[$k] = 1;
        }
        if ($E > $this->WK1_PSTA && $E <= $this->WK1_PEND) {
            $this->TB1_JTAIP[$k] = 1;
        }
        if ($E > $this->WK1_NSTA && $E <= $this->WK1_NEND) {
            $this->TB1_JTAIN[$k] = 1;
        }
        if ($this->WK1_ASTA >= $S && $this->WK1_ASTA < $E) {
            $this->TB1_JTAIA[$k] = 1;
        }
        if ($this->WK1_AEND > $S && $this->WK1_AEND <= $E) {
            $this->TB1_JTAIA[$k] = 1;
        }
        if ($this->WK1_PSTA >= $S && $this->WK1_PSTA < $E) {
            $this->TB1_JTAIP[$k] = 1;
        }
        if ($this->WK1_PEND > $S && $this->WK1_PEND <= $E) {
            $this->TB1_JTAIP[$k] = 1;
        }
        if ($this->WK1_NSTA >= $S && $this->WK1_NSTA < $E) {
            $this->TB1_JTAIN[$k] = 1;
        }
        if ($this->WK1_NEND > $S && $this->WK1_NEND <= $E) {
            $this->TB1_JTAIN[$k] = 1;
        }
    }

    // ───────────── VB 1747 KEISAN2_SEC ─────────────
    // 使う時間帯（A・P・N・AP・PN・Z）で、下の KEISAN2_○_SEC を呼ぶ
    private function KEISAN2_SEC(): void
    {
        match ($this->WK1_SIYOUH) {
            'A' => $this->KEISAN2_A_SEC(),
            'P' => $this->KEISAN2_P_SEC(),
            'N' => $this->KEISAN2_N_SEC(),
            'AP' => $this->KEISAN2_AP_SEC(),
            'PN' => $this->KEISAN2_PN_SEC(),
            'Z' => $this->KEISAN2_Z_SEC(),
            default => null,
        };
    }

    // ── 共通の式（現行の式そのもの）──

    /** CInt(Math.Floor(CInt(Math.Floor(CInt(WK1_ENRYO * (jkn / 30)) * 0.1) / 0.1) * WK1_GENMRI / 100))（2018-02-16 以前の延長料。比べるときにまだ使う） */
    private function oldEncho(int $jkn): int
    {
        return VbMath::cint(floor(VbMath::cint(floor(VbMath::cint($this->WK1_ENRYO * ($jkn / 30)) * self::P) / self::P) * $this->WK1_GENMRI / 100));
    }

    /** 帯 n の料金（WK1_RYO(n) * WK1_KEITAI(n) * 営利 * 土日祝 * 複合 * リハ単独 / WK5_WARISU） */
    private function band(int $n): int|float
    {
        return $this->WK1_RYO[$n] * $this->WK1_KEITAI[$n] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU;
    }

    /** CInt(Math.Floor(x)) */
    private static function cf(int|float $x): int
    {
        return VbMath::cint(VbMath::floor($x));
    }

    // ───────────── VB 1785 KEISAN2_A_SEC ─────────────
    // 午前（A）：終了が午前の終わりより後なら「午前＋延長」と「午前＋午後」の安い方（＊部屋は午前＋延長）。P・N・AP・PN・Z も同じ考え方（料金計算.md 9 章）
    private function KEISAN2_A_SEC(): void
    {
        $AEND = $this->t('aend');
        if ($this->INENDT !== $AEND) {
            $this->WK2_ENDT = $AEND;
            $this->ENJKN_4_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;

            $this->WK1_RYOKIN = self::cf(($this->WK1_RYO[1] * $this->WK1_KEITAI[1] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU) + $this->WK1_SCHORYO);
            $this->WK2_RYOKIN = self::cf((($this->WK1_RYO[1] * $this->WK1_KEITAI[1] + $this->WK1_RYO[2] * $this->WK1_KEITAI[2]) * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT) / self::WK5_WARISU);

            if (($this->WK1_RYOKIN < $this->WK2_RYOKIN) || $this->WK_AST_F === 1) {
                $this->KEISAN_A_SEC();
                $this->ENJKN_1_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN + $this->WK2_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN, $this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', '', ''];
            } else {
                $this->KEISAN_AP_SEC();
                $this->ENJKN_1_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', ''];
            }
        } else {
            $this->KEISAN_A_SEC();
            $this->ENJKN_1_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->OUTSCHORYO = $this->WK1_SCHORYO;
            $this->OUTENCHOB = $this->WK1_JKN;
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', '', ''];
        }
    }

    // ───────────── VB 1896 KEISAN2_P_SEC ─────────────
    private function KEISAN2_P_SEC(): void
    {
        $PSTA = $this->t('psta');
        $PEND = $this->t('pend');

        if ($this->INSTAT !== $PSTA && $this->INENDT === $PEND) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->WK1_RYOKIN = self::cf(($this->WK1_RYO[2] * $this->WK1_KEITAI[2] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU) + $this->WK1_SCHORYO);
            $this->WK2_RYOKIN = self::cf((($this->WK1_RYO[1] * $this->WK1_KEITAI[1] + $this->WK1_RYO[2] * $this->WK1_KEITAI[2]) * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT) / self::WK5_WARISU);
            if (($this->WK1_RYOKIN < $this->WK2_RYOKIN) || $this->WK_AST_F === 1) {
                $this->KEISAN_P_SEC();
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', '', ''];
            } else {
                $this->KEISAN_AP_SEC();
                $this->OUTSCHORYO = 0;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', ''];
            }
        }

        if ($this->INSTAT === $PSTA && $this->INENDT !== $PEND) {
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->WK1_RYOKIN = self::cf(($this->WK1_RYO[2] * $this->WK1_KEITAI[2] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU) + $this->WK1_SCHORYO);
            $this->WK2_RYOKIN = self::cf((($this->WK1_RYO[2] * $this->WK1_KEITAI[2] + $this->WK1_RYO[3] * $this->WK1_KEITAI[3]) * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT) / self::WK5_WARISU);
            if (($this->WK1_RYOKIN < $this->WK2_RYOKIN) || $this->WK_AST_F === 1) {
                $this->KEISAN_P_SEC();
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', '', ''];
            } else {
                $this->KEISAN_PN_SEC();
                $this->OUTSCHORYO = 0;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', 'N', ''];
            }
        }

        if ($this->INSTAT !== $PSTA && $this->INENDT !== $PEND) {
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_ENCHOA = $this->oldEncho($this->WK2_JKN);
            $this->WK1_RYOKIN = self::cf($this->band(1) + $this->band(2) + $this->WK1_ENCHOA);
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_ENCHOB = $this->oldEncho($this->WK1_JKN);
            $this->WK2_RYOKIN = self::cf($this->band(2) + $this->band(3) + $this->WK1_ENCHOB);
            $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN + $this->WK2_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN, $this->WK2_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->WK3_RYOKIN = self::cf($this->band(2) + $this->WK1_SCHORYO);
            $this->ZEN_SEC();
            $this->WK4_RYOKIN = self::cf($this->WK1_RYO[4] * $this->WK1_KEITAI[4] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU);
            [$w1, $w2, $w3, $w4] = [$this->WK1_RYOKIN, $this->WK2_RYOKIN, $this->WK3_RYOKIN, $this->WK4_RYOKIN];
            if ($w1 <= $w2 && $w1 <= $w3 && $w1 <= $w4) {
                $this->KEISAN_AP_SEC();
                $this->OUTSCHORYO = $this->WK1_ENCHOA;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', ''];
            }
            if ($w2 <= $w1 && $w2 <= $w3 && $w2 <= $w4) {
                $this->KEISAN_PN_SEC();
                $this->OUTSCHORYO = $this->WK1_ENCHOB;
                $this->OUTENCHOB = $this->WK1_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', 'N', ''];
            }
            if (($w3 <= $w1 && $w3 <= $w2 && $w3 <= $w4) || $this->WK_AST_F === 1) {
                $this->KEISAN_P_SEC();
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', '', ''];
            }
            if ($w4 <= $w1 && $w4 <= $w2 && $w4 <= $w3 && $this->WK_AST_F === 0) {
                $this->OUTSKHRYO = self::cf(VbMath::cint(floor(self::cf($this->WK1_RYO[4] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK3_WARISU) * self::P) / self::P) * $this->WK1_GENMRI / 100);
                $this->OUTSKJRYO = VbMath::cint(floor(self::cf($this->OUTSKHRYO * $this->WK1_KEITAI[4] * $this->WK1_HUKUGO / self::WK2_WARISU) * self::P) / self::P);
                $this->OUTSCHORYO = 0;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['Z', '', ''];
                $this->sftnZ();
            }
        }

        if ($this->INSTAT === $PSTA && $this->INENDT === $PEND) {
            $this->KEISAN_P_SEC();
            $this->OUTSCHORYO = 0;
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', '', ''];
        }
    }

    /** 全日で決めたときの市負担（VB 2076～2085 など同じ式） */
    private function sftnZ(): void
    {
        if ($this->INSFTNRI === 0) {
            $this->OUTSFTN = 0;
        } else {
            $this->OUTSFTN = VbMath::cint(ceil(VbMath::cint(floor(VbMath::cint(VbMath::ceil($this->OUTSKHRYO * $this->WK1_KEITAI[4] * $this->WK1_HUKUGO / self::WK2_WARISU)) * self::P) / self::P) * ($this->INSFTNRI / 100)));
        }
    }

    // ───────────── VB 2105 KEISAN2_N_SEC ─────────────
    private function KEISAN2_N_SEC(): void
    {
        $NSTA = $this->t('nsta');
        $NEND = $this->t('nend');

        if ($this->INSTAT !== $NSTA) {
            $this->WK2_STAT = $NSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->WK1_RYOKIN = self::cf(($this->WK1_RYO[3] * $this->WK1_KEITAI[3] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU) + $this->WK1_SCHORYO);
            $this->WK2_RYOKIN = self::cf($this->band(2) + $this->band(3));
            if (($this->WK1_RYOKIN < $this->WK2_RYOKIN) || $this->WK_AST_F === 1) {
                $this->KEISAN_N_SEC();
                $this->WK2_ENDT = $NEND;
                $this->ENJKN_4_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN + $this->WK2_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN, $this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['N', '', ''];
            } else {
                $this->KEISAN_PN_SEC();
                $this->WK2_ENDT = $NEND;
                $this->ENJKN_4_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', 'N', ''];
            }
        } else {
            $this->KEISAN_N_SEC();
            $this->ENJKN_2_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->OUTSCHORYO = $this->WK1_SCHORYO;
            $this->OUTENCHOA = $this->WK2_JKN;
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['N', '', ''];
        }
    }

    // ───────────── VB 2228 KEISAN2_AP_SEC ─────────────
    private function KEISAN2_AP_SEC(): void
    {
        $ASTA = $this->t('asta');
        $PEND = $this->t('pend');

        if ($this->INENDT !== $PEND) {
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->WK1_RYOKIN = self::cf($this->band(1) + $this->band(2) + $this->WK1_SCHORYO);
            $this->WK2_RYOKIN = self::cf($this->band(1) + $this->band(2) + $this->band(3));
            $this->ZEN_SEC();
            $this->WK3_RYOKIN = self::cf($this->WK1_RYO[4] * $this->WK1_KEITAI[4] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU);
            [$w1, $w2, $w3] = [$this->WK1_RYOKIN, $this->WK2_RYOKIN, $this->WK3_RYOKIN];
            if (($w1 <= $w2 && $w1 <= $w3) || $this->WK_AST_F === 1) {
                $this->KEISAN_AP_SEC();
                $this->WK2_STAT = $ASTA;
                $this->ENJKN_3_SEC();
                // VB 2282（ここだけ Math.Floor が1つ多いが値は同じ）
                $this->WK1_SCHORYO = VbMath::cint(floor(floor(VbMath::cint(floor(VbMath::cint($this->WK1_ENRYO * (($this->WK1_JKN + $this->WK2_JKN) / 30)) * self::P) / self::P) * $this->WK1_GENMRI / 100)));
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN, $this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', ''];
            }
            if ($w2 <= $w1 && $w2 <= $w3 && $this->WK_AST_F === 0) {
                $this->KEISAN_APN_SEC();
                $this->WK2_STAT = $ASTA;
                $this->ENJKN_3_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', 'N'];
            }
            if ($w3 <= $w1 && $w3 <= $w2 && $this->WK_AST_F === 0) {
                $this->OUTSKHRYO = VbMath::cint(floor(self::cf($this->WK1_RYO[4] * $this->WK1_GENMRI * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK4_WARISU) * self::P) / self::P);
                $this->OUTSKJRYO = VbMath::cint(floor(self::cf($this->OUTSKHRYO * $this->WK1_KEITAI[4] * $this->WK1_HUKUGO / self::WK2_WARISU) * self::P) / self::P);
                $this->WK2_STAT = $ASTA;
                $this->ENJKN_3_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['Z', '', ''];
                $this->sftnZ();
            }
        } else {
            $this->KEISAN_AP_SEC();
            $this->ENJKN_1_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->OUTSCHORYO = $this->WK1_SCHORYO;
            $this->OUTENCHOB = $this->WK1_JKN;
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', ''];
        }
    }

    // ───────────── VB 2396 KEISAN2_PN_SEC ─────────────
    private function KEISAN2_PN_SEC(): void
    {
        $PSTA = $this->t('psta');
        $NEND = $this->t('nend');

        if ($this->INSTAT !== $PSTA) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->WK1_RYOKIN = self::cf($this->band(2) + $this->band(3) + $this->WK1_SCHORYO);
            $this->WK2_RYOKIN = self::cf($this->band(1) + $this->band(2) + $this->band(3));
            $this->ZEN_SEC();
            $this->WK3_RYOKIN = self::cf($this->WK1_RYO[4] * $this->WK1_KEITAI[4] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_HUKUGO * $this->WK1_RIHAT / self::WK5_WARISU);
            [$w1, $w2, $w3] = [$this->WK1_RYOKIN, $this->WK2_RYOKIN, $this->WK3_RYOKIN];
            if (($w1 <= $w2 && $w1 <= $w3) || $this->WK_AST_F === 1) {
                $this->KEISAN_PN_SEC();
                $this->WK2_ENDT = $NEND;
                $this->ENJKN_4_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN + $this->WK2_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN, $this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOB = $this->WK1_JKN;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', 'N', ''];
            }
            if ($w2 <= $w1 && $w2 <= $w3 && $this->WK_AST_F === 0) {
                $this->KEISAN_APN_SEC();
                $this->WK2_ENDT = $NEND;
                $this->ENJKN_4_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', 'N'];
            }
            if ($w3 <= $w1 && $w3 <= $w2 && $this->WK_AST_F === 0) {
                $this->OUTSKHRYO = VbMath::cint(floor(self::cf($this->WK1_RYO[4] * $this->WK1_GENMRI * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK4_WARISU) * self::P) / self::P);
                $this->OUTSKJRYO = VbMath::cint(floor(self::cf($this->OUTSKHRYO * $this->WK1_KEITAI[4] * $this->WK1_HUKUGO / self::WK2_WARISU) * self::P) / self::P);
                $this->WK2_ENDT = $NEND;
                $this->ENJKN_4_SEC();
                $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
                $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
                $this->OUTENRYO = $this->WK1_ENRYO;
                $this->OUTSCHORYO = $this->WK1_SCHORYO;
                $this->OUTENCHOA = $this->WK2_JKN;
                [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['Z', '', ''];
                $this->sftnZ();
            }
        } else {
            $this->KEISAN_PN_SEC();
            $this->ENJKN_2_SEC();
            $this->WK1_SCHORYO = $this->oldEncho($this->WK2_JKN);
            $this->WK1_SCHORYO = $this->riritusAdd($this->WK2_JKN);
            $this->OUTENRYO = $this->WK1_ENRYO;
            $this->OUTSCHORYO = $this->WK1_SCHORYO;
            $this->OUTENCHOA = $this->WK2_JKN;
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['P', 'N', ''];
        }
    }

    // ───────────── VB 2581 KEISAN2_Z_SEC ─────────────
    private function KEISAN2_Z_SEC(): void
    {
        $G = $this->WK1_GENMRI;
        $base = fn (int $n): int|float => $this->WK1_RYO[$n] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT;
        // 「CInt(Math.Floor(CInt(Math.Floor(CInt(Math.Floor(x)) * 0.1) / 0.1) * 減免 / 100))」
        $f3 = static fn (int|float $x) => VbMath::cint(floor(VbMath::cint(floor(self::cf($x) * self::P) / self::P) * $G / 100));

        $this->OUTSKHRYO = $f3($base(4) / self::WK3_WARISU * $this->WK1_HKEITAI / 100);
        $this->WK1_AKJRYO = $f3($this->WK1_RYO[1] * $this->WK1_KEITAI[1] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK4_WARISU);
        $this->WK1_PKJRYO = $f3($this->WK1_RYO[2] * $this->WK1_KEITAI[2] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK4_WARISU);
        $this->WK1_NKJRYO = $f3($this->WK1_RYO[3] * $this->WK1_KEITAI[3] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK4_WARISU);
        $this->WK1_RYOKIN = $this->WK1_AKJRYO + $this->WK1_PKJRYO + $this->WK1_NKJRYO;

        $this->WK1_AKHRYO = $f3($base(1) / self::WK3_WARISU);
        $this->WK1_PKHRYO = $f3($base(2) / self::WK3_WARISU);
        $this->WK1_NKHRYO = $f3($base(3) / self::WK3_WARISU);
        $this->WK1_SKHRYO = $this->WK1_AKHRYO + $this->WK1_PKHRYO + $this->WK1_NKHRYO;

        if ($this->OUTSKHRYO <= $this->WK1_RYOKIN) {
            $this->ZEN_SEC();
            $this->OUTSKHRYO = $f3($base(4) / self::WK3_WARISU);
            // VB 2635（2026-08-25 複合計算中のまるめを削除）
            $b = self::cf(self::cf($base(4) / self::WK3_WARISU) * $this->WK1_HUKUGO * $this->WK1_KEITAI[4] / self::WK2_WARISU);
            $this->OUTSKJRYO = self::cf(VbMath::cint(floor($b * self::P) / self::P) * $G / 100); // CLng も偶数への丸め
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['Z', '', ''];
            if ($this->INSFTNRI === 0) {
                $this->OUTSFTN = 0;
            } else {
                $this->OUTSFTN = VbMath::cint(ceil(VbMath::cint(floor(VbMath::cint(VbMath::ceil($this->OUTSKHRYO * $this->WK1_KEITAI[4] * $this->WK1_HUKUGO / self::WK2_WARISU)) * self::P) / self::P) * ($this->INSFTNRI / 100)));
            }
        } else {
            $kj = fn (int $n): int|float => $this->WK1_RYO[$n] * $this->WK1_KEITAI[$n] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK4_WARISU;
            if ($G === 100) {
                $this->WK1_AKJRYO = $f3($kj(1));
                $this->WK1_PKJRYO = $f3($kj(2));
                $this->WK1_NKJRYO = $f3($kj(3));
                // VB 2683～2685
                $o = fn (int $n) => VbMath::cint(floor(self::cf(self::cf(self::cf($kj($n)) * $G / 100) * $this->WK1_HUKUGO / 100) * self::P) / self::P);
                $this->OUTAKJRYO = $o(1);
                $this->OUTPKJRYO = $o(2);
                $this->OUTNKJRYO = $o(3);
            } else {
                // VB 2700～2702（2019-09-20 Cint⇒Math.Floor）
                // CInt(Math.Floor(Math.Floor(Math.Floor(CInt(Math.Floor(x) * 複合 / 100)) * 0.1) / 0.1))
                $w = fn (int $n) => VbMath::cint(floor(floor(floor(VbMath::cint(floor($kj($n)) * $this->WK1_HUKUGO / 100)) * self::P) / self::P));
                $this->WK1_AKJRYO = $w(1);
                $this->WK1_PKJRYO = $w(2);
                $this->WK1_NKJRYO = $w(3);
                // VB 2707～2709
                // CInt(Math.Floor(CInt(Math.Floor(CInt(Math.Floor(x) * 複合 / 100))) * 減免 / 100))
                $o = fn (int $n) => self::cf(VbMath::cint(floor($kj($n)) * $this->WK1_HUKUGO / 100) * $G / 100);
                $this->OUTAKJRYO = $o(1);
                $this->OUTPKJRYO = $o(2);
                $this->OUTNKJRYO = $o(3);
            }
            $this->OUTSKJRYO = VbMath::cint($this->OUTAKJRYO) + VbMath::cint($this->OUTPKJRYO) + VbMath::cint($this->OUTNKJRYO);
            $this->OUTAKHRYO = $this->WK1_AKHRYO;
            $this->OUTPKHRYO = $this->WK1_PKHRYO;
            $this->OUTNKHRYO = $this->WK1_NKHRYO;
            [$this->OUTKJTAI1, $this->OUTKJTAI2, $this->OUTKJTAI3] = ['A', 'P', 'N'];
            if ($this->INSFTNRI === 0) {
                $this->OUTSFTN = 0;
            } else {
                $s = fn (int $kjr) => VbMath::cint(ceil(VbMath::cint(floor(VbMath::cint(VbMath::ceil($kjr * $this->WK1_HUKUGO / 100)) * self::P) / self::P) * ($this->INSFTNRI / 100)));
                $this->OUTSFTN = $s($this->WK1_AKJRYO) + $s($this->WK1_PKJRYO) + $s($this->WK1_NKJRYO);
            }
        }

        $this->ENJKN_1_SEC();
        $this->ENJKN_2_SEC();
        $this->WK1_SCHORYO = $this->oldEncho($this->WK1_JKN + $this->WK2_JKN);
        $this->WK1_SCHORYO = $this->riritusAdd($this->WK1_JKN, $this->WK2_JKN);
        $this->OUTENRYO = $this->WK1_ENRYO;
        $this->OUTSCHORYO = $this->WK1_SCHORYO;
        $this->OUTENCHOB = $this->WK1_JKN;
        $this->OUTENCHOA = $this->WK2_JKN;
    }

    // ───────────── VB 2782 ZEN_SEC ─────────────
    // 全日（Z）の形態：午前・午後・夜間の形態率のいちばん高いものを WK1_KEITAI(4) と FG_ZKEITAI にする
    private function ZEN_SEC(): void
    {
        $this->WK1_KEITAI[4] = 0;
        for ($this->IXB = 1; $this->IXB <= 3; $this->IXB++) {
            $this->WK1_KEICD = match ($this->IXB) {
                1 => $this->FG_AKEITAI,
                2 => $this->FG_PKEITAI,
                default => $this->FG_NKEITAI,
            };
            if ($this->WK1_KEITAI[4] < $this->WK1_KEITAI[$this->IXB]) {
                $this->WK1_KEITAI[4] = $this->WK1_KEITAI[$this->IXB];
                $this->FG_ZKEITAI = $this->WK1_KEICD;
            }
        }
    }

    // ───────────── VB 2809～2887 延長時間 ─────────────
    // 延長の時間（分）を出す。1：開始が 9:00 より前の分（前延長）
    private function ENJKN_1_SEC(): void
    {
        if ($this->INSTAT < 900) {
            $this->setWK1_HM($this->INSTAT);
            $this->WK1_TIME = $this->WK1_HH * 60 + $this->WK1_MN;
            $this->setWK2_HM(900);
            $this->WK2_TIME = $this->WK2_HH * 60 + $this->WK2_MN;
            $this->WK1_JKN = $this->WK2_TIME - $this->WK1_TIME;
        }
    }

    // 2：終了が夜間の終わり（運用条件）より後の分
    private function ENJKN_2_SEC(): void
    {
        // 2026-07-24：22:00 の決め打ちから運用条件の夜間終了へ
        if ($this->INENDT > $this->WK1_NEND) {
            $this->setWK1_HM($this->WK1_NEND);
            $this->WK1_TIME = $this->WK1_HH * 60 + $this->WK1_MN;
            $this->setWK2_HM($this->INENDT);
            $this->WK2_TIME = $this->WK2_HH * 60 + $this->WK2_MN;
            $this->WK2_JKN = $this->WK2_TIME - $this->WK1_TIME;
        }
    }

    // 3：開始が時間帯の始まり（WK2_STAT）より前の分
    private function ENJKN_3_SEC(): void
    {
        if ($this->INSTAT < $this->WK2_STAT) {
            $this->setWK1_HM($this->INSTAT);
            $this->WK1_TIME = $this->WK1_HH * 60 + $this->WK1_MN;
            $this->setWK2_HM($this->WK2_STAT);
            $this->WK2_TIME = $this->WK2_HH * 60 + $this->WK2_MN;
            $this->WK1_JKN = $this->WK2_TIME - $this->WK1_TIME;
        }
    }

    // 4：終了が時間帯の終わり（WK2_ENDT）より後の分（後延長）
    private function ENJKN_4_SEC(): void
    {
        if ($this->INENDT > $this->WK2_ENDT) {
            $this->setWK1_HM($this->WK2_ENDT);
            $this->WK1_TIME = $this->WK1_HH * 60 + $this->WK1_MN;
            $this->setWK2_HM($this->INENDT);
            $this->WK2_TIME = $this->WK2_HH * 60 + $this->WK2_MN;
            $this->WK2_JKN = $this->WK2_TIME - $this->WK1_TIME;
        }
    }

    // 5：開始から終了までの分
    private function ENJKN_5_SEC(): void
    {
        $this->setWK1_HM($this->INENDT);
        $this->WK1_TIME = $this->WK1_HH * 60 + $this->WK1_MN;
        $this->setWK2_HM($this->INSTAT);
        $this->WK2_TIME = $this->WK2_HH * 60 + $this->WK2_MN;
        $this->WK1_JKN = abs($this->WK2_TIME - $this->WK1_TIME);
    }

    // ───────────── VB 2893 KEISAN_A_SEC / 2937 KEISAN_P_SEC / 2980 KEISAN_N_SEC（帯1つ） ─────────────
    // 帯 1 つの基本料・基準料（料金計算.md 3-4 の式）
    private function keisanOne(int $n): void
    {
        $G = $this->WK1_GENMRI;
        $b = $this->WK1_RYO[$n] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT;
        if ($G === 100) {
            $this->OUTSKHRYO = VbMath::cint(floor(VbMath::cint(floor(self::cf($b / self::WK3_WARISU) * self::P) / self::P) * $G / 100));
            // 2017-11-27 基準料の計算過程で10円未満を切り捨てない
            $this->OUTSKJRYO = VbMath::cint(floor(self::cf($b / self::WK3_WARISU * $this->WK1_KEITAI[$n] * $this->WK1_HUKUGO / self::WK2_WARISU) * self::P) / self::P);
        } else {
            // 2019-09-20 Cint⇒Math.Floor
            // CInt(Math.Floor(Math.Floor(Math.Floor(CInt(Math.Floor(x / WK3) * 形態 * 複合 / WK2)) * 0.1) / 0.1))
            $this->OUTSKHRYO = VbMath::cint(floor(floor(floor(VbMath::cint(floor($b / self::WK3_WARISU) * $this->WK1_KEITAI[$n] * $this->WK1_HUKUGO / self::WK2_WARISU)) * self::P) / self::P));
            $this->OUTSKJRYO = self::cf($this->OUTSKHRYO * $G / 100);
        }
        if ($this->INSFTNRI === 0) {
            $this->OUTSFTN = 0;
        } else {
            $this->OUTSFTN = VbMath::cint(ceil(VbMath::cint(floor(VbMath::cint($this->OUTSKHRYO * $this->WK1_KEITAI[$n] * $this->WK1_HUKUGO / self::WK2_WARISU) * self::P) / self::P) * $this->INSFTNRI / 100));
        }
    }

    private function KEISAN_A_SEC(): void
    {
        $this->keisanOne(1);
        $this->OUTAKHRYO = $this->OUTSKHRYO;
        $this->OUTAKJRYO = $this->OUTSKJRYO;
    }

    private function KEISAN_P_SEC(): void
    {
        $this->keisanOne(2);
        $this->OUTPKHRYO = $this->OUTSKHRYO;
        $this->OUTPKJRYO = $this->OUTSKJRYO;
    }

    private function KEISAN_N_SEC(): void
    {
        $this->keisanOne(3);
        $this->OUTNKHRYO = $this->OUTSKHRYO;
        $this->OUTNKJRYO = $this->OUTSKJRYO;
    }

    // ───────────── VB 3040 KEISAN_AP_SEC / 3096 KEISAN_PN_SEC / 3152 KEISAN_APN_SEC（帯2つ・3つ） ─────────────
    private function khr(int $n): int
    {
        return VbMath::cint(floor(VbMath::cint(floor(self::cf($this->WK1_RYO[$n] * $this->WK1_ERITU * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK3_WARISU) * self::P) / self::P) * $this->WK1_GENMRI / 100));
    }

    // 帯 n の基準料（形態率・複合率まで掛けて 10 円未満切り捨て）
    private function kjr(int $n): int
    {
        return VbMath::cint(floor(VbMath::cint(floor(self::cf($this->WK1_RYO[$n] * $this->WK1_KEITAI[$n] * $this->WK1_ERITU * $this->WK1_HUKUGO * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK5_WARISU) * self::P) / self::P) * $this->WK1_GENMRI / 100));
    }

    // 帯 n の市負担（基準料 × 市負担率 / 100 の切り上げ）
    private function sftnBand(int $n): int
    {
        return VbMath::cint(ceil(VbMath::cint(floor(VbMath::cint(floor(VbMath::cint($this->WK1_RYO[$n] * $this->WK1_KEITAI[$n] * $this->WK1_ERITU * $this->WK1_HUKUGO * $this->WK1_KRITU * $this->WK1_RIHAT / self::WK5_WARISU) * self::P) / self::P) * $this->WK1_GENMRI / 100)) * $this->INSFTNRI / 100));
    }

    /** @param list<int> $bands */
    // 複数の帯（AP・PN・APN）：帯ごとに出して減免を掛け、足す
    private function keisanMulti(array $bands): void
    {
        $sk = 0;
        $sj = 0;
        $ft = 0;
        foreach ($bands as $n) {
            $h = $this->khr($n);
            $j = $this->kjr($n);
            match ($n) {
                1 => [$this->OUTAKHRYO, $this->OUTAKJRYO] = [$h, $j],
                2 => [$this->OUTPKHRYO, $this->OUTPKJRYO] = [$h, $j],
                3 => [$this->OUTNKHRYO, $this->OUTNKJRYO] = [$h, $j],
            };
            $sk += $h;
            $sj += $j;
            if ($this->INSFTNRI !== 0) {
                $ft += $this->sftnBand($n);
            }
        }
        $this->OUTSKHRYO = $sk;
        $this->OUTSKJRYO = $sj;
        $this->OUTSFTN = $this->INSFTNRI === 0 ? 0 : $ft;
    }

    private function KEISAN_AP_SEC(): void
    {
        $this->keisanMulti([1, 2]);
    }

    private function KEISAN_PN_SEC(): void
    {
        $this->keisanMulti([2, 3]);
    }

    private function KEISAN_APN_SEC(): void
    {
        $this->keisanMulti([1, 2, 3]);
    }

    // ───────────── VB 3212 JTAISET_SEC ─────────────
    // 形態ごとに、使った時間帯の印（OUTH・J・R・T・S の JTAI）を付ける
    private function JTAISET_SEC(): void
    {
        match ($this->WK1_KEICD) {
            'H1' => $this->OUTHJTAI1 .= $this->FG_JTAI,
            'H2' => $this->OUTHJTAI2 .= $this->FG_JTAI,
            'R1' => $this->OUTRJTAI1 .= $this->FG_JTAI,
            'R2' => $this->OUTRJTAI2 .= $this->FG_JTAI,
            'J' => $this->OUTJJTAI .= $this->FG_JTAI,
            'T' => $this->OUTTJTAI .= $this->FG_JTAI,
            'S' => $this->OUTSJTAI .= $this->FG_JTAI,
            default => null,
        };
    }

    // ───────────── VB 3237 SYOSITU_SEC（諸室） ─────────────
    // 諸室：開始時刻がどの帯にあるかで PATAN1〜4 を選び、最後に減免を掛ける
    private function SYOSITU_SEC(): void
    {
        $ASTA = $this->t('asta');
        $AEND = $this->t('aend');
        $PEND = $this->t('pend');
        $NEND = $this->t('nend');
        if ($this->INSTAT <= $ASTA) {
            $this->PATAN1_SEC();
        }
        if ($ASTA < $this->INSTAT && $AEND > $this->INSTAT) {
            $this->PATAN2_SEC();
        }
        if ($AEND <= $this->INSTAT && $PEND > $this->INSTAT) {
            $this->PATAN3_SEC();
        }
        if ($PEND <= $this->INSTAT && $NEND > $this->INSTAT) {
            $this->PATAN4_SEC();
        }
        $this->WK1_GENMRI = 100 - $this->INGENMRI;
        $this->OUTSKHRYO = VbMath::cint($this->OUTSKHRYO * $this->WK1_GENMRI / 100);
    }

    /** CInt(Math.Floor(CInt(WK1_ENRYO * (jkn / 30)) * 0.1) / 0.1)：延長料の10円未満切り捨て（諸室） */
    private function en(int $jkn): int|float
    {
        return floor(VbMath::cint($this->WK1_ENRYO * ($jkn / 30)) * self::P) / self::P;
    }

    /** CInt(Math.Floor(料金 + CInt(…延長…))) */
    private function ryo(int|float $base, int $jkn): int
    {
        return self::cf($base + VbMath::cint($this->en($jkn)));
    }

    // 諸室：開始が午前の始まり以前
    private function PATAN1_SEC(): void
    {
        $ASTA = $this->t('asta');
        $AEND = $this->t('aend');
        $PSTA = $this->t('psta');
        $PEND = $this->t('pend');
        $NSTA = $this->t('nsta');
        $NEND = $this->t('nend');
        $E = $this->INENDT;
        $R = $this->WK1_RYO;

        if ($E < $AEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1], $this->WK1_JKN);
            $this->ENJKN_5_SEC();
            $this->WK2_RYOKIN = VbMath::cint(floor(VbMath::cint($this->en($this->WK1_JKN))));
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E === $AEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1], $this->WK1_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN;
        }
        if ($E > $AEND && $E <= $PSTA) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $AEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1], $this->WK1_JKN + $this->WK2_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN;
        }
        if ($E > $PSTA && $E < $PEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $AEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1] + $R[2], $this->WK1_JKN);
            $this->WK2_RYOKIN = $this->ryo($R[1], $this->WK1_JKN + $this->WK2_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E === $PEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1] + $R[2], $this->WK1_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN;
        }
        if ($E > $PEND && $E <= $NSTA) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1] + $R[2], $this->WK1_JKN + $this->WK2_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN;
        }
        if ($E > $NSTA && $E < $NEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1] + $R[2], $this->WK1_JKN + $this->WK2_JKN);
            $this->WK2_RYOKIN = $this->ryo($R[4], $this->WK1_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E === $NEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[4], $this->WK1_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN;
        }
        if ($E > $NEND) {
            $this->WK2_STAT = $ASTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $NEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[4], $this->WK1_JKN + $this->WK2_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN;
        }
    }

    // 諸室：開始が午前の途中
    private function PATAN2_SEC(): void
    {
        $ASTA = $this->t('asta');
        $AEND = $this->t('aend');
        $PSTA = $this->t('psta');
        $PEND = $this->t('pend');
        $NSTA = $this->t('nsta');
        $NEND = $this->t('nend');
        $E = $this->INENDT;
        $R = $this->WK1_RYO;
        $onlyEn = fn () => VbMath::cint(floor(VbMath::cint($this->en($this->WK1_JKN))));

        if ($E > $ASTA && $E < $AEND) {
            $this->ENJKN_5_SEC();
            $this->WK1_RYOKIN = $onlyEn();
            $this->OUTSKHRYO = $R[1] < $this->WK1_RYOKIN ? $R[1] : $this->WK1_RYOKIN;
        }
        if ($E >= $AEND && $E <= $PSTA) {
            $this->WK2_ENDT = $AEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1], $this->WK2_JKN);
            $this->ENJKN_5_SEC();
            $this->WK2_RYOKIN = $onlyEn();
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E > $PSTA && $E < $PEND) {
            $this->WK2_ENDT = $AEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1], $this->WK2_JKN);
            $this->WK2_RYOKIN = $R[1] + $R[2];
            $this->ENJKN_5_SEC();
            $this->WK3_RYOKIN = $onlyEn();
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK4_RYOKIN = $this->ryo($R[2], $this->WK1_JKN);
            [$w1, $w2, $w3, $w4] = [$this->WK1_RYOKIN, $this->WK2_RYOKIN, $this->WK3_RYOKIN, $this->WK4_RYOKIN];
            if ($w1 <= $w2 && $w1 <= $w3 && $w1 <= $w4) {
                $this->OUTSKHRYO = $w1;
            }
            if ($w2 <= $w1 && $w2 <= $w3 && $w2 <= $w4) {
                $this->OUTSKHRYO = $w2;
            }
            if ($w3 <= $w1 && $w3 <= $w2 && $w3 <= $w4) {
                $this->OUTSKHRYO = $w3;
            }
            if ($w4 <= $w1 && $w4 <= $w2 && $w4 <= $w3) {
                $this->OUTSKHRYO = $w4;
            }
        }
        if ($E === $PEND) {
            $this->WK1_RYOKIN = $R[1] + $R[2];
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_RYOKIN = $this->ryo($R[2], $this->WK1_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E > $PEND && $E <= $NSTA) {
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1] + $R[2], $this->WK2_JKN);
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK3_JKN = $this->WK1_JKN + $this->WK2_JKN;
            // VB 3578：10円未満を切り捨てていない
            $this->WK2_RYOKIN = self::cf($R[2] + ($this->WK1_ENRYO * ($this->WK3_JKN / 30)));
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E > $NSTA && $E <= $NEND) {
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[1] + $R[2], $this->WK2_JKN);
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_RYOKIN = $this->ryo($R[2] + $R[3], $this->WK1_JKN);
            $this->WK3_RYOKIN = $this->ryo($R[2], $this->WK1_JKN + $this->WK2_JKN);
            [$z, $w1, $w2, $w3] = [$R[4], $this->WK1_RYOKIN, $this->WK2_RYOKIN, $this->WK3_RYOKIN];
            if ($z <= $w1 && $z <= $w2 && $z <= $w3) {
                $this->OUTSKHRYO = $z;
            }
            if ($w1 <= $z && $w1 <= $w2 && $w1 <= $w3) {
                $this->OUTSKHRYO = $w1;
            }
            if ($w2 <= $z && $w2 <= $w1 && $w2 <= $w3) {
                $this->OUTSKHRYO = $w2;
            }
            if ($w3 <= $z && $w3 <= $w1 && $w3 <= $w2) {
                $this->OUTSKHRYO = $w3;
            }
        }
        if ($E === $NEND) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[2] + $R[3], $this->WK1_JKN);
            $this->OUTSKHRYO = $R[4] < $this->WK1_RYOKIN ? $R[4] : $this->WK1_RYOKIN;
        }
        if ($E > $NEND) {
            $this->WK2_ENDT = $NEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[4], $this->WK2_JKN);
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_RYOKIN = $this->ryo($R[2] + $R[3], $this->WK1_JKN + $this->WK2_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
    }

    // 諸室：開始が午後の途中（午前の終わり以後）
    private function PATAN3_SEC(): void
    {
        $AEND = $this->t('aend');
        $PSTA = $this->t('psta');
        $PEND = $this->t('pend');
        $NSTA = $this->t('nsta');
        $NEND = $this->t('nend');
        $E = $this->INENDT;
        $R = $this->WK1_RYO;

        if ($E >= $AEND && $E < $PEND) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[2], $this->WK1_JKN);
            $this->ENJKN_5_SEC();
            $this->WK2_RYOKIN = VbMath::cint(floor(VbMath::cint($this->en($this->WK1_JKN))));
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E >= $PEND && $E <= $NSTA) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[2], $this->WK1_JKN + $this->WK2_JKN);
            $this->ENJKN_5_SEC();
            $this->WK2_RYOKIN = $this->WK1_ENRYO * $this->WK1_JKN; // VB 3708（30分単位にしていない）
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($E > $NSTA && $E < $NEND) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[2] + $R[3], $this->WK1_JKN);
            $this->WK2_ENDT = $PEND;
            $this->ENJKN_4_SEC();
            $this->WK2_RYOKIN = $this->ryo($R[2], $this->WK1_JKN + $this->WK2_JKN);
            $this->WK2_STAT = $NSTA;
            $this->ENJKN_3_SEC();
            $this->WK3_RYOKIN = $this->ryo($R[3], $this->WK1_JKN);
            [$w1, $w2, $w3] = [$this->WK1_RYOKIN, $this->WK2_RYOKIN, $this->WK3_RYOKIN];
            if ($w1 <= $w2 && $w1 <= $w3) {
                $this->OUTSKHRYO = $w1;
            }
            if ($w2 <= $w1 && $w2 <= $w3) {
                $this->OUTSKHRYO = $w2;
            }
            if ($w3 <= $w1 && $w3 <= $w2) {
                $this->OUTSKHRYO = $w3;
            }
        }
        if ($E >= $NEND) {
            $this->WK2_STAT = $PSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $NEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[2] + $R[3], $this->WK1_JKN + $this->WK2_JKN);
            $this->WK2_STAT = $NSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $NEND;
            $this->ENJKN_4_SEC();
            $this->WK2_RYOKIN = $this->ryo($R[3], $this->WK1_JKN + $this->WK2_JKN);
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
    }

    // 諸室：開始が夜間の途中（午後の終わり以後）
    private function PATAN4_SEC(): void
    {
        $PEND = $this->t('pend');
        $NSTA = $this->t('nsta');
        $NEND = $this->t('nend');
        $R = $this->WK1_RYO;

        if ($this->INSTAT >= $PEND && $this->INENDT < $NEND) {
            $this->WK2_STAT = $NSTA;
            $this->ENJKN_3_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[3], $this->WK1_JKN);
            $this->ENJKN_5_SEC();
            $this->WK2_RYOKIN = VbMath::cint(floor(VbMath::cint($this->en($this->WK1_JKN))));
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
        if ($this->INENDT >= $NEND) {
            $this->WK2_STAT = $NSTA;
            $this->ENJKN_3_SEC();
            $this->WK2_ENDT = $NEND;
            $this->ENJKN_4_SEC();
            $this->WK1_RYOKIN = $this->ryo($R[3], $this->WK1_JKN + $this->WK2_JKN);
            $this->ENJKN_5_SEC();
            $this->WK2_RYOKIN = VbMath::cint(floor(VbMath::cint($this->en($this->WK1_JKN))));
            $this->OUTSKHRYO = $this->WK1_RYOKIN < $this->WK2_RYOKIN ? $this->WK1_RYOKIN : $this->WK2_RYOKIN;
        }
    }

    // ───────────── VB 3987 riritusAdd（延長料：営利・土日祝・リハ単独、30分単位、10円未満切り捨て、減免） ─────────────
    private function riritusAdd(int $j1, int $j2 = 0): int
    {
        try {
            $ritu = ($this->WK1_ERITU / 100.0) * ($this->WK1_KRITU / 100.0) * ($this->WK1_RIHAT / 100.0);
            $cnt = intdiv($j1 + $j2, 30);
            $enryo = (float) ($this->WK1_ENRYO * $cnt);
            $ryokin = (float) (intdiv(VbMath::cint(VbMath::fix($enryo * $ritu)), 10) * 10);

            return VbMath::cint(VbMath::fix($ryokin) * ($this->WK1_GENMRI / 100.0));
        } catch (Throwable) {
            return 0;
        }
    }
}
