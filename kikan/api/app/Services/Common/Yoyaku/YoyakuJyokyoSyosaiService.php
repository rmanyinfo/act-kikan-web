<?php

declare(strict_types=1);

namespace App\Services\Common\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use RuntimeException;

/**
 * 予約状況のチェックと更新（予約詳細用）
 *
 * 現行 f_yoyakujyokyoDAO.CehckAndUpdateYoyakuJyokyo_SYOSAI（Act.DBAccess、2025-10-30「音規制（マスタ自動）を消さない」版）を
 * 1行ずつ写したもの。if の並び・比べる値・書く値は現行のまま（約1,900行の VB を、決まった書き方だけ機械で写し、残りを手で直した）。
 *   ・自分の予約の解除（その日・その部屋の時間帯1〜3、規制、キャンセル待ち、音楽工房 2001〜2007 の音規制）
 *   ・予約（$kaijyo=false）：時間帯の空きを確かめて「*」を入れる。埋まっていれば「予約が重複しました」で止める（ロールバック）
 *   ・隣接規制（会議室 3002・4005・5001、中ホール、大ホール、展示イベントホール）
 * 現行との違い：
 *   ・予約状況の行が無いときに追加する値（YoyakuSyosaiKoshinRepository::jyokyoWithInsert の説明）
 *   ・現行は失敗のメッセージを出して 7 を返し、呼ぶ側がロールバックしていた。Web版は KikanMessageException を投げてロールバックする
 *   ・現行の引数 vstrMHeyacd はこの関数の中で使っていないので受け取らない
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
class YoyakuJyokyoSyosaiService
{
    private int $today;

    public function __construct(private readonly YoyakuSyosaiKoshinRepository $repo)
    {
        $this->today = (int) date('Ymd');
    }

    /**
     * @param bool $kaijyo  true：解除 false：予約
     * @param bool $bunkatu true：分割部屋 false：単独部屋
     * @return int 0：正常（それ以外は現行の 7。Web版では起きない：失敗は例外）
     */
    public function check(int $taiymd, string $sisecd, string $heyacd, int $ynendo, int $yrenbn, int $yoyeda, bool $kaijyo, bool $bunkatu, int $torflg): int
    {
        return $this->run($taiymd, $sisecd, $heyacd, $ynendo, $yrenbn, $yoyeda, $kaijyo, $bunkatu, $torflg, false, '');
    }

    /**
     * 現行 f_yoyakujyokyoDAO.CehckAndUpdateYoyakuJyokyoTrn（施設予約 No.8 の登録で使う）
     *
     * 中身は CehckAndUpdateYoyakuJyokyo_SYOSAI と同じ並びで、次の3つだけが足されている（現行の2つの関数を突き合わせて確かめた）：
     *   ・初め：自分の予約が入っている時間帯（予約状況の yoyano1〜3）の規制マスタ（m_Kisei）の相手の部屋から、
     *           自分の予約で付けた音規制（o_jkisei = 1）を消す
     *   ・終わり1：予約詳細が音注意（otoflg = 1）なら、使う時間帯の規制マスタの相手の部屋から「音規制（マスタ自動）」を消す
     *   ・終わり2：予約（解除でない）で音注意なら、使う時間帯の規制マスタの相手の部屋に「音規制（マスタ自動）」を付け直す
     *             （分割部屋は、元の部屋が 0002・0004・1005・1006 のときだけ。1005・1006 は元の部屋の規制マスタを見る）
     * 現行は失敗しても 0 を返す所が無く（失敗は 7・8）、Web版は失敗を例外にしているので、戻り値は SYOSAI 版と同じ 0。
     * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
     *
     * @param string $mHeyacd 現行の vstrMHeyacd（分割部屋のときの元の部屋コード）
     */
    public function checkTrn(int $taiymd, string $sisecd, string $heyacd, int $ynendo, int $yrenbn, int $yoyeda, bool $kaijyo, bool $bunkatu, string $mHeyacd, int $torflg): int
    {
        return $this->run($taiymd, $sisecd, $heyacd, $ynendo, $yrenbn, $yoyeda, $kaijyo, $bunkatu, $torflg, true, $mHeyacd);
    }

    private function run(int $taiymd, string $sisecd, string $heyacd, int $ynendo, int $yrenbn, int $yoyeda, bool $kaijyo, bool $bunkatu, int $torflg, bool $trn, string $mHeyacd): int
    {
        $ret = 7;

        // 予約共通・予約詳細の取得
        $K = $this->repo->kyotu($ynendo, $yrenbn);
        $S = $this->repo->syosai($ynendo, $yrenbn, $yoyeda);
        if ($K === null || $S === null) {
            throw new RuntimeException('予約共通または予約詳細がありません');
        }
        // 予約状況の取得（現行はここで1回読み、下でもう1回読む）
        $J = [];
        if (! $this->readWithInsert($taiymd, $sisecd, $heyacd, $J)) {
            return $ret;
        }

        $yoyano = (int) (sprintf('%02d', (int) $S['ynendo']) . sprintf('%05d', (int) $S['yrenbn']));
        $yoyeda = (int) $S['yoyeda'];
        // 現行：音規制を消す前の datKisei（使っていない）は写さない
        if (! $this->readWithInsert($taiymd, $sisecd, $heyacd, $J)) {
            return $ret;
        }
        if ($trn) {
            // CehckAndUpdateYoyakuJyokyoTrn だけ：自分の予約で付けた音規制を、規制マスタの相手の部屋から消す
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $h) {
                if (($J["yoyano{$n}"] == $yoyano) && ($J["yoyeda{$n}"] == $yoyeda)) {
                    $this->trnOtoKaijyo($taiymd, $sisecd, $heyacd, $h, $yoyano, $yoyeda);
                }
            }
        }
        $bun = $this->repo->bunkatuheya($sisecd, $heyacd);
        $bunResult = $bun === null ? 1 : 0;
        // 解除 1：分割部屋なら、分けた部屋（1〜30）ごとに、自分の予約で付けた他部屋規制（c_ 〜）を使う時間帯の分だけ消す
        if ($bunResult == 0) {
            $buncd = '';
            for ($x = 1; $x <= 30; $x++) {
                $buncd = self::buncd($bun, $x);
                if ($buncd == "") {
                    continue;
                }
                if (! $this->readWithInsert($taiymd, $sisecd, $buncd, $J)) {
                    return $ret;
                }
                if ($S['siyouh1'] == "A" && $S['siyouh2'] == "") {
                    $J['c_yoyano2'] = 0;
                    $J['c_yoyeda2'] = 0;
                    $J['kisei2'] = "";
                    $J['kbiko2'] = "";
                    $J['jkisei2'] = 0;
                    if ($J['o_kisei2'] == "2" && $J['o_kbiko2'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano2'] = 0;
                        $J['o_c_yoyeda2'] = 0;
                        $J['o_kisei2'] = "";
                        $J['o_kbiko2'] = "";
                        $J['o_jkisei2'] = 0;
                    }
                }
                if ($S['siyouh1'] == "P" && $S['siyouh2'] == "") {
                    $J['c_yoyano1'] = 0;
                    $J['c_yoyeda1'] = 0;
                    $J['kisei1'] = "";
                    $J['kbiko1'] = "";
                    $J['jkisei1'] = 0;
                    $J['c_yoyano3'] = 0;
                    $J['c_yoyeda3'] = 0;
                    $J['kisei3'] = "";
                    $J['kbiko3'] = "";
                    $J['jkisei3'] = 0;
                    if ($J['o_kisei1'] == "2" && $J['o_kbiko1'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano1'] = 0;
                        $J['o_c_yoyeda1'] = 0;
                        $J['o_kisei1'] = "";
                        $J['o_kbiko1'] = "";
                        $J['o_jkisei1'] = 0;
                    }
                    if ($J['o_kisei3'] == "2" && $J['o_kbiko3'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano3'] = 0;
                        $J['o_c_yoyeda3'] = 0;
                        $J['o_kisei3'] = "";
                        $J['o_kbiko3'] = "";
                        $J['o_jkisei3'] = 0;
                    }
                }
                if ($S['siyouh1'] == "N" && $S['siyouh2'] == "") {
                    $J['c_yoyano2'] = 0;
                    $J['c_yoyeda2'] = 0;
                    $J['kisei2'] = "";
                    $J['kbiko2'] = "";
                    $J['jkisei2'] = 0;
                    if ($J['o_kisei2'] == "2" && $J['o_kbiko2'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano2'] = 0;
                        $J['o_c_yoyeda2'] = 0;
                        $J['o_kisei2'] = "";
                        $J['o_kbiko2'] = "";
                        $J['o_jkisei2'] = 0;
                    }
                }
                if ($S['siyouh1'] == "A" && $S['siyouh2'] == "P") {
                    $J['c_yoyano3'] = 0;
                    $J['c_yoyeda3'] = 0;
                    $J['kisei3'] = "";
                    $J['kbiko3'] = "";
                    $J['jkisei3'] = 0;
                    if ($J['o_kisei3'] == "2" && $J['o_kbiko3'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano3'] = 0;
                        $J['o_c_yoyeda3'] = 0;
                        $J['o_kisei3'] = "";
                        $J['o_kbiko3'] = "";
                        $J['o_jkisei3'] = 0;
                    }
                }
                if ($S['siyouh1'] == "A" && $S['siyouh2'] == "N") {
                    $J['c_yoyano2'] = 0;
                    $J['c_yoyeda2'] = 0;
                    $J['kisei2'] = "";
                    $J['kbiko2'] = "";
                    $J['jkisei2'] = 0;
                    if ($J['o_kisei2'] == "2" && $J['o_kbiko2'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano2'] = 0;
                        $J['o_c_yoyeda2'] = 0;
                        $J['o_kisei2'] = "";
                        $J['o_kbiko2'] = "";
                        $J['o_jkisei2'] = 0;
                    }
                }
                if ($S['siyouh1'] == "P" && $S['siyouh2'] == "N") {
                    $J['c_yoyano1'] = 0;
                    $J['c_yoyeda1'] = 0;
                    $J['kisei1'] = "";
                    $J['kbiko1'] = "";
                    $J['jkisei1'] = 0;
                    if ($J['o_kisei1'] == "2" && $J['o_kbiko1'] != "音規制（マスタ自動）") {
                        $J['o_c_yoyano1'] = 0;
                        $J['o_c_yoyeda1'] = 0;
                        $J['o_kisei1'] = "";
                        $J['o_kbiko1'] = "";
                        $J['o_jkisei1'] = 0;
                    }
                }
                if (! $this->updateJyokyo($J)) {
                    throw new KikanMessageException('他部屋規制', '登録できませんでした。');
                }
            }
        }
        // 解除 2：この部屋の時間帯 1（午前 A）が自分の予約なら空ける。付けた他部屋規制・音規制（マスタ自動は残す）も消す
        if (($J['yoyano1'] == $yoyano) && ($J['yoyeda1'] == $yoyeda)) {
            $J['yoyflg1'] = "";
            $J['yoyano1'] = 0;
            $J['yoyeda1'] = 0;
            $J['men1'] = 0;
            $J['aen1'] = 0;
            if ($torflg == 2) {
                $J['canc1'] = 0;
            }
            if (($J['c_yoyano2'] == $yoyano) && ($J['c_yoyeda2'] == $yoyeda) && ($J['jkisei2'] == 1)) {
                $J['c_yoyano2'] = 0;
                $J['c_yoyeda2'] = 0;
                $J['kisei2'] = "";
                $J['kbiko2'] = "";
                $J['jkisei2'] = 0;
                if ($torflg == 2) {
                    $J['canc2'] = 0;
                }
            }
            if (($J['o_c_yoyano2'] == $yoyano) && ($J['o_c_yoyeda2'] == $yoyeda) && ($J['o_jkisei2'] == 1) && $J['o_kisei2'] == "2" && $J['o_kbiko2'] != "音規制（マスタ自動）") {
                $J['o_c_yoyano2'] = 0;
                $J['o_c_yoyeda2'] = 0;
                $J['o_kisei2'] = "";
                $J['o_kbiko2'] = "";
                $J['o_jkisei2'] = 0;
            }
            if (! $this->updateJyokyo($J)) {
                return $ret;
            }
        }
        // 解除 2：時間帯 2（午後 P）も同じ
        if (($J['yoyano2'] == $yoyano) && ($J['yoyeda2'] == $yoyeda)) {
            $J['yoyflg2'] = "";
            $J['yoyano2'] = 0;
            $J['yoyeda2'] = 0;
            $J['men2'] = 0;
            $J['aen2'] = 0;
            if ($torflg == 2) {
                $J['canc2'] = 0;
            }
            if (($J['c_yoyano1'] == $yoyano) && ($J['c_yoyeda1'] == $yoyeda) && ($J['jkisei1'] == 1)) {
                $J['c_yoyano1'] = 0;
                $J['c_yoyeda1'] = 0;
                $J['kisei1'] = "";
                $J['kbiko1'] = "";
                $J['jkisei1'] = 0;
                if ($torflg == 2) {
                    $J['canc1'] = 0;
                }
            }
            if (($J['c_yoyano3'] == $yoyano) && ($J['c_yoyeda3'] == $yoyeda) && ($J['jkisei3'] == 1)) {
                $J['c_yoyano3'] = 0;
                $J['c_yoyeda3'] = 0;
                $J['kisei3'] = "";
                $J['kbiko3'] = "";
                $J['jkisei3'] = 0;
                if ($torflg == 2) {
                    $J['canc3'] = 0;
                }
            }
            if (($J['o_c_yoyano1'] == $yoyano) && ($J['o_c_yoyeda1'] == $yoyeda) && ($J['o_jkisei1'] == 1) && $J['o_kisei1'] == "2" && $J['o_kbiko1'] != "音規制（マスタ自動）") {
                $J['o_c_yoyano1'] = 0;
                $J['o_c_yoyeda1'] = 0;
                $J['o_kisei1'] = "";
                $J['o_kbiko1'] = "";
                $J['o_jkisei1'] = 0;
            }
            if (($J['o_c_yoyano3'] == $yoyano) && ($J['o_c_yoyeda3'] == $yoyeda) && ($J['o_jkisei3'] == 1) && $J['o_kisei3'] == "2" && $J['o_kbiko3'] != "音規制（マスタ自動）") {
                $J['o_c_yoyano3'] = 0;
                $J['o_c_yoyeda3'] = 0;
                $J['o_kisei3'] = "";
                $J['o_kbiko3'] = "";
                $J['o_jkisei3'] = 0;
            }
            if (! $this->updateJyokyo($J)) {
                return $ret;
            }
        }
        // 解除 2：時間帯 3（夜間 N）も同じ
        if (($J['yoyano3'] == $yoyano) && ($J['yoyeda3'] == $yoyeda)) {
            $J['yoyflg3'] = "";
            $J['yoyano3'] = 0;
            $J['yoyeda3'] = 0;
            $J['men3'] = 0;
            $J['aen3'] = 0;
            if ($torflg == 2) {
                $J['canc3'] = 0;
            }
            if (($J['c_yoyano2'] == $yoyano) && ($J['c_yoyeda2'] == $yoyeda) && ($J['jkisei2'] == 1)) {
                $J['c_yoyano2'] = 0;
                $J['c_yoyeda2'] = 0;
                $J['kisei2'] = "";
                $J['kbiko2'] = "";
                $J['jkisei2'] = 0;
                if ($torflg == 2) {
                    $J['canc2'] = 0;
                }
            }
            if (($J['o_c_yoyano2'] == $yoyano) && ($J['o_c_yoyeda2'] == $yoyeda) && ($J['o_jkisei2'] == 1) && $J['o_kisei2'] == "2" && $J['o_kbiko2'] != "音規制（マスタ自動）") {
                $J['o_c_yoyano2'] = 0;
                $J['o_c_yoyeda2'] = 0;
                $J['o_kisei2'] = "";
                $J['o_kbiko2'] = "";
                $J['o_jkisei2'] = 0;
            }
            if (! $this->updateJyokyo($J)) {
                return $ret;
            }
        }
        // 解除 3：分割部屋なら、分けた部屋ごとに、自分の予約（時間帯 1〜3）と付けた規制を空ける
        if ($bunResult == 0) {
            $buncd = '';
            $ONG = self::emptyJyokyo();
            for ($x = 1; $x <= 30; $x++) {
                $buncd = self::buncd($bun, $x);
                if ($buncd == "") {
                    continue;
                }
                if (! $this->readWithInsert($taiymd, $sisecd, $buncd, $ONG)) {
                    return $ret;
                }
                if (($ONG['yoyano1'] == $yoyano) && ($ONG['yoyeda1'] == $yoyeda)) {
                    $ONG['yoyflg1'] = "";
                    $ONG['yoyano1'] = 0;
                    $ONG['yoyeda1'] = 0;
                    $ONG['men1'] = 0;
                    $ONG['aen1'] = 0;
                    if (($ONG['c_yoyano2'] == $yoyano) && ($ONG['c_yoyeda2'] == $yoyeda) && ($ONG['jkisei2'] == 1)) {
                        $ONG['c_yoyano2'] = 0;
                        $ONG['c_yoyeda2'] = 0;
                        $ONG['kisei2'] = "";
                        $ONG['kbiko2'] = "";
                        $ONG['jkisei2'] = 0;
                    }
                    if (($ONG['o_c_yoyano2'] == $yoyano) && ($ONG['o_c_yoyeda2'] == $yoyeda) && ($ONG['o_jkisei2'] == 1) && $ONG['o_kisei2'] == "2" && $ONG['o_kbiko2'] != "音規制（マスタ自動）") {
                        $ONG['o_c_yoyano2'] = 0;
                        $ONG['o_c_yoyeda2'] = 0;
                        $ONG['o_kisei2'] = "";
                        $ONG['o_kbiko2'] = "";
                        $ONG['o_jkisei2'] = 0;
                    }
                    if (! $this->updateJyokyo($ONG)) {
                        return $ret;
                    }
                }
                if (($ONG['yoyano2'] == $yoyano) && ($ONG['yoyeda2'] == $yoyeda)) {
                    $ONG['yoyflg2'] = "";
                    $ONG['yoyano2'] = 0;
                    $ONG['yoyeda2'] = 0;
                    $ONG['men2'] = 0;
                    $ONG['aen2'] = 0;
                    if (($ONG['c_yoyano1'] == $yoyano) && ($ONG['c_yoyeda1'] == $yoyeda) && ($ONG['jkisei1'] == 1)) {
                        $ONG['c_yoyano1'] = 0;
                        $ONG['c_yoyeda1'] = 0;
                        $ONG['kisei1'] = "";
                        $ONG['kbiko1'] = "";
                        $ONG['jkisei1'] = 0;
                    }
                    if (($ONG['c_yoyano3'] == $yoyano) && ($ONG['c_yoyeda3'] == $yoyeda) && ($ONG['jkisei3'] == 1)) {
                        $ONG['c_yoyano3'] = 0;
                        $ONG['c_yoyeda3'] = 0;
                        $ONG['kisei3'] = "";
                        $ONG['kbiko3'] = "";
                        $ONG['jkisei3'] = 0;
                    }
                    if (($ONG['o_c_yoyano1'] == $yoyano) && ($ONG['o_c_yoyeda1'] == $yoyeda) && ($ONG['o_jkisei1'] == 1) && $ONG['o_kisei1'] == "2" && $ONG['o_kbiko1'] != "音規制（マスタ自動）") {
                        $ONG['o_c_yoyano1'] = 0;
                        $ONG['o_c_yoyeda1'] = 0;
                        $ONG['o_kisei1'] = "";
                        $ONG['o_kbiko1'] = "";
                        $ONG['o_jkisei1'] = 0;
                    }
                    if (($ONG['o_c_yoyano3'] == $yoyano) && ($ONG['o_c_yoyeda3'] == $yoyeda) && ($ONG['o_jkisei3'] == 1) && $ONG['o_kisei3'] == "2" && $ONG['o_kbiko3'] != "音規制（マスタ自動）") {
                        $ONG['o_c_yoyano3'] = 0;
                        $ONG['o_c_yoyeda3'] = 0;
                        $ONG['o_kisei3'] = "";
                        $ONG['o_kbiko3'] = "";
                        $ONG['o_jkisei3'] = 0;
                    }
                    if (! $this->updateJyokyo($ONG)) {
                        return $ret;
                    }
                }
                if (($ONG['yoyano3'] == $yoyano) && ($ONG['yoyeda3'] == $yoyeda)) {
                    $ONG['yoyflg3'] = "";
                    $ONG['yoyano3'] = 0;
                    $ONG['yoyeda3'] = 0;
                    $ONG['men3'] = 0;
                    $ONG['aen3'] = 0;
                    if (($ONG['c_yoyano2'] == $yoyano) && ($ONG['c_yoyeda2'] == $yoyeda) && ($ONG['jkisei2'] == 1)) {
                        $ONG['c_yoyano2'] = 0;
                        $ONG['c_yoyeda2'] = 0;
                        $ONG['kisei2'] = "";
                        $ONG['kbiko2'] = "";
                        $ONG['jkisei2'] = 0;
                    }
                    if (($ONG['o_c_yoyano2'] == $yoyano) && ($ONG['o_c_yoyeda2'] == $yoyeda) && ($ONG['o_jkisei2'] == 1) && $ONG['o_kisei2'] == "2" && $ONG['o_kbiko2'] != "音規制（マスタ自動）") {
                        $ONG['o_c_yoyano2'] = 0;
                        $ONG['o_c_yoyeda2'] = 0;
                        $ONG['o_kisei2'] = "";
                        $ONG['o_kbiko2'] = "";
                        $ONG['o_jkisei2'] = 0;
                    }
                    if (! $this->updateJyokyo($ONG)) {
                        return $ret;
                    }
                }
                if (! $this->updateJyokyo($ONG)) {
                    throw new KikanMessageException('他部屋規制', '登録できませんでした。');
                }
            }
        }
        // 解除 4：研修交流センター（21）の 2001（音楽工房ホール）なら、2001〜2007 から自分の予約で付けた規制・音規制（マスタ自動は残す）を消す
        if ($sisecd == "21" && $heyacd == "2001") {
            $ONG = self::emptyJyokyo();
            $Hkey = ["2001", "2002", "2003", "2004", "2005", "2006", "2007"];
            for ($i = 0; $i <= count($Hkey) - 1; $i++) {
                if (! $this->readWithInsert($taiymd, "21", $Hkey[$i], $ONG)) {
                    return $ret;
                }
                if ($ONG['c_yoyano1'] == $yoyano && $ONG['c_yoyeda1'] == $yoyeda && ($ONG['jkisei1'] == 1)) {
                    $ONG['c_yoyano1'] = 0;
                    $ONG['c_yoyeda1'] = 0;
                    $ONG['kisei1'] = "";
                    $ONG['kbiko1'] = "";
                    $ONG['jkisei1'] = 0;
                }
                if ($ONG['c_yoyano2'] == $yoyano && $ONG['c_yoyeda2'] == $yoyeda && ($ONG['jkisei2'] == 1)) {
                    $ONG['c_yoyano2'] = 0;
                    $ONG['c_yoyeda2'] = 0;
                    $ONG['kisei2'] = "";
                    $ONG['kbiko2'] = "";
                    $ONG['jkisei2'] = 0;
                }
                if ($ONG['c_yoyano3'] == $yoyano && $ONG['c_yoyeda3'] == $yoyeda && ($ONG['jkisei3'] == 1)) {
                    $ONG['c_yoyano3'] = 0;
                    $ONG['c_yoyeda3'] = 0;
                    $ONG['kisei3'] = "";
                    $ONG['kbiko3'] = "";
                    $ONG['jkisei3'] = 0;
                }
                if (($ONG['o_c_yoyano1'] == $yoyano) && ($ONG['o_c_yoyeda1'] == $yoyeda) && ($ONG['o_jkisei1'] == 1) && $ONG['o_kisei1'] == "2" && $ONG['o_kbiko1'] != "音規制（マスタ自動）") {
                    $ONG['o_c_yoyano1'] = 0;
                    $ONG['o_c_yoyeda1'] = 0;
                    $ONG['o_kisei1'] = "";
                    $ONG['o_kbiko1'] = "";
                    $ONG['o_jkisei1'] = 0;
                }
                if (($ONG['o_c_yoyano2'] == $yoyano) && ($ONG['o_c_yoyeda2'] == $yoyeda) && ($ONG['o_jkisei2'] == 1) && $ONG['o_kisei2'] == "2" && $ONG['o_kbiko2'] != "音規制（マスタ自動）") {
                    $ONG['o_c_yoyano2'] = 0;
                    $ONG['o_c_yoyeda2'] = 0;
                    $ONG['o_kisei2'] = "";
                    $ONG['o_kbiko2'] = "";
                    $ONG['o_jkisei2'] = 0;
                }
                if (($ONG['o_c_yoyano3'] == $yoyano) && ($ONG['o_c_yoyeda3'] == $yoyeda) && ($ONG['o_jkisei3'] == 1) && $ONG['o_kisei3'] == "2" && $ONG['o_kbiko3'] != "音規制（マスタ自動）") {
                    $ONG['o_c_yoyano3'] = 0;
                    $ONG['o_c_yoyeda3'] = 0;
                    $ONG['o_kisei3'] = "";
                    $ONG['o_kbiko3'] = "";
                    $ONG['o_jkisei3'] = 0;
                }
                if (! $this->updateJyokyo($ONG)) {
                    return $ret;
                }
            }
        }
        // ここから予約（解除でないとき）。使う時間帯（siyouh1・siyouh2）が空いていれば「*」と予約番号を入れる。自分以外の予約が入っていれば「予約が重複しました」で止める（ロールバック）
        if ($kaijyo == false) {
            // 午前（A）だけ → 時間帯 1
            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "") {
                if ($J['yoyflg1'] == "") {
                    $J['yoyflg1'] = "*";
                    $J['yoyano1'] = $yoyano;
                    $J['yoyeda1'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men1'] = 0;
                    } else {
                        $J['men1'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen1'] = 0;
                    } else {
                        $J['aen1'] = 1;
                    }
                    if ($J['c_yoyano2'] == 0) {
                        if ($sisecd == "03" && $K['dankai'] != "9") {
                            if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                if ($J['aen1'] == 1) {
                                    $J['c_yoyano2'] = $yoyano;
                                    $J['c_yoyeda2'] = $yoyeda;
                                    $J['kisei2'] = "1";
                                    $J['kbiko2'] = "コングレス隣接規制（午前予約）";
                                    $J['jkisei2'] = 1;
                                } else {
                                }
                            } else {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = "コングレス隣接規制（午前予約）";
                                $J['jkisei2'] = 1;
                            }
                        } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "中ホール隣接規制（午前予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "大ホール隣接規制（午前予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "展示イベントホール隣接規制（午前予約）";
                            $J['jkisei2'] = 1;
                        } else {
                        }
                    } else {
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano1'] == $yoyano) && ($J['yoyeda1'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 午後（P）だけ → 時間帯 2
            if ($S['siyouh1'] == "P" && $S['siyouh2'] == "") {
                if ($J['yoyflg2'] == "") {
                    $J['yoyflg2'] = "*";
                    $J['yoyano2'] = $yoyano;
                    $J['yoyeda2'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men2'] = 0;
                    } else {
                        $J['men2'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen2'] = 0;
                    } else {
                        $J['aen2'] = 1;
                    }
                    if ($sisecd == "03" && $K['dankai'] != "9") {
                        if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                            if ($J['men2'] == 1) {
                                if ($J['c_yoyano1'] == 0) {
                                    $J['c_yoyano1'] = $yoyano;
                                    $J['c_yoyeda1'] = $yoyeda;
                                    $J['kisei1'] = "1";
                                    $J['kbiko1'] = "コングレス隣接規制（午後予約）";
                                    $J['jkisei1'] = 1;
                                }
                            } else {
                            }
                            if ($J['aen2'] == 1) {
                                if ($J['c_yoyano3'] == 0) {
                                    $J['c_yoyano3'] = $yoyano;
                                    $J['c_yoyeda3'] = $yoyeda;
                                    $J['kisei3'] = "1";
                                    $J['kbiko3'] = "コングレス隣接規制（午後予約）";
                                    $J['jkisei3'] = 1;
                                }
                            } else {
                            }
                        } else {
                            if ($J['c_yoyano1'] == 0) {
                                $J['c_yoyano1'] = $yoyano;
                                $J['c_yoyeda1'] = $yoyeda;
                                $J['kisei1'] = "1";
                                $J['kbiko1'] = "コングレス隣接規制（午後予約）";
                                $J['jkisei1'] = 1;
                            }
                            if ($J['c_yoyano3'] == 0) {
                                $J['c_yoyano3'] = $yoyano;
                                $J['c_yoyeda3'] = $yoyeda;
                                $J['kisei3'] = "1";
                                $J['kbiko3'] = "コングレス隣接規制（午後予約）";
                                $J['jkisei3'] = 1;
                            }
                        }
                    } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                        if ($J['c_yoyano1'] == 0) {
                            $J['c_yoyano1'] = $yoyano;
                            $J['c_yoyeda1'] = $yoyeda;
                            $J['kisei1'] = "1";
                            $J['kbiko1'] = "中ホール隣接規制（午後予約）";
                            $J['jkisei1'] = 1;
                        }
                        if ($J['c_yoyano3'] == 0) {
                            $J['c_yoyano3'] = $yoyano;
                            $J['c_yoyeda3'] = $yoyeda;
                            $J['kisei3'] = "1";
                            $J['kbiko3'] = "中ホール隣接規制（午後予約）";
                            $J['jkisei3'] = 1;
                        }
                    } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                        if ($J['c_yoyano1'] == 0) {
                            $J['c_yoyano1'] = $yoyano;
                            $J['c_yoyeda1'] = $yoyeda;
                            $J['kisei1'] = "1";
                            $J['kbiko1'] = "大ホール隣接規制（午後予約）";
                            $J['jkisei1'] = 1;
                        }
                        if ($J['c_yoyano3'] == 0) {
                            $J['c_yoyano3'] = $yoyano;
                            $J['c_yoyeda3'] = $yoyeda;
                            $J['kisei3'] = "1";
                            $J['kbiko3'] = "大ホール隣接規制（午後予約）";
                            $J['jkisei3'] = 1;
                        }
                    } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                        if ($J['c_yoyano1'] == 0) {
                            $J['c_yoyano1'] = $yoyano;
                            $J['c_yoyeda1'] = $yoyeda;
                            $J['kisei1'] = "1";
                            $J['kbiko1'] = "展示イベントホール隣接規制（午後予約）";
                            $J['jkisei1'] = 1;
                        }
                        if ($J['c_yoyano3'] == 0) {
                            $J['c_yoyano3'] = $yoyano;
                            $J['c_yoyeda3'] = $yoyeda;
                            $J['kisei3'] = "1";
                            $J['kbiko3'] = "展示イベントホール隣接規制（午後予約）";
                            $J['jkisei3'] = 1;
                        }
                    } else {
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano2'] == $yoyano) && ($J['yoyeda2'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 夜間（N）だけ → 時間帯 3
            if ($S['siyouh1'] == "N" && $S['siyouh2'] == "") {
                if ($J['yoyflg3'] == "") {
                    $J['yoyflg3'] = "*";
                    $J['yoyano3'] = $yoyano;
                    $J['yoyeda3'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men3'] = 0;
                    } else {
                        $J['men3'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen3'] = 0;
                    } else {
                        $J['aen3'] = 1;
                    }
                    if ($J['c_yoyano2'] == 0) {
                        if ($sisecd == "03" && $K['dankai'] != "9") {
                            if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                if ($J['men3'] == 1) {
                                    $J['c_yoyano2'] = $yoyano;
                                    $J['c_yoyeda2'] = $yoyeda;
                                    $J['kisei2'] = "1";
                                    $J['kbiko2'] = "コングレス隣接規制（夜間予約）";
                                    $J['jkisei2'] = 1;
                                } else {
                                }
                            } else {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = "コングレス隣接規制（夜間予約）";
                                $J['jkisei2'] = 1;
                            }
                        } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "中ホール隣接規制（夜間予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "大ホール隣接規制（夜間予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "展示イベントホール隣接規制（夜間予約）";
                            $J['jkisei2'] = 1;
                        }
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano3'] == $yoyano) && ($J['yoyeda3'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 午前〜午後（A・P）→ 時間帯 1・2
            if (($S['siyouh1'] == "A" && $S['siyouh2'] == "P")) {
                if (($J['yoyflg1'] == "") && ($J['yoyflg2'] == "")) {
                    $J['yoyflg1'] = "*";
                    $J['yoyflg2'] = "*";
                    $J['yoyano1'] = $yoyano;
                    $J['yoyano2'] = $yoyano;
                    $J['yoyeda1'] = $yoyeda;
                    $J['yoyeda2'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men1'] = 0;
                    } else {
                        $J['men1'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen2'] = 0;
                    } else {
                        $J['aen2'] = 1;
                    }
                    if ($J['c_yoyano3'] == 0) {
                        if ($sisecd == "03" && $K['dankai'] != "9") {
                            if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                if ($J['aen2'] == 1) {
                                    $J['c_yoyano3'] = $yoyano;
                                    $J['c_yoyeda3'] = $yoyeda;
                                    $J['kisei3'] = "1";
                                    $J['kbiko3'] = "コングレス隣接規制（午前午後予約）";
                                    $J['jkisei3'] = 1;
                                } else {
                                }
                            } else {
                                $J['c_yoyano3'] = $yoyano;
                                $J['c_yoyeda3'] = $yoyeda;
                                $J['kisei3'] = "1";
                                $J['kbiko3'] = "コングレス隣接規制（午前午後予約）";
                                $J['jkisei3'] = 1;
                            }
                        } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                            $J['c_yoyano3'] = $yoyano;
                            $J['c_yoyeda3'] = $yoyeda;
                            $J['kisei3'] = "1";
                            $J['kbiko3'] = "中ホール隣接規制（午前午後予約）";
                            $J['jkisei3'] = 1;
                        } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                            $J['c_yoyano3'] = $yoyano;
                            $J['c_yoyeda3'] = $yoyeda;
                            $J['kisei3'] = "1";
                            $J['kbiko3'] = "大ホール隣接規制（午前午後予約）";
                            $J['jkisei3'] = 1;
                        } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                            $J['c_yoyano3'] = $yoyano;
                            $J['c_yoyeda3'] = $yoyeda;
                            $J['kisei3'] = "1";
                            $J['kbiko3'] = "展示イベントホール隣接規制（午前午後予約）";
                            $J['jkisei3'] = 1;
                        }
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano1'] == $yoyano) && ($J['yoyeda1'] == $yoyeda) && ($J['yoyano2'] == $yoyano) && ($J['yoyeda2'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 午後〜夜間（P・N）→ 時間帯 2・3
            if (($S['siyouh1'] == "P" && $S['siyouh2'] == "N")) {
                if (($J['yoyflg2'] == "") && ($J['yoyflg3'] == "")) {
                    $J['yoyflg2'] = "*";
                    $J['yoyflg3'] = "*";
                    $J['yoyano2'] = $yoyano;
                    $J['yoyano3'] = $yoyano;
                    $J['yoyeda2'] = $yoyeda;
                    $J['yoyeda3'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men2'] = 0;
                    } else {
                        $J['men2'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen3'] = 0;
                    } else {
                        $J['aen3'] = 1;
                    }
                    if ($J['c_yoyano1'] == 0) {
                        if ($sisecd == "03" && $K['dankai'] != "9") {
                            if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                if ($J['men2'] == 1) {
                                    $J['c_yoyano1'] = $yoyano;
                                    $J['c_yoyeda1'] = $yoyeda;
                                    $J['kisei1'] = "1";
                                    $J['kbiko1'] = "コングレス隣接規制（午後夜間予約）";
                                    $J['jkisei1'] = 1;
                                } else {
                                }
                            } else {
                                $J['c_yoyano1'] = $yoyano;
                                $J['c_yoyeda1'] = $yoyeda;
                                $J['kisei1'] = "1";
                                $J['kbiko1'] = "コングレス隣接規制（午後夜間予約）";
                                $J['jkisei1'] = 1;
                            }
                        } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                            $J['c_yoyano1'] = $yoyano;
                            $J['c_yoyeda1'] = $yoyeda;
                            $J['kisei1'] = "1";
                            $J['kbiko1'] = "中ホール隣接規制（午後夜間予約）";
                            $J['jkisei1'] = 1;
                        } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                            $J['c_yoyano1'] = $yoyano;
                            $J['c_yoyeda1'] = $yoyeda;
                            $J['kisei1'] = "1";
                            $J['kbiko1'] = "大ホール隣接規制（午後夜間予約）";
                            $J['jkisei1'] = 1;
                        } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                            $J['c_yoyano1'] = $yoyano;
                            $J['c_yoyeda1'] = $yoyeda;
                            $J['kisei1'] = "1";
                            $J['kbiko1'] = "展示イベントホール隣接規制（午後夜間予約）";
                            $J['jkisei1'] = 1;
                        }
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano2'] == $yoyano) && ($J['yoyeda2'] == $yoyeda) && ($J['yoyano3'] == $yoyano) && ($J['yoyeda3'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 午前と夜間（A・N）→ 時間帯 1・3（現行どおり、2 は入れない）
            if (($S['siyouh1'] == "A" && $S['siyouh2'] == "N")) {
                if (($J['yoyflg1'] == "") && ($J['yoyflg3'] == "")) {
                    $J['yoyflg1'] = "*";
                    $J['yoyflg3'] = "*";
                    $J['yoyano1'] = $yoyano;
                    $J['yoyano3'] = $yoyano;
                    $J['yoyeda1'] = $yoyeda;
                    $J['yoyeda3'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men1'] = 0;
                    } else {
                        $J['men1'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen3'] = 0;
                    } else {
                        $J['aen3'] = 1;
                    }
                    if ($J['c_yoyano2'] == 0) {
                        if ($sisecd == "03" && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "コングレス隣接規制（午前夜間予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "中ホール隣接規制（午前夜間予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "大ホール隣接規制（午前夜間予約）";
                            $J['jkisei2'] = 1;
                        } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                            $J['c_yoyano2'] = $yoyano;
                            $J['c_yoyeda2'] = $yoyeda;
                            $J['kisei2'] = "1";
                            $J['kbiko2'] = "展示イベントホール隣接規制（午前夜間予約）";
                            $J['jkisei2'] = 1;
                        }
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano2'] == $yoyano) && ($J['yoyeda2'] == $yoyeda) && ($J['yoyano3'] == $yoyano) && ($J['yoyeda3'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 全日（Z）→ 時間帯 1・2・3
            if (($S['siyouh1'] == "Z" && $S['siyouh2'] == "")) {
                if (($J['yoyflg1'] == "") && ($J['yoyflg2'] == "") && ($J['yoyflg3'] == "")) {
                    $J['yoyflg1'] = "*";
                    $J['yoyflg2'] = "*";
                    $J['yoyflg3'] = "*";
                    $J['yoyano1'] = $yoyano;
                    $J['yoyano2'] = $yoyano;
                    $J['yoyano3'] = $yoyano;
                    $J['yoyeda1'] = $yoyeda;
                    $J['yoyeda2'] = $yoyeda;
                    $J['yoyeda3'] = $yoyeda;
                    if ($S['enchob'] == 0) {
                        $J['men1'] = 0;
                    } else {
                        $J['men1'] = 1;
                    }
                    if ($S['enchoa'] == 0) {
                        $J['aen3'] = 0;
                    } else {
                        $J['aen3'] = 1;
                    }
                    if (! $this->updateJyokyo($J)) {
                        return $ret;
                    }
                } else {
                    if (($J['yoyano1'] == $yoyano) && ($J['yoyeda1'] == $yoyeda) && ($J['yoyano2'] == $yoyano) && ($J['yoyeda2'] == $yoyeda) && ($J['yoyano3'] == $yoyano) && ($J['yoyeda3'] == $yoyeda)) {
                    } else {
                        throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                    }
                }
            }
            // 予約 2：分割部屋なら、分けた部屋ごとにも、使う時間帯に「*」と予約番号を入れる（時間帯の分け方は上と同じ並び）
            if ($bunResult == 0) {
                $buncd = '';
                $ONG = self::emptyJyokyo();
                for ($x = 1; $x <= 30; $x++) {
                    $buncd = self::buncd($bun, $x);
                    if ($buncd == "") {
                        continue;
                    }
                    if (! $this->readWithInsert($taiymd, $sisecd, $buncd, $ONG)) {
                        return $ret;
                    }
                    if ($S['siyouh1'] == "A" && $S['siyouh2'] == "") {
                        if ($ONG['yoyflg1'] == "") {
                            $ONG['yoyflg1'] = "*";
                            $ONG['yoyano1'] = $yoyano;
                            $ONG['yoyeda1'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men1'] = 0;
                            } else {
                                $ONG['men1'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen1'] = 0;
                            } else {
                                $ONG['aen1'] = 1;
                            }
                            if ($ONG['c_yoyano2'] == 0) {
                                if ($sisecd == "03" && $K['dankai'] != "9") {
                                    if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                        if ($ONG['aen1'] == 1) {
                                            $ONG['c_yoyano2'] = $yoyano;
                                            $ONG['c_yoyeda2'] = $yoyeda;
                                            $ONG['kisei2'] = "1";
                                            $ONG['kbiko2'] = "コングレス隣接規制（午前予約）";
                                            $ONG['jkisei2'] = 1;
                                        } else {
                                        }
                                    } else {
                                        $ONG['c_yoyano2'] = $yoyano;
                                        $ONG['c_yoyeda2'] = $yoyeda;
                                        $ONG['kisei2'] = "1";
                                        $ONG['kbiko2'] = "コングレス隣接規制（午前予約）";
                                        $ONG['jkisei2'] = 1;
                                    }
                                } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "中ホール隣接規制（午前予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "大ホール隣接規制（午前予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "展示イベントホール隣接規制（午前予約）";
                                    $ONG['jkisei2'] = 1;
                                } else {
                                }
                            } else {
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano1'] == $yoyano) && ($ONG['yoyeda1'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                    if ($S['siyouh1'] == "P" && $S['siyouh2'] == "") {
                        if ($ONG['yoyflg2'] == "") {
                            $ONG['yoyflg2'] = "*";
                            $ONG['yoyano2'] = $yoyano;
                            $ONG['yoyeda2'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men2'] = 0;
                            } else {
                                $ONG['men2'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen2'] = 0;
                            } else {
                                $ONG['aen2'] = 1;
                            }
                            if ($sisecd == "03" && $K['dankai'] != "9") {
                                if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                    if ($ONG['men2'] == 1) {
                                        if ($ONG['c_yoyano1'] == 0) {
                                            $ONG['c_yoyano1'] = $yoyano;
                                            $ONG['c_yoyeda1'] = $yoyeda;
                                            $ONG['kisei1'] = "1";
                                            $ONG['kbiko1'] = "コングレス隣接規制（午後予約）";
                                            $ONG['jkisei1'] = 1;
                                        }
                                    } else {
                                    }
                                    if ($ONG['aen2'] == 1) {
                                        if ($ONG['c_yoyano3'] == 0) {
                                            $ONG['c_yoyano3'] = $yoyano;
                                            $ONG['c_yoyeda3'] = $yoyeda;
                                            $ONG['kisei3'] = "1";
                                            $ONG['kbiko3'] = "コングレス隣接規制（午後予約）";
                                            $ONG['jkisei3'] = 1;
                                        }
                                    } else {
                                    }
                                } else {
                                    if ($ONG['c_yoyano1'] == 0) {
                                        $ONG['c_yoyano1'] = $yoyano;
                                        $ONG['c_yoyeda1'] = $yoyeda;
                                        $ONG['kisei1'] = "1";
                                        $ONG['kbiko1'] = "コングレス隣接規制（午後予約）";
                                        $ONG['jkisei1'] = 1;
                                    }
                                    if ($ONG['c_yoyano3'] == 0) {
                                        $ONG['c_yoyano3'] = $yoyano;
                                        $ONG['c_yoyeda3'] = $yoyeda;
                                        $ONG['kisei3'] = "1";
                                        $ONG['kbiko3'] = "コングレス隣接規制（午後予約）";
                                        $ONG['jkisei3'] = 1;
                                    }
                                }
                            } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                                if ($ONG['c_yoyano1'] == 0) {
                                    $ONG['c_yoyano1'] = $yoyano;
                                    $ONG['c_yoyeda1'] = $yoyeda;
                                    $ONG['kisei1'] = "1";
                                    $ONG['kbiko1'] = "中ホール隣接規制（午後予約）";
                                    $ONG['jkisei1'] = 1;
                                }
                                if ($ONG['c_yoyano3'] == 0) {
                                    $ONG['c_yoyano3'] = $yoyano;
                                    $ONG['c_yoyeda3'] = $yoyeda;
                                    $ONG['kisei3'] = "1";
                                    $ONG['kbiko3'] = "中ホール隣接規制（午後予約）";
                                    $ONG['jkisei3'] = 1;
                                }
                            } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                                if ($ONG['c_yoyano1'] == 0) {
                                    $ONG['c_yoyano1'] = $yoyano;
                                    $ONG['c_yoyeda1'] = $yoyeda;
                                    $ONG['kisei1'] = "1";
                                    $ONG['kbiko1'] = "大ホール隣接規制（午後予約）";
                                    $ONG['jkisei1'] = 1;
                                }
                                if ($ONG['c_yoyano3'] == 0) {
                                    $ONG['c_yoyano3'] = $yoyano;
                                    $ONG['c_yoyeda3'] = $yoyeda;
                                    $ONG['kisei3'] = "1";
                                    $ONG['kbiko3'] = "大ホール隣接規制（午後予約）";
                                    $ONG['jkisei3'] = 1;
                                }
                            } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                                if ($ONG['c_yoyano1'] == 0) {
                                    $ONG['c_yoyano1'] = $yoyano;
                                    $ONG['c_yoyeda1'] = $yoyeda;
                                    $ONG['kisei1'] = "1";
                                    $ONG['kbiko1'] = "展示イベントホール隣接規制（午後予約）";
                                    $ONG['jkisei1'] = 1;
                                }
                                if ($ONG['c_yoyano3'] == 0) {
                                    $ONG['c_yoyano3'] = $yoyano;
                                    $ONG['c_yoyeda3'] = $yoyeda;
                                    $ONG['kisei3'] = "1";
                                    $ONG['kbiko3'] = "展示イベントホール隣接規制（午後予約）";
                                    $ONG['jkisei3'] = 1;
                                }
                            } else {
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano2'] == $yoyano) && ($ONG['yoyeda2'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                    if ($S['siyouh1'] == "N" && $S['siyouh2'] == "") {
                        if ($ONG['yoyflg3'] == "") {
                            $ONG['yoyflg3'] = "*";
                            $ONG['yoyano3'] = $yoyano;
                            $ONG['yoyeda3'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men3'] = 0;
                            } else {
                                $ONG['men3'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen3'] = 0;
                            } else {
                                $ONG['aen3'] = 1;
                            }
                            if ($ONG['c_yoyano2'] == 0) {
                                if ($sisecd == "03" && $K['dankai'] != "9") {
                                    if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                        if ($ONG['men3'] == 1) {
                                            $ONG['c_yoyano2'] = $yoyano;
                                            $ONG['c_yoyeda2'] = $yoyeda;
                                            $ONG['kisei2'] = "1";
                                            $ONG['kbiko2'] = "コングレス隣接規制（夜間予約）";
                                            $ONG['jkisei2'] = 1;
                                        } else {
                                        }
                                    } else {
                                        $ONG['c_yoyano2'] = $yoyano;
                                        $ONG['c_yoyeda2'] = $yoyeda;
                                        $ONG['kisei2'] = "1";
                                        $ONG['kbiko2'] = "コングレス隣接規制（夜間予約）";
                                        $ONG['jkisei2'] = 1;
                                    }
                                } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "中ホール隣接規制（夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "大ホール隣接規制（夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "展示イベントホール隣接規制（夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                }
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano3'] == $yoyano) && ($ONG['yoyeda3'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                    if (($S['siyouh1'] == "A" && $S['siyouh2'] == "P")) {
                        if (($ONG['yoyflg1'] == "") && ($ONG['yoyflg2'] == "")) {
                            $ONG['yoyflg1'] = "*";
                            $ONG['yoyflg2'] = "*";
                            $ONG['yoyano1'] = $yoyano;
                            $ONG['yoyano2'] = $yoyano;
                            $ONG['yoyeda1'] = $yoyeda;
                            $ONG['yoyeda2'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men1'] = 0;
                            } else {
                                $ONG['men1'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen2'] = 0;
                            } else {
                                $ONG['aen2'] = 1;
                            }
                            if ($ONG['c_yoyano3'] == 0) {
                                if ($sisecd == "03" && $K['dankai'] != "9") {
                                    if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                        if ($ONG['aen2'] == 1) {
                                            $ONG['c_yoyano3'] = $yoyano;
                                            $ONG['c_yoyeda3'] = $yoyeda;
                                            $ONG['kisei3'] = "1";
                                            $ONG['kbiko3'] = "コングレス隣接規制（午前午後予約）";
                                            $ONG['jkisei3'] = 1;
                                        } else {
                                        }
                                    } else {
                                        $ONG['c_yoyano3'] = $yoyano;
                                        $ONG['c_yoyeda3'] = $yoyeda;
                                        $ONG['kisei3'] = "1";
                                        $ONG['kbiko3'] = "コングレス隣接規制（午前午後予約）";
                                        $ONG['jkisei3'] = 1;
                                    }
                                } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                                    $ONG['c_yoyano3'] = $yoyano;
                                    $ONG['c_yoyeda3'] = $yoyeda;
                                    $ONG['kisei3'] = "1";
                                    $ONG['kbiko3'] = "中ホール隣接規制（午前午後予約）";
                                    $ONG['jkisei3'] = 1;
                                } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano3'] = $yoyano;
                                    $ONG['c_yoyeda3'] = $yoyeda;
                                    $ONG['kisei3'] = "1";
                                    $ONG['kbiko3'] = "大ホール隣接規制（午前午後予約）";
                                    $ONG['jkisei3'] = 1;
                                } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano3'] = $yoyano;
                                    $ONG['c_yoyeda3'] = $yoyeda;
                                    $ONG['kisei3'] = "1";
                                    $ONG['kbiko3'] = "展示イベントホール隣接規制（午前午後予約）";
                                    $ONG['jkisei3'] = 1;
                                }
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano1'] == $yoyano) && ($ONG['yoyeda1'] == $yoyeda) && ($ONG['yoyano2'] == $yoyano) && ($ONG['yoyeda2'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                    if (($S['siyouh1'] == "P" && $S['siyouh2'] == "N")) {
                        if (($ONG['yoyflg2'] == "") && ($ONG['yoyflg3'] == "")) {
                            $ONG['yoyflg2'] = "*";
                            $ONG['yoyflg3'] = "*";
                            $ONG['yoyano2'] = $yoyano;
                            $ONG['yoyano3'] = $yoyano;
                            $ONG['yoyeda2'] = $yoyeda;
                            $ONG['yoyeda3'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men2'] = 0;
                            } else {
                                $ONG['men2'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen3'] = 0;
                            } else {
                                $ONG['aen3'] = 1;
                            }
                            if ($ONG['c_yoyano1'] == 0) {
                                if ($sisecd == "03" && $K['dankai'] != "9") {
                                    if (($heyacd == "3002" || $heyacd == "4005" || $heyacd == "5001") && $bunkatu == false) {
                                        if ($ONG['men2'] == 1) {
                                            $ONG['c_yoyano1'] = $yoyano;
                                            $ONG['c_yoyeda1'] = $yoyeda;
                                            $ONG['kisei1'] = "1";
                                            $ONG['kbiko1'] = "コングレス隣接規制（午後夜間予約）";
                                            $ONG['jkisei1'] = 1;
                                        } else {
                                        }
                                    } else {
                                        $ONG['c_yoyano1'] = $yoyano;
                                        $ONG['c_yoyeda1'] = $yoyeda;
                                        $ONG['kisei1'] = "1";
                                        $ONG['kbiko1'] = "コングレス隣接規制（午後夜間予約）";
                                        $ONG['jkisei1'] = 1;
                                    }
                                } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                                    $ONG['c_yoyano1'] = $yoyano;
                                    $ONG['c_yoyeda1'] = $yoyeda;
                                    $ONG['kisei1'] = "1";
                                    $ONG['kbiko1'] = "中ホール隣接規制（午後夜間予約）";
                                    $ONG['jkisei1'] = 1;
                                } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano1'] = $yoyano;
                                    $ONG['c_yoyeda1'] = $yoyeda;
                                    $ONG['kisei1'] = "1";
                                    $ONG['kbiko1'] = "大ホール隣接規制（午後夜間予約）";
                                    $ONG['jkisei1'] = 1;
                                } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano1'] = $yoyano;
                                    $ONG['c_yoyeda1'] = $yoyeda;
                                    $ONG['kisei1'] = "1";
                                    $ONG['kbiko1'] = "展示イベントホール隣接規制（午後夜間予約）";
                                    $ONG['jkisei1'] = 1;
                                }
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano2'] == $yoyano) && ($ONG['yoyeda2'] == $yoyeda) && ($ONG['yoyano3'] == $yoyano) && ($ONG['yoyeda3'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                    if (($S['siyouh1'] == "A" && $S['siyouh2'] == "N")) {
                        if (($ONG['yoyflg1'] == "") && ($ONG['yoyflg3'] == "")) {
                            $ONG['yoyflg1'] = "*";
                            $ONG['yoyflg3'] = "*";
                            $ONG['yoyano1'] = $yoyano;
                            $ONG['yoyano3'] = $yoyano;
                            $ONG['yoyeda1'] = $yoyeda;
                            $ONG['yoyeda3'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men1'] = 0;
                            } else {
                                $ONG['men1'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen3'] = 0;
                            } else {
                                $ONG['aen3'] = 1;
                            }
                            if ($ONG['c_yoyano2'] == 0) {
                                if ($sisecd == "03" && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "コングレス隣接規制（午前夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "01" && $heyacd == "0001" && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "中ホール隣接規制（午前夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "02" && ($heyacd == "0002" || $heyacd == "0004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "大ホール隣接規制（午前夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                } elseif ($sisecd == "11" && ($heyacd == "1002" || $heyacd == "1003" || $heyacd == "1004") && $K['dankai'] != "9") {
                                    $ONG['c_yoyano2'] = $yoyano;
                                    $ONG['c_yoyeda2'] = $yoyeda;
                                    $ONG['kisei2'] = "1";
                                    $ONG['kbiko2'] = "展示イベントホール隣接規制（午前夜間予約）";
                                    $ONG['jkisei2'] = 1;
                                }
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano2'] == $yoyano) && ($ONG['yoyeda2'] == $yoyeda) && ($ONG['yoyano3'] == $yoyano) && ($ONG['yoyeda3'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                    if (($S['siyouh1'] == "Z" && $S['siyouh2'] == "")) {
                        if (($ONG['yoyflg1'] == "") && ($ONG['yoyflg2'] == "") && ($ONG['yoyflg3'] == "")) {
                            $ONG['yoyflg1'] = "*";
                            $ONG['yoyflg2'] = "*";
                            $ONG['yoyflg3'] = "*";
                            $ONG['yoyano1'] = $yoyano;
                            $ONG['yoyano2'] = $yoyano;
                            $ONG['yoyano3'] = $yoyano;
                            $ONG['yoyeda1'] = $yoyeda;
                            $ONG['yoyeda2'] = $yoyeda;
                            $ONG['yoyeda3'] = $yoyeda;
                            if ($S['enchob'] == 0) {
                                $ONG['men1'] = 0;
                            } else {
                                $ONG['men1'] = 1;
                            }
                            if ($S['enchoa'] == 0) {
                                $ONG['aen3'] = 0;
                            } else {
                                $ONG['aen3'] = 1;
                            }
                            if (! $this->updateJyokyo($ONG)) {
                                return $ret;
                            }
                        } else {
                            if (($ONG['yoyano1'] == $yoyano) && ($ONG['yoyeda1'] == $yoyeda) && ($ONG['yoyano2'] == $yoyano) && ($ONG['yoyeda2'] == $yoyeda) && ($ONG['yoyano3'] == $yoyano) && ($ONG['yoyeda3'] == $yoyeda)) {
                            } else {
                                throw new KikanMessageException('予約重複エラー', '予約が重複しました');
                            }
                        }
                    }
                }
            }
            // 予約 3：隣接規制（予約段階が 9 でないとき）。研修交流センター 2001 なら 2002〜2007 に、分割部屋なら分けた部屋ごとに、規制を付ける
            if ($K['dankai'] != "9") {
                if ($sisecd == "21" && $heyacd == "2001") {
                    $ONG = self::emptyJyokyo();
                    $Hkey = ["2002", "2003", "2004", "2005", "2006", "2007"];
                    for ($i = 0; $i <= count($Hkey) - 1; $i++) {
                        if (! $this->readWithInsert($taiymd, "21", $Hkey[$i], $ONG)) {
                            return $ret;
                        }
                        if ($ONG['c_yoyano1'] == 0 && ($S['siyouh1'] == "Z" || $S['siyouh1'] == "A" || $S['siyouh2'] == "A")) {
                            $ONG['c_yoyano1'] = $yoyano;
                            $ONG['c_yoyeda1'] = $yoyeda;
                            $ONG['kisei1'] = "1";
                            $ONG['kbiko1'] = "研修交流センター隣接規制（音楽工房ホール予約）";
                            $ONG['jkisei1'] = 1;
                        }
                        if ($ONG['c_yoyano2'] == 0 && ($S['siyouh1'] == "Z" || $S['siyouh1'] == "P" || $S['siyouh2'] == "P")) {
                            $ONG['c_yoyano2'] = $yoyano;
                            $ONG['c_yoyeda2'] = $yoyeda;
                            $ONG['kisei2'] = "1";
                            $ONG['kbiko2'] = "研修交流センター隣接規制（音楽工房ホール予約）";
                            $ONG['jkisei2'] = 1;
                        }
                        if ($ONG['c_yoyano3'] == 0 && ($S['siyouh1'] == "Z" || $S['siyouh1'] == "N" || $S['siyouh2'] == "N")) {
                            $ONG['c_yoyano3'] = $yoyano;
                            $ONG['c_yoyeda3'] = $yoyeda;
                            $ONG['kisei3'] = "1";
                            $ONG['kbiko3'] = "研修交流センター隣接規制（音楽工房ホール予約）";
                            $ONG['jkisei3'] = 1;
                        }
                        if (! $this->updateJyokyo($ONG)) {
                            return $ret;
                        }
                    }
                }
                // 分割部屋なら、分けた部屋ごとに隣接規制を付ける（備考の頭の名前は施設で決める）
                if ($bunResult == 0) {
                    $buncd = '';
                    for ($x = 1; $x <= 30; $x++) {
                        $buncd = self::buncd($bun, $x);
                        if ($buncd == "") {
                            continue;
                        }
                        if (! $this->readWithInsert($taiymd, $sisecd, $buncd, $J)) {
                            return $ret;
                        }
                        $sName = '';
                        if ($sisecd == "03") {
                            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "") {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei2'] = 1;
                            }
                            if ($S['siyouh1'] == "P" && $S['siyouh2'] == "") {
                                $J['c_yoyano1'] = $yoyano;
                                $J['c_yoyeda1'] = $yoyeda;
                                $J['kisei1'] = "1";
                                $J['kbiko1'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei1'] = 1;
                                $J['c_yoyano3'] = $yoyano;
                                $J['c_yoyeda3'] = $yoyeda;
                                $J['kisei3'] = "1";
                                $J['kbiko3'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei3'] = 1;
                            }
                            if ($S['siyouh1'] == "N" && $S['siyouh2'] == "") {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei2'] = 1;
                            }
                            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "P") {
                                $J['c_yoyano3'] = $yoyano;
                                $J['c_yoyeda3'] = $yoyeda;
                                $J['kisei3'] = "1";
                                $J['kbiko3'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei3'] = 1;
                            }
                            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "N") {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei2'] = 1;
                            }
                            if ($S['siyouh1'] == "P" && $S['siyouh2'] == "N") {
                                $J['c_yoyano1'] = $yoyano;
                                $J['c_yoyeda1'] = $yoyeda;
                                $J['kisei1'] = "1";
                                $J['kbiko1'] = "コングレス隣接規制（分割部屋）";
                                $J['jkisei1'] = 1;
                            }
                        } elseif ($sisecd == "01" || $sisecd == "02" || $sisecd == "11") {
                            switch ($sisecd) {
                                case "01": $sName = "中ホール"; break;
                                case "02": $sName = "大ホール"; break;
                                case "11": $sName = "展示イベントホール"; break;
                            }
                            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "") {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = $sName . "隣接規制（午前予約）";
                                $J['jkisei2'] = 1;
                            }
                            if ($S['siyouh1'] == "P" && $S['siyouh2'] == "") {
                                if ($J['c_yoyano1'] == 0) {
                                    $J['c_yoyano1'] = $yoyano;
                                    $J['c_yoyeda1'] = $yoyeda;
                                    $J['kisei1'] = "1";
                                    $J['kbiko1'] = $sName . "隣接規制（午後予約）";
                                    $J['jkisei1'] = 1;
                                }
                                if ($J['c_yoyano3'] == 0) {
                                    $J['c_yoyano3'] = $yoyano;
                                    $J['c_yoyeda3'] = $yoyeda;
                                    $J['kisei3'] = "1";
                                    $J['kbiko3'] = $sName . "隣接規制（午後予約）";
                                    $J['jkisei3'] = 1;
                                }
                            }
                            if ($S['siyouh1'] == "N" && $S['siyouh2'] == "") {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = $sName . "隣接規制（夜間予約）";
                                $J['jkisei2'] = 1;
                            }
                            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "P") {
                                $J['c_yoyano3'] = $yoyano;
                                $J['c_yoyeda3'] = $yoyeda;
                                $J['kisei3'] = "1";
                                $J['kbiko3'] = $sName . "隣接規制（午前午後予約）";
                                $J['jkisei3'] = 1;
                            }
                            if ($S['siyouh1'] == "A" && $S['siyouh2'] == "N") {
                                $J['c_yoyano2'] = $yoyano;
                                $J['c_yoyeda2'] = $yoyeda;
                                $J['kisei2'] = "1";
                                $J['kbiko2'] = $sName . "隣接規制（午前夜間予約）";
                                $J['jkisei2'] = 1;
                            }
                            if ($S['siyouh1'] == "P" && $S['siyouh2'] == "N") {
                                $J['c_yoyano1'] = $yoyano;
                                $J['c_yoyeda1'] = $yoyeda;
                                $J['kisei1'] = "1";
                                $J['kbiko1'] = $sName . "隣接規制（午後夜間予約）";
                                $J['jkisei1'] = 1;
                            }
                        } else {
                        }
                        if (! $this->updateJyokyo($J)) {
                            throw new KikanMessageException('他部屋規制', '登録できませんでした。');
                        }
                    }
                }
            }
        }

        if ($trn) {
            $this->trnOtoEnd($taiymd, $sisecd, $heyacd, $S, $yoyano, $yoyeda, $kaijyo, $bunkatu, $mHeyacd);
        }

        return 0;
    }

    /**
     * CehckAndUpdateYoyakuJyokyoTrn の初めの音規制の解除（その時間帯 $h の規制マスタの相手ごと。相手の時間帯の o_* が自分で o_jkisei = 1 なら消す）
     */
    private function trnOtoKaijyo(int $taiymd, string $sisecd, string $heyacd, string $h, int $yoyano, int $yoyeda): void
    {
        foreach ($this->repo->kiseiList($sisecd, $heyacd, $h) as $k) {
            $ONG = self::emptyJyokyo();
            $this->readWithInsert($taiymd, (string) $k['ksisecd'], (string) $k['kheyacd'], $ONG);
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $kh) {
                if ((string) $k['ksiyouh'] === $kh
                    && $ONG["o_c_yoyano{$n}"] == $yoyano && $ONG["o_c_yoyeda{$n}"] == $yoyeda && ($ONG["o_jkisei{$n}"] == 1)) {
                    $ONG["o_c_yoyano{$n}"] = 0;
                    $ONG["o_c_yoyeda{$n}"] = 0;
                    $ONG["o_kisei{$n}"] = '';
                    $ONG["o_kbiko{$n}"] = '';
                    $ONG["o_jkisei{$n}"] = 0;
                }
            }
            $this->updateJyokyo($ONG);
        }
    }

    /**
     * CehckAndUpdateYoyakuJyokyoTrn の終わりの「音規制（マスタ自動）」の消し・付け直し
     *
     * @param array<string, mixed> $S 予約詳細（関数の初めに読んだもの）
     */
    private function trnOtoEnd(int $taiymd, string $sisecd, string $heyacd, array $S, int $yoyano, int $yoyeda, bool $kaijyo, bool $bunkatu, string $mHeyacd): void
    {
        $uses = static fn (string $h): bool => $S['siyouh1'] == $h || $S['siyouh2'] == $h || $S['siyouh1'] == 'Z';
        $auto = '音規制（マスタ自動）';
        $J = [];
        if ((int) $S['otoflg'] === 1) {
            $this->readWithInsert($taiymd, $sisecd, $heyacd, $J);
            foreach (['A', 'P', 'N'] as $h) {
                if (! $uses($h)) {
                    continue;
                }
                foreach ($this->repo->kiseiList($sisecd, $heyacd, $h) as $k) {
                    $ONG = self::emptyJyokyo();
                    $this->readWithInsert($taiymd, (string) $k['ksisecd'], (string) $k['kheyacd'], $ONG);
                    for ($n = 1; $n <= 3; $n++) {
                        if ($ONG["o_c_yoyano{$n}"] == $yoyano && $ONG["o_c_yoyeda{$n}"] == $yoyeda && $ONG["o_kbiko{$n}"] == $auto) {
                            $ONG["o_c_yoyano{$n}"] = 0;
                            $ONG["o_c_yoyeda{$n}"] = 0;
                            $ONG["o_kisei{$n}"] = '';
                            $ONG["o_kbiko{$n}"] = '';
                            $ONG["o_jkisei{$n}"] = 0;
                        }
                    }
                    $this->updateJyokyo($ONG);
                }
            }
        }
        if ($kaijyo) {
            return;
        }
        if ((int) $S['otoflg'] === 1 && (! $bunkatu || in_array($mHeyacd, ['0002', '0004', '1005', '1006'], true))) {
            $this->readWithInsert($taiymd, $sisecd, $heyacd, $J);
            $heyacd2 = in_array($mHeyacd, ['1005', '1006'], true) ? $mHeyacd : $heyacd;
            foreach (['A', 'P', 'N'] as $h) {
                if (! $uses($h)) {
                    continue;
                }
                foreach ($this->repo->kiseiList($sisecd, $heyacd2, $h) as $k) {
                    $ONG = self::emptyJyokyo();
                    $this->readWithInsert($taiymd, (string) $k['ksisecd'], (string) $k['kheyacd'], $ONG);
                    foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $kh) {
                        if ((string) $k['ksiyouh'] === $kh && $ONG["o_c_yoyano{$n}"] == 0) {
                            $ONG["o_c_yoyano{$n}"] = $yoyano;
                            $ONG["o_c_yoyeda{$n}"] = $yoyeda;
                            $ONG["o_kisei{$n}"] = '2';
                            $ONG["o_kbiko{$n}"] = $auto;
                            $ONG["o_jkisei{$n}"] = 1;
                        }
                    }
                    $this->updateJyokyo($ONG);
                }
            }
        }
    }

    /**
     * 予約詳細（No.11）の「音注意」を押したときの音規制（マスタ自動）の付け・消し（現行 OTOKiseiAUTO_UPDATE・OTOKiseiAUTO_UPDATE_DELETE）
     *   付ける：分割でない部屋か、分割部屋で元の部屋が 0002・0004・1005・1006 のときだけ。使う時間帯ごとに、規制マスタの相手の部屋の
     *           o_*（その時間帯が空なら）に自分の予約と「音規制（マスタ自動）」を入れる（1005・1006 は元の部屋で規制マスタを引く）
     *   消す：使う時間帯ごとに、規制マスタの相手の部屋の o_* のうち、自分の予約で「音規制（マスタ自動）」のものを空にする
     *   現行どおり、時間帯は画面の使用時間帯（登録していなくても画面の値）で決める
     * 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」（No.11 の音注意で音規制をすぐ書いていなかった）
     */
    public function otoAuto(bool $on, int $taiymd, string $sisecd, string $heyacd, int $yoyano, int $yoyeda, string $siyouh1, string $siyouh2, bool $bunkatu, string $mHeyacd): void
    {
        $uses = static fn (string $h): bool => $siyouh1 === $h || $siyouh2 === $h || $siyouh1 === 'Z';
        $auto = '音規制（マスタ自動）';
        $J = [];
        if ($on) {
            if ($bunkatu && ! in_array($mHeyacd, ['0002', '0004', '1005', '1006'], true)) {
                return;
            }
            $this->readWithInsert($taiymd, $sisecd, $heyacd, $J);
            $heyacd2 = in_array($mHeyacd, ['1005', '1006'], true) ? $mHeyacd : $heyacd;
        } else {
            $this->readWithInsert($taiymd, $sisecd, $heyacd, $J);
            $heyacd2 = $heyacd;
        }
        foreach (['A', 'P', 'N'] as $h) {
            if (! $uses($h)) {
                continue;
            }
            foreach ($this->repo->kiseiList($sisecd, $heyacd2, $h) as $k) {
                $ONG = self::emptyJyokyo();
                $this->readWithInsert($taiymd, (string) $k['ksisecd'], (string) $k['kheyacd'], $ONG);
                foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $kh) {
                    if ($on) {
                        if ((string) $k['ksiyouh'] === $kh && $ONG["o_c_yoyano{$n}"] == 0) {
                            $ONG["o_c_yoyano{$n}"] = $yoyano;
                            $ONG["o_c_yoyeda{$n}"] = $yoyeda;
                            $ONG["o_kisei{$n}"] = '2';
                            $ONG["o_kbiko{$n}"] = $auto;
                            $ONG["o_jkisei{$n}"] = 1;
                        }
                    } elseif ($ONG["o_c_yoyano{$n}"] == $yoyano && $ONG["o_c_yoyeda{$n}"] == $yoyeda && $ONG["o_kbiko{$n}"] == $auto) {
                        $ONG["o_c_yoyano{$n}"] = 0;
                        $ONG["o_c_yoyeda{$n}"] = 0;
                        $ONG["o_kisei{$n}"] = '';
                        $ONG["o_kbiko{$n}"] = '';
                        $ONG["o_jkisei{$n}"] = 0;
                    }
                }
                $this->updateJyokyo($ONG);
            }
        }
    }
    /** 予約状況を読む（無ければ追加する）。現行 ReadYoyakuJyokyoWithInsertTrn（0 で成功） @param array<string, mixed> $out */
    private function readWithInsert(int $taiymd, string $sisecd, string $heyacd, array &$out): bool
    {
        $out = $this->repo->jyokyoWithInsert($taiymd, $sisecd, $heyacd, $this->today);

        return true;
    }

    /** 予約状況を書く。現行 UpdateYoyakuJyokyoTrn @param array<string, mixed> $j */
    private function updateJyokyo(array $j): bool
    {
        $this->repo->jyokyoUpdate($j);

        return true;
    }

    /** @return array<string, mixed> */
    private static function emptyJyokyo(): array
    {
        return YoyakuSyosaiKoshinRepository::emptyJyokyo();
    }

    /** 分割部屋の n 番目の部屋コード（現行 GetBuncd。無い列・null は ''） @param array<string, mixed>|null $bun */
    public static function buncd(?array $bun, int $n): string
    {
        if ($bun === null) {
            return '';
        }

        return (string) ($bun[sprintf('buncd%02d', $n)] ?? '');
    }
}
