<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Common\MasterController;
use App\Http\Middleware\EnsureLoggedIn;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API ルーティング
|--------------------------------------------------------------------------
| 土台の段階では、ログイン・ログアウト・ログイン中の人の確認だけ。
| DB は読むだけ（書き込みはまだ実装しない）。
| 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
*/

// 疎通確認（DBには触らない）
Route::get('/health', fn () => ['status' => 'ok', 'time' => now()->toDateTimeString()]);

Route::prefix('auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// 共通部品①：コード・施設・部屋マスタの読込（ログインが必要。読むだけ）
// 2026-12-01 古屋さん依頼（共通部品①）
Route::prefix('common')->middleware(EnsureLoggedIn::class)->group(function () {
    Route::get('/codes/{cdsyu}', [MasterController::class, 'codes'])->where('cdsyu', '[A-Za-z0-9_]{1,6}');
    Route::get('/shisetu', [MasterController::class, 'shisetu']);
    Route::get('/heya', [MasterController::class, 'heya']);

    // 共通部品②の動作確認用サンプル（コード一覧の帳票出力）
    // 2026-12-01 古屋さん依頼「共通部品②」
    Route::post('/sample/codes/output', [\App\Http\Controllers\Common\ReportSampleController::class, 'output']);
});

// YK 予約（ログインが必要）
// 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
Route::prefix('yoyaku')->middleware(EnsureLoggedIn::class)->group(function () {
    // No.15 顧客照会
    Route::get('/no015/combos', [\App\Http\Controllers\Yoyaku\No015KokyakuSyokaiController::class, 'combos']);
    Route::get('/no015/search', [\App\Http\Controllers\Yoyaku\No015KokyakuSyokaiController::class, 'search']);
    // 2026-12-03 No.12 予約照会
    Route::get('/no012/combos', [\App\Http\Controllers\Yoyaku\No012YoyakuSyokaiController::class, 'combos']);
    Route::get('/no012/heya', [\App\Http\Controllers\Yoyaku\No012YoyakuSyokaiController::class, 'heya']);
    Route::post('/no012/search', [\App\Http\Controllers\Yoyaku\No012YoyakuSyokaiController::class, 'search']);
    // 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
    Route::get('/no019/combos', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'combos']);
    Route::get('/no019/heya', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'heya']);
    Route::get('/no019/kokyaku', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'kokyaku']);
    Route::get('/no019/read', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'read']);
    Route::post('/no019/check', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'check']);
    Route::post('/no019/touroku', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'touroku']);
    Route::delete('/no019/delete', [\App\Http\Controllers\Yoyaku\No019CancelMatiNyuryokuController::class, 'delete']);
    Route::post('/no020/search', [\App\Http\Controllers\Yoyaku\No020CancelMatiSyokaiController::class, 'search']);
    Route::post('/no020/print', [\App\Http\Controllers\Yoyaku\No020CancelMatiSyokaiController::class, 'print']);
    // 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1：表示）
    Route::get('/no005/daicyo', [\App\Http\Controllers\Yoyaku\No005YoyakuDaicyoController::class, 'daicyo']);
    // 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り3：新規予約）
    Route::post('/no005/touroku', [\App\Http\Controllers\Yoyaku\No005YoyakuDaicyoController::class, 'touroku']);
    Route::post('/no005/bunkatu', [\App\Http\Controllers\Yoyaku\No005YoyakuDaicyoController::class, 'bunkatu']);
    Route::post('/no005/ketugo', [\App\Http\Controllers\Yoyaku\No005YoyakuDaicyoController::class, 'ketugo']);
    // 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
    Route::post('/no006/init', [\App\Http\Controllers\Yoyaku\No006DaicyoMemoController::class, 'init']);
    Route::post('/no006/touroku', [\App\Http\Controllers\Yoyaku\No006DaicyoMemoController::class, 'touroku']);
    Route::get('/no007/combos', [\App\Http\Controllers\Yoyaku\No007MemoSyokaiController::class, 'combos']);
    Route::post('/no007/search', [\App\Http\Controllers\Yoyaku\No007MemoSyokaiController::class, 'search']);
    // 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
    Route::post('/no018/search', [\App\Http\Controllers\Yoyaku\No018MitumoriSyokaiController::class, 'search']);
    Route::post('/no018/meisai', [\App\Http\Controllers\Yoyaku\No018MitumoriSyokaiController::class, 'meisai']);
    Route::post('/no018/ast', [\App\Http\Controllers\Yoyaku\No018MitumoriSyokaiController::class, 'ast']);
    Route::post('/no018/touroku', [\App\Http\Controllers\Yoyaku\No018MitumoriSyokaiController::class, 'touroku']);
    Route::post('/no018/print', [\App\Http\Controllers\Yoyaku\No018MitumoriSyokaiController::class, 'print']);
    // 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
    Route::get('/no037/init', [\App\Http\Controllers\Yoyaku\No037SsHacchuController::class, 'init']);
    Route::get('/no037/read', [\App\Http\Controllers\Yoyaku\No037SsHacchuController::class, 'read']);
    Route::post('/no037/hacchu', [\App\Http\Controllers\Yoyaku\No037SsHacchuController::class, 'hacchu']);
    Route::post('/no037/kakunin', [\App\Http\Controllers\Yoyaku\No037SsHacchuController::class, 'kakunin']);
    Route::post('/no037/clear', [\App\Http\Controllers\Yoyaku\No037SsHacchuController::class, 'clear']);
    Route::post('/no037/mitumori', [\App\Http\Controllers\Yoyaku\No037SsHacchuController::class, 'mitumori']);
    // 2026-12-03 No.13 予約変更履歴
    Route::get('/no013/rireki', [\App\Http\Controllers\Yoyaku\No013YoyakuHenkoRirekiController::class, 'rireki']);
    Route::post('/no013/excel', [\App\Http\Controllers\Yoyaku\No013YoyakuHenkoRirekiController::class, 'excel']);
    // No.14 顧客登録（詳細表示まで）
    Route::get('/no014/combos', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'combos']);
    Route::get('/no014/kokyaku', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'show']);
    // 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
    Route::get('/no014/saiban', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'saiban']);
    Route::get('/no014/post', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'post']);
    Route::get('/no014/seikyuj', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'seikyuj']);
    Route::post('/no014/kokyaku', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'save']);
    Route::post('/no014/seikyuj', [\App\Http\Controllers\Yoyaku\No014KokyakuTourokuController::class, 'saveSeikyuj']);
    // No.16 見積のみ登録。2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
    $ms = \App\Http\Controllers\Yoyaku\No016MitumoriSakuseiController::class;
    Route::get('/no016/combos', [$ms, 'combos']);
    Route::get('/no016/yoyaku', [$ms, 'yoyaku']);
    Route::get('/no016/kokyaku', [$ms, 'kokyaku']);
    Route::get('/no016/rireki', [$ms, 'rireki']);
    Route::post('/no016/saiban', [$ms, 'saiban']);
    Route::get('/no016/heya', [$ms, 'heya']);
    Route::post('/no016/shinki', [$ms, 'shinki']);
    Route::get('/no016/grid', [$ms, 'grid']);
    Route::delete('/no016/work', [$ms, 'workDelete']);
    Route::post('/no016/touroku', [$ms, 'touroku']);
    Route::post('/no016/copy', [$ms, 'copy']);
    Route::post('/no016/mitumori', [$ms, 'mitumori']);
    // 2026-12-04 見積詳細枝番情報一覧（古屋さん依頼「取りこぼし一覧」）
    Route::post('/no016/print/ichiran', [$ms, 'ichiranPrint']);
    // No.8 施設予約 区切り1（表示）。2026-12-03 古屋さん依頼
    $sy = \App\Http\Controllers\Yoyaku\No008ShisetuYoyakuController::class;
    Route::get('/no008/combos', [$sy, 'combos']);
    Route::get('/no008/yoyaku', [$sy, 'yoyaku']);
    Route::get('/no008/kokyaku', [$sy, 'kokyaku']);
    Route::get('/no008/biko', [$sy, 'biko']);
    Route::get('/no008/azukin', [$sy, 'azukin']);  // 2026-12-03 区切り5 預り金
    Route::get('/no008/tokki', [$sy, 'tokki']);  // 2026-12-03 区切り5 特記事項
    Route::post('/no008/biko/update', [$sy, 'bikoUpdate']);  // 2026-12-03 区切り5 備考更新
    Route::post('/no008/event', [$sy, 'event']);  // 2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」
    Route::post('/no008/cancyu', [$sy, 'canCyu']);  // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」キャン中設定・解除
    Route::get('/no008/outai', [$sy, 'outai']);  // 2026-12-03 区切り5 応対編集
    Route::post('/no008/outai', [$sy, 'outaiStore']);
    Route::put('/no008/outai', [$sy, 'outaiUpdate']);
    Route::delete('/no008/outai', [$sy, 'outaiDestroy']);
    // No.8 区切り4（登録）。2026-12-03 古屋さん依頼
    Route::post('/no008/touroku', [$sy, 'touroku']);
    // No.8 区切り4b（採番・新規作成・作業用テーブル）。2026-12-03 古屋さん依頼
    Route::post('/no008/saiban', [$sy, 'saiban']);
    Route::post('/no008/mitumori', [$sy, 'mitumori']);  // 2026-12-03 古屋さん依頼「見積：No.8「見積作成」」
    Route::get('/no008/heya', [$sy, 'heya']);
    Route::post('/no008/shinki', [$sy, 'shinki']);
    Route::get('/no008/grid', [$sy, 'grid']);
    Route::delete('/no008/work', [$sy, 'workDelete']);
    // No.8 区切り4c（予約取消）。2026-12-03 古屋さん依頼
    Route::post('/no008/torikesi', [$sy, 'torikesi']);
    // No.11 予約詳細（区切り2：表示。2026-12-03）
    $ys = \App\Http\Controllers\Yoyaku\No011ShisetuYoyakuSyosaiController::class;
    Route::get('/no011/combos', [$ys, 'combos']);
    Route::get('/no011/keigen', [$ys, 'keigen']);  // 2026-12-04 部屋・使用日を変えたときの軽減率（現行 keigen_Check。No.11・17）
    Route::get('/no011/warikin', [$ys, 'warikin']);  // 2026-12-04 直前割引に印を付けたときの割引額（現行 chkWariflg_CheckedChanged）
    Route::get('/no011/syosai', [$ys, 'syosai']);
    Route::post('/no011/memobtn', [$ys, 'memoBtn']);
    Route::post('/no011/can', [$ys, 'canPost']);
    Route::post('/no011/oto', [$ys, 'otoPost']);  // 2026-12-04 音注意（現行 chkOto_CheckedChanged・OTOKiseiAUTO）  // 2026-12-04 キャン中 A・P・N（現行 chkCanA_UPDATE ほか）  // 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
    // No.11 予約詳細（区切り3：登録・取消。2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」）
    Route::post('/no011/touroku', [$ys, 'tourokuPost']);
    Route::post('/no011/calc', [$ys, 'calcPost']);  // 2026-12-03 区切り5 使用料計算
    Route::post('/no011/torikesi', [$ys, 'torikesiPost']);
    // No.11 区切り5 子画面「諸室予約一覧」（現行 FormSubSyoshitu）。2026-12-03 古屋さん依頼
    Route::get('/no011/syoshitu', [$ys, 'syoshitu']);
    Route::post('/no011/syoshitu/cell', [$ys, 'syoshituCell']);
    Route::post('/no011/syoshitu/touroku', [$ys, 'syoshituTouroku']);
    // No.11 区切り5 子画面「雑収入一覧」（現行 FormSubZatu）。2026-12-03 古屋さん依頼
    Route::post('/no011/zatu/open', [$ys, 'zatuOpen']);
    Route::post('/no011/zatu/close', [$ys, 'zatuClose']);
    Route::post('/no011/zatu/touroku', [$ys, 'zatuTouroku']);
    // No.11 区切り5 子画面「設備／備品予約一覧」（現行 FormSubBihin）。2026-12-03 古屋さん依頼
    Route::post('/no011/bihin/open', [$ys, 'bihinOpen']);
    Route::post('/no011/bihin/close', [$ys, 'bihinClose']);
    Route::post('/no011/bihin/touroku', [$ys, 'bihinTouroku']);
    // 2026-12-03 区切り5 他部屋規制
    Route::get('/no011/taheya', [$ys, 'taheya']);
    Route::post('/no011/taheya/touroku', [$ys, 'taheyaTouroku']);
    Route::post('/no011/taheya/close', [$ys, 'taheyaClose']);
    // No.17 見積詳細（No.11 の API を見積詳細として動かす。子画面・備品明細書は /no011/* を使う）
    // 2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
    $ms = \App\Http\Controllers\Yoyaku\No017MitumoriSyosaiController::class;
    Route::get('/no017/combos', [$ms, 'combos']);
    Route::get('/no017/syosai', [$ms, 'syosai']);
    Route::post('/no017/touroku', [$ms, 'tourokuPost']);
    Route::post('/no017/calc', [$ms, 'calcPost']);
    Route::post('/no017/torikesi', [$ms, 'torikesiPost']);
    // No.9 サポートサービス入力（施設予約・見積のみ登録の「サポートサービス入力」から開く）
    // 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
    $ss = \App\Http\Controllers\Yoyaku\No009SSInputController::class;
    Route::get('/no009/init', [$ss, 'init']);
    Route::get('/no009/heya', [$ss, 'heya']);
    Route::get('/no009/syubetu', [$ss, 'syubetu']);
    Route::get('/no009/service', [$ss, 'service']);
    Route::get('/no009/bihin', [$ss, 'bihin']);
    Route::get('/no009/kokyaku', [$ss, 'kokyaku']);
    Route::get('/no009/post', [$ss, 'post']);
    Route::post('/no009/touroku', [$ss, 'touroku']);
    // 2026-12-03 区切り6 帳票（No.11 鍵使用書・備品明細書／No.8 予約詳細枝番情報一覧）
    $yp = \App\Http\Controllers\Yoyaku\No011PrintController::class;
    Route::post('/no011/print/uchiawase', [$yp, 'uchiawase']);
    Route::post('/no011/print/bihin', [$yp, 'bihin']);
    Route::post('/no008/print/ichiran', [$sy, 'ichiranPrint']);
    Route::post('/no008/print/shorui', [$sy, 'shoruiPrint']);
    Route::post('/no008/htm/open', [$sy, 'htmOpen']);
    Route::get('/no008/htm/bef', [$sy, 'htmBef']);
    Route::post('/no008/print/htm', [$sy, 'htmPrint']);
});

// SK 請求（ログインが必要）
// 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
Route::prefix('seikyu')->middleware(EnsureLoggedIn::class)->group(function () {
    $c = \App\Http\Controllers\Seikyu\No023SeikyuJohoController::class;
    Route::get('/no023/combos', [$c, 'combos']);
    Route::get('/no023/search', [$c, 'search']);
    Route::get('/no023/detail', [$c, 'detail']);
    Route::get('/no023/nyukin', [$c, 'nyukin']);
    // 入金履歴（2026-12-03 古屋さん依頼「お金：No.23 請求情報の残り」）
    Route::get('/no023/nyukin-rireki', [$c, 'nyukinRireki']);
    Route::get('/no023/rireki', [$c, 'rireki']);
    Route::get('/no023/rireki-detail', [$c, 'rirekiDetail']);
    Route::post('/no023/lock', [$c, 'lock']);
    Route::delete('/no023/lock', [$c, 'unlock']);
    // 区切り2：請求書の修正・削除
    Route::get('/no023/delete-check', [$c, 'deleteCheck']);
    Route::delete('/no023/seikyu', [$c, 'destroy']);
    Route::put('/no023/seikyu', [$c, 'update']);
    // 区切り2b：請求書作成
    Route::get('/no023/create-init', [$c, 'createInit']);
    Route::post('/no023/calc', [$c, 'calc']);
    Route::get('/no023/create-check', [$c, 'createCheck']);
    Route::post('/no023/seikyu', [$c, 'store']);
    // 区切り3：入金・取消入金（2026-12-02 古屋さん依頼）
    Route::post('/no023/nyukin', [$c, 'nyukinStore']);
    Route::put('/no023/nyukin-tkriyu', [$c, 'nyukinTkriyu']);
    // 区切り4：預り金（2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」）
    $a = \App\Http\Controllers\Seikyu\No023AzukinController::class;
    Route::get('/no023/azukin/saiban', [$a, 'saiban']);
    Route::get('/no023/azukin/kokkj', [$a, 'kokkj']);
    Route::get('/no023/azukin/list', [$a, 'list']);
    Route::get('/no023/azukin', [$a, 'show']);
    Route::post('/no023/azukin', [$a, 'store']);
    Route::put('/no023/azukin', [$a, 'update']);
    Route::delete('/no023/azukin', [$a, 'destroy']);
    Route::post('/no023/azukin/henkin', [$a, 'henkin']);
    // 区切り5：請求書発行（2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」）
    $pr = \App\Http\Controllers\Seikyu\No023PrintController::class;
    Route::get('/no023/print-info', [$pr, 'info']);
    Route::put('/no023/print-biko', [$pr, 'biko']);
    Route::post('/no023/print', [$pr, 'output']);
    Route::post('/no023/ryosyu', [$pr, 'ryosyu']);
    // 請求分割（現行 FormSeikyuBunkatu）。2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c」
    $bk = \App\Http\Controllers\Seikyu\No023BunkatuController::class;
    Route::get('/no023/bunkatu-info', [$bk, 'info']);
    Route::get('/no023/bunkatu-kokyaku', [$bk, 'kokyaku']);
    Route::post('/no023/bunkatu', [$bk, 'store']);
    // No.25 請求データ検索・No.26 請求対象検索（2026-12-04 古屋さん依頼「お金：No.25・26 検索」）
    Route::get('/no025/search', [\App\Http\Controllers\Seikyu\No025SeikyuKensakuController::class, 'search']);
    $tg = \App\Http\Controllers\Seikyu\No026SeikyuTaishoController::class;
    Route::get('/no026/init', [$tg, 'init']);
    Route::get('/no026/search', [$tg, 'search']);
    Route::post('/no026/excel', [$tg, 'excel']);
});

// KN お金（ログインが必要）
// 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
Route::prefix('kingaku')->middleware(EnsureLoggedIn::class)->group(function () {
    $so = \App\Http\Controllers\Kingaku\No024SonotaController::class;
    Route::get('/no024/init', [$so, 'init']);
    Route::get('/no024/list', [$so, 'list']);
    Route::get('/no024/input', [$so, 'input']);
    Route::get('/no024/kokyaku', [$so, 'kokyaku']);
    Route::get('/no024/yoyaku', [$so, 'yoyaku']);
    Route::post('/no024/touroku', [$so, 'touroku']);
    Route::delete('/no024/sonota', [$so, 'destroy']);
    Route::post('/no024/ryosyu', [$so, 'ryosyu']);
    Route::get('/no024/kakutei-list', [$so, 'kakuteiList']);
    Route::post('/no024/kakutei', [$so, 'kakutei']);
    Route::post('/no024/torikesi', [$so, 'torikesi']);
    Route::post('/no024/jogai', [$so, 'jogai']);
    Route::post('/no024/check-print', [$so, 'checkPrint']);
    Route::post('/no024/cyusya/saiban', [$so, 'cyusyaSaiban']);
    Route::get('/no024/cyusya/list', [$so, 'cyusyaList']);
    Route::get('/no024/cyusya/kokyaku', [$so, 'cyusyaKokyaku']);
    Route::post('/no024/cyusya', [$so, 'cyusyaStore']);
    Route::delete('/no024/cyusya', [$so, 'cyusyaDestroy']);
    // No.29 入金確定（2026-12-04 古屋さん依頼「お金：No.29 入金確定」）
    $nk = \App\Http\Controllers\Kingaku\No029NyukinKakuteiController::class;
    Route::get('/no029/init', [$nk, 'init']);
    Route::get('/no029/list', [$nk, 'list']);
    Route::post('/no029/check', [$nk, 'check']);
    Route::post('/no029/kakutei', [$nk, 'kakutei']);
    Route::post('/no029/torikesi', [$nk, 'torikesi']);
    Route::post('/no029/jogai', [$nk, 'jogai']);
    Route::post('/no029/nikkei-check', [$nk, 'nikkeiCheck']);
    Route::post('/no029/nikkei', [$nk, 'nikkei']);
    Route::post('/no029/csv', [$nk, 'csv']);
    // No.30 収入確定（2026-12-04 古屋さん依頼「お金：No.30 収入確定」）
    $sk = \App\Http\Controllers\Kingaku\No030ShunyuKakuteiController::class;
    Route::get('/no030/init', [$sk, 'init']);
    Route::get('/no030/list', [$sk, 'list']);
    Route::post('/no030/check', [$sk, 'check']);
    Route::post('/no030/kakutei', [$sk, 'kakutei']);
    Route::post('/no030/torikesi', [$sk, 'torikesi']);
    Route::post('/no030/nikkei', [$sk, 'nikkei']);
    Route::post('/no030/csv', [$sk, 'csv']);
    // No.27 入金一覧表（2026-12-04 古屋さん依頼「お金：No.27 入金一覧表」）
    $ni = \App\Http\Controllers\Kingaku\No027NyukinIchiranController::class;
    Route::get('/no027/init', [$ni, 'init']);
    Route::get('/no027/list', [$ni, 'list']);
    Route::post('/no027/output', [$ni, 'output']);
    // No.28 未入金一覧表（2026-12-04 古屋さん依頼「お金：No.28 未入金一覧表」）
    $mn = \App\Http\Controllers\Kingaku\No028MiNyukinIchiranController::class;
    Route::get('/no028/init', [$mn, 'init']);
    Route::get('/no028/list', [$mn, 'list']);
    Route::post('/no028/output', [$mn, 'output']);
    // No.45 入金済額未処理一覧（2026-12-04 古屋さん依頼「お金：No.45 入金済額未処理一覧」）
    $nm = \App\Http\Controllers\Kingaku\No045NyukinzumigakuMisyoriController::class;
    Route::get('/no045/init', [$nm, 'init']);
    Route::get('/no045/list', [$nm, 'list']);
    Route::post('/no045/output', [$nm, 'output']);
    // No.46 還付一覧表（2026-12-04 古屋さん依頼「お金：No.46 還付一覧表」）
    $kp = \App\Http\Controllers\Kingaku\No046KanpuIchiranController::class;
    Route::get('/no046/init', [$kp, 'init']);
    Route::get('/no046/list', [$kp, 'list']);
    Route::post('/no046/output', [$kp, 'output']);
    // No.47 未還付一覧表（2026-12-04 古屋さん依頼「お金：No.47 未還付一覧表」）
    $mk = \App\Http\Controllers\Kingaku\No047MiKanpuIchiranController::class;
    Route::get('/no047/init', [$mk, 'init']);
    Route::get('/no047/list', [$mk, 'list']);
    Route::post('/no047/output', [$mk, 'output']);
    // No.51 入金確定情報（2026-12-04 古屋さん依頼「お金：No.51 入金確定情報」）
    $nj = \App\Http\Controllers\Kingaku\No051NyukinKakuteiJohoController::class;
    Route::get('/no051/init', [$nj, 'init']);
    Route::get('/no051/list', [$nj, 'list']);
    Route::post('/no051/output', [$nj, 'output']);
    Route::post('/no051/check', [$nj, 'checkOutput']);
    // No.52 収入確定情報（2026-12-04 古屋さん依頼「お金：No.52 収入確定情報」）
    $sj = \App\Http\Controllers\Kingaku\No052SyunyuKakuteiJohoController::class;
    Route::get('/no052/init', [$sj, 'init']);
    Route::get('/no052/list', [$sj, 'list']);
    Route::post('/no052/output', [$sj, 'output']);
    Route::post('/no052/check', [$sj, 'checkOutput']);
    // No.48 入金日計表チェック（2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」）
    $nc = \App\Http\Controllers\Kingaku\No048NyukinNikkeiCheckController::class;
    Route::get('/no048/idou', [$nc, 'idou']);
    Route::post('/no048/idou/sumi', [$nc, 'idouSumi']);
    Route::get('/no048/list', [$nc, 'list']);
    Route::post('/no048/nikkei-check', [$nc, 'nikkeiCheck']);
    Route::post('/no048/nikkei', [$nc, 'nikkei']);
    // No.49 収入日計表チェック（2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」）
    $sc = \App\Http\Controllers\Kingaku\No049ShunyuNikkeiCheckController::class;
    Route::get('/no049/idou', [$sc, 'idou']);
    Route::post('/no049/idou/sumi', [$sc, 'idouSumi']);
    Route::get('/no049/list', [$sc, 'list']);
    Route::post('/no049/nikkei', [$sc, 'nikkei']);
    // No.50 残高チェック表（2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」）
    Route::post('/no050/prefetch', [\App\Http\Controllers\Kingaku\No050ZandakaCheckController::class, 'prefetch']);
    Route::post('/no050/check', [\App\Http\Controllers\Kingaku\No050ZandakaCheckController::class, 'check']);
});

// IS 一覧・集計・サポート（ログインが必要）
// 2026-12-04 古屋さん依頼「一覧・集計・サポートと CSV」
Route::prefix('ichiran')->middleware(EnsureLoggedIn::class)->group(function () {
    // No.33 施設予約情報（2026-12-04 古屋さん依頼「一覧：No.33 施設予約情報」）
    $sy = \App\Http\Controllers\Ichiran\No033ShisetuYoyakuJohoController::class;
    Route::get('/no033/init', [$sy, 'init']);
    Route::get('/no033/list', [$sy, 'list']);
    Route::post('/no033/output', [$sy, 'output']);
    // No.31 イベント一覧表（2026-12-04 古屋さん依頼「一覧：No.31 イベント一覧表」）
    $iv = \App\Http\Controllers\Ichiran\No031IventIchiranController::class;
    Route::get('/no031/init', [$iv, 'init']);
    Route::get('/no031/list', [$iv, 'list']);
    Route::post('/no031/output', [$iv, 'output']);
    // No.35 予約宛名情報（2026-12-04 古屋さん依頼「一覧：No.35 予約宛名情報」）
    $ya = \App\Http\Controllers\Ichiran\No035YoyakuAtenaJohoController::class;
    Route::get('/no035/init', [$ya, 'init']);
    Route::get('/no035/list', [$ya, 'list']);
    Route::post('/no035/output', [$ya, 'output']);
    // No.32 予約状況一覧表（2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」）
    $yj = \App\Http\Controllers\Ichiran\No032YoyakuJokyoIchiranController::class;
    Route::get('/no032/init', [$yj, 'init']);
    Route::get('/no032/list', [$yj, 'list']);
    Route::post('/no032/output', [$yj, 'output']);
    // No.60 月間利用予定表（2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」）
    $gr = \App\Http\Controllers\Ichiran\No060GekkanRiyoYoyakuController::class;
    Route::get('/no060/init', [$gr, 'init']);
    Route::get('/no060/list', [$gr, 'list']);
    Route::post('/no060/output', [$gr, 'output']);
    // No.56 減免措置一覧表（2026-12-04 古屋さん依頼「集計：No.56 減免措置一覧表」）
    $gm = \App\Http\Controllers\Ichiran\No056GenmenSochiIchiranController::class;
    Route::get('/no056/init', [$gm, 'init']);
    Route::get('/no056/list', [$gm, 'list']);
    Route::post('/no056/output', [$gm, 'output']);
    // No.57 備品別使用実績一覧表（2026-12-04 古屋さん依頼「集計：No.57 備品別使用実績一覧表」）
    $bj = \App\Http\Controllers\Ichiran\No057BihinbetuShiyoZissekiController::class;
    Route::get('/no057/init', [$bj, 'init']);
    Route::get('/no057/list', [$bj, 'list']);
    Route::post('/no057/output', [$bj, 'output']);
    // No.58 補償金請求明細（2026-12-04 古屋さん依頼「一覧：No.58 補償金請求明細」）
    $rh = \App\Http\Controllers\Ichiran\No058RyokinHosyoController::class;
    Route::get('/no058/list', [$rh, 'list']);
    Route::post('/no058/output', [$rh, 'output']);
    // No.54 施設別稼働率集計情報（2026-12-04 古屋さん依頼「集計：No.54 施設別稼働率集計情報」）
    $kd = \App\Http\Controllers\Ichiran\No054KadorituSyukeiJohoController::class;
    Route::get('/no054/init', [$kd, 'init']);
    Route::get('/no054/list', [$kd, 'list']);
    Route::post('/no054/output', [$kd, 'output']);
    // No.55 部屋別稼働率集計情報（2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」）
    $sk = \App\Http\Controllers\Ichiran\No055ShisetuKadorituController::class;
    Route::get('/no055/init', [$sk, 'init']);
    Route::get('/no055/list', [$sk, 'list']);
    Route::post('/no055/output', [$sk, 'output']);
    // No.53 施設使用料集計表（2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」）
    $sy = \App\Http\Controllers\Ichiran\No053SiyoryoShukeiController::class;
    Route::get('/no053/init', [$sy, 'init']);
    Route::get('/no053/list', [$sy, 'list']);
    Route::post('/no053/output', [$sy, 'output']);
    // No.61 催物予定表（技術用）（2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」）
    $my = \App\Http\Controllers\Ichiran\No061MoyoshiYoteiController::class;
    Route::get('/no061/init', [$my, 'init']);
    Route::get('/no061/list', [$my, 'list']);
    Route::post('/no061/output', [$my, 'output']);
    // No.59 レイアウト指示書（2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」）
    $ls = \App\Http\Controllers\Ichiran\No059LayoutShijiController::class;
    Route::get('/no059/init', [$ls, 'init']);
    Route::get('/no059/list', [$ls, 'list']);
    Route::post('/no059/output', [$ls, 'output']);
    // No.34 Aゾーン冷暖房指示書（2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」）
    $rd = \App\Http\Controllers\Ichiran\No034ReidanboController::class;
    Route::get('/no034/init', [$rd, 'init']);
    Route::get('/no034/read', [$rd, 'read']);
    Route::post('/no034/output', [$rd, 'output']);
    // No.62 データ抽出（CSV出力）（2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」）
    Route::post('/no062/csv', [\App\Http\Controllers\Ichiran\No062CsvDataController::class, 'csv']);
    // No.44 年度別実績一覧（2026-12-04 古屋さん依頼「サポート：No.44 年度別実績一覧」）
    $ssn = \App\Http\Controllers\Ichiran\No044SsNendoController::class;
    Route::get('/no044/init', [$ssn, 'init']);
    Route::get('/no044/read', [$ssn, 'read']);
    Route::post('/no044/output', [$ssn, 'output']);
    // No.42 提携企業別月間集計（2026-12-04 古屋さん依頼「サポート：No.42 提携企業別月間集計」）
    $ssm = \App\Http\Controllers\Ichiran\No042SsMonController::class;
    Route::get('/no042/init', [$ssm, 'init']);
    Route::get('/no042/read', [$ssm, 'read']);
    Route::post('/no042/output', [$ssm, 'output']);
    // No.41 日別サービス提供一覧（2026-12-04 古屋さん依頼「サポート：No.41 日別サービス提供一覧」）
    $ssd = \App\Http\Controllers\Ichiran\No041SsDayController::class;
    Route::get('/no041/init', [$ssd, 'init']);
    Route::get('/no041/read', [$ssd, 'read']);
    Route::post('/no041/output', [$ssd, 'output']);
    Route::post('/no041/csv', [$ssd, 'csv']);
    // No.43 サポートサービス実績集計（2026-12-04 古屋さん依頼「サポート：No.43 サポートサービス実績集計」）
    $sss = \App\Http\Controllers\Ichiran\No043SsSumController::class;
    Route::get('/no043/read', [$sss, 'read']);
    Route::post('/no043/output', [$sss, 'output']);
    Route::post('/no043/csv', [$sss, 'csv']);
    // No.39 サポートサービス検索（2026-12-04 古屋さん依頼「サポート：No.39 サポートサービス検索」）
    $ssk = \App\Http\Controllers\Ichiran\No039SsKensakuController::class;
    Route::get('/no039/init', [$ssk, 'init']);
    Route::get('/no039/syubetu', [$ssk, 'syubetu']);
    Route::get('/no039/service', [$ssk, 'service']);
    Route::get('/no039/heya', [$ssk, 'heya']);
    Route::post('/no039/search', [$ssk, 'search']);
    Route::get('/no039/dankai', [$ssk, 'dankai']);
    Route::post('/no039/output', [$ssk, 'output']);
    Route::post('/no039/csv', [$ssk, 'csv']);
    // No.40 サポートサービス収入確定・支払（2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」）
    $ssy = \App\Http\Controllers\Ichiran\No040SsSyunyuController::class;
    Route::get('/no040/init', [$ssy, 'init']);
    Route::get('/no040/status', [$ssy, 'status']);
    Route::get('/no040/list', [$ssy, 'list']);
    Route::post('/no040/check', [$ssy, 'check']);
    Route::post('/no040/kakutei', [$ssy, 'kakutei']);
    Route::post('/no040/torikesi', [$ssy, 'torikesi']);
    Route::post('/no040/nikkei', [$ssy, 'nikkei']);
    Route::post('/no040/siharai', [$ssy, 'siharai']);
    Route::post('/no040/siharaiTorikesi', [$ssy, 'siharaiTorikesi']);
});

// MS マスタメンテ（ログインが必要）
// 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
Route::prefix('master')->middleware(EnsureLoggedIn::class)->group(function () {
    // No.75 システム管理メニュー（2026-12-01 古屋さん決定「#/kanri で作る」）
    Route::get('/no075/conninfo', [\App\Http\Controllers\Master\No075KanriMenuController::class, 'conninfo']);

    // No.78 コードマスタ メンテナンス
    Route::get('/no078/cdsyu', [\App\Http\Controllers\Master\No078CodeMstController::class, 'cdsyu']);
    Route::get('/no078/codes', [\App\Http\Controllers\Master\No078CodeMstController::class, 'codes']);
    Route::post('/no078/codes', [\App\Http\Controllers\Master\No078CodeMstController::class, 'store']);
    Route::put('/no078/codes', [\App\Http\Controllers\Master\No078CodeMstController::class, 'update']);
    Route::delete('/no078/codes', [\App\Http\Controllers\Master\No078CodeMstController::class, 'destroy']);
    // No.86 編集中メンテナンス（2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」）
    Route::get('/no086/list', [\App\Http\Controllers\Master\No086DispchkController::class, 'list']);
    Route::delete('/no086/list', [\App\Http\Controllers\Master\No086DispchkController::class, 'destroy']);
    // No.87 システム採番年度更新（2026-12-02）
    Route::get('/no087', [\App\Http\Controllers\Master\No087SaibanNendoController::class, 'show']);
    Route::post('/no087', [\App\Http\Controllers\Master\No087SaibanNendoController::class, 'update']);
    // No.95 予約状況作成処理（2026-12-04 古屋さん依頼「取りこぼし一覧」）
    Route::post('/no095', [\App\Http\Controllers\Master\No095JyokyoSakuseiController::class, 'sakusei']);
    // No.79 施設マスタ（2026-12-02）
    Route::get('/no079/list', [\App\Http\Controllers\Master\No079ShisetuController::class, 'list']);
    Route::get('/no079/shisetu', [\App\Http\Controllers\Master\No079ShisetuController::class, 'show']);
    Route::post('/no079/shisetu', [\App\Http\Controllers\Master\No079ShisetuController::class, 'store']);
    Route::put('/no079/shisetu', [\App\Http\Controllers\Master\No079ShisetuController::class, 'update']);
    Route::delete('/no079/shisetu', [\App\Http\Controllers\Master\No079ShisetuController::class, 'destroy']);
    Route::put('/no079/kyukan', [\App\Http\Controllers\Master\No079ShisetuController::class, 'kyukan']);
    // No.77 カレンダマスタ（2026-12-02）
    Route::get('/no077/sisetsu', [\App\Http\Controllers\Master\No077CalendarController::class, 'sisetsu']);
    Route::get('/no077/calendar', [\App\Http\Controllers\Master\No077CalendarController::class, 'show']);
    Route::post('/no077/calendar', [\App\Http\Controllers\Master\No077CalendarController::class, 'store']);
    Route::post('/no077/yoyakujyokyo', [\App\Http\Controllers\Master\No077CalendarController::class, 'yoyakujyokyo']);
    // No.80 部屋マスタ（2026-12-02）
    Route::get('/no080/combos', [\App\Http\Controllers\Master\No080HeyaController::class, 'combos']);
    Route::get('/no080/list', [\App\Http\Controllers\Master\No080HeyaController::class, 'list']);
    Route::post('/no080/heya', [\App\Http\Controllers\Master\No080HeyaController::class, 'store']);
    Route::put('/no080/heya', [\App\Http\Controllers\Master\No080HeyaController::class, 'update']);
    Route::delete('/no080/heya', [\App\Http\Controllers\Master\No080HeyaController::class, 'destroy']);
    // No.81 分割部屋マスタ（2026-12-02）
    Route::get('/no081/rooms', [\App\Http\Controllers\Master\No081BunkatuController::class, 'rooms']);
    Route::get('/no081/bunkatu', [\App\Http\Controllers\Master\No081BunkatuController::class, 'show']);
    Route::post('/no081/bunkatu', [\App\Http\Controllers\Master\No081BunkatuController::class, 'store']);
    Route::put('/no081/bunkatu', [\App\Http\Controllers\Master\No081BunkatuController::class, 'update']);
    Route::delete('/no081/bunkatu', [\App\Http\Controllers\Master\No081BunkatuController::class, 'destroy']);
    // No.76 運用条件マスタ（2026-12-02）
    Route::get('/no076', [\App\Http\Controllers\Master\No076UnyoController::class, 'show']);
    Route::put('/no076', [\App\Http\Controllers\Master\No076UnyoController::class, 'update']);
    // No.85「音注意」規制設定（2026-12-02）
    Route::get('/no085/combos', [\App\Http\Controllers\Master\No085KiseiController::class, 'combos']);
    Route::get('/no085/list', [\App\Http\Controllers\Master\No085KiseiController::class, 'list']);
    Route::post('/no085', [\App\Http\Controllers\Master\No085KiseiController::class, 'store']);
    Route::put('/no085', [\App\Http\Controllers\Master\No085KiseiController::class, 'update']);
    Route::delete('/no085', [\App\Http\Controllers\Master\No085KiseiController::class, 'destroy']);
    // No.82 使用料金マスタ（2026-12-02）
    Route::get('/no082/rooms', [\App\Http\Controllers\Master\No082SiyoryoController::class, 'rooms']);
    Route::get('/no082/siyoryo', [\App\Http\Controllers\Master\No082SiyoryoController::class, 'show']);
    Route::post('/no082/siyoryo', [\App\Http\Controllers\Master\No082SiyoryoController::class, 'store']);
    Route::put('/no082/siyoryo', [\App\Http\Controllers\Master\No082SiyoryoController::class, 'update']);
    Route::delete('/no082/siyoryo', [\App\Http\Controllers\Master\No082SiyoryoController::class, 'destroy']);
    Route::post('/no082/excel', [\App\Http\Controllers\Master\No082SiyoryoController::class, 'excel']);
    // No.84 サポートサービス・雑収入 メンテナンス（2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」）
    Route::get('/no084/combos', [\App\Http\Controllers\Master\No084ZaSSController::class, 'combos']);
    Route::get('/no084/chubun', [\App\Http\Controllers\Master\No084ZaSSController::class, 'chubun']);
    Route::get('/no084/list', [\App\Http\Controllers\Master\No084ZaSSController::class, 'list']);
    Route::get('/no084/bihin', [\App\Http\Controllers\Master\No084ZaSSController::class, 'show']);
    Route::post('/no084/bihin', [\App\Http\Controllers\Master\No084ZaSSController::class, 'store']);
    Route::put('/no084/bihin', [\App\Http\Controllers\Master\No084ZaSSController::class, 'update']);
    Route::delete('/no084/bihin', [\App\Http\Controllers\Master\No084ZaSSController::class, 'destroy']);
    Route::put('/no084/name', [\App\Http\Controllers\Master\No084ZaSSController::class, 'updateName']);
    Route::get('/no084/add-init', [\App\Http\Controllers\Master\No084ZaSSController::class, 'addInit']);
    Route::post('/no084/add', [\App\Http\Controllers\Master\No084ZaSSController::class, 'add']);
    Route::post('/no084/excel', [\App\Http\Controllers\Master\No084ZaSSController::class, 'excel']);
    // No.83 備品マスタ メンテナンス（2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」）
    Route::get('/no083/combos', [\App\Http\Controllers\Master\No083BihinController::class, 'combos']);
    Route::get('/no083/heya', [\App\Http\Controllers\Master\No083BihinController::class, 'heya']);
    Route::post('/no083/search', [\App\Http\Controllers\Master\No083BihinController::class, 'search']);
    Route::put('/no083/name', [\App\Http\Controllers\Master\No083BihinController::class, 'updateName']);
    Route::post('/no083/bunrui', [\App\Http\Controllers\Master\No083BihinController::class, 'bunrui']);
    Route::post('/no083/write', [\App\Http\Controllers\Master\No083BihinController::class, 'write']);
    Route::post('/no083/delete', [\App\Http\Controllers\Master\No083BihinController::class, 'delete']);
    Route::get('/no083/uchiwake', [\App\Http\Controllers\Master\No083BihinController::class, 'uchiwake']);
    Route::post('/no083/uchiwake', [\App\Http\Controllers\Master\No083BihinController::class, 'writeUchiwake']);
    Route::post('/no083/excel', [\App\Http\Controllers\Master\No083BihinController::class, 'excel']);
});

// Web予約（現行 PHP＋Smarty のアクトWeb予約を作り直したもの。利用者向け。画面は yoyaku/web）
// 基幹の /api/yoyaku（YK 予約グループ）と名前がぶつかるので /api/webyoyaku にする。
// ルートの No. はプログラム一覧の No.（96〜141）。ログインは職員のログインとは別（EnsureWebYoyakuLoggedIn）。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード・メニュー）」
Route::prefix('webyoyaku')->group(function () {
    // No.97 LI0001 ログイン（休止中かどうか・ログアウト）
    Route::get('/no097/init', [\App\Http\Controllers\WebYoyaku\No097LoginController::class, 'init']);
    Route::post('/no097/logout', [\App\Http\Controllers\WebYoyaku\No097LoginController::class, 'logout']);
    // No.102 AD0001 メニュー（ログインの照合・ログイン中か）
    Route::post('/no102/auth', [\App\Http\Controllers\WebYoyaku\No102MenuController::class, 'auth']);
    Route::get('/no102/me', [\App\Http\Controllers\WebYoyaku\No102MenuController::class, 'me']);
    // No.98・99 RM0001・RM0002 パスワード再設定
    Route::post('/no098/auth', [\App\Http\Controllers\WebYoyaku\No098PassSaiseteiController::class, 'auth']);
    Route::post('/no099/kanryo', [\App\Http\Controllers\WebYoyaku\No098PassSaiseteiController::class, 'kanryo']);
    // No.100・101 CP0001・CP0002 パスワード変更
    Route::post('/no100/auth', [\App\Http\Controllers\WebYoyaku\No100PassHenkoController::class, 'auth']);
    Route::post('/no101/kanryo', [\App\Http\Controllers\WebYoyaku\No100PassHenkoController::class, 'kanryo']);
    // 空き室・検索（ログイン不要）。2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
    // No.96 TP0001 空き室情報
    Route::get('/no096/init', [\App\Http\Controllers\WebYoyaku\No096AkisituController::class, 'init']);
    // No.129・130 SE0001・SE0002 施設名から検索
    Route::get('/no129/init', [\App\Http\Controllers\WebYoyaku\No129SisetuKensakuController::class, 'init']);
    Route::post('/no130/search', [\App\Http\Controllers\WebYoyaku\No129SisetuKensakuController::class, 'search']);
    // No.131 CA0001 カレンダーから検索
    Route::get('/no131/init', [\App\Http\Controllers\WebYoyaku\No131CalendarKensakuController::class, 'init']);
    Route::post('/no131/search', [\App\Http\Controllers\WebYoyaku\No131CalendarKensakuController::class, 'search']);
    // No.132 FA0001 施設名から空き状況検索
    Route::get('/no132/init', [\App\Http\Controllers\WebYoyaku\No132AkiJokyoKensakuController::class, 'init']);
    Route::post('/no132/search', [\App\Http\Controllers\WebYoyaku\No132AkiJokyoKensakuController::class, 'search']);

    // No.110〜124 研修交流センターの申込（RV0001〜RV0004。ログインが要る）
    Route::middleware(\App\Http\Middleware\EnsureWebYoyakuLoggedIn::class)->group(function () {
        Route::get('/no110/init', [\App\Http\Controllers\WebYoyaku\No110MoushikomiController::class, 'init']);
        Route::post('/no111/search', [\App\Http\Controllers\WebYoyaku\No110MoushikomiController::class, 'search']);
        Route::post('/no112/init', [\App\Http\Controllers\WebYoyaku\No110MoushikomiController::class, 'detail']);
        Route::post('/no123/regist', [\App\Http\Controllers\WebYoyaku\No110MoushikomiController::class, 'regist']);
        // No.103〜108 直前割引予約
        Route::get('/no103/init', [\App\Http\Controllers\WebYoyaku\No103WaribikiController::class, 'init']);
        Route::post('/no104/init', [\App\Http\Controllers\WebYoyaku\No103WaribikiController::class, 'detail']);
        Route::post('/no107/regist', [\App\Http\Controllers\WebYoyaku\No103WaribikiController::class, 'regist']);
        // No.125〜127 予約状況確認
        Route::get('/no125/list', [\App\Http\Controllers\WebYoyaku\No125JyokyoKakuninController::class, 'list']);
        Route::post('/no126/init', [\App\Http\Controllers\WebYoyaku\No125JyokyoKakuninController::class, 'confirm']);
        Route::post('/no127/regist', [\App\Http\Controllers\WebYoyaku\No125JyokyoKakuninController::class, 'regist']);
    });

    // No.133〜137 Web管理（職員用。MN0001〜MN0004。URL は /manage/）。ログインのほかは Web管理のログインが要る
    Route::post('/no133/auth', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'auth']);
    Route::middleware(\App\Http\Middleware\EnsureWebKanriLoggedIn::class)->group(function () {
        Route::post('/no134/list', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'list']);
        Route::post('/no134/lock', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'lock']);
        Route::get('/no135/select', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'select']);
        Route::post('/no136/stopcan', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'stopcan']);
        Route::get('/no136/init', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'haisinInit']);
        Route::post('/no137/haisin', [\App\Http\Controllers\WebYoyaku\No133KanriController::class, 'haisin']);
    });

    // No.21 直前割引予約管理（職員用。現行は Windows の画面 actcity.exe。画面は /manage/chokuzen/）。ログインは Web管理と同じ
    // 2026-12-10 ふるやさん「そっちでできるものはやって」
    Route::post('/no021/auth', [\App\Http\Controllers\WebYoyaku\No021ChokuzenController::class, 'auth']);
    Route::middleware(\App\Http\Middleware\EnsureWebKanriLoggedIn::class)->group(function () {
        Route::get('/no021/akisuu', [\App\Http\Controllers\WebYoyaku\No021ChokuzenController::class, 'akisuu']);
        Route::post('/no021/akisuu', [\App\Http\Controllers\WebYoyaku\No021ChokuzenController::class, 'akisuuUpdate']);
        Route::post('/no021/genzai', [\App\Http\Controllers\WebYoyaku\No021ChokuzenController::class, 'genzai']);
        Route::post('/no021/kokyaku/search', [\App\Http\Controllers\WebYoyaku\No021ChokuzenController::class, 'search']);
        Route::post('/no021/kokyaku/update', [\App\Http\Controllers\WebYoyaku\No021ChokuzenController::class, 'update']);
    });
});
