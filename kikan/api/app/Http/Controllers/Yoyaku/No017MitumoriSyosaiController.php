<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Repositories\Common\MasterRepository;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Repositories\Yoyaku\No011ShisetuYoyakuSyosaiRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Yoyaku\No011\BihinService;
use App\Services\Yoyaku\No011\SyosaiHyojiService;
use App\Services\Yoyaku\No011\SyosaiTourokuService;
use App\Services\Yoyaku\No011\SyoshituService;
use App\Services\Yoyaku\No011\TaheyaKiseiService;
use App\Services\Yoyaku\No011\ZatuService;

/**
 * No.17 見積詳細（現行 Act.Yoyaku.MitumoriSyosai の FormMitumoriSyosai。No.16 見積のみ登録の一覧の「選択」から開く）
 *
 * 現行の No.17 は No.11 予約詳細（FormShisetuYoyakuSyosai）の写しを直したもの。
 * Web版も No.11 の API をそのまま使い、No.17 の印（$mitu）で違うところだけを分ける：
 *   GET  /api/yoyaku/no017/combos・syosai   表示（収入確定済・編集中は見ない、キャン中・音注意・メモ・他部屋規制・キャンセル待ちは無い、打合せ情報は入力させない）
 *   POST /api/yoyaku/no017/touroku・calc・torikesi   登録・使用料計算・取消（違いは SyosaiTourokuService の $mitu）
 * 諸室・雑収入・設備備品の子画面と備品明細書は、現行も No.11 と同じ画面なので /api/yoyaku/no011/* を使う。
 * 2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
 */
class No017MitumoriSyosaiController extends No011ShisetuYoyakuSyosaiController
{
    public function __construct(
        No011ShisetuYoyakuSyosaiRepository $repo,
        No008ShisetuYoyakuRepository $yoyaku,
        MasterRepository $master,
        RyokinMasterRepository $ryokin,
        YoyakuSyosaiKoshinRepository $koshinRepo,
        SyosaiTourokuService $touroku,
        SyoshituService $syoshitu,
        ZatuService $zatu,
        BihinService $bihin,
        TaheyaKiseiService $taheya,
        SyosaiHyojiService $hyoji,
    ) {
        parent::__construct($repo, $yoyaku, $master, $ryokin, $koshinRepo, $touroku, $syoshitu, $zatu, $bihin, $taheya, $hyoji);
        $this->forMitu();
    }
}
