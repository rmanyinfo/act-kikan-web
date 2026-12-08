<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

/**
 * No.8 施設予約の、ボタンの押せる・押せない
 *
 * 2026-12-08 ソース整理：No008ShisetuYoyakuController の buttons を、中身はそのままここに移した（コントローラは受けとる値の確認と呼ぶだけにする）。
 */
final class No008ButtonJotai
{
    /**
     * ボタンの押せる・押せない（現行 ReadYoyaku の最初の設定 → 段階ごと → 取消 → 収入確定 の順）
     *
     * @param  array<string, mixed>  $k
     * @param  array{n:int,mihac:int}  $sup
     * @return array<string, bool>
     */
    public static function buttons(array $k, string $label, bool $hasSyosai, bool $kakutei, array $sup): array
    {
        $d = trim((string) $k['dankai']);
        $b = [
            'btnTouroku' => true, 'btnYoyakuTorikesi' => false, 'btnTenkenTouroku' => true, 'btnHikikomi' => true, 'btnSSinp' => true,
            'btnPrtKeikaku' => false, 'btnPrtMoushikomi' => false, 'btnPrtKakunin' => false, 'btnPrtKKakunin' => false, 'btnPrtHenkou' => false,
            'btnChkEvent' => false, 'btnCancelMati' => true, 'btnNew' => true, 'btnPrtMitumori' => false, 'btnKokyakuSyokai' => true,
            'ChkKei1' => false, 'ChkKei2' => false, 'ChkMou1' => false, 'ChkMou2' => false, 'ChkUchi' => true, 'ChkUchiNo' => true,
            'numGenmenRate' => true, 'btnCanCyu' => true, 'btnHenkoRireki' => true, 'btnKokRead' => true, 'chkRieki' => true, 'btnBIKO' => false,
        ];
        // 段階の表示を決めるときに押せるようにしたもの（現行：表示の読み替えの中で Enabled = True）
        if ($label === '計画書到着待') {
            $b['ChkKei1'] = true;
        }
        if ($label === '計画書決裁中') {
            $b['ChkKei2'] = true;
        }
        if ($d === '3' && (int) $k['sinseb'] !== 0) {
            $b['ChkMou1'] = true;
        }
        $past = (int) $k['endymd'] <= (int) now()->format('Ymd');
        switch ($d) {
            case '1':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true, 'btnPrtKKakunin' => true]);
                if ($hasSyosai) {
                    $b['btnPrtKeikaku'] = true;
                    $b['btnPrtMoushikomi'] = true;
                }
                break;
            case '2':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true, 'btnPrtKKakunin' => true]);
                if ($hasSyosai) {
                    $b['btnPrtKeikaku'] = true;
                    if ((int) $k['jigyob'] !== 0) {
                        $b['ChkKei1'] = true;
                        $b['ChkKei2'] = true;
                        if ((int) $k['jksflg'] === 1) {
                            $b['btnPrtMoushikomi'] = true;
                        }
                    }
                }
                break;
            case '3':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true, 'btnPrtKKakunin' => true]);
                if ($hasSyosai) {
                    $b = array_merge($b, ['btnPrtKeikaku' => true, 'ChkKei1' => true, 'ChkKei2' => true]);
                }
                $b['btnPrtMoushikomi'] = true;
                if ((int) $k['sinseb'] !== 0) {
                    $b['ChkMou1'] = true;
                    if ((int) $k['ymcflg'] === 1) {
                        $b['btnPrtKakunin'] = true;
                    }
                }
                break;
            case '4':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true,
                    'btnPrtKKakunin' => true, 'btnPrtHenkou' => true, 'btnChkEvent' => $past]);
                if ($hasSyosai) {
                    $b = array_merge($b, ['btnPrtKeikaku' => true, 'ChkKei1' => true, 'ChkKei2' => true]);
                }
                $b = array_merge($b, ['btnPrtMoushikomi' => true, 'ChkMou1' => true, 'ChkMou2' => true, 'btnPrtKakunin' => true]);
                break;
            case '5':
                $b = array_merge($b, ['btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtKKakunin' => true, 'btnPrtHenkou' => true,
                    'btnChkEvent' => $past, 'btnPrtMitumori' => true]);
                break;
            case '7':
                $b = array_merge($b, ['btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => false]);
                break;
            case '8':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtKKakunin' => true]);
                break;
            case '9':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnHikikomi' => false, 'btnTouroku' => false]);
                break;
            case 'A':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false]);
                break;
            case 'H':
                $b = array_merge($b, ['btnTenkenTouroku' => false, 'btnYoyakuTorikesi' => true, 'btnTouroku' => false]);
                break;
        }
        // 打合の済み・不要（現行 uchiflg）
        if ((int) $k['uchiflg'] === 1) {
            $b['ChkUchiNo'] = false;
        } elseif ((int) $k['uchiflg'] === 2) {
            $b['ChkUchi'] = false;
        }
        // 市負担適用ありは顧客の読込・公益を押せない
        if ((int) $k['tekiflg'] === 1) {
            $b['btnKokRead'] = false;
            $b['chkRieki'] = false;
        }
        if ((int) $k['torflg'] !== 0) {
            $b['btnNew'] = false;
            $b['btnKokyakuSyokai'] = false;
            $b['btnBIKO'] = true;
        }
        if ($kakutei) {
            foreach (['btnTouroku', 'btnYoyakuTorikesi', 'btnTenkenTouroku', 'btnHikikomi', 'btnPrtKeikaku', 'btnPrtMoushikomi', 'btnPrtKakunin',
                'btnPrtKKakunin', 'ChkUchi', 'ChkUchiNo', 'btnPrtHenkou', 'btnKokyakuSyokai', 'btnNew', 'numGenmenRate', 'ChkKei1', 'ChkKei2', 'ChkMou1', 'ChkMou2'] as $n) {
                $b[$n] = false;
            }
            $b['btnChkEvent'] = true; // 現行 20140709：収入確定済でもイベント済みは押せる
            $b['btnBIKO'] = true;
        }
        // サポートサービス（現行 SShac_chk）
        $b['btnSShac'] = $sup['n'] > 0;
        if ($sup['n'] === 0 && $label === '取消済') {
            $b['btnSSinp'] = false;
        }
        // 事業計画変更・取消、ご利用変更・取消（出力済みなら押せる）
        $b['btnPrtKeikakuHT'] = (int) $k['jigyob'] !== 0;
        $b['btnHTMout'] = (int) $k['sinseb'] !== 0;

        return $b;
    }
}
