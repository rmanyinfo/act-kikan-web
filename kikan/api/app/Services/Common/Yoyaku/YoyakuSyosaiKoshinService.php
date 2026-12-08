<?php

declare(strict_types=1);

namespace App\Services\Common\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\HanteiService;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use App\Services\Common\Ryokin\VbMath;
use RuntimeException;

/**
 * 予約詳細の更新（現行 f_yoyakusyosaiDAO.UpdateYoyakuSyosaiMainTrn と、その中で呼ぶ DAO の処理）
 *
 * 流れ（現行の順のまま）：
 *   1. 施設・部屋・使用日・使用時間帯が変わったか取消なら：前の予約状況を解除、諸室・備品の予約を消す
 *   2. 諸室の使用料を計算し直す
 *   3. 諸室・備品・駐車場・雑収入の合計を入れて、予約詳細を書く（変更履歴も）
 *   4. 見積でなく取消でもなければ：予約状況を入れる（重なれば「予約が重複しました」で止める）、＊部屋の延長の印
 *   5. 同じ予約の全詳細の使用料を計算し直して書く（変更履歴も）
 *   6. 予約共通を集計し直して書く（変更履歴も）
 * 呼ぶ側のトランザクションの中で使う。止めるときは例外（ロールバック）。
 *
 * 現行との違い・まだのもの（docs/画面/No008_施設予約.md 区切り3）：
 *   ・大ホール・中ホールの混在（諸室にもう一方のホールがある）で解除が要るときは、現行は別の予約状況の処理（CehckAndUpdateYoyakuJyokyoTrn）を
 *     呼ぶ。Web版はまだ写していないので、メッセージを出して止める（何も書かない）
 *   ・現行は ModuleSiyouryoCalc の共有変数を使い回す。Web版は1回の登録で1つの SiyouryoCalc を使う
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
class YoyakuSyosaiKoshinService
{
    /** 予約変更履歴（予約詳細）に書く項目：[列, 項目名, 区分（X：文字 9：数）, 前の値の列, 書式, 後の値の列, 書式]（現行 InsertYoyakuHenkoRirekiSyosaiTrn の順。前・後の列が違う所も現行のまま） */
    private const RIREKI_SYOSAI = [
        ['siyoub', '使用日', 'X', 'siyoub', null, 'siyoub', null],
        ['siyouh1', '使用時間帯（１）', 'X', 'siyouh1', null, 'siyouh1', null],
        ['siyouh2', '使用時間帯（２）', 'X', 'siyouh2', null, 'siyouh2', null],
        ['statim', '開始時間', 'X', 'statim', '00:00', 'statim', '00:00'],
        ['endtim', '終了時間', 'X', 'endtim', '00:00', 'endtim', '00:00'],
        ['enchob', '延長（前）', '9', 'enchob', null, 'enchob', null],
        ['enchoa', '延長（後）', '9', 'enchoa', null, 'enchoa', null],
        ['sisecd', '施設コード', 'X', 'sisecd', null, 'sisecd', null],
        ['heyacd', '部屋コード', 'X', 'heyacd', null, 'heyacd', null],
        ['eiri', '営利区分', 'X', 'eiri', null, 'eiri', null],
        ['torflg', '取消区分', 'X', 'torflg', null, 'torflg', null],
        ['ryoh1', '料金計算時間帯（１）', 'X', 'ryoh1', null, 'ryoh1', null],
        ['ryoh2', '料金計算時間帯（２）', 'X', 'ryoh2', null, 'ryoh2', null],
        ['ryoh3', '料金計算時間帯（３）', 'X', 'ryoh3', null, 'ryoh3', null],
        ['junbih', '準備課金時間帯　　　', 'X', 'junbih', null, 'junbih', null],
        ['j_sta', '準備開始時間　　　　', 'X', 'j_sta', '00:00', 'j_sta', '00:00'],
        ['j_end', '準備終了時間', 'X', 'j_end', '0000', 'j_end', '0000'],
        ['rihah1', 'リハ課金時間帯（１）', 'X', 'rihah1', null, 'rihah1', null],
        ['r_sta1', 'リハ開始時間（１）', 'X', 'r_sta1', '0000', 'r_sta1', '0000'],
        ['r_end1', 'リハ終了時間（１）', 'X', 'r_end1', '0000', 'r_end1', '0000'],
        ['rihah2', 'リハ課金時間帯（２）', 'X', 'rihah2', null, 'rihah2', null],
        ['r_sta2', 'リハ開始時間（２）', 'X', 'r_sta2', '0000', 'r_sta2', '0000'],
        ['r_end2', 'リハ終了時間（２）　', 'X', 'r_end2', '0000', 'r_end2', '0000'],
        ['kaijou1', '開場時間（１）', 'X', 'kaijou1', '0000', 'kaijou1', '0000'],
        ['kaijou2', '開場時間（２）', 'X', 'kaijou2', '0000', 'kaijou2', '0000'],
        ['honh1', '本番課金時間帯（１）', 'X', 'honh1', null, 'honh1', null],
        ['h_sta1', '本番開始時間（１）　', 'X', 'h_sta1', '0000', 'h_sta1', '0000'],
        ['h_end1', '本番終了時間（１）　', 'X', 'h_end1', '0000', 'h_end1', '0000'],
        ['honh2', '本番課金時間帯（２）', 'X', 'honh2', null, 'honh2', null],
        ['h_sta2', '本番開始時間（２）', 'X', 'h_sta2', '0000', 'h_sta2', '0000'],
        ['h_end2', '本番終了時間（２）', 'X', 'h_end2', '0000', 'h_end2', '0000'],
        ['nyujou1', '入場料（１）', '9', 'nyujou1', null, 'nyujou1', null],
        ['nyujou2', '入場料（２）', '9', 'nyujou2', null, 'nyujou2', null],
        ['tekyoh', '撤去課金時間帯', 'X', 'tekyoh', null, 'tekyoh', null],
        ['t_sta', '撤去開始時間', 'X', 't_sta', '0000', 't_sta', '0000'],
        ['t_end', '撤去終了時間', 'X', 't_end', '0000', 't_end', '0000'],
        ['sueokih', '据置課金時間帯', 'X', 'sueokih', null, 'sueokih', null],
        ['s_sta', '据置開始時間', 'X', 'j_sta', '0000', 'j_sta', '0000'],
        ['s_end', '据置終了時間', 'X', 's_end', '0000', 's_end', '0000'],
        ['reikbn', '冷暖房使用', 'X', 'reikbn', null, 'reikbn', null],
        ['reista1', '冷暖房開始時間', 'X', 'reista1', '0000', 'reista1', '0000'],
        ['reiend2', '冷暖房終了時間', 'X', 'reiend1', '0000', 'reiend1', '0000'],
        ['kyaflg', 'キャンセル待ちフラグ', 'X', 'kyaflg', null, 'kyaflg', null],
        ['skijyr', '施設基準料', '9', 'skijyr', null, 'skijyr', null],
        ['schokr', '施設超過料', '9', 'schokr', null, 'schokr', null],
        ['syosir', '諸室使用料', '9', 'syosir', null, 'syosir', null],
        ['bihinr', '備品使用料', '9', 'bihinr', null, 'bihinr', null],
        ['reir', '冷暖房使用料', '9', 'reir', null, 'reir', null],
        ['denkis', '電気使用量', '9', 'denkis', null, 'denkis', null],
        ['denkir', '電気使用料金', '9', 'denkir', null, 'denkir', null],
        ['suidos', '水道使用量', '9', 'suidos', null, 'suidos', null],
        ['suidor', '水道使用料金', '9', 'suidor', null, 'suidor', null],
        ['telr', '電話使用料金', '9', 'telr', null, 'telr', null],
        ['reihosei', '冷暖房補正', '9', 'reihosei', null, 'reihosei', null],
        ['cyusyar', '駐車場料金', '9', 'cyusyar', null, 'cyusyar', null],
        ['zatur', '雑収入', '9', 'zatur', null, 'zatur', null],
        ['penar', 'ペナルティ額', '9', 'penar', null, 'penar', null],
        ['gokeir', '合計使用料', '9', 'gokeir', null, 'gokeir', null],
        ['seisum', '主施設請求済額', '9', 'seisum', null, 'seisum', null],
        ['genmcd', '減免理由コード', 'X', 'genmcd', null, 'genmcd', null],
        ['genmri', '減免率', '9', 'genmri', null, 'genmri', null],
        ['penkbn', 'ペナルティ有無区分　', 'X', 'penkbn', null, 'penkbn', null],
        ['hukkbn', '複合利用区分', 'X', 'hukkbn', null, 'hukkbn', null],
        ['hukrit', '複合利用料金率', '9', 'hukrit', null, 'hukrit', null],
        ['kyukbn', '土日祝祭日区分', 'X', 'kyukbn', null, 'kyukbn', null],
        ['akijun', '施設午前基準料', '9', 'akijun', null, 'akijun', null],
        ['pkijun', '施設午後基準料', '9', 'pkijun', null, 'pkijun', null],
        ['nkijun', '施設夜間基準料', '9', 'nkijun', null, 'nkijun', null],
        ['cantor', 'キャンセル取消区分', 'X', 'cantor', null, 'cantor', null],
    ];

    /** 予約変更履歴（予約共通）：[列, 項目名, 区分]（現行 InsertYoyakuHenkoRirekiKyotuTrn。予約番号の行は条件が成り立たないので書かない＝現行どおり） */
    private const RIREKI_KYOTU = [
        ['kyokab', '確認書年月日', 'X'],
        ['kokcd', '顧客コード', 'X'],
        ['saiji', '催事規模', '9'],
        ['dankai', '予約段階', 'X'],
        ['telkbn', '電話料徴収区分', 'X'],
        ['genmcd', '減免理由コード', 'X'],
        ['genmri', '減免率', '9'],
        ['kounou', '後納区分', 'X'],
    ];

    /** 予約共通の金額で、集計した値を入れる列（点検・弾込の段階 9・H は 0） */
    private const KYOTU_KINGAKU = [
        'skijyr', 'schokr', 'syosir', 'bihinr', 'reir', 'denkir', 'suidor', 'telr', 'reihosei', 'cyusyar', 'zatur', 'kihonr', 'knukir', 'penar',
        'akijun', 'pkijun', 'nkijun', 'akihon', 'pkihon', 'nkihon',
    ];

    private int $today;

    private SiyouryoCalc $calc;

    /** @var list<array{title:string,message:string}> 現行で、出して先へ進んでいたメッセージ */
    public array $warnings = [];

    public function __construct(
        private readonly YoyakuSyosaiKoshinRepository $repo,
        private readonly YoyakuJyokyoSyosaiService $jyokyo,
        private readonly RyokinMasterRepository $master,
    ) {
        $this->today = (int) date('Ymd');
        $this->calc = new SiyouryoCalc();
    }

    /**
     * 現行 UpdateYoyakuSyosaiMainTrn
     *
     * @param array<string, mixed> $v 画面で作った予約詳細の1行（全部の列）
     */
    public function main(int $opecd, array $v): void
    {
        $yn = (int) $v['ynendo'];
        $yr = (int) $v['yrenbn'];
        $ye = (int) $v['yoyeda'];

        $K = $this->repo->kyotu($yn, $yr);
        $old = $this->repo->syosai($yn, $yr, $ye);
        if ($K === null || $old === null) {
            throw new KikanMessageException('登録エラー', '予約詳細の登録に失敗しました。');
        }

        // 諸室一覧
        $syoshitu = $this->repo->syoshituList($yn, $yr, $ye);

        // 諸室・備品予約の取消判定
        $ne = static fn (string $c): bool => (string) $old[$c] !== (string) $v[$c];
        if ($ne('sisecd') || $ne('heyacd') || (int) $old['siyoub'] !== (int) $v['siyoub'] || $ne('siyouh1') || $ne('siyouh2') || (int) $v['torflg'] === 2) {
            $oldHeya = $this->heya((string) $old['sisecd'], (string) $old['heyacd']);

            // 予約状況の解除
            if ((int) $oldHeya['bunkbn'] === 0) {
                $this->jyokyoCheck((int) $old['siyoub'], (string) $old['sisecd'], (string) $old['heyacd'], $yn, $yr, $ye, true, false, (int) $v['torflg']);
            } else {
                $bun = $this->repo->bunkatuheya((string) $oldHeya['sisecd'], (string) $oldHeya['heyacd']);
                if ($bun === null) {
                    throw new KikanMessageException('登録エラー', '予約詳細の登録に失敗しました。');
                }
                for ($i = 1; $i <= 30; $i++) {
                    $buncd = YoyakuJyokyoSyosaiService::buncd($bun, $i);
                    if ($buncd === '') {
                        break;
                    }
                    $this->jyokyoCheck((int) $old['siyoub'], (string) $old['sisecd'], $buncd, $yn, $yr, $ye, true, true, (int) $v['torflg']);
                }
            }

            // 混在判定（大ホールの予約に中ホールの諸室、中ホールの予約に大ホールの諸室）
            $konzai = false;
            $other = ['02' => '01', '01' => '02'][(string) $old['sisecd']] ?? null;
            foreach ($other === null ? [] : $syoshitu as $s) {
                if ((string) $s['syosis'] === $other) {
                    $konzai = true;
                    break;
                }
            }
            if ($konzai) {
                // 現行は UpdateSyoshituTrn（もう一方のホールの予約状況の解除・予約共通の更新「82」）を呼ぶ。Web版はまだ（クラスの説明）
                throw new KikanMessageException('予約詳細', "大ホール・中ホールをまたぐ諸室がある予約の、施設・部屋・使用日・時間帯の変更と取消は、\nWeb版ではまだできません。現行のシステムで操作してください。");
            }

            // 諸室予約の削除
            $this->repo->syoshituDelete($yn, $yr, $ye);

            // 備品予約の削除
            $bihin = $this->repo->bihinList($yn, $yr, $ye);
            if (count($bihin) > 0) {
                $this->bihinDelete($opecd, $yn, $yr, $ye, $bihin);
            }
        }

        // 諸室の再計算（現行は削除の前に読んだ一覧のまま更新する。消したあとなら 0 行の更新になる）
        foreach ($syoshitu as $s) {
            $ymd = (int) $v['siyoub'];
            $sise = (string) $s['syosis'];
            $hey = (string) $s['syohey'];
            $nyujou = $this->max3($v);
            $genmri = (int) $v['tgenmri'] !== 0 ? (int) $v['tgenmri'] : 0;
            $heyaS = $this->heya($sise, $hey);
            $in = [
                'indankai' => '', 'insisecd' => $sise, 'inheyacd' => $hey, 'insiyoymd' => $ymd, 'insyukbn' => 1, 'injtai1' => '', 'injtai2' => '',
                'instat' => (int) $s['statim'], 'inendt' => (int) $s['endtim'],
                'injstat' => 0, 'injendt' => 0, 'inrstat1' => 0, 'inrendt1' => 0, 'inrstat2' => 0, 'inrendt2' => 0,
                'inhstat1' => 0, 'inhendt1' => 0, 'inhstat2' => 0, 'inhendt2' => 0, 'intstat' => 0, 'intendt' => 0, 'insstat' => 0, 'insendt' => 0,
                'innyujou' => $nyujou, 'ingenmri' => $genmri, 'ineiri' => 0, 'inhukugo' => 0, 'insyukud' => 0,
                'inkeitai' => RyokinService::jikanKubun($heyaS, $ymd), 'intandok' => 0,
            ];
            $out = $this->siyouryo($in, $heyaS);
            if ((int) $out['RET'] === 0) {
                $s['siyour'] = VbMath::cint($out['OUTSKHRYO']);
            }
            $s['rewymd'] = $this->today;
            $this->repo->syoshituUpdate($s);
        }

        // 諸室・備品・駐車場・雑収入の合計
        $v['syosir'] = $this->repo->syoshituSiyouGokei($yn, $yr, $ye);
        $v['sschokg'] = $this->repo->syoshituEnchoGokei($yn, $yr, $ye);
        $v['sskijyg'] = (int) $v['syosir'] - (int) $v['sschokg'];
        $v['bihinr'] = $this->repo->bihinGokei($yn, $yr, $ye) + $this->repo->cyusyaGokei($yn, $yr, $ye);
        $v['zatur'] = $this->repo->zatuGokei($yn, $yr, $ye);

        // 予約詳細の更新と履歴
        $this->syosaiAndRireki($opecd, $v);

        $heya = $this->heya((string) $v['sisecd'], (string) $v['heyacd']);
        if ((string) $K['dankai'] !== 'M' && (int) $v['torflg'] !== 2) {
            // 予約状況の更新（見積は予約状況を登録しない）
            if ((int) $heya['bunkbn'] === 0) {
                $this->jyokyoCheck((int) $v['siyoub'], (string) $v['sisecd'], (string) $v['heyacd'], $yn, $yr, $ye, false, false, (int) $v['torflg']);
            } else {
                $bun = $this->repo->bunkatuheya((string) $heya['sisecd'], (string) $heya['heyacd']);
                if ($bun === null) {
                    throw new KikanMessageException('登録エラー', '予約詳細の登録に失敗しました。');
                }
                for ($i = 1; $i <= 30; $i++) {
                    $buncd = YoyakuJyokyoSyosaiService::buncd($bun, $i);
                    if ($buncd === '') {
                        break;
                    }
                    $this->jyokyoCheck((int) $v['siyoub'], (string) $v['sisecd'], $buncd, $yn, $yr, $ye, false, true, (int) $v['torflg']);
                }
            }

            // ＊部屋の前後延長（2021-10-05 現行）
            $bun2 = $this->repo->bunkatuheya((string) $v['sisecd'], (string) $v['heyacd']);
            if ($bun2 !== null) {
                for ($i = 1; $i <= 30; $i++) {
                    $buncd2 = YoyakuJyokyoSyosaiService::buncd($bun2, $i);
                    if ($buncd2 === '') {
                        break;
                    }
                    $this->update2($yn, $yr, (int) $v['siyoub'], (string) $v['sisecd'], $buncd2);
                }
            } else {
                $this->update2($yn, $yr, (int) $v['siyoub'], (string) $v['sisecd'], (string) $v['heyacd']);
            }
            $this->update4($yn, $yr, (int) $v['siyoub'], (string) $v['sisecd']);
        }

        // 当予約の全詳細の再計算
        $list = $this->repo->syosaiList($yn, $yr);
        $pena = false;
        $wari = false;
        $warikin = 0;
        $teki = false;
        $kftng = 0;
        $sftng = 0;
        $unyo = $this->master->unyojyoken() ?? [];
        foreach ($list as $d) {
            if ((int) $d['penkbn'] === 1) {
                $pena = true;
            }
            if ((int) $d['wariflg'] === 1) {
                $wari = true;
            }
            $saiji = (int) $K['saiji'];
            $dankai = (string) $K['dankai'];
            $mokucd = (int) $K['mokucd'];
            if ((int) $d['kyaflg'] === 1 || (int) $d['torflg'] === 2
                || ($saiji === 5 && $dankai === '9' && $mokucd === 98)
                || ($saiji === 5 && $dankai === 'A' && $mokucd === 99)
                || ($saiji === 5 && $dankai === 'H' && $mokucd === 97)) {
                // 取消・キャンセル待ち・点検など：合計はペナルティ額（2023-03-24 現行）、ほかの料金は 0
                $d['gokeir'] = (int) $d['penar'] === 0 ? 0 : (int) $d['penar'];
                foreach (['denkir', 'suidor', 'telr', 'reihosei', 'cyusyar', 'zatur', 'warikin', 'kftng'] as $c) {
                    $d[$c] = 0;
                }
            } else {
                $d = $this->recalcRow($d, $v, $K, $list, $unyo);
                $warikin += (int) $d['warikin'];
            }

            // 市負担（2015-02-04 現行）：取消の行も、ここで kftng を入れ直す（現行どおり）
            if ((int) $d['tekiflg'] === 1) {
                $teki = true;
            }
            $d['kftng'] = (int) $d['gokeir'] - (int) $d['sftng'];
            $kftng += (int) $d['kftng'];
            $sftng += (int) $d['sftng'];

            $d['rewymd'] = $this->today;
            $this->syosaiAndRireki($opecd, $d);
        }

        // 使用開始日・終了日
        [$sta, $end] = $this->repo->staEnd($yn, $yr);
        if (! ($sta === 0 && $end === 0)) {
            $K['staymd'] = $sta;
            $K['endymd'] = $end;
        }
        $K['ninzu'] = $this->repo->sumNinzu($yn, $yr);

        // 件数（取消でない詳細が無くなれば、予約共通も取消）
        $syoriNo = '42';
        if ($this->repo->kensu($yn, $yr) === 0) {
            $syoriNo = '53';
            $K['torflg'] = 2;
        }
        $K['wariflg'] = $wari ? 1 : 0;
        $K['warikin'] = $warikin;
        $K['penkbn'] = $pena ? 1 : 0;
        $K['tekiflg'] = $teki ? 1 : 0;
        $K['kftng'] = $kftng;
        $K['sftng'] = $sftng;
        if ($teki) {
            $K['kounou'] = 1;
        }

        $this->kyotuAndRireki($opecd, $syoriNo, $K);
    }

    /**
     * 全再計算の1行（現行 UpdateYoyakuSyosaiMainTrn の Else の中）
     *
     * 使用料の計算に渡す使用日は、編集した詳細の使用日（$v['siyoub']）。延長の計算だけは各行の使用日（現行どおり。2026-07-07 現行）。
     *
     * @param array<string, mixed>       $d
     * @param array<string, mixed>       $v
     * @param array<string, mixed>       $K
     * @param list<array<string, mixed>> $list
     * @param array<string, mixed>       $unyo
     * @return array<string, mixed>
     */
    private function recalcRow(array $d, array $v, array $K, array $list, array $unyo): array
    {
        $ymd = (int) $d['siyoub'];
        $hsta1 = (int) $d['kaijou1'] !== 0 ? (int) $d['kaijou1'] : (int) $d['h_sta1'];
        $hsta2 = (int) $d['kaijou2'] !== 0 ? (int) $d['kaijou2'] : (int) $d['h_sta2'];
        $nyujou = $this->max3($d);
        $heya2 = $this->heya((string) $d['sisecd'], (string) $d['heyacd']);
        $timkbn = RyokinService::jikanKubun($heya2, $ymd);

        // 使用日の税率（2014-02-21 現行）
        $u = static fn (string $k): int => (int) ($unyo[$k] ?? 0);
        if ($u('tekib2') <= $ymd) {
            $d['zei2'] = $u('tekib3') <= $ymd ? ($u('tekib4') <= $ymd ? $u('zei4') : $u('zei3')) : $u('zei2');
        } else {
            $d['zei2'] = $u('zei1');
        }

        // 休日区分（2029/10/01 より前は、展示イベントホールの複数日を平日扱い）
        $kyukbn = 0;
        if (checkdate(intdiv($ymd, 100) % 100, $ymd % 100, intdiv($ymd, 10000))) {
            $syu = HanteiService::syukubi($this->master->calendar((string) $d['sisecd'], intdiv($ymd, 100)), (string) $d['sisecd'], $ymd);
            if ($syu['RET'] === 0) {
                $kyukbn = $syu['TEKIKBN'];
            }
        }
        if ($ymd < HanteiService::FUKUSUBI_KIRIKAE && $kyukbn === 1) {
            $tenj = $this->repo->syosaiList2((int) $d['ynendo'], (int) $d['yrenbn'], HanteiService::TENJ);
            $kyukbn = HanteiService::kyukbn($kyukbn, $ymd, $tenj, (int) $d['yoyeda']);
        }

        // 複合利用
        $huk = HanteiService::hukugo($list, (int) $d['yoyeda'], $ymd, (string) $d['sisecd'], $u('hukugo1'));
        $hukkbn = $huk['RET'] === 0 ? $huk['OUTHKBN'] : 0;

        // リハ2・本番2の終了は、3回目があればそれ（2017-02-09 現行）
        $rend2 = (int) $d['r_end3'] !== 0 ? (int) $d['r_end3'] : (int) $d['r_end2'];
        $hend2 = (int) $d['h_end3'] !== 0 ? (int) $d['h_end3'] : (int) $d['h_end2'];

        $in = static fn (int $siyoymd, int $genmri): array => [
            'indankai' => (string) $K['dankai'], 'insisecd' => (string) $d['sisecd'], 'inheyacd' => (string) $d['heyacd'], 'insiyoymd' => $siyoymd,
            'insyukbn' => 0, 'injtai1' => (string) $d['siyouh1'], 'injtai2' => (string) $d['siyouh2'],
            'instat' => (int) $d['statim'], 'inendt' => (int) $d['endtim'], 'injstat' => (int) $d['j_sta'], 'injendt' => (int) $d['j_end'],
            'inrstat1' => (int) $d['r_sta1'], 'inrendt1' => (int) $d['r_end1'], 'inrstat2' => (int) $d['r_sta2'], 'inrendt2' => $rend2,
            'inhstat1' => $hsta1, 'inhendt1' => (int) $d['h_end1'], 'inhstat2' => $hsta2, 'inhendt2' => $hend2,
            'intstat' => (int) $d['t_sta'], 'intendt' => (int) $d['t_end'], 'insstat' => (int) $d['s_sta'], 'insendt' => (int) $d['s_end'],
            'innyujou' => $nyujou, 'ingenmri' => $genmri, 'ineiri' => (int) $d['eiri'], 'inhukugo' => $hukkbn, 'insyukud' => $kyukbn,
            'inkeitai' => $timkbn, 'intandok' => (int) $d['rihatan'],
        ];
        $siyoymd = (int) $v['siyoub'];

        // 減免の前の施設使用料（減免措置一覧で使う。2017-02-27 現行）
        $o = $this->siyouryo($in($siyoymd, 0), $heya2);
        if ((int) $o['RET'] === 0) {
            $d['skijyr'] = VbMath::cint($o['OUTSKJRYO']);
            $d['schokr'] = VbMath::cint($o['OUTSCHORYO']);
            $d['mgokeir'] = (int) $d['skijyr'] + (int) $d['schokr'];
        }

        // 使用料
        $o = $this->siyouryo($in($siyoymd, (int) $d['genmri']), $heya2);
        if ((int) $o['RET'] !== 0) {
            throw new KikanMessageException('予約詳細', '使用料計算が失敗しました。');
        }
        $d['ryoh1'] = $o['OUTKJTAI1'];
        $d['ryoh2'] = $o['OUTKJTAI2'];
        $d['ryoh3'] = $o['OUTKJTAI3'];
        $d['enchob'] = $o['OUTENCHOB'];
        $d['enchoa'] = $o['OUTENCHOA'];
        $d['kihonr'] = VbMath::cint($o['OUTSKHRYO']);
        $d['akihon'] = VbMath::cint($o['OUTAKHRYO']);
        $d['pkihon'] = VbMath::cint($o['OUTPKHRYO']);
        $d['nkihon'] = VbMath::cint($o['OUTNKHRYO']);
        $d['skijyr'] = VbMath::cint($o['OUTSKJRYO']);
        $d['akijun'] = VbMath::cint($o['OUTAKJRYO']);
        $d['pkijun'] = VbMath::cint($o['OUTPKJRYO']);
        $d['nkijun'] = VbMath::cint($o['OUTNKJRYO']);
        $d['schokr'] = VbMath::cint($o['OUTSCHORYO']);
        if ($o['OUTKJTAI1'] === 'Z') {
            $d['atanka'] = VbMath::cint($o['OUTZTANKA']);
            $d['ptanka'] = 0;
            $d['ntanka'] = 0;
        } else {
            $d['atanka'] = VbMath::cint($o['OUTATANKA']);
            $d['ptanka'] = VbMath::cint($o['OUTPTANKA']);
            $d['ntanka'] = VbMath::cint($o['OUTNTANKA']);
        }
        $d['junbih'] = $o['OUTJJTAI'];
        $d['rihah1'] = $o['OUTRJTAI1'];
        $d['rihah2'] = $o['OUTRJTAI2'];
        $d['honh1'] = $o['OUTHJTAI1'];
        $d['honh2'] = $o['OUTHJTAI2'];
        $d['tekyoh'] = $o['OUTTJTAI'];
        $d['sueokih'] = $o['OUTSJTAI'];
        $d['kyurit'] = $o['OUTKRITU'];
        $d['kyukbn'] = $kyukbn; // 2026-08-28 現行（kyukbn が入らない問題の直し）
        $d['gokeir'] = self::gokei($d);
        $d['zei1'] = $o['OUTZRITU'];

        // 延長料金は各行の使用日で計算（2014-02-24 現行）
        if ((int) $d['enchob'] !== 0 || (int) $d['enchoa'] !== 0) {
            $o = $this->siyouryo($in($ymd, 0), $heya2);
            if ((int) $o['RET'] === 0) {
                $d['schokr'] = VbMath::cint($o['OUTSCHORYO']);
                $d['mgokeir'] = (int) $d['skijyr'] + (int) $d['schokr'];
            }
            $o = $this->siyouryo($in($ymd, (int) $d['genmri']), $heya2);
            if ((int) $o['RET'] === 0) {
                $d['schokr'] = VbMath::cint($o['OUTSCHORYO']);
                $d['gokeir'] = self::gokei($d);
            } elseif ((int) $o['RET'] === 2) {
                $this->warnings[] = ['title' => '予約詳細', 'message' => '使用時間が正しくありません。'];
            } else {
                $this->warnings[] = ['title' => '予約詳細', 'message' => '使用料計算が失敗しました。'];
            }
        }

        return $d;
    }

    /**
     * 合計使用料（施設＋諸室＋備品＋…＋ペナルティ－直前割引、調整額1・2を足し引き。2017-02-13 現行）
     *
     * @param array<string, mixed> $d
     */
    private static function gokei(array $d): int
    {
        $i = static fn (string $k): int => (int) $d[$k];
        $g = $i('skijyr') + $i('schokr') + $i('syosir') + $i('bihinr') + $i('reir') + $i('denkir') + $i('suidor') + $i('telr')
            + $i('reihosei') + $i('cyusyar') + $i('zatur') + $i('penar') - $i('warikin');
        foreach ([1, 2] as $n) {
            if ($i("cyoflg{$n}") === 1) {
                $g += $i("kgflg{$n}") === 0 ? $i("cyosgk{$n}") : -$i("cyosgk{$n}");
            }
        }

        return $g;
    }

    /** 入場料（1〜3 の一番大きいもの。現行 MainTrn の IIf の入れ子と同じ） @param array<string, mixed> $d */
    private function max3(array $d): int
    {
        $n1 = (int) $d['nyujou1'];
        $n2 = (int) $d['nyujou2'];
        $n3 = (int) $d['nyujou3'];

        return $n1 > $n2 ? ($n1 > $n3 ? $n1 : $n3) : ($n2 > $n3 ? $n2 : $n3);
    }

    /**
     * @param array<string, int|string> $in
     * @param array<string, mixed>      $heya
     * @return array<string, int|string>
     */
    private function siyouryo(array $in, array $heya): array
    {
        $sise = (string) $in['insisecd'];
        $hey = (string) $in['inheyacd'];

        return $this->calc->main($in, $this->master->heyashiyoryo($sise, $hey), $this->master->unyojyoken(),
            str_starts_with((string) ($heya['heyanm'] ?? ''), '＊'));
    }

    /** @return array<string, mixed> */
    private function heya(string $sisecd, string $heyacd): array
    {
        $h = $this->repo->heya($sisecd, $heyacd);
        if ($h === null) {
            throw new KikanMessageException('登録エラー', '予約詳細の登録に失敗しました。');
        }

        return $h;
    }

    private function jyokyoCheck(int $taiymd, string $sisecd, string $heyacd, int $yn, int $yr, int $ye, bool $kaijyo, bool $bunkatu, int $torflg): void
    {
        if ($this->jyokyo->check($taiymd, $sisecd, $heyacd, $yn, $yr, $ye, $kaijyo, $bunkatu, $torflg) !== 0) {
            throw new KikanMessageException('登録エラー', '予約詳細の登録に失敗しました。');
        }
    }

    // ---------------------------------------------------------------- 書くところ（DAO）

    /**
     * 予約詳細の更新と変更履歴（現行 UpdateYoyakuSyosaiAndRireki）
     *
     * @param array<string, mixed> $new
     */
    public function syosaiAndRireki(int $opecd, array $new): void
    {
        $old = $this->repo->syosai((int) $new['ynendo'], (int) $new['yrenbn'], (int) $new['yoyeda']);
        if ($old === null) {
            throw new KikanMessageException('更新エラー', '予約詳細の読込に失敗しました。');
        }
        $this->repo->syosaiUpdate($new);
        foreach (self::RIREKI_SYOSAI as [$col, $nm, $kbn, $mc, $mf, $ac, $af]) {
            if ((string) $old[$col] === (string) $new[$col]) {
                continue;
            }
            $r = $this->rireki((int) $new['ynendo'], (int) $new['yrenbn'], (int) $new['yoyeda'], $opecd, $nm, $kbn);
            if ($kbn === '9') {
                $r['maesuj'] = (int) $old[$mc];
                $r['atosuj'] = (int) $new[$ac];
            } else {
                $r['maekbn'] = self::fmt($old[$mc], $mf);
                $r['atokbn'] = self::fmt($new[$ac], $af);
            }
            $this->repo->henkoRirekiInsert($r);
        }
    }

    /**
     * 予約共通の集計と更新・変更履歴（現行 f_yoyakukyotuDAO.UpdateYoyakuKyotuAndRireki）
     *
     * @param string               $torik 処理番号（42：詳細の更新 53：取消 72：備品 82：諸室 など）
     * @param array<string, mixed> $k     予約共通の1行
     */
    public function kyotuAndRireki(int $opecd, string $torik, array $k): void
    {
        $yn = (int) $k['ynendo'];
        $yr = (int) $k['yrenbn'];
        $old = $this->repo->kyotu($yn, $yr);
        if ($old === null) {
            throw new KikanMessageException('更新エラー', '予約共通の更新に失敗しました。');
        }
        $sum = $this->repo->syosaiSum($yn, $yr) ?? [];
        $s = static fn (string $c): int => (int) ($sum[$c] ?? 0);
        if ((string) $k['dankai'] === '9' || (string) $k['dankai'] === 'H') {
            // 点検登録時は金額を 0（2015-04-27 現行）
            foreach ([...self::KYOTU_KINGAKU, 'gokeir', 'jiyokn', 'wariflg', 'warikin', 'syoencho', 'mchosgk', 'kchosgk', 'sschosgk', 'syochosgk', 'bichosgk', 'zachosgk'] as $c) {
                $k[$c] = 0;
            }
        } else {
            foreach (self::KYOTU_KINGAKU as $c) {
                $k[$c] = $s($c);
            }
            // サポート料を足して共通へ（2017-09-25 現行）
            $k['gokeir'] = $s('gokeir') + $s('sschosgk') + $s('syochosgk') + $s('bichosgk') + $s('zachosgk') + (int) $k['ssryo'];
            $k['jiyokn'] = $s('jiyokn');
            $k['wariflg'] = $s('wariflg');
            $k['warikin'] = $s('warikin');
            $k['syoencho'] = $s('sschokg');
            foreach (['mchosgk', 'kchosgk', 'sschosgk', 'syochosgk', 'bichosgk', 'zachosgk'] as $c) {
                $k[$c] = $s($c);
            }
        }
        if ($torik === '52') {
            $k['dankai'] = '6';
        } elseif ($torik === '53') {
            $k['dankai'] = '7';
            // 取消予約の内容を直すときは取消日を変えない（2020-12-11 現行）
            $k['torib'] = (string) $old['dankai'] === '7' ? $old['torib'] : $this->today;
        }
        $k['rewymd'] = $this->today;
        $this->repo->kyotuUpdate($k);

        foreach (self::RIREKI_KYOTU as [$col, $nm, $kbn]) {
            if ((string) $old[$col] === (string) $k[$col]) {
                continue;
            }
            $r = $this->rireki($yn, $yr, 0, $opecd, $nm, $kbn);
            if ($kbn === '9') {
                $r['maesuj'] = (int) $old[$col];
                $r['atosuj'] = (int) $k[$col];
            } else {
                $r['maekbn'] = (string) $old[$col];
                $r['atokbn'] = (string) $k[$col];
            }
            $this->repo->henkoRirekiInsert($r);
        }
    }

    /**
     * 備品予約をすべて消す（現行 f_bihinyoyakuDAO.UpdateBihinYoyakuTrn(…, Nothing, 消す一覧, 0)）
     *
     * 備品の予約状況から数を戻し（セットは内訳ごと）、備品予約を消し、予約詳細の備品料・雑収入・合計と予約共通（処理番号 72）を書く。
     *
     * @param list<array<string, mixed>> $del
     */
    public function bihinDelete(int $opecd, int $yn, int $yr, int $ye, array $del): void
    {
        $K = $this->repo->kyotu($yn, $yr);
        $S = $this->repo->syosai($yn, $yr, $ye);
        if ($K === null || $S === null) {
            throw new KikanMessageException('更新エラー', '予約詳細の読込に失敗しました。');
        }
        if ((string) $K['dankai'] !== 'M') {
            foreach ($del as $b) {
                if ((string) $b['daibun'] === '00') {
                    $uchi = $this->repo->setuchiwake((int) $b['syosyb'], (string) $b['daibun'], (string) $b['chubun'], (string) $b['syobun'],
                        (int) $b['kikacd'], (string) $b['hsiscd'], (string) $b['hheycd']);
                    if (count($uchi) === 0) {
                        throw new KikanMessageException('登録エラー', '備品種別：' . $b['daibun'] . $b['chubun'] . $b['syobun'] . "\nセット内訳マスターがありません");
                    }
                    foreach ($uchi as $u) {
                        $this->bihinJyokyoMinus((int) $S['siyoub'], $u, $b, (int) $u['kosu']);
                    }
                } else {
                    $this->bihinJyokyoMinus((int) $S['siyoub'], $b, $b, 1);
                }
            }
        }
        $this->repo->bihinDeleteAll($yn, $yr, $ye);
        $S['bihflg'] = 0;
        $S['bihinr'] = $this->repo->bihinGokei($yn, $yr, $ye) + $this->repo->cyusyaGokei($yn, $yr, $ye);
        $S['zatur'] = $this->repo->zatuGokei($yn, $yr, $ye);
        $i = static fn (string $c): int => (int) $S[$c];
        $S['gokeir'] = $i('skijyr') + $i('schokr') + $i('syosir') + $i('bihinr') + $i('reir') + $i('denkir') + $i('suidor') + $i('telr')
            + $i('reihosei') + $i('cyusyar') + $i('zatur') + $i('penar') - $i('warikin');
        $S['rewymd'] = $this->today;
        $this->syosaiAndRireki($opecd, $S);
        $this->kyotuAndRireki($opecd, '72', $K);
    }

    /**
     * 備品予約の登録（現行 f_bihinyoyakuDAO.UpdateBihinYoyakuTrn）
     *
     * 見積（段階 M）でなければ、消す行の数を備品の予約状況から引き、登録する行は前の数との差を足して在庫を確かめる（セットは内訳ごと）。
     * そのあと種類（1：備品 2：雑収入）の備品予約を消して入れ直し、予約詳細の備品料・雑収入・合計と予約共通（処理番号 72）を書く。
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
     *
     * @param list<array<string, mixed>> $list 登録する備品予約（f_bihinyoyaku の列）
     * @param list<array<string, mixed>> $del  数が 0 になった行（キーと前の数 chozen〜chogo）
     */
    public function bihinUpdate(int $opecd, int $yn, int $yr, int $ye, array $list, array $del, int $selType): void
    {
        $K = $this->repo->kyotu($yn, $yr);
        $S = $this->repo->syosai($yn, $yr, $ye);
        if ($K === null || $S === null) {
            throw new KikanMessageException('登録エラー', '備品予約の登録に失敗しました。');
        }
        $siyoub = (int) $S['siyoub'];
        $uchiwake = function (array $b): array {
            $uchi = $this->repo->setuchiwake((int) $b['syosyb'], (string) $b['daibun'], (string) $b['chubun'], (string) $b['syobun'],
                (int) $b['kikacd'], (string) $b['hsiscd'], (string) $b['hheycd']);
            if (count($uchi) === 0) {
                throw new KikanMessageException('登録エラー', '備品種別：' . $b['daibun'] . $b['chubun'] . $b['syobun'] . "\nセット内訳マスターがありません");
            }

            return $uchi;
        };
        if ((string) $K['dankai'] !== 'M') {
            // キャンセル分
            foreach ($del as $b) {
                if ((string) $b['daibun'] === '00') {
                    foreach ($uchiwake($b) as $u) {
                        $this->bihinJyokyoMinus($siyoub, $u, $b, (int) $u['kosu']);
                    }
                } else {
                    $this->bihinJyokyoMinus($siyoub, $b, $b, 1);
                }
            }
            // 更新分
            foreach ($list as $b) {
                $old = $this->repo->bihinRead(['ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye] + $b);
                if ((string) $b['daibun'] === '00') {
                    foreach ($uchiwake($b) as $u) {
                        $set = $this->repo->bihinkyotu(['syosyb' => $u['setsyu'], 'daibun' => $u['setdai'], 'chubun' => $u['setchu'], 'syobun' => $u['setsyo'],
                            'kikacd' => $u['setkik'], 'hsiscd' => $u['setsis'], 'hheycd' => $u['sethey']]);
                        if ($set === null) {
                            throw new KikanMessageException('登録エラー', '備品予約の登録に失敗しました。');
                        }
                        $this->bihinJyokyoPlus($siyoub, $u, $b, $old, (int) $u['kosu'], $set);
                    }
                } else {
                    $this->bihinJyokyoPlus($siyoub, $b, $b, $old, 1, null);
                }
            }
        }
        $this->repo->bihinDeleteBySel($yn, $yr, $ye, $selType);
        foreach ($list as $b) {
            $this->repo->bihinInsert($b);
        }
        $S['bihflg'] = count($list) > 0 ? 1 : 0;
        $S['bihinr'] = $this->repo->bihinGokei($yn, $yr, $ye) + $this->repo->cyusyaGokei($yn, $yr, $ye);
        $S['zatur'] = $this->repo->zatuGokei($yn, $yr, $ye);
        $i = static fn (string $c): int => (int) $S[$c];
        $S['gokeir'] = $i('skijyr') + $i('schokr') + $i('syosir') + $i('bihinr') + $i('reir') + $i('denkir') + $i('suidor') + $i('telr')
            + $i('reihosei') + $i('cyusyar') + $i('zatur') + $i('penar') - $i('warikin');
        $S['rewymd'] = $this->today;
        $this->syosaiAndRireki($opecd, $S);
        $this->kyotuAndRireki($opecd, '72', $K);
    }

    /**
     * 備品の予約状況に、登録する数と前の数の差を足し、在庫を確かめる（現行 UpdateBihinYoyakuTrn の「更新分」）
     *
     * @param array<string, mixed>      $key 備品の予約状況のキーを持つ行（セットは内訳の行）
     * @param array<string, mixed>      $b   登録する備品予約
     * @param array<string, mixed>|null $old 登録済みの同じ備品（無ければ null）
     * @param array<string, mixed>|null $set セットの備品共通（在庫不足のときの名前に使う。セットでなければ null）
     */
    private function bihinJyokyoPlus(int $taiymd, array $key, array $b, ?array $old, int $kosu, ?array $set): void
    {
        $k = ['syosyb' => (int) $key['syosyb'], 'daibun' => (string) $key['daibun'], 'chubun' => (string) $key['chubun'], 'syobun' => (string) $key['syobun'],
            'kikacd' => (int) $key['kikacd'], 'hsiscd' => (string) $key['hsiscd'], 'hheycd' => (string) $key['hheycd']];
        $j = $this->repo->bihinJyokyoWithInsert(['taiymd' => $taiymd] + $k, $this->today);
        $kyotu = $this->repo->bihinkyotu($k);
        if ($kyotu === null) {
            throw new KikanMessageException('登録エラー', '備品予約の登録に失敗しました。');
        }
        $slots = ['chozen' => '越前', 'gozen' => '午前', 'gogo' => '午後', 'yakan' => '夜間', 'chogo' => '越後'];
        foreach (array_keys($slots) as $c) {
            $j[$c] = (int) $j[$c] + (((int) $b[$c] - (int) ($old[$c] ?? 0)) * $kosu);
        }
        $zaiko = (int) $kyotu['zaiko'];
        foreach ($slots as $c => $nm) {
            if ($zaiko - (int) $j[$c] < 0) {
                // 名前はセットならセットの備品、そうでなければその備品（現行どおり）
                $m = $set ?? $kyotu;
                $code = $this->repo->bihsybName((string) $m['daibun'] . $m['chubun'] . $m['syobun']);
                $heya = $this->repo->heya((string) $m['hsiscd'], (string) $m['hheycd']);
                if ($code === null || $heya === null) {
                    throw new KikanMessageException('登録エラー', '備品予約の登録に失敗しました。');
                }
                throw new KikanMessageException('在庫不足エラー', "在庫不足が発生しました。\n\n時間帯：{$nm}\n備品名：{$code}\n規格名：{$m['kikanm']}\n保管場所名：{$heya['heyanm']}\n不足数：" . ($zaiko - (int) $j[$c]));
            }
        }
        $j['rewymd'] = $this->today;
        $this->repo->bihinJyokyoUpdate($j);
    }

    /**
     * @param array<string, mixed> $key 備品の予約状況のキー（syosyb・daibun・…・hheycd）を持つ行
     * @param array<string, mixed> $b   消す備品予約
     */
    private function bihinJyokyoMinus(int $taiymd, array $key, array $b, int $kosu): void
    {
        $j = $this->repo->bihinJyokyoWithInsert([
            'taiymd' => $taiymd, 'syosyb' => (int) $key['syosyb'], 'daibun' => (string) $key['daibun'], 'chubun' => (string) $key['chubun'],
            'syobun' => (string) $key['syobun'], 'kikacd' => (int) $key['kikacd'], 'hsiscd' => (string) $key['hsiscd'], 'hheycd' => (string) $key['hheycd'],
        ], $this->today);
        foreach (['chozen', 'gozen', 'gogo', 'yakan', 'chogo'] as $c) {
            $j[$c] = (int) $j[$c] - ((int) $b[$c] * $kosu);
        }
        $j['rewymd'] = $this->today;
        $this->repo->bihinJyokyoUpdate($j);
    }

    // ---------------------------------------------------------------- ＊部屋の延長の印（現行 Yoyakujyokyo_Update2・3・4）

    private function update2(int $yn, int $yr, int $siyoub, string $sisecd, string $buncd2): void
    {
        $rows = $this->repo->enchoEheyaJyokyo($siyoub, $sisecd, $buncd2);
        if (count($rows) > 0) {
            foreach ($rows as $rc) {
                $hey = (string) $rc['heyacd'];
                // ＊部屋の延長が無くなったときに元部屋の印を戻す（2021-11-04 現行）
                $syo = $this->repo->enchoSyosaiBunkatu($yn, $yr, $siyoub, $sisecd, $hey);
                if (count($syo) === 0) {
                    $syo = $this->repo->enchoSyosaiHeya($yn, $yr, $sisecd, $hey);
                }
                if (count($syo) > 0) {
                    $this->update3($syo, $siyoub, $sisecd, $hey);
                }
                foreach (['men1', 'aen1', 'men2', 'aen2', 'men3', 'aen3'] as $c) {
                    if ((string) $rc[$c] === '1') {
                        $this->repo->setEncho($siyoub, $sisecd, $hey, $c, 1);
                    }
                }
            }

            return;
        }
        $syo = $this->repo->enchoSyosaiEheyaBunkatu($yn, $yr, $siyoub, $sisecd, $buncd2);
        if (count($syo) === 0) {
            $syo = $this->repo->enchoSyosaiEheya($yn, $yr, $sisecd, $buncd2);
        }
        // 現行どおり、行ごとに、その部屋へ全部の行の内容で戻す
        foreach ($syo as $rc) {
            $this->update3($syo, $siyoub, $sisecd, (string) $rc['heyacd']);
        }
    }

    /** @param list<array<string, mixed>> $syo */
    private function update3(array $syo, int $taiymd, string $sisecd, string $heyacd): void
    {
        $map = ['A' => ['men1', 'aen1'], 'P' => ['men2', 'aen2'], 'N' => ['men3', 'aen3'], 'AP' => ['men1', 'aen2'],
            'PN' => ['men2', 'aen3'], 'AN' => ['men1', 'aen3'], 'Z' => ['men1', 'aen3']];
        foreach ($syo as $r) {
            $apn = trim((string) $r['ryoh1'] . (string) $r['ryoh2']);
            if (! isset($map[$apn])) {
                continue;
            }
            [$m, $a] = $map[$apn];
            if ((string) $r['enchob'] === '0') {
                $this->repo->setEncho($taiymd, $sisecd, $heyacd, $m, 0);
            }
            if ((string) $r['enchoa'] === '0') {
                $this->repo->setEncho($taiymd, $sisecd, $heyacd, $a, 0);
            }
        }
    }

    private function update4(int $yn, int $yr, int $siyoub, string $sisecd): void
    {
        $yoyano = (int) (sprintf('%02d', $yn) . sprintf('%05d', $yr));
        foreach ($this->repo->enchoSyosaiAst($yn, $yr, $siyoub, $sisecd) as $rc) {
            $targets = [(string) $rc['eheyacd']];
            // 合体部屋の＊延長（2021-12-07 現行）。書く先は元の部屋（heyacd）のまま
            if ((string) $rc['heyacd2'] !== '0') {
                $targets[] = (string) $rc['heyacd2'];
            }
            foreach ($targets as $eheyacd) {
                foreach ($this->repo->enchoJyokyoYoyano($siyoub, $sisecd, $eheyacd, $yoyano) as $r2) {
                    foreach ([1, 2, 3] as $n) {
                        if ((string) $r2["y{$n}"] === '0') {
                            continue;
                        }
                        if ((string) $r2["m{$n}"] === '1') {
                            $this->repo->setEncho($siyoub, $sisecd, (string) $rc['heyacd'], "men{$n}", 1);
                        }
                        if ((string) $r2["a{$n}"] === '1') {
                            $this->repo->setEncho($siyoub, $sisecd, (string) $rc['heyacd'], "aen{$n}", 1);
                        }
                    }
                }
            }
        }
    }

    // ---------------------------------------------------------------- 道具

    /** @return array<string, mixed> 予約変更履歴の1行（現行 InitYoyakuHenkoRireki） */
    private function rireki(int $yn, int $yr, int $ye, int $opecd, string $chgnm, string $chgkbn): array
    {
        return [
            'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye, 'chgymd' => $this->today, 'chgcd' => $opecd, 'chgnm' => $chgnm, 'chgkbn' => $chgkbn,
            'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => '', 'wsid' => '', 'rewymd' => 0, 'entymd' => $this->today,
        ];
    }

    /** .NET の数の書式（"00:00" は 930 → 09:30、"0000" は 930 → 0930）。書式なしはそのまま文字に */
    private static function fmt(mixed $v, ?string $f): string
    {
        if ($f === null) {
            return (string) $v;
        }
        $n = (int) $v;
        if ($n < 0) {
            throw new RuntimeException("時刻が負です: {$n}");
        }
        if ($f === '00:00') {
            return sprintf('%02d:%02d', intdiv($n, 100), $n % 100);
        }

        return sprintf('%04d', $n);
    }
}
