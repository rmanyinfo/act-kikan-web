<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

use App\Services\Common\CellReport;

/**
 * No.34 Aゾーン冷暖房指示書（現行 Act.Zuizi.Reidanboshiji の ActZuiziReidansiji）の画面の値の入れ方と帳票の書き方
 *
 * 現行の SetData（読んだ予約を画面の欄に入れる）・Clear・SetColor・OutPutShori（帳票）を、行ごとにそのまま写したもの。
 * 欄の名前は現行の TextBox の名前（txtMoyonm1 など）。手で直さず、写しなおすときはまとめて作りなおす。
 * 2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」
 */
final class No034Reidanbo
{
    /** 現行 Clear：空にする欄（TextBox1） */
    public const CLEAR_EMPTY = [
        'txtMoyonm1', 'txtMoyonm2', 'txtMoyonm3', 'txtSiyouh1', 'txtSiyouh3', 'txtSiyouh5', 'txtSiyouh2', 'txtSiyouh4', 'txtSiyouh6', 'txtKibo1',
        'txtKibo2', 'txtKibo3', 'txtNinzu1', 'txtNinzu4', 'txtNinzu7', 'txtNinzu2', 'txtNinzu5', 'txtNinzu8', 'txtNinzu3', 'txtNinzu6',
        'txtNinzu9', 'txtBiko1', 'txtMoyonm4', 'txtMoyonm5', 'txtMoyonm6', 'txtSiyouh7', 'txtSiyouh9', 'txtSiyouh11', 'txtSiyouh8', 'txtSiyouh10',
        'txtSiyouh12', 'txtNinzu10', 'txtNinzu13', 'txtNinzu16', 'txtNinzu11', 'txtNinzu14', 'txtNinzu17', 'txtNinzu12', 'txtNinzu15', 'txtNinzu18',
        'txtBiko2', 'txtChui', 'txtBiko3', 'txtKion',
    ];

    /** 現行 Clear：「-」にする欄（TextBox2）。SetColor で空なら「-」にして桃色にする欄も同じ */
    public const CLEAR_DASH = [
        'txtRiyouh1', 'txtRiyouh2', 'txtRiyouh3', 'txtDaiheya1', 'txtDaiheya2', 'txtDaiheya3', 'txtDaiheya4', 'txtDaiheya5', 'txtDaiheya6', 'txtDaiheya7',
        'txtDaiheya8', 'txtDaiheya9', 'txtDaiheya10', 'txtDaiheya11', 'txtDaiheya12', 'txtDaiheya13', 'txtDaiheya14', 'txtDaiheya15', 'txtDaiheya16', 'txtDaiheya17',
        'txtDaiheya18', 'txtDaiheya19', 'txtDaiheya20', 'txtDaiheya21', 'txtDaiheya22', 'txtDaiheya23', 'txtDaiheya24', 'txtDaiheya25', 'txtDaiheya26', 'txtDaiheya27',
        'txtDaiheya28', 'txtDaiheya29', 'txtDaiheya30', 'txtDaiheya31', 'txtDaiheya32', 'txtDaiheya33', 'txtDaiheya34', 'txtDaiheya35', 'txtDaiheya36', 'txtDaiheya37',
        'txtDaiheya38', 'txtDaiheya39', 'txtDaiheya40', 'txtDaiheya41', 'txtDaiheya42', 'txtDaiheya43', 'txtDaiheya44', 'txtDaiheya45', 'txtDaiheya46', 'txtDaiheya47',
        'txtDaiheya48', 'txtDaiarea1', 'txtDaiarea2', 'txtDaiarea3', 'txtDaiarea4', 'txtDaiarea5', 'txtDaiarea6', 'txtDaiarea7', 'txtDaiarea8', 'txtDaiarea9',
        'txtDaiarea10', 'txtDaiarea11', 'txtDaiarea12', 'txtDaiarea13', 'txtDaiarea14', 'txtDaiarea15', 'txtDaiarea16', 'txtDaiarea17', 'txtDaiarea18', 'txtDaiarea19',
        'txtDaiarea20', 'txtDaiarea21', 'txtDaiarea22', 'txtDaiarea23', 'txtDaiarea24', 'txtDaiarea25', 'txtDaiarea26', 'txtDaiarea27', 'txtDaiarea28', 'txtDaiarea29',
        'txtDaiarea30', 'txtDaiarea31', 'txtDaiarea32', 'txtDaiarea33', 'txtDaiarea34', 'txtDaiarea35', 'txtDaiarea36', 'txtDaiarea37', 'txtDaiarea38', 'txtDaiarea39',
        'txtDaiarea40', 'txtDaiarea41', 'txtDaiarea42', 'txtDaiarea43', 'txtDaiarea44', 'txtDaiarea45', 'txtDaiarea46', 'txtDaiarea47', 'txtDaiarea48', 'txtRiyouh4',
        'txtRiyouh5', 'txtRiyouh6', 'txtChuheya1', 'txtChuheya2', 'txtChuheya3', 'txtChuheya4', 'txtChuheya5', 'txtChuheya6', 'txtChuheya7', 'txtChuheya8',
        'txtChuheya9', 'txtChuheya10', 'txtChuheya11', 'txtChuheya12', 'txtChuheya13', 'txtChuheya14', 'txtChuheya15', 'txtChuheya16', 'txtChuheya17', 'txtChuheya18',
        'txtChuheya19', 'txtChuheya20', 'txtChuheya21', 'txtChuheya22', 'txtChuheya23', 'txtChuheya24', 'txtChuheya25', 'txtChuheya26', 'txtChuheya27', 'txtChuheya28',
        'txtChuheya29', 'txtChuheya30', 'txtChuheya31', 'txtChuheya32', 'txtChuheya33', 'txtChuheya34', 'txtChuheya35', 'txtChuheya36', 'txtChuarea1', 'txtChuarea2',
        'txtChuarea3', 'txtChuarea4', 'txtChuarea5', 'txtChuarea6', 'txtChuarea7', 'txtChuarea8', 'txtChuarea9', 'txtChuarea10', 'txtChuarea11', 'txtChuarea12',
        'txtChuarea13', 'txtChuarea14', 'txtChuarea15', 'txtChuarea16', 'txtChuarea17', 'txtChuarea18', 'txtChuarea19', 'txtChuarea20', 'txtChuarea21', 'txtChuarea22',
        'txtChuarea23', 'txtChuarea24', 'txtChuarea25', 'txtChuarea26', 'txtChuarea27', 'txtChuarea28', 'txtChuarea29', 'txtChuarea30', 'txtChuarea31', 'txtChuarea32',
        'txtChuarea33', 'txtChuarea34', 'txtChuarea35', 'txtChuarea36', 'txtConheya1', 'txtConheya2', 'txtConheya3', 'txtConheya4', 'txtConheya5', 'txtConheya6',
        'txtConheya7', 'txtConheya8', 'txtConheya9', 'txtConheya10', 'txtConheya11', 'txtConheya12', 'txtConheya13', 'txtConheya14', 'txtConheya15', 'txtConheya16',
        'txtConheya17', 'txtConheya18', 'txtConheya19', 'txtConheya20', 'txtConheya21', 'txtConheya22', 'txtConheya23', 'txtConheya24', 'txtConheya25', 'txtConheya26',
        'txtConheya27', 'txtConheya28', 'txtConheya29', 'txtConheya30', 'txtConheya31', 'txtConheya32', 'txtConheya33', 'txtConheya34', 'txtConheya35', 'txtConheya36',
        'txtConheya37', 'txtConheya38', 'txtConheya39', 'txtConheya40', 'txtConheya41', 'txtConheya42', 'txtConheya43', 'txtConheya44', 'txtConheya45', 'txtConheya46',
        'txtConheya47', 'txtConheya48', 'txtConheya49', 'txtConheya50', 'txtConheya51',
    ];

    /** @return array<string, string> 現行 Clear のあとの欄の値 */
    public static function cleared(): array
    {
        return array_fill_keys(self::CLEAR_EMPTY, '') + array_fill_keys(self::CLEAR_DASH, '-');
    }

    /**
     * 現行 SetData：読んだ行（文字にしたもの）を順に欄へ入れる
     *
     * @param list<array<string, string>> $rows
     * @param array<string, string> $t 欄の値（Clear のあと）
     * @param array<string, bool> $v 出す印（LabelMark）
     */
    public static function setData(array $rows, array &$t, array &$v): void
    {
        $LargeHallcount = 1;
        $MediumHallcount = 1;
        foreach ($rows as $r) {
            if ($r['区分'] === '0') {
                // 区分 0：本番で使う部屋（ホール・会議室など。m_heya.syukbn）
                if ($r['施設コード'] === '02') {
                    // 施設 02：大ホール
                    if ($t['txtMoyonm1'] === '') {
                        $t['txtMoyonm1'] = $r['催事名'];
                        $t['txtSiyouh1'] = $r['時間帯1'];
                        $t['txtSiyouh2'] = $r['時間帯2'];
                        $t['txtNinzu1'] = $r['使用人数1'];
                        $t['txtNinzu2'] = $r['使用人数2'];
                        $t['txtNinzu3'] = $r['使用人数3'];
                        $t['txtRiyouh1'] = $r['入館時間'];
                        if ($r['部屋コード'] === '0002') {
                            // 部屋 0002：大ホール大規模
                            $t['txtKibo1'] = '大規模';
                            if ($LargeHallcount === 1) {
                                // 大ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea13'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea19'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea31'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea37'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea43'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea14'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea20'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea32'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea38'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea44'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea15'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea21'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea33'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea39'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea45'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($LargeHallcount === 2) {
                                // 大ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea16'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea22'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea34'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea40'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea46'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea17'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea23'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea35'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea41'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea47'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea18'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea24'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea36'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea42'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea48'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark1'] = true;
                                $v['LabelMark2'] = true;
                                $v['LabelMark3'] = true;
                                $v['LabelMark4'] = true;
                            }
                            $LargeHallcount += 1;
                        } elseif ($r['部屋コード'] === '0004') {
                            // 部屋 0004：大ホール中規模
                            $t['txtKibo1'] = '中規模';
                            if ($LargeHallcount === 1) {
                                // 大ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea31'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea32'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea33'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($LargeHallcount === 2) {
                                // 大ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea34'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea35'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea36'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark1'] = true;
                                $v['LabelMark2'] = true;
                            }
                            $LargeHallcount += 1;
                        }
                    } elseif ($t['txtMoyonm2'] === '') {
                        $t['txtMoyonm2'] = $r['催事名'];
                        $t['txtSiyouh3'] = $r['時間帯1'];
                        $t['txtSiyouh4'] = $r['時間帯2'];
                        $t['txtNinzu4'] = $r['使用人数1'];
                        $t['txtNinzu5'] = $r['使用人数2'];
                        $t['txtNinzu6'] = $r['使用人数3'];
                        $t['txtRiyouh2'] = $r['入館時間'];
                        if ($r['部屋コード'] === '0002') {
                            // 部屋 0002：大ホール大規模
                            $t['txtKibo1'] = '大規模';
                            if ($LargeHallcount === 1) {
                                // 大ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea13'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea19'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea31'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea37'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea43'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea14'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea20'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea32'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea38'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea44'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea15'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea21'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea33'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea39'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea45'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($LargeHallcount === 2) {
                                // 大ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea16'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea22'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea34'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea40'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea46'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea17'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea23'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea35'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea41'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea47'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea18'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea24'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea36'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea42'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea48'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark1'] = true;
                                $v['LabelMark2'] = true;
                                $v['LabelMark3'] = true;
                                $v['LabelMark4'] = true;
                            }
                            $LargeHallcount += 1;
                        } elseif ($r['部屋コード'] === '0004') {
                            // 部屋 0004：大ホール中規模
                            $t['txtKibo1'] = '中規模';
                            if ($LargeHallcount === 1) {
                                // 大ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea31'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea32'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea33'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($LargeHallcount === 2) {
                                // 大ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea34'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea35'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea36'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark1'] = true;
                                $v['LabelMark2'] = true;
                            }
                            $LargeHallcount += 1;
                        }
                    } elseif ($t['txtMoyonm3'] === '') {
                        $t['txtMoyonm3'] = $r['催事名'];
                        $t['txtSiyouh5'] = $r['時間帯1'];
                        $t['txtSiyouh6'] = $r['時間帯2'];
                        $t['txtNinzu7'] = $r['使用人数1'];
                        $t['txtNinzu8'] = $r['使用人数2'];
                        $t['txtNinzu9'] = $r['使用人数3'];
                        $t['txtRiyouh3'] = $r['入館時間'];
                        if ($r['部屋コード'] === '0002') {
                            // 部屋 0002：大ホール大規模
                            $t['txtKibo1'] = '大規模';
                            if ($LargeHallcount === 1) {
                                // 大ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea13'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea19'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea31'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea37'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea43'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea14'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea20'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea32'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea38'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea44'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea15'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea21'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea33'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea39'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea45'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($LargeHallcount === 2) {
                                // 大ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea16'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea22'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea34'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea40'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea46'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea17'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea23'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea35'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea41'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea47'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea18'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea24'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea36'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea42'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea48'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark1'] = true;
                                $v['LabelMark2'] = true;
                                $v['LabelMark3'] = true;
                                $v['LabelMark4'] = true;
                            }
                            $LargeHallcount += 1;
                        } elseif ($r['部屋コード'] === '0004') {
                            // 部屋 0004：大ホール中規模
                            $t['txtKibo1'] = '中規模';
                            if ($LargeHallcount === 1) {
                                // 大ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea31'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea32'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea33'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($LargeHallcount === 2) {
                                // 大ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtDaiarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtDaiarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtDaiarea34'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtDaiarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtDaiarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtDaiarea35'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtDaiarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtDaiarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtDaiarea36'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark1'] = true;
                                $v['LabelMark2'] = true;
                            }
                            $LargeHallcount += 1;
                        }
                    }
                    if ($r['部屋コード'] === '1001') {
                        // 部屋 1001：大ホールリハーサル室
                        if ($t['txtDaiheya1'] === '-') {
                            $t['txtDaiheya1'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya2'] === '-') {
                            $t['txtDaiheya2'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya3'] === '-') {
                            $t['txtDaiheya3'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2010') {
                        // 部屋 2010：大ホール楽屋１号室
                        if ($t['txtDaiheya4'] === '-') {
                            $t['txtDaiheya4'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya5'] === '-') {
                            $t['txtDaiheya5'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya6'] === '-') {
                            $t['txtDaiheya6'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2020') {
                        // 部屋 2020：大ホール楽屋２号室
                        if ($t['txtDaiheya7'] === '-') {
                            $t['txtDaiheya7'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya8'] === '-') {
                            $t['txtDaiheya8'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya9'] === '-') {
                            $t['txtDaiheya9'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2030') {
                        // 部屋 2030：大ホール楽屋３号室
                        if ($t['txtDaiheya10'] === '-') {
                            $t['txtDaiheya10'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya11'] === '-') {
                            $t['txtDaiheya11'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya12'] === '-') {
                            $t['txtDaiheya12'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2040') {
                        // 部屋 2040：大ホール楽屋４号室
                        if ($t['txtDaiheya13'] === '-') {
                            $t['txtDaiheya13'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya14'] === '-') {
                            $t['txtDaiheya14'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya15'] === '-') {
                            $t['txtDaiheya15'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2050') {
                        // 部屋 2050：大ホール楽屋５号室
                        if ($t['txtDaiheya16'] === '-') {
                            $t['txtDaiheya16'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya17'] === '-') {
                            $t['txtDaiheya17'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya18'] === '-') {
                            $t['txtDaiheya18'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2060') {
                        // 部屋 2060：大ホール楽屋６号室
                        if ($t['txtDaiheya19'] === '-') {
                            $t['txtDaiheya19'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya20'] === '-') {
                            $t['txtDaiheya20'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya21'] === '-') {
                            $t['txtDaiheya21'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2070') {
                        // 部屋 2070：大ホール楽屋７号室
                        if ($t['txtDaiheya22'] === '-') {
                            $t['txtDaiheya22'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya23'] === '-') {
                            $t['txtDaiheya23'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya24'] === '-') {
                            $t['txtDaiheya24'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2080') {
                        // 部屋 2080：大ホール楽屋８号室
                        if ($t['txtDaiheya25'] === '-') {
                            $t['txtDaiheya25'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya26'] === '-') {
                            $t['txtDaiheya26'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya27'] === '-') {
                            $t['txtDaiheya27'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2090') {
                        // 部屋 2090：大ホール楽屋９号室
                        if ($t['txtDaiheya28'] === '-') {
                            $t['txtDaiheya28'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya29'] === '-') {
                            $t['txtDaiheya29'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya30'] === '-') {
                            $t['txtDaiheya30'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2100') {
                        // 部屋 2100：大ホール楽屋１０号室
                        if ($t['txtDaiheya31'] === '-') {
                            $t['txtDaiheya31'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya32'] === '-') {
                            $t['txtDaiheya32'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya33'] === '-') {
                            $t['txtDaiheya33'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3001') {
                        // 部屋 3001：大ホール主催者事務室
                        if ($t['txtDaiheya37'] === '-') {
                            $t['txtDaiheya37'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya38'] === '-') {
                            $t['txtDaiheya38'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya39'] === '-') {
                            $t['txtDaiheya39'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3002') {
                        // 部屋 3002：大ホール楽屋事務室
                        if ($t['txtDaiheya34'] === '-') {
                            $t['txtDaiheya34'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya35'] === '-') {
                            $t['txtDaiheya35'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya36'] === '-') {
                            $t['txtDaiheya36'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3003') {
                        // 部屋 3003：衣装室
                        if ($t['txtDaiheya40'] === '-') {
                            $t['txtDaiheya40'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya41'] === '-') {
                            $t['txtDaiheya41'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya42'] === '-') {
                            $t['txtDaiheya42'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3004') {
                        // 部屋 3004：床山室
                        if ($t['txtDaiheya43'] === '-') {
                            $t['txtDaiheya43'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya44'] === '-') {
                            $t['txtDaiheya44'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya45'] === '-') {
                            $t['txtDaiheya45'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '1112') {
                        // 部屋 1112：スタッフ室２
                        if ($t['txtDaiheya46'] === '-') {
                            $t['txtDaiheya46'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya47'] === '-') {
                            $t['txtDaiheya47'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya48'] === '-') {
                            $t['txtDaiheya48'] = $r['入館時間'];
                        }
                    }
                } elseif ($r['施設コード'] === '01') {
                    // 施設 01：中ホール
                    if ($t['txtMoyonm4'] === '') {
                        $t['txtMoyonm4'] = $r['催事名'];
                        $t['txtSiyouh7'] = $r['時間帯1'];
                        $t['txtSiyouh8'] = $r['時間帯2'];
                        $t['txtNinzu10'] = $r['使用人数1'];
                        $t['txtNinzu11'] = $r['使用人数2'];
                        $t['txtNinzu12'] = $r['使用人数3'];
                        $t['txtRiyouh4'] = $r['入館時間'];
                        if ($r['部屋コード'] === '0001') {
                            // 部屋 0001：中ホール
                            if ($MediumHallcount === 1) {
                                // 中ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtChuarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea13'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea19'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea31'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtChuarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea14'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea20'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea32'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtChuarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea15'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea21'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea33'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($MediumHallcount === 2) {
                                // 中ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtChuarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea16'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea22'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea34'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtChuarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea17'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea23'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea35'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtChuarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea18'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea24'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea36'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark5'] = true;
                                $v['LabelMark6'] = true;
                                $v['LabelMark7'] = true;
                            }
                            $MediumHallcount += 1;
                        }
                    } elseif ($t['txtMoyonm5'] === '') {
                        $t['txtMoyonm5'] = $r['催事名'];
                        $t['txtSiyouh9'] = $r['時間帯1'];
                        $t['txtSiyouh10'] = $r['時間帯2'];
                        $t['txtNinzu13'] = $r['使用人数1'];
                        $t['txtNinzu14'] = $r['使用人数2'];
                        $t['txtNinzu15'] = $r['使用人数3'];
                        $t['txtRiyouh5'] = $r['入館時間'];
                        if ($r['部屋コード'] === '0001') {
                            // 部屋 0001：中ホール
                            if ($MediumHallcount === 1) {
                                // 中ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtChuarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea13'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea19'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea31'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtChuarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea14'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea20'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea32'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtChuarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea15'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea21'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea33'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($MediumHallcount === 2) {
                                // 中ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtChuarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea16'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea22'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea34'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtChuarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea17'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea23'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea35'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtChuarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea18'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea24'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea36'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark5'] = true;
                                $v['LabelMark6'] = true;
                                $v['LabelMark7'] = true;
                            }
                            $MediumHallcount += 1;
                        }
                    } elseif ($t['txtMoyonm6'] === '') {
                        $t['txtMoyonm6'] = $r['催事名'];
                        $t['txtSiyouh11'] = $r['時間帯1'];
                        $t['txtSiyouh12'] = $r['時間帯2'];
                        $t['txtNinzu16'] = $r['使用人数1'];
                        $t['txtNinzu17'] = $r['使用人数2'];
                        $t['txtNinzu18'] = $r['使用人数3'];
                        $t['txtRiyouh6'] = $r['入館時間'];
                        if ($r['部屋コード'] === '0001') {
                            // 部屋 0001：中ホール
                            if ($MediumHallcount === 1) {
                                // 中ホールの 1 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtChuarea1'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea7'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea13'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea19'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea25'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea31'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtChuarea2'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea8'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea14'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea20'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea26'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea32'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtChuarea3'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea9'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea15'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea21'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea27'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea33'] = $r['冷暖房終了時間3'];
                                }
                            } elseif ($MediumHallcount === 2) {
                                // 中ホールの 2 件目の催事（件目ごとに欄の列が違う）
                                if ($r['本番課金1'] !== '0' || $r['リハ課金1'] !== '0') {
                                    $t['txtChuarea4'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea10'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea16'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea22'] = $r['冷暖房終了時間1'];
                                    $t['txtChuarea28'] = $r['冷暖房開始時間1'];
                                    $t['txtChuarea34'] = $r['冷暖房終了時間1'];
                                }
                                if ($r['本番課金2'] !== '0' || $r['リハ課金2'] !== '0') {
                                    $t['txtChuarea5'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea11'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea17'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea23'] = $r['冷暖房終了時間2'];
                                    $t['txtChuarea29'] = $r['冷暖房開始時間2'];
                                    $t['txtChuarea35'] = $r['冷暖房終了時間2'];
                                }
                                if ($r['本番課金3'] !== '0' || $r['リハ課金3'] !== '0') {
                                    $t['txtChuarea6'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea12'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea18'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea24'] = $r['冷暖房終了時間3'];
                                    $t['txtChuarea30'] = $r['冷暖房開始時間3'];
                                    $t['txtChuarea36'] = $r['冷暖房終了時間3'];
                                }
                            } else {
                                $v['LabelMark5'] = true;
                                $v['LabelMark6'] = true;
                                $v['LabelMark7'] = true;
                            }
                            $MediumHallcount += 1;
                        }
                    }
                    if ($r['部屋コード'] === '1001') {
                        // 部屋 1001：リハーサル室１号室
                        if ($t['txtChuheya1'] === '-') {
                            $t['txtChuheya1'] = $r['入館時間'];
                        } elseif ($t['txtChuheya2'] === '-') {
                            $t['txtChuheya2'] = $r['入館時間'];
                        } elseif ($t['txtChuheya3'] === '-') {
                            $t['txtChuheya3'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '1002') {
                        // 部屋 1002：リハーサル室２号室
                        if ($t['txtChuheya4'] === '-') {
                            $t['txtChuheya4'] = $r['入館時間'];
                        } elseif ($t['txtChuheya5'] === '-') {
                            $t['txtChuheya5'] = $r['入館時間'];
                        } elseif ($t['txtChuheya6'] === '-') {
                            $t['txtChuheya6'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2010') {
                        // 部屋 2010：中ホール楽屋１号室
                        if ($t['txtChuheya7'] === '-') {
                            $t['txtChuheya7'] = $r['入館時間'];
                        } elseif ($t['txtChuheya8'] === '-') {
                            $t['txtChuheya8'] = $r['入館時間'];
                        } elseif ($t['txtChuheya9'] === '-') {
                            $t['txtChuheya9'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2020') {
                        // 部屋 2020：中ホール楽屋２号室
                        if ($t['txtChuheya10'] === '-') {
                            $t['txtChuheya10'] = $r['入館時間'];
                        } elseif ($t['txtChuheya11'] === '-') {
                            $t['txtChuheya11'] = $r['入館時間'];
                        } elseif ($t['txtChuheya12'] === '-') {
                            $t['txtChuheya12'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2030') {
                        // 部屋 2030：中ホール楽屋３号室
                        if ($t['txtChuheya13'] === '-') {
                            $t['txtChuheya13'] = $r['入館時間'];
                        } elseif ($t['txtChuheya14'] === '-') {
                            $t['txtChuheya14'] = $r['入館時間'];
                        } elseif ($t['txtChuheya15'] === '-') {
                            $t['txtChuheya15'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2040') {
                        // 部屋 2040：中ホール楽屋４号室
                        if ($t['txtChuheya16'] === '-') {
                            $t['txtChuheya16'] = $r['入館時間'];
                        } elseif ($t['txtChuheya17'] === '-') {
                            $t['txtChuheya17'] = $r['入館時間'];
                        } elseif ($t['txtChuheya18'] === '-') {
                            $t['txtChuheya18'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2050') {
                        // 部屋 2050：中ホール楽屋５号室
                        if ($t['txtChuheya19'] === '-') {
                            $t['txtChuheya19'] = $r['入館時間'];
                        } elseif ($t['txtChuheya20'] === '-') {
                            $t['txtChuheya20'] = $r['入館時間'];
                        } elseif ($t['txtChuheya21'] === '-') {
                            $t['txtChuheya21'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2060') {
                        // 部屋 2060：中ホール楽屋６号室
                        if ($t['txtChuheya22'] === '-') {
                            $t['txtChuheya22'] = $r['入館時間'];
                        } elseif ($t['txtChuheya23'] === '-') {
                            $t['txtChuheya23'] = $r['入館時間'];
                        } elseif ($t['txtChuheya24'] === '-') {
                            $t['txtChuheya24'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2070') {
                        // 部屋 2070：中ホール楽屋７号室
                        if ($t['txtChuheya25'] === '-') {
                            $t['txtChuheya25'] = $r['入館時間'];
                        } elseif ($t['txtChuheya26'] === '-') {
                            $t['txtChuheya26'] = $r['入館時間'];
                        } elseif ($t['txtChuheya27'] === '-') {
                            $t['txtChuheya27'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2080') {
                        // 部屋 2080：中ホール楽屋８号室
                        if ($t['txtChuheya28'] === '-') {
                            $t['txtChuheya28'] = $r['入館時間'];
                        } elseif ($t['txtChuheya29'] === '-') {
                            $t['txtChuheya29'] = $r['入館時間'];
                        } elseif ($t['txtChuheya30'] === '-') {
                            $t['txtChuheya30'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3001') {
                        // 部屋 3001：中ホール主催者事務室
                        if ($t['txtChuheya34'] === '-') {
                            $t['txtChuheya34'] = $r['入館時間'];
                        } elseif ($t['txtChuheya35'] === '-') {
                            $t['txtChuheya35'] = $r['入館時間'];
                        } elseif ($t['txtChuheya36'] === '-') {
                            $t['txtChuheya36'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3002') {
                        // 部屋 3002：中ホール楽屋事務室
                        if ($t['txtChuheya31'] === '-') {
                            $t['txtChuheya31'] = $r['入館時間'];
                        } elseif ($t['txtChuheya32'] === '-') {
                            $t['txtChuheya32'] = $r['入館時間'];
                        } elseif ($t['txtChuheya33'] === '-') {
                            $t['txtChuheya33'] = $r['入館時間'];
                        }
                    }
                } elseif ($r['施設コード'] === '03') {
                    // 施設 03：コングレスセンター
                    if ($r['部屋コード'] === '2001') {
                        // 部屋 2001：２１会議室
                        if ($t['txtConheya1'] === '-') {
                            $t['txtConheya1'] = $r['入館時間'];
                        } elseif ($t['txtConheya2'] === '-') {
                            $t['txtConheya2'] = $r['入館時間'];
                        } elseif ($t['txtConheya3'] === '-') {
                            $t['txtConheya3'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2002') {
                        // 部屋 2002：２２会議室
                        if ($t['txtConheya4'] === '-') {
                            $t['txtConheya4'] = $r['入館時間'];
                        } elseif ($t['txtConheya5'] === '-') {
                            $t['txtConheya5'] = $r['入館時間'];
                        } elseif ($t['txtConheya6'] === '-') {
                            $t['txtConheya6'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2003') {
                        // 部屋 2003：２３会議室
                        if ($t['txtConheya7'] === '-') {
                            $t['txtConheya7'] = $r['入館時間'];
                        } elseif ($t['txtConheya8'] === '-') {
                            $t['txtConheya8'] = $r['入館時間'];
                        } elseif ($t['txtConheya9'] === '-') {
                            $t['txtConheya9'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2004') {
                        // 部屋 2004：２２～２３会議室
                        if ($t['txtConheya4'] === '-') {
                            $t['txtConheya4'] = $r['入館時間'];
                        } elseif ($t['txtConheya5'] === '-') {
                            $t['txtConheya5'] = $r['入館時間'];
                        } elseif ($t['txtConheya6'] === '-') {
                            $t['txtConheya6'] = $r['入館時間'];
                        }
                        if ($t['txtConheya7'] === '-') {
                            $t['txtConheya7'] = $r['入館時間'];
                        } elseif ($t['txtConheya8'] === '-') {
                            $t['txtConheya8'] = $r['入館時間'];
                        } elseif ($t['txtConheya9'] === '-') {
                            $t['txtConheya9'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2117') {
                        // 部屋 2117：貴賓室
                        if ($t['txtConheya10'] === '-') {
                            $t['txtConheya10'] = $r['入館時間'];
                        } elseif ($t['txtConheya11'] === '-') {
                            $t['txtConheya11'] = $r['入館時間'];
                        } elseif ($t['txtConheya12'] === '-') {
                            $t['txtConheya12'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2116') {
                        // 部屋 2116：コングレス主催者事務室
                        if ($t['txtConheya13'] === '-') {
                            $t['txtConheya13'] = $r['入館時間'];
                        } elseif ($t['txtConheya14'] === '-') {
                            $t['txtConheya14'] = $r['入館時間'];
                        } elseif ($t['txtConheya15'] === '-') {
                            $t['txtConheya15'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3001') {
                        // 部屋 3001：３１会議室
                        if ($t['txtConheya16'] === '-') {
                            $t['txtConheya16'] = $r['入館時間'];
                        } elseif ($t['txtConheya17'] === '-') {
                            $t['txtConheya17'] = $r['入館時間'];
                        } elseif ($t['txtConheya18'] === '-') {
                            $t['txtConheya18'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3002') {
                        // 部屋 3002：３２会議室
                        if ($t['txtConheya19'] === '-') {
                            $t['txtConheya19'] = $r['入館時間'];
                        } elseif ($t['txtConheya20'] === '-') {
                            $t['txtConheya20'] = $r['入館時間'];
                        } elseif ($t['txtConheya21'] === '-') {
                            $t['txtConheya21'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '3307') {
                        // 部屋 3307：サ－ビスル－ム３１
                        if ($t['txtConheya22'] === '-') {
                            $t['txtConheya22'] = $r['入館時間'];
                        } elseif ($t['txtConheya23'] === '-') {
                            $t['txtConheya23'] = $r['入館時間'];
                        } elseif ($t['txtConheya24'] === '-') {
                            $t['txtConheya24'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '4001') {
                        // 部屋 4001：４１会議室
                        if ($t['txtConheya25'] === '-') {
                            $t['txtConheya25'] = $r['入館時間'];
                        } elseif ($t['txtConheya26'] === '-') {
                            $t['txtConheya26'] = $r['入館時間'];
                        } elseif ($t['txtConheya27'] === '-') {
                            $t['txtConheya27'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '4002') {
                        // 部屋 4002：４３会議室
                        if ($t['txtConheya28'] === '-') {
                            $t['txtConheya28'] = $r['入館時間'];
                        } elseif ($t['txtConheya29'] === '-') {
                            $t['txtConheya29'] = $r['入館時間'];
                        } elseif ($t['txtConheya30'] === '-') {
                            $t['txtConheya30'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '4003') {
                        // 部屋 4003：４４会議室
                        if ($t['txtConheya31'] === '-') {
                            $t['txtConheya31'] = $r['入館時間'];
                        } elseif ($t['txtConheya32'] === '-') {
                            $t['txtConheya32'] = $r['入館時間'];
                        } elseif ($t['txtConheya33'] === '-') {
                            $t['txtConheya33'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '4004') {
                        // 部屋 4004：４３～４４会議室
                        if ($t['txtConheya28'] === '-') {
                            $t['txtConheya28'] = $r['入館時間'];
                        } elseif ($t['txtConheya29'] === '-') {
                            $t['txtConheya29'] = $r['入館時間'];
                        } elseif ($t['txtConheya30'] === '-') {
                            $t['txtConheya30'] = $r['入館時間'];
                        }
                        if ($t['txtConheya31'] === '-') {
                            $t['txtConheya31'] = $r['入館時間'];
                        } elseif ($t['txtConheya32'] === '-') {
                            $t['txtConheya32'] = $r['入館時間'];
                        } elseif ($t['txtConheya33'] === '-') {
                            $t['txtConheya33'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '4005') {
                        // 部屋 4005：４５会議室
                        if ($t['txtConheya34'] === '-') {
                            $t['txtConheya34'] = $r['入館時間'];
                        } elseif ($t['txtConheya35'] === '-') {
                            $t['txtConheya35'] = $r['入館時間'];
                        } elseif ($t['txtConheya36'] === '-') {
                            $t['txtConheya36'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '4309') {
                        // 部屋 4309：サ－ビスル－ム４１
                        if ($t['txtConheya37'] === '-') {
                            $t['txtConheya37'] = $r['入館時間'];
                        } elseif ($t['txtConheya38'] === '-') {
                            $t['txtConheya38'] = $r['入館時間'];
                        } elseif ($t['txtConheya39'] === '-') {
                            $t['txtConheya39'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5001') {
                        // 部屋 5001：５１会議室
                        if ($t['txtConheya40'] === '-') {
                            $t['txtConheya40'] = $r['入館時間'];
                        } elseif ($t['txtConheya41'] === '-') {
                            $t['txtConheya41'] = $r['入館時間'];
                        } elseif ($t['txtConheya42'] === '-') {
                            $t['txtConheya42'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5002') {
                        // 部屋 5002：５２会議室
                        if ($t['txtConheya43'] === '-') {
                            $t['txtConheya43'] = $r['入館時間'];
                        } elseif ($t['txtConheya44'] === '-') {
                            $t['txtConheya44'] = $r['入館時間'];
                        } elseif ($t['txtConheya45'] === '-') {
                            $t['txtConheya45'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5003') {
                        // 部屋 5003：５３会議室
                        if ($t['txtConheya46'] === '-') {
                            $t['txtConheya46'] = $r['入館時間'];
                        } elseif ($t['txtConheya47'] === '-') {
                            $t['txtConheya47'] = $r['入館時間'];
                        } elseif ($t['txtConheya48'] === '-') {
                            $t['txtConheya48'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5004') {
                        // 部屋 5004：５４会議室
                        if ($t['txtConheya49'] === '-') {
                            $t['txtConheya49'] = $r['入館時間'];
                        } elseif ($t['txtConheya50'] === '-') {
                            $t['txtConheya50'] = $r['入館時間'];
                        } elseif ($t['txtConheya51'] === '-') {
                            $t['txtConheya51'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5005') {
                        // 部屋 5005：５２～５３会議室
                        if ($t['txtConheya43'] === '-') {
                            $t['txtConheya43'] = $r['入館時間'];
                        } elseif ($t['txtConheya44'] === '-') {
                            $t['txtConheya44'] = $r['入館時間'];
                        } elseif ($t['txtConheya45'] === '-') {
                            $t['txtConheya45'] = $r['入館時間'];
                        }
                        if ($t['txtConheya46'] === '-') {
                            $t['txtConheya46'] = $r['入館時間'];
                        } elseif ($t['txtConheya47'] === '-') {
                            $t['txtConheya47'] = $r['入館時間'];
                        } elseif ($t['txtConheya48'] === '-') {
                            $t['txtConheya48'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5006') {
                        // 部屋 5006：５３～５４会議室
                        if ($t['txtConheya46'] === '-') {
                            $t['txtConheya46'] = $r['入館時間'];
                        } elseif ($t['txtConheya47'] === '-') {
                            $t['txtConheya47'] = $r['入館時間'];
                        } elseif ($t['txtConheya48'] === '-') {
                            $t['txtConheya48'] = $r['入館時間'];
                        }
                        if ($t['txtConheya49'] === '-') {
                            $t['txtConheya49'] = $r['入館時間'];
                        } elseif ($t['txtConheya50'] === '-') {
                            $t['txtConheya50'] = $r['入館時間'];
                        } elseif ($t['txtConheya51'] === '-') {
                            $t['txtConheya51'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '5007') {
                        // 部屋 5007：５２～５４会議室
                        if ($t['txtConheya43'] === '-') {
                            $t['txtConheya43'] = $r['入館時間'];
                        } elseif ($t['txtConheya44'] === '-') {
                            $t['txtConheya44'] = $r['入館時間'];
                        } elseif ($t['txtConheya45'] === '-') {
                            $t['txtConheya45'] = $r['入館時間'];
                        }
                        if ($t['txtConheya46'] === '-') {
                            $t['txtConheya46'] = $r['入館時間'];
                        } elseif ($t['txtConheya47'] === '-') {
                            $t['txtConheya47'] = $r['入館時間'];
                        } elseif ($t['txtConheya48'] === '-') {
                            $t['txtConheya48'] = $r['入館時間'];
                        }
                        if ($t['txtConheya49'] === '-') {
                            $t['txtConheya49'] = $r['入館時間'];
                        } elseif ($t['txtConheya50'] === '-') {
                            $t['txtConheya50'] = $r['入館時間'];
                        } elseif ($t['txtConheya51'] === '-') {
                            $t['txtConheya51'] = $r['入館時間'];
                        }
                    }
                }
            } elseif ($r['区分'] === '1') {
                // 区分 1：付いて使う部屋（楽屋など。m_heya.syukbn）
                if ($r['施設コード'] === '02') {
                    // 施設 02：大ホール
                    if ($r['部屋コード'] === '1001') {
                        // 部屋 1001：大ホールリハーサル室
                        if ($t['txtDaiheya1'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya1'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya1'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya2'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya2'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya2'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya3'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya3'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya3'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2010') {
                        // 部屋 2010：大ホール楽屋１号室
                        if ($t['txtDaiheya4'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya4'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya4'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya5'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya5'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya5'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya6'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya6'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya6'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2020') {
                        // 部屋 2020：大ホール楽屋２号室
                        if ($t['txtDaiheya7'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya7'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya7'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya8'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya8'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya8'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya9'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya9'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya9'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2030') {
                        // 部屋 2030：大ホール楽屋３号室
                        if ($t['txtDaiheya10'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya10'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya10'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya11'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya11'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya11'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya12'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya12'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya12'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2040') {
                        // 部屋 2040：大ホール楽屋４号室
                        if ($t['txtDaiheya13'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya13'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya13'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya14'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya14'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya14'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya15'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya15'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya15'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2050') {
                        // 部屋 2050：大ホール楽屋５号室
                        if ($t['txtDaiheya16'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya16'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya16'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya17'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya17'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya17'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya18'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya18'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya18'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2060') {
                        // 部屋 2060：大ホール楽屋６号室
                        if ($t['txtDaiheya19'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya19'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya19'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya20'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya20'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya20'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya21'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya21'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya21'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2070') {
                        // 部屋 2070：大ホール楽屋７号室
                        if ($t['txtDaiheya22'] === '-') {
                            $t['txtDaiheya22'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya23'] === '-') {
                            $t['txtDaiheya23'] = $r['入館時間'];
                        } elseif ($t['txtDaiheya24'] === '-') {
                            $t['txtDaiheya24'] = $r['入館時間'];
                        }
                    } elseif ($r['部屋コード'] === '2080') {
                        // 部屋 2080：大ホール楽屋８号室
                        if ($t['txtDaiheya25'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya25'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya25'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya26'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya26'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya26'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya27'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya27'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya27'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2090') {
                        // 部屋 2090：大ホール楽屋９号室
                        if ($t['txtDaiheya28'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya28'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya28'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya29'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya29'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya29'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya30'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya30'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya30'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2100') {
                        // 部屋 2100：大ホール楽屋１０号室
                        if ($t['txtDaiheya31'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya31'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya31'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya32'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya32'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya32'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya33'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya33'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya33'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3001') {
                        // 部屋 3001：大ホール主催者事務室
                        if ($t['txtDaiheya37'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya37'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya37'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya38'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya38'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya38'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya39'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya39'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya39'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3002') {
                        // 部屋 3002：大ホール楽屋事務室
                        if ($t['txtDaiheya34'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya34'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya34'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya35'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya35'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya35'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya36'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya36'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya36'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3003') {
                        // 部屋 3003：衣装室
                        if ($t['txtDaiheya40'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya40'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya40'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya41'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya41'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya41'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya42'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya42'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya42'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3004') {
                        // 部屋 3004：床山室
                        if ($t['txtDaiheya43'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya43'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya43'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya44'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya44'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya44'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya45'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya45'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya45'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '1112') {
                        // 部屋 1112：スタッフ室２
                        if ($t['txtDaiheya46'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya46'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya46'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya47'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya47'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya47'] = $r['開始'];
                            }
                        } elseif ($t['txtDaiheya48'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtDaiheya48'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtDaiheya48'] = $r['開始'];
                            }
                        }
                    }
                } elseif ($r['施設コード'] === '01') {
                    // 施設 01：中ホール
                    if ($r['部屋コード'] === '1001') {
                        // 部屋 1001：リハーサル室１号室
                        if ($t['txtChuheya1'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya1'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya1'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya2'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya2'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya2'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya3'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya3'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya3'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '1002') {
                        // 部屋 1002：リハーサル室２号室
                        if ($t['txtChuheya4'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya4'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya4'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya5'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya5'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya5'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya6'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya6'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya6'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2010') {
                        // 部屋 2010：中ホール楽屋１号室
                        if ($t['txtChuheya7'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya7'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya7'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya8'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya8'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya8'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya9'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya9'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya9'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2020') {
                        // 部屋 2020：中ホール楽屋２号室
                        if ($t['txtChuheya10'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya10'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya10'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya11'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya11'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya11'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya12'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya12'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya12'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2030') {
                        // 部屋 2030：中ホール楽屋３号室
                        if ($t['txtChuheya13'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya13'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya13'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya14'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya14'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya14'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya15'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya15'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya15'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2040') {
                        // 部屋 2040：中ホール楽屋４号室
                        if ($t['txtChuheya16'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya16'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya16'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya17'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya17'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya17'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya18'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya18'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya18'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2050') {
                        // 部屋 2050：中ホール楽屋５号室
                        if ($t['txtChuheya19'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya19'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya19'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya20'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya20'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya20'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya21'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya21'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya21'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2060') {
                        // 部屋 2060：中ホール楽屋６号室
                        if ($t['txtChuheya22'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya22'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya22'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya23'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya23'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya23'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya24'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya24'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya24'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2070') {
                        // 部屋 2070：中ホール楽屋７号室
                        if ($t['txtChuheya25'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya25'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya25'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya26'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya26'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya26'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya27'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya27'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya27'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2080') {
                        // 部屋 2080：中ホール楽屋８号室
                        if ($t['txtChuheya28'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya28'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya28'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya29'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya29'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya29'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya30'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya30'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya30'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3001') {
                        // 部屋 3001：中ホール主催者事務室
                        if ($t['txtChuheya34'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya34'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya34'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya35'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya35'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya35'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya36'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya36'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya36'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3002') {
                        // 部屋 3002：中ホール楽屋事務室
                        if ($t['txtChuheya31'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya31'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya31'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya32'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya32'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya32'] = $r['開始'];
                            }
                        } elseif ($t['txtChuheya33'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtChuheya33'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtChuheya33'] = $r['開始'];
                            }
                        }
                    }
                } elseif ($r['施設コード'] === '03') {
                    // 施設 03：コングレスセンター
                    if ($r['部屋コード'] === '2001') {
                        // 部屋 2001：２１会議室
                        if ($t['txtConheya1'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya1'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya1'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya2'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya2'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya2'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya3'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya3'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya3'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2002') {
                        // 部屋 2002：２２会議室
                        if ($t['txtConheya4'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya4'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya4'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya5'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya5'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya5'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya6'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya6'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya6'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2003') {
                        // 部屋 2003：２３会議室
                        if ($t['txtConheya7'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya7'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya7'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya8'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya8'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya8'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya9'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya9'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya9'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2004') {
                        // 部屋 2004：２２～２３会議室
                        if ($t['txtConheya4'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya4'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya4'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya5'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya5'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya5'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya6'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya6'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya6'] = $r['開始'];
                            }
                        }
                        if ($t['txtConheya7'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya7'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya7'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya8'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya8'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya8'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya9'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya9'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya9'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2117') {
                        // 部屋 2117：貴賓室
                        if ($t['txtConheya10'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya10'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya10'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya11'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya11'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya11'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya12'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya12'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya12'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '2116') {
                        // 部屋 2116：コングレス主催者事務室
                        if ($t['txtConheya13'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya13'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya13'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya14'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya14'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya14'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya15'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya15'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya15'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3001') {
                        // 部屋 3001：３１会議室
                        if ($t['txtConheya16'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya16'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya16'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya17'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya17'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya17'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya18'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya18'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya18'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3002') {
                        // 部屋 3002：３２会議室
                        if ($t['txtConheya19'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya19'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya19'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya20'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya20'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya20'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya21'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya21'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya21'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '3307') {
                        // 部屋 3307：サ－ビスル－ム３１
                        if ($t['txtConheya22'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya22'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya22'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya23'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya23'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya23'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya24'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya24'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya24'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '4001') {
                        // 部屋 4001：４１会議室
                        if ($t['txtConheya25'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya25'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya25'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya26'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya26'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya26'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya27'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya27'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya27'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '4002') {
                        // 部屋 4002：４３会議室
                        if ($t['txtConheya28'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya28'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya28'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya29'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya29'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya29'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya30'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya30'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya30'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '4003') {
                        // 部屋 4003：４４会議室
                        if ($t['txtConheya31'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya31'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya31'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya32'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya32'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya32'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya33'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya33'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya33'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '4004') {
                        // 部屋 4004：４３～４４会議室
                        if ($t['txtConheya28'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya28'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya28'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya29'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya29'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya29'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya30'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya30'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya30'] = $r['開始'];
                            }
                        }
                        if ($t['txtConheya31'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya31'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya31'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya32'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya32'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya32'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya33'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya33'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya33'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '4005') {
                        // 部屋 4005：４５会議室
                        if ($t['txtConheya34'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya34'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya34'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya35'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya35'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya35'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya36'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya36'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya36'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '4309') {
                        // 部屋 4309：サ－ビスル－ム４１
                        if ($t['txtConheya37'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya37'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya37'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya38'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya38'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya38'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya39'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya39'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya39'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5001') {
                        // 部屋 5001：５１会議室
                        if ($t['txtConheya40'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya40'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya40'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya41'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya41'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya41'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya42'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya42'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya42'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5002') {
                        // 部屋 5002：５２会議室
                        if ($t['txtConheya43'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya43'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya43'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya44'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya44'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya44'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya45'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya45'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya45'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5003') {
                        // 部屋 5003：５３会議室
                        if ($t['txtConheya46'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya46'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya46'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya47'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya47'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya47'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya48'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya48'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya48'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5004') {
                        // 部屋 5004：５４会議室
                        if ($t['txtConheya49'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya49'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya49'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya50'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya50'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya50'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya51'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya51'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya51'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5005') {
                        // 部屋 5005：５２～５３会議室
                        if ($t['txtConheya43'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya43'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya43'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya44'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya44'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya44'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya45'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya45'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya45'] = $r['開始'];
                            }
                        }
                        if ($t['txtConheya46'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya46'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya46'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya47'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya47'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya47'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya48'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya48'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya48'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5006') {
                        // 部屋 5006：５３～５４会議室
                        if ($t['txtConheya46'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya46'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya46'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya47'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya47'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya47'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya48'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya48'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya48'] = $r['開始'];
                            }
                        }
                        if ($t['txtConheya49'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya49'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya49'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya50'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya50'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya50'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya51'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya51'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya51'] = $r['開始'];
                            }
                        }
                    } elseif ($r['部屋コード'] === '5007') {
                        // 部屋 5007：５２～５４会議室
                        if ($t['txtConheya43'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya43'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya43'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya44'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya44'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya44'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya45'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya45'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya45'] = $r['開始'];
                            }
                        }
                        if ($t['txtConheya46'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya46'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya46'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya47'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya47'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya47'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya48'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya48'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya48'] = $r['開始'];
                            }
                        }
                        if ($t['txtConheya49'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya49'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya49'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya50'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya50'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya50'] = $r['開始'];
                            }
                        } elseif ($t['txtConheya51'] === '-') {
                            if (strcmp($r['入館時間'], $r['開始']) >= 0) {
                                $t['txtConheya51'] = $r['入館時間'];
                            } elseif (strcmp($r['入館時間'], $r['開始']) < 0) {
                                $t['txtConheya51'] = $r['開始'];
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * 現行 SetColor：空の欄を「-」にする（桃色にする欄の名前を返す）
     *
     * @param array<string, string> $t
     * @return list<string>
     */
    public static function setColor(array &$t): array
    {
        $pink = [];
        foreach (self::CLEAR_DASH as $n) {
            if (($t[$n] ?? '') === '') {
                $t[$n] = '-';
                $pink[] = $n;
            }
        }

        return $pink;
    }

    /**
     * 現行 OutPutShori：欄の値を帳票に書く（ページの始め・終わりは呼ぶ側）
     *
     * @param array<string, string> $t 欄の値
     * @param string $now 作成日（現行 Now.ToLongDateString）
     * @param string $ymdText 予約年月日（現行 yyyy年M月d日）
     */
    public static function output(CellReport $x, array $t, string $now, string $ymdText): void
    {
        $x->text('**作成日', $now);
        $x->text('**予約年月日', $ymdText);
        $x->text('**予報気温', $t['txtKion']);
        if ($t['txtMoyonm3'] !== '') {
            $x->text('**大ホール催物名', $t['txtMoyonm1'] . '/' . $t['txtMoyonm2'] . '/' . $t['txtMoyonm3']);
        } elseif ($t['txtMoyonm2'] !== '') {
            $x->text('**大ホール催物名', $t['txtMoyonm1'] . '/' . $t['txtMoyonm2']);
        } elseif ($t['txtMoyonm1'] !== '') {
            $x->text('**大ホール催物名', $t['txtMoyonm1']);
        }
        // 帳票の「大ホール使用人数」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHallninzu = '';
        // 帳票の「大ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHalliri = '';
        // 帳票の「大ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHallkiri = '';
        if ($t['txtNinzu1'] !== '') {
            $LargeHallninzu = $t['txtNinzu1'];
        }
        if ($t['txtNinzu2'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu2'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu2'];
            }
        }
        if ($t['txtNinzu3'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu3'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu3'];
            }
        }
        if ($t['txtNinzu4'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu4'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu4'];
            }
        }
        if ($t['txtNinzu5'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu5'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu5'];
            }
        }
        if ($t['txtNinzu6'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu6'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu6'];
            }
        }
        if ($t['txtNinzu7'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu7'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu7'];
            }
        }
        if ($t['txtNinzu8'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu8'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu8'];
            }
        }
        if ($t['txtNinzu9'] !== '') {
            if ($LargeHallninzu === '') {
                $LargeHallninzu = $t['txtNinzu9'];
            } else {
                $LargeHallninzu = $LargeHallninzu . '/' . $t['txtNinzu9'];
            }
        }
        $x->text('**大ホール使用人数', $LargeHallninzu);
        if ($t['txtDaiarea1'] !== '-') {
            $LargeHalliri = $t['txtDaiarea1'];
        }
        if ($t['txtDaiarea2'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea2'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea2'];
            }
        }
        if ($t['txtDaiarea3'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea3'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea3'];
            }
        }
        if ($t['txtDaiarea4'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea4'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea4'];
            }
        }
        if ($t['txtDaiarea5'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea5'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea5'];
            }
        }
        if ($t['txtDaiarea6'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea6'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea6'];
            }
        }
        $x->text('**大ホール舞台・１，２階客席入', $LargeHalliri);
        // 帳票の「大ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHalliri = '';
        if ($t['txtDaiarea7'] !== '-') {
            $LargeHallkiri = $t['txtDaiarea7'];
        }
        if ($t['txtDaiarea8'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea8'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea8'];
            }
        }
        if ($t['txtDaiarea9'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea9'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea9'];
            }
        }
        if ($t['txtDaiarea10'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea10'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea10'];
            }
        }
        if ($t['txtDaiarea11'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea11'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea11'];
            }
        }
        if ($t['txtDaiarea12'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea12'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea12'];
            }
        }
        $x->text('**大ホール舞台・１，２階客席切', $LargeHallkiri);
        // 帳票の「大ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHallkiri = '';
        if ($t['txtDaiarea13'] !== '-') {
            $LargeHalliri = $t['txtDaiarea13'];
        }
        if ($t['txtDaiarea14'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea14'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea14'];
            }
        }
        if ($t['txtDaiarea15'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea15'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea15'];
            }
        }
        if ($t['txtDaiarea16'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea16'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea16'];
            }
        }
        if ($t['txtDaiarea17'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea17'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea17'];
            }
        }
        if ($t['txtDaiarea18'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea18'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea18'];
            }
        }
        $x->text('**大ホール３，４階客席入', $LargeHalliri);
        // 帳票の「大ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHalliri = '';
        if ($t['txtDaiarea19'] !== '-') {
            $LargeHallkiri = $t['txtDaiarea19'];
        }
        if ($t['txtDaiarea20'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea20'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea20'];
            }
        }
        if ($t['txtDaiarea21'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea21'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea21'];
            }
        }
        if ($t['txtDaiarea22'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea22'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea22'];
            }
        }
        if ($t['txtDaiarea23'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea23'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea23'];
            }
        }
        if ($t['txtDaiarea24'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea24'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea24'];
            }
        }
        $x->text('**大ホール３，４階客席切', $LargeHallkiri);
        // 帳票の「大ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHallkiri = '';
        if ($t['txtDaiarea25'] !== '-') {
            $LargeHalliri = $t['txtDaiarea25'];
        }
        if ($t['txtDaiarea26'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea26'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea26'];
            }
        }
        if ($t['txtDaiarea27'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea27'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea27'];
            }
        }
        if ($t['txtDaiarea28'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea28'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea28'];
            }
        }
        if ($t['txtDaiarea29'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea29'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea29'];
            }
        }
        if ($t['txtDaiarea30'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea30'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea30'];
            }
        }
        $x->text('**大ホール１，２階ホワイエ入', $LargeHalliri);
        // 帳票の「大ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHalliri = '';
        if ($t['txtDaiarea31'] !== '-') {
            $LargeHallkiri = $t['txtDaiarea31'];
        }
        if ($t['txtDaiarea32'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea32'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea32'];
            }
        }
        if ($t['txtDaiarea33'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea33'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea33'];
            }
        }
        if ($t['txtDaiarea34'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea34'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea34'];
            }
        }
        if ($t['txtDaiarea35'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea35'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea35'];
            }
        }
        if ($t['txtDaiarea36'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea36'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea36'];
            }
        }
        $x->text('**大ホール１，２階ホワイエ切', $LargeHallkiri);
        // 帳票の「大ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHallkiri = '';
        if ($t['txtDaiarea37'] !== '-') {
            $LargeHalliri = $t['txtDaiarea37'];
        }
        if ($t['txtDaiarea38'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea38'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea38'];
            }
        }
        if ($t['txtDaiarea39'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea39'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea39'];
            }
        }
        if ($t['txtDaiarea40'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea40'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea40'];
            }
        }
        if ($t['txtDaiarea41'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea41'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea41'];
            }
        }
        if ($t['txtDaiarea42'] !== '-') {
            if ($LargeHalliri === '') {
                $LargeHalliri = $t['txtDaiarea42'];
            } else {
                $LargeHalliri = $LargeHalliri . '/' . $t['txtDaiarea42'];
            }
        }
        $x->text('**大ホール３，４階ホワイエ入', $LargeHalliri);
        // 帳票の「大ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHalliri = '';
        if ($t['txtDaiarea43'] !== '-') {
            $LargeHallkiri = $t['txtDaiarea43'];
        }
        if ($t['txtDaiarea44'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea44'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea44'];
            }
        }
        if ($t['txtDaiarea45'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea45'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea45'];
            }
        }
        if ($t['txtDaiarea46'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea46'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea46'];
            }
        }
        if ($t['txtDaiarea47'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea47'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea47'];
            }
        }
        if ($t['txtDaiarea48'] !== '-') {
            if ($LargeHallkiri === '') {
                $LargeHallkiri = $t['txtDaiarea48'];
            } else {
                $LargeHallkiri = $LargeHallkiri . '/' . $t['txtDaiarea48'];
            }
        }
        $x->text('**大ホール３，４階ホワイエ切', $LargeHallkiri);
        // 帳票の「大ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $LargeHallkiri = '';
        if ($t['txtRiyouh3'] !== '-') {
            $x->text('**大ホール利用時間', $t['txtRiyouh1'] . '/' . $t['txtRiyouh2'] . '/' . $t['txtRiyouh3']);
        } elseif ($t['txtRiyouh2'] !== '-') {
            $x->text('**大ホール利用時間', $t['txtRiyouh1'] . '/' . $t['txtRiyouh2']);
        } elseif ($t['txtRiyouh1'] !== '-') {
            $x->text('**大ホール利用時間', $t['txtRiyouh1']);
        }
        if ($t['txtDaiheya3'] !== '-') {
            $x->text('**大ホールリハーサル室', $t['txtDaiheya1'] . '/' . $t['txtDaiheya2'] . '/' . $t['txtDaiheya3']);
        } elseif ($t['txtDaiheya2'] !== '-') {
            $x->text('**大ホールリハーサル室', $t['txtDaiheya1'] . '/' . $t['txtDaiheya2']);
        } elseif ($t['txtDaiheya1'] !== '-') {
            $x->text('**大ホールリハーサル室', $t['txtDaiheya1']);
        }
        if ($t['txtDaiheya6'] !== '-') {
            $x->text('**大ホール楽屋1号室', $t['txtDaiheya4'] . '/' . $t['txtDaiheya5'] . '/' . $t['txtDaiheya6']);
        } elseif ($t['txtDaiheya5'] !== '-') {
            $x->text('**大ホール楽屋1号室', $t['txtDaiheya4'] . '/' . $t['txtDaiheya5']);
        } elseif ($t['txtDaiheya4'] !== '-') {
            $x->text('**大ホール楽屋1号室', $t['txtDaiheya4']);
        }
        if ($t['txtDaiheya9'] !== '-') {
            $x->text('**大ホール楽屋2号室', $t['txtDaiheya7'] . '/' . $t['txtDaiheya8'] . '/' . $t['txtDaiheya9']);
        } elseif ($t['txtDaiheya8'] !== '-') {
            $x->text('**大ホール楽屋2号室', $t['txtDaiheya7'] . '/' . $t['txtDaiheya8']);
        } elseif ($t['txtDaiheya7'] !== '-') {
            $x->text('**大ホール楽屋2号室', $t['txtDaiheya7']);
        }
        if ($t['txtDaiheya12'] !== '-') {
            $x->text('**大ホール楽屋3号室', $t['txtDaiheya10'] . '/' . $t['txtDaiheya11'] . '/' . $t['txtDaiheya12']);
        } elseif ($t['txtDaiheya11'] !== '-') {
            $x->text('**大ホール楽屋3号室', $t['txtDaiheya10'] . '/' . $t['txtDaiheya11']);
        } elseif ($t['txtDaiheya10'] !== '-') {
            $x->text('**大ホール楽屋3号室', $t['txtDaiheya10']);
        }
        if ($t['txtDaiheya15'] !== '-') {
            $x->text('**大ホール楽屋4号室', $t['txtDaiheya13'] . '/' . $t['txtDaiheya14'] . '/' . $t['txtDaiheya15']);
        } elseif ($t['txtDaiheya14'] !== '-') {
            $x->text('**大ホール楽屋4号室', $t['txtDaiheya13'] . '/' . $t['txtDaiheya14']);
        } elseif ($t['txtDaiheya13'] !== '-') {
            $x->text('**大ホール楽屋4号室', $t['txtDaiheya13']);
        }
        if ($t['txtDaiheya18'] !== '-') {
            $x->text('**大ホール楽屋5号室', $t['txtDaiheya16'] . '/' . $t['txtDaiheya17'] . '/' . $t['txtDaiheya18']);
        } elseif ($t['txtDaiheya17'] !== '-') {
            $x->text('**大ホール楽屋5号室', $t['txtDaiheya16'] . '/' . $t['txtDaiheya17']);
        } elseif ($t['txtDaiheya16'] !== '-') {
            $x->text('**大ホール楽屋5号室', $t['txtDaiheya16']);
        }
        if ($t['txtDaiheya21'] !== '-') {
            $x->text('**大ホール楽屋6号室', $t['txtDaiheya19'] . '/' . $t['txtDaiheya20'] . '/' . $t['txtDaiheya21']);
        } elseif ($t['txtDaiheya20'] !== '-') {
            $x->text('**大ホール楽屋6号室', $t['txtDaiheya19'] . '/' . $t['txtDaiheya20']);
        } elseif ($t['txtDaiheya19'] !== '-') {
            $x->text('**大ホール楽屋6号室', $t['txtDaiheya19']);
        }
        if ($t['txtDaiheya24'] !== '-') {
            $x->text('**大ホール楽屋7号室', $t['txtDaiheya22'] . '/' . $t['txtDaiheya23'] . '/' . $t['txtDaiheya24']);
        } elseif ($t['txtDaiheya23'] !== '-') {
            $x->text('**大ホール楽屋7号室', $t['txtDaiheya22'] . '/' . $t['txtDaiheya23']);
        } elseif ($t['txtDaiheya22'] !== '-') {
            $x->text('**大ホール楽屋7号室', $t['txtDaiheya22']);
        }
        if ($t['txtDaiheya27'] !== '-') {
            $x->text('**大ホール楽屋8号室', $t['txtDaiheya25'] . '/' . $t['txtDaiheya26'] . '/' . $t['txtDaiheya27']);
        } elseif ($t['txtDaiheya26'] !== '-') {
            $x->text('**大ホール楽屋8号室', $t['txtDaiheya25'] . '/' . $t['txtDaiheya26']);
        } elseif ($t['txtDaiheya25'] !== '-') {
            $x->text('**大ホール楽屋8号室', $t['txtDaiheya25']);
        }
        if ($t['txtDaiheya30'] !== '-') {
            $x->text('**大ホール楽屋9号室', $t['txtDaiheya28'] . '/' . $t['txtDaiheya29'] . '/' . $t['txtDaiheya30']);
        } elseif ($t['txtDaiheya29'] !== '-') {
            $x->text('**大ホール楽屋9号室', $t['txtDaiheya28'] . '/' . $t['txtDaiheya29']);
        } elseif ($t['txtDaiheya28'] !== '-') {
            $x->text('**大ホール楽屋9号室', $t['txtDaiheya28']);
        }
        if ($t['txtDaiheya33'] !== '-') {
            $x->text('**大ホール楽屋10号室', $t['txtDaiheya31'] . '/' . $t['txtDaiheya32'] . '/' . $t['txtDaiheya33']);
        } elseif ($t['txtDaiheya32'] !== '-') {
            $x->text('**大ホール楽屋10号室', $t['txtDaiheya31'] . '/' . $t['txtDaiheya32']);
        } elseif ($t['txtDaiheya31'] !== '-') {
            $x->text('**大ホール楽屋10号室', $t['txtDaiheya31']);
        }
        if ($t['txtDaiheya36'] !== '-') {
            $x->text('**大ホール楽屋事務室', $t['txtDaiheya34'] . '/' . $t['txtDaiheya35'] . '/' . $t['txtDaiheya36']);
        } elseif ($t['txtDaiheya35'] !== '-') {
            $x->text('**大ホール楽屋事務室', $t['txtDaiheya34'] . '/' . $t['txtDaiheya35']);
        } elseif ($t['txtDaiheya34'] !== '-') {
            $x->text('**大ホール楽屋事務室', $t['txtDaiheya34']);
        }
        if ($t['txtDaiheya39'] !== '-') {
            $x->text('**大ホール主催者事務室', $t['txtDaiheya37'] . '/' . $t['txtDaiheya38'] . '/' . $t['txtDaiheya39']);
        } elseif ($t['txtDaiheya38'] !== '-') {
            $x->text('**大ホール主催者事務室', $t['txtDaiheya37'] . '/' . $t['txtDaiheya38']);
        } elseif ($t['txtDaiheya37'] !== '-') {
            $x->text('**大ホール主催者事務室', $t['txtDaiheya37']);
        }
        if ($t['txtDaiheya42'] !== '-') {
            $x->text('**大ホール衣装室', $t['txtDaiheya40'] . '/' . $t['txtDaiheya41'] . '/' . $t['txtDaiheya42']);
        } elseif ($t['txtDaiheya41'] !== '-') {
            $x->text('**大ホール衣装室', $t['txtDaiheya40'] . '/' . $t['txtDaiheya41']);
        } elseif ($t['txtDaiheya40'] !== '-') {
            $x->text('**大ホール衣装室', $t['txtDaiheya40']);
        }
        if ($t['txtDaiheya45'] !== '-') {
            $x->text('**大ホール床山室', $t['txtDaiheya43'] . '/' . $t['txtDaiheya44'] . '/' . $t['txtDaiheya45']);
        } elseif ($t['txtDaiheya44'] !== '-') {
            $x->text('**大ホール床山室', $t['txtDaiheya43'] . '/' . $t['txtDaiheya44']);
        } elseif ($t['txtDaiheya43'] !== '-') {
            $x->text('**大ホール床山室', $t['txtDaiheya43']);
        }
        if ($t['txtDaiheya48'] !== '-') {
            $x->text('**大ホールスタッフ室2号室', $t['txtDaiheya46'] . '/' . $t['txtDaiheya47'] . '/' . $t['txtDaiheya48']);
        } elseif ($t['txtDaiheya47'] !== '-') {
            $x->text('**大ホールスタッフ室2号室', $t['txtDaiheya46'] . '/' . $t['txtDaiheya47']);
        } elseif ($t['txtDaiheya46'] !== '-') {
            $x->text('**大ホールスタッフ室2号室', $t['txtDaiheya46']);
        }
        $x->text('**大ホール備考', $t['txtBiko1']);
        if ($t['txtMoyonm6'] !== '') {
            $x->text('**中ホール催物名', $t['txtMoyonm4'] . '/' . $t['txtMoyonm5'] . '/' . $t['txtMoyonm6']);
        } elseif ($t['txtMoyonm5'] !== '') {
            $x->text('**中ホール催物名', $t['txtMoyonm4'] . '/' . $t['txtMoyonm5']);
        } elseif ($t['txtMoyonm4'] !== '') {
            $x->text('**中ホール催物名', $t['txtMoyonm4']);
        }
        // 帳票の「中ホール使用人数」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHallninzu = '';
        // 帳票の「中ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHalliri = '';
        // 帳票の「中ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHallkiri = '';
        if ($t['txtNinzu10'] !== '') {
            $MediumHallninzu = $t['txtNinzu10'];
        }
        if ($t['txtNinzu11'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu11'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu11'];
            }
        }
        if ($t['txtNinzu12'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu12'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu12'];
            }
        }
        if ($t['txtNinzu13'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu13'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu13'];
            }
        }
        if ($t['txtNinzu14'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu14'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu14'];
            }
        }
        if ($t['txtNinzu15'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu15'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu15'];
            }
        }
        if ($t['txtNinzu16'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu16'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu16'];
            }
        }
        if ($t['txtNinzu17'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu17'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu17'];
            }
        }
        if ($t['txtNinzu18'] !== '') {
            if ($MediumHallninzu === '') {
                $MediumHallninzu = $t['txtNinzu18'];
            } else {
                $MediumHallninzu = $MediumHallninzu . '/' . $t['txtNinzu18'];
            }
        }
        $x->text('**中ホール使用人数', $MediumHallninzu);
        if ($t['txtChuarea1'] !== '-') {
            $MediumHalliri = $t['txtChuarea1'];
        }
        if ($t['txtChuarea2'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea2'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea2'];
            }
        }
        if ($t['txtChuarea3'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea3'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea3'];
            }
        }
        if ($t['txtChuarea4'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea4'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea4'];
            }
        }
        if ($t['txtChuarea5'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea5'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea5'];
            }
        }
        if ($t['txtChuarea6'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea6'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea6'];
            }
        }
        $x->text('**中ホール舞台・１，２階客席入', $MediumHalliri);
        // 帳票の「中ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHalliri = '';
        if ($t['txtChuarea7'] !== '-') {
            $MediumHallkiri = $t['txtChuarea7'];
        }
        if ($t['txtChuarea8'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea8'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea8'];
            }
        }
        if ($t['txtChuarea9'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea9'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea9'];
            }
        }
        if ($t['txtChuarea10'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea10'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea10'];
            }
        }
        if ($t['txtChuarea11'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea11'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea11'];
            }
        }
        if ($t['txtChuarea12'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea12'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea12'];
            }
        }
        $x->text('**中ホール舞台・１，２階客席切', $MediumHallkiri);
        // 帳票の「中ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHallkiri = '';
        if ($t['txtChuarea13'] !== '-') {
            $MediumHalliri = $t['txtChuarea13'];
        }
        if ($t['txtChuarea14'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea14'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea14'];
            }
        }
        if ($t['txtChuarea15'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea15'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea15'];
            }
        }
        if ($t['txtChuarea16'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea16'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea16'];
            }
        }
        if ($t['txtChuarea17'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea17'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea17'];
            }
        }
        if ($t['txtChuarea18'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea18'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea18'];
            }
        }
        $x->text('**中ホールＢ１階ホワイエ入', $MediumHalliri);
        // 帳票の「中ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHalliri = '';
        if ($t['txtChuarea19'] !== '-') {
            $MediumHallkiri = $t['txtChuarea19'];
        }
        if ($t['txtChuarea20'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea20'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea20'];
            }
        }
        if ($t['txtChuarea21'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea21'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea21'];
            }
        }
        if ($t['txtChuarea22'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea22'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea22'];
            }
        }
        if ($t['txtChuarea23'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea23'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea23'];
            }
        }
        if ($t['txtChuarea24'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea24'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea24'];
            }
        }
        $x->text('**中ホールＢ１階ホワイエ切', $MediumHallkiri);
        // 帳票の「中ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHallkiri = '';
        if ($t['txtChuarea25'] !== '-') {
            $MediumHalliri = $t['txtChuarea25'];
        }
        if ($t['txtChuarea26'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea26'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea26'];
            }
        }
        if ($t['txtChuarea27'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea27'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea27'];
            }
        }
        if ($t['txtChuarea28'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea28'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea28'];
            }
        }
        if ($t['txtChuarea29'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea29'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea29'];
            }
        }
        if ($t['txtChuarea30'] !== '-') {
            if ($MediumHalliri === '') {
                $MediumHalliri = $t['txtChuarea30'];
            } else {
                $MediumHalliri = $MediumHalliri . '/' . $t['txtChuarea30'];
            }
        }
        $x->text('**中ホール１階ホワイエ入', $MediumHalliri);
        // 帳票の「中ホール舞台・１，２階客席入」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHalliri = '';
        if ($t['txtChuarea31'] !== '-') {
            $MediumHallkiri = $t['txtChuarea31'];
        }
        if ($t['txtChuarea32'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea32'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea32'];
            }
        }
        if ($t['txtChuarea33'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea33'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea33'];
            }
        }
        if ($t['txtChuarea34'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea34'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea34'];
            }
        }
        if ($t['txtChuarea35'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea35'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea35'];
            }
        }
        if ($t['txtChuarea36'] !== '-') {
            if ($MediumHallkiri === '') {
                $MediumHallkiri = $t['txtChuarea36'];
            } else {
                $MediumHallkiri = $MediumHallkiri . '/' . $t['txtChuarea36'];
            }
        }
        $x->text('**中ホール１階ホワイエ切', $MediumHallkiri);
        // 帳票の「中ホール舞台・１，２階客席切」：欄の値を「/」でつないで作る（空の欄・「-」の欄は飛ばす）
        $MediumHallkiri = '';
        if ($t['txtRiyouh6'] !== '-') {
            $x->text('**中ホール利用時間', $t['txtRiyouh4'] . '/' . $t['txtRiyouh5'] . '/' . $t['txtRiyouh6']);
        } elseif ($t['txtRiyouh5'] !== '-') {
            $x->text('**中ホール利用時間', $t['txtRiyouh4'] . '/' . $t['txtRiyouh5']);
        } elseif ($t['txtRiyouh4'] !== '-') {
            $x->text('**中ホール利用時間', $t['txtRiyouh4']);
        }
        if ($t['txtChuheya3'] !== '-') {
            $x->text('**中ホールリハ室1号', $t['txtChuheya1'] . '/' . $t['txtChuheya2'] . '/' . $t['txtChuheya3']);
        } elseif ($t['txtChuheya2'] !== '-') {
            $x->text('**中ホールリハ室1号', $t['txtChuheya1'] . '/' . $t['txtChuheya2']);
        } elseif ($t['txtChuheya1'] !== '-') {
            $x->text('**中ホールリハ室1号', $t['txtChuheya1']);
        }
        if ($t['txtChuheya6'] !== '-') {
            $x->text('**中ホールリハ室2号', $t['txtChuheya4'] . '/' . $t['txtChuheya5'] . '/' . $t['txtChuheya6']);
        } elseif ($t['txtChuheya5'] !== '-') {
            $x->text('**中ホールリハ室2号', $t['txtChuheya4'] . '/' . $t['txtChuheya5']);
        } elseif ($t['txtChuheya4'] !== '-') {
            $x->text('**中ホールリハ室2号', $t['txtChuheya4']);
        }
        if ($t['txtChuheya9'] !== '-') {
            $x->text('**中ホール楽屋1号室', $t['txtChuheya7'] . '/' . $t['txtChuheya8'] . '/' . $t['txtChuheya9']);
        } elseif ($t['txtChuheya8'] !== '-') {
            $x->text('**中ホール楽屋1号室', $t['txtChuheya7'] . '/' . $t['txtChuheya8']);
        } elseif ($t['txtChuheya7'] !== '-') {
            $x->text('**中ホール楽屋1号室', $t['txtChuheya7']);
        }
        if ($t['txtChuheya12'] !== '-') {
            $x->text('**中ホール楽屋2号室', $t['txtChuheya10'] . '/' . $t['txtChuheya11'] . '/' . $t['txtChuheya12']);
        } elseif ($t['txtChuheya11'] !== '-') {
            $x->text('**中ホール楽屋2号室', $t['txtChuheya10'] . '/' . $t['txtChuheya11']);
        } elseif ($t['txtChuheya10'] !== '-') {
            $x->text('**中ホール楽屋2号室', $t['txtChuheya10']);
        }
        if ($t['txtChuheya15'] !== '-') {
            $x->text('**中ホール楽屋3号室', $t['txtChuheya13'] . '/' . $t['txtChuheya14'] . '/' . $t['txtChuheya15']);
        } elseif ($t['txtChuheya14'] !== '-') {
            $x->text('**中ホール楽屋3号室', $t['txtChuheya13'] . '/' . $t['txtChuheya14']);
        } elseif ($t['txtChuheya13'] !== '-') {
            $x->text('**中ホール楽屋3号室', $t['txtChuheya13']);
        }
        if ($t['txtChuheya18'] !== '-') {
            $x->text('**中ホール楽屋4号室', $t['txtChuheya16'] . '/' . $t['txtChuheya17'] . '/' . $t['txtChuheya18']);
        } elseif ($t['txtChuheya17'] !== '-') {
            $x->text('**中ホール楽屋4号室', $t['txtChuheya16'] . '/' . $t['txtChuheya17']);
        } elseif ($t['txtChuheya16'] !== '-') {
            $x->text('**中ホール楽屋4号室', $t['txtChuheya16']);
        }
        if ($t['txtChuheya21'] !== '-') {
            $x->text('**中ホール楽屋5号室', $t['txtChuheya19'] . '/' . $t['txtChuheya20'] . '/' . $t['txtChuheya21']);
        } elseif ($t['txtChuheya20'] !== '-') {
            $x->text('**中ホール楽屋5号室', $t['txtChuheya19'] . '/' . $t['txtChuheya20']);
        } elseif ($t['txtChuheya19'] !== '-') {
            $x->text('**中ホール楽屋5号室', $t['txtChuheya19']);
        }
        if ($t['txtChuheya24'] !== '-') {
            $x->text('**中ホール楽屋6号室', $t['txtChuheya22'] . '/' . $t['txtChuheya23'] . '/' . $t['txtChuheya24']);
        } elseif ($t['txtChuheya23'] !== '-') {
            $x->text('**中ホール楽屋6号室', $t['txtChuheya22'] . '/' . $t['txtChuheya23']);
        } elseif ($t['txtChuheya22'] !== '-') {
            $x->text('**中ホール楽屋6号室', $t['txtChuheya22']);
        }
        if ($t['txtChuheya27'] !== '-') {
            $x->text('**中ホール楽屋7号室', $t['txtChuheya25'] . '/' . $t['txtChuheya26'] . '/' . $t['txtChuheya27']);
        } elseif ($t['txtChuheya26'] !== '-') {
            $x->text('**中ホール楽屋7号室', $t['txtChuheya25'] . '/' . $t['txtChuheya26']);
        } elseif ($t['txtChuheya25'] !== '-') {
            $x->text('**中ホール楽屋7号室', $t['txtChuheya25']);
        }
        if ($t['txtChuheya30'] !== '-') {
            $x->text('**中ホール楽屋8号室', $t['txtChuheya28'] . '/' . $t['txtChuheya29'] . '/' . $t['txtChuheya30']);
        } elseif ($t['txtChuheya29'] !== '-') {
            $x->text('**中ホール楽屋8号室', $t['txtChuheya28'] . '/' . $t['txtChuheya29']);
        } elseif ($t['txtChuheya28'] !== '-') {
            $x->text('**中ホール楽屋8号室', $t['txtChuheya28']);
        }
        if ($t['txtChuheya33'] !== '-') {
            $x->text('**中ホール楽屋事務室', $t['txtChuheya31'] . '/' . $t['txtChuheya32'] . '/' . $t['txtChuheya33']);
        } elseif ($t['txtChuheya32'] !== '-') {
            $x->text('**中ホール楽屋事務室', $t['txtChuheya31'] . '/' . $t['txtChuheya32']);
        } elseif ($t['txtChuheya31'] !== '-') {
            $x->text('**中ホール楽屋事務室', $t['txtChuheya31']);
        }
        if ($t['txtChuheya36'] !== '-') {
            $x->text('**中ホール主催者事務室', $t['txtChuheya34'] . '/' . $t['txtChuheya35'] . '/' . $t['txtChuheya36']);
        } elseif ($t['txtChuheya35'] !== '-') {
            $x->text('**中ホール主催者事務室', $t['txtChuheya34'] . '/' . $t['txtChuheya35']);
        } elseif ($t['txtChuheya34'] !== '-') {
            $x->text('**中ホール主催者事務室', $t['txtChuheya34']);
        }
        $x->text('**中ホール備考', $t['txtBiko2']);
        if ($t['txtConheya3'] !== '-') {
            $x->text('**２１会議室', $t['txtConheya1'] . '/' . $t['txtConheya2'] . '/' . $t['txtConheya3']);
        } elseif ($t['txtConheya2'] !== '-') {
            $x->text('**２１会議室', $t['txtConheya1'] . '/' . $t['txtConheya2']);
        } elseif ($t['txtConheya1'] !== '-') {
            $x->text('**２１会議室', $t['txtConheya1']);
        }
        if ($t['txtConheya6'] !== '-') {
            $x->text('**２２会議室', $t['txtConheya4'] . '/' . $t['txtConheya5'] . '/' . $t['txtConheya6']);
        } elseif ($t['txtConheya5'] !== '-') {
            $x->text('**２２会議室', $t['txtConheya4'] . '/' . $t['txtConheya5']);
        } elseif ($t['txtConheya4'] !== '-') {
            $x->text('**２２会議室', $t['txtConheya4']);
        }
        if ($t['txtConheya9'] !== '-') {
            $x->text('**２３会議室', $t['txtConheya7'] . '/' . $t['txtConheya8'] . '/' . $t['txtConheya9']);
        } elseif ($t['txtConheya8'] !== '-') {
            $x->text('**２３会議室', $t['txtConheya7'] . '/' . $t['txtConheya8']);
        } elseif ($t['txtConheya7'] !== '-') {
            $x->text('**２３会議室', $t['txtConheya7']);
        }
        if ($t['txtConheya12'] !== '-') {
            $x->text('**貴賓室', $t['txtConheya10'] . '/' . $t['txtConheya11'] . '/' . $t['txtConheya12']);
        } elseif ($t['txtConheya11'] !== '-') {
            $x->text('**貴賓室', $t['txtConheya10'] . '/' . $t['txtConheya11']);
        } elseif ($t['txtConheya10'] !== '-') {
            $x->text('**貴賓室', $t['txtConheya10']);
        }
        if ($t['txtConheya15'] !== '-') {
            $x->text('**主催者事務室', $t['txtConheya13'] . '/' . $t['txtConheya14'] . '/' . $t['txtConheya15']);
        } elseif ($t['txtConheya14'] !== '-') {
            $x->text('**主催者事務室', $t['txtConheya13'] . '/' . $t['txtConheya14']);
        } elseif ($t['txtConheya13'] !== '-') {
            $x->text('**主催者事務室', $t['txtConheya13']);
        }
        if ($t['txtConheya18'] !== '-') {
            $x->text('**３１会議室', $t['txtConheya16'] . '/' . $t['txtConheya17'] . '/' . $t['txtConheya18']);
        } elseif ($t['txtConheya17'] !== '-') {
            $x->text('**３１会議室', $t['txtConheya16'] . '/' . $t['txtConheya17']);
        } elseif ($t['txtConheya16'] !== '-') {
            $x->text('**３１会議室', $t['txtConheya16']);
        }
        if ($t['txtConheya21'] !== '-') {
            $x->text('**３２会議室', $t['txtConheya19'] . '/' . $t['txtConheya20'] . '/' . $t['txtConheya21']);
        } elseif ($t['txtConheya20'] !== '-') {
            $x->text('**３２会議室', $t['txtConheya19'] . '/' . $t['txtConheya20']);
        } elseif ($t['txtConheya19'] !== '-') {
            $x->text('**３２会議室', $t['txtConheya19']);
        }
        if ($t['txtConheya24'] !== '-') {
            $x->text('**３Ｆパントリー', $t['txtConheya22'] . '/' . $t['txtConheya23'] . '/' . $t['txtConheya24']);
        } elseif ($t['txtConheya23'] !== '-') {
            $x->text('**３Ｆパントリー', $t['txtConheya22'] . '/' . $t['txtConheya23']);
        } elseif ($t['txtConheya22'] !== '-') {
            $x->text('**３Ｆパントリー', $t['txtConheya22']);
        }
        if ($t['txtConheya27'] !== '-') {
            $x->text('**４１会議室', $t['txtConheya25'] . '/' . $t['txtConheya26'] . '/' . $t['txtConheya27']);
        } elseif ($t['txtConheya26'] !== '-') {
            $x->text('**４１会議室', $t['txtConheya25'] . '/' . $t['txtConheya26']);
        } elseif ($t['txtConheya25'] !== '-') {
            $x->text('**４１会議室', $t['txtConheya25']);
        }
        if ($t['txtConheya30'] !== '-') {
            $x->text('**４３会議室', $t['txtConheya28'] . '/' . $t['txtConheya29'] . '/' . $t['txtConheya30']);
        } elseif ($t['txtConheya29'] !== '-') {
            $x->text('**４３会議室', $t['txtConheya28'] . '/' . $t['txtConheya29']);
        } elseif ($t['txtConheya28'] !== '-') {
            $x->text('**４３会議室', $t['txtConheya28']);
        }
        if ($t['txtConheya33'] !== '-') {
            $x->text('**４４会議室', $t['txtConheya31'] . '/' . $t['txtConheya32'] . '/' . $t['txtConheya33']);
        } elseif ($t['txtConheya32'] !== '-') {
            $x->text('**４４会議室', $t['txtConheya31'] . '/' . $t['txtConheya32']);
        } elseif ($t['txtConheya31'] !== '-') {
            $x->text('**４４会議室', $t['txtConheya31']);
        }
        if ($t['txtConheya36'] !== '-') {
            $x->text('**４５会議室', $t['txtConheya34'] . '/' . $t['txtConheya35'] . '/' . $t['txtConheya36']);
        } elseif ($t['txtConheya35'] !== '-') {
            $x->text('**４５会議室', $t['txtConheya34'] . '/' . $t['txtConheya35']);
        } elseif ($t['txtConheya34'] !== '-') {
            $x->text('**４５会議室', $t['txtConheya34']);
        }
        if ($t['txtConheya39'] !== '-') {
            $x->text('**４Ｆパントリー', $t['txtConheya37'] . '/' . $t['txtConheya38'] . '/' . $t['txtConheya39']);
        } elseif ($t['txtConheya38'] !== '-') {
            $x->text('**４Ｆパントリー', $t['txtConheya37'] . '/' . $t['txtConheya38']);
        } elseif ($t['txtConheya37'] !== '-') {
            $x->text('**４Ｆパントリー', $t['txtConheya37']);
        }
        if ($t['txtConheya42'] !== '-') {
            $x->text('**５１会議室', $t['txtConheya40'] . '/' . $t['txtConheya41'] . '/' . $t['txtConheya42']);
        } elseif ($t['txtConheya41'] !== '-') {
            $x->text('**５１会議室', $t['txtConheya40'] . '/' . $t['txtConheya41']);
        } elseif ($t['txtConheya40'] !== '-') {
            $x->text('**５１会議室', $t['txtConheya40']);
        }
        if ($t['txtConheya45'] !== '-') {
            $x->text('**５２会議室', $t['txtConheya43'] . '/' . $t['txtConheya44'] . '/' . $t['txtConheya45']);
        } elseif ($t['txtConheya44'] !== '-') {
            $x->text('**５２会議室', $t['txtConheya43'] . '/' . $t['txtConheya44']);
        } elseif ($t['txtConheya43'] !== '-') {
            $x->text('**５２会議室', $t['txtConheya43']);
        }
        if ($t['txtConheya48'] !== '-') {
            $x->text('**５３会議室', $t['txtConheya46'] . '/' . $t['txtConheya47'] . '/' . $t['txtConheya48']);
        } elseif ($t['txtConheya47'] !== '-') {
            $x->text('**５３会議室', $t['txtConheya46'] . '/' . $t['txtConheya47']);
        } elseif ($t['txtConheya46'] !== '-') {
            $x->text('**５３会議室', $t['txtConheya46']);
        }
        if ($t['txtConheya51'] !== '-') {
            $x->text('**５４会議室', $t['txtConheya49'] . '/' . $t['txtConheya50'] . '/' . $t['txtConheya51']);
        } elseif ($t['txtConheya50'] !== '-') {
            $x->text('**５４会議室', $t['txtConheya49'] . '/' . $t['txtConheya50']);
        } elseif ($t['txtConheya49'] !== '-') {
            $x->text('**５４会議室', $t['txtConheya49']);
        }
        $x->text('**空調注意', $t['txtChui']);
        $x->text('**コングレス備考', $t['txtBiko3']);
    }
}
