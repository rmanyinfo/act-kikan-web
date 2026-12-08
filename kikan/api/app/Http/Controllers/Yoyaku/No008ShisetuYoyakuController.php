<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Seikyu\No023SeikyuJohoController;
use App\Repositories\Yoyaku\No008ShisetuTourokuRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Services\Yoyaku\No008\ShisetuShinkiService;
use App\Services\Yoyaku\No008\ShisetuTourokuService;
use App\Services\Yoyaku\No011\SyosaiForm;
use App\Services\Yoyaku\No011\SyosaiStopException;
use App\Services\Common\ReportService;
use App\Services\Common\Yoyaku\YoyakuPrint;
use App\Repositories\Common\Yoyaku\YoyakuPrintRepository;
use App\Services\Yoyaku\No008YoyakuHenTori;
use App\Services\Yoyaku\No008YoyakuShorui;
use App\Services\Common\Yoyaku\MitumoriSakusei;
use App\Services\Common\Yoyaku\MitumoriSakuseiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.8 施設予約（現行 Act.Yoyaku.ShisetuYoyaku の FormShisetuYoyaku）
 *
 * 区切り1（表示）で現行のまま再現したもの：
 *   GET /api/yoyaku/no008/combos            コンボの候補（InitComboBox）
 *   GET /api/yoyaku/no008/yoyaku?yoyano=    予約の読込（ReadYoyaku・btnYoyRead_Click のネット/工事・Can_chk・CheckCancelMati・SShac_chk・chkAzuzan）
 *   GET /api/yoyaku/no008/kokyaku?kokcd=    顧客の読込（ReadKokyaku・chkAzuzan）
 *   GET /api/yoyaku/no008/biko?yoyano=&outai=&desc=   応対履歴（biko1Set）
 * 区切り5（子画面）：
 *   GET /api/yoyaku/no008/azukin?kokcd=     預り金情報（FormAzukin）
 *   GET /api/yoyaku/no008/tokki             特記事項の候補（TokkiSelect）。選んだ値は登録で tx.wkTokkiCD として送る
 *   POST /api/yoyaku/no008/biko/update      備考更新（btnBIKO_Click：顧客備考・請求備考をすぐ書く）
 *   GET/POST/PUT/DELETE /api/yoyaku/no008/outai   応対備考の一覧・新規・更新・削除（FormBikoOT_UPD）
 * 区切り4（登録）：
 *   POST /api/yoyaku/no008/touroku          登録・点検登録・弾込登録（btnTouroku_Click・btnTenkenTouroku_Click・btnHikikomi_Click）
 *     確認・止めるときは No.11 と同じ形（ok:false・messages・confirm・form・warnings）で返し、画面は答え（answers）を付けて送り直す。
 *     予約の読込で返す token（予約共通の値の印）で、ほかの人が変えていないかを確かめる（現行 UpdateMaeCheck）。
 *     2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
 *   POST /api/yoyaku/no008/saiban           予約番号の採番（btnSaiban_Click → YoyakuSaiban）。採番した番号はセッションに覚え、その番号だけ「新しい予約」として読み・登録できる
 *   GET  /api/yoyaku/no008/heya?sisecd=&siyoub=[&heyacd=]   部屋のコンボ（SetShisetu）・コンボに無い部屋コード（cmbHeya_Validating）
 *   POST /api/yoyaku/no008/shinki           新規作成（btnNew_Click）：作業用テーブル w_yoyakusyosai に詳細を足す
 *   GET  /api/yoyaku/no008/grid?yoyano=&sdhms=   予約詳細の一覧（予約詳細＋この画面の作業用の詳細）
 *   DELETE /api/yoyaku/no008/work           作業用の詳細を消す（DeleteWorkData：初期化・閉じる・読み直す前）
 *   sdhms は画面を開いたときの印（現行 strsdhms＝yyMMddHHmmss）。画面が作って送る。作業用の詳細はこの印とログインした人で読む。
 * 「編集中」の印は No.23 と同じ（/api/seikyu/no023/lock）。
 * ボタンの押せる・押せないは、現行 ReadYoyaku の順のとおりに組み立てて返す（btn）。
 * 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
 */
class No008ShisetuYoyakuController extends Controller
{
    /** 採番した予約番号を覚えるセッションのキー（2026-12-03 区切り4b） */
    private const SAIBAN_KEY = 'no008_saiban';

    public function __construct(
        private readonly No008ShisetuYoyakuRepository $repo,
        private readonly ShisetuTourokuService $touroku,
        private readonly ShisetuShinkiService $shinki,
        private readonly No008ShisetuTourokuRepository $trepo,
    ) {
    }

    public function combos(): JsonResponse
    {
        $c = fn (string $cdsyu, bool $noStar) => array_map(fn ($r) => ['cd' => trim((string) $r['cd']), 'nm' => (string) ($r['nihong'] ?? ''), 'suuji' => (int) ($r['suuji'] ?? 0)], $this->repo->codes($cdsyu, $noStar));

        return response()->json([
            'genmen' => $c('GENMCD', false),
            'saiji' => $c('SAIJI', false),
            'tanto' => $c('OPECD', true),
            'tantoOld' => $c('OPECD', false),  // 現行：イベント済・取消済のときは「*」の付いた担当者も出す
            'mokuteki' => $c('MOKUCD', false),
            'yusen' => $c('YUSEN', true),
            'naiyo' => $c('MNAIYO', true),
            'ryuui' => $c('RYUCD', true),
            'outai' => $c('OUTAI', false),
            'shisetu' => array_map(fn ($r) => ['cd' => trim((string) $r['sisecd']), 'nm' => (string) $r['sisenm']], $this->repo->shisetu()),
        ]);
    }

    /** 予約の読込（現行 ReadYoyaku） */
    public function yoyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/']]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        $sdhms = (string) ($v['sdhms'] ?? '');
        $opecd = $this->opecd($request);
        $k = $this->repo->kyotu($yn, $yr);
        $isNew = false;
        if ($k === null) {
            if (! $this->saibanZumi($request, $yn, $yr)) {
                throw new KikanMessageException('施設予約', '予約情報が見つかりませんでした。', 404);
            }
            // 採番した新しい予約番号（予約共通はまだ無い。現行 btnSaiban のあとの画面）
            $isNew = true;
            $k = $this->trepo->blankKyotu();
            $k['ynendo'] = $yn;
            $k['yrenbn'] = $yr;
            $k['dankai'] = '0';
        }
        $dankai = trim((string) $k['dankai']);
        if ($dankai === 'M') {
            throw new KikanMessageException('施設予約', '入力された予約番号は見積のみ登録です。見積のみ登録画面で処理してください。', 422);
        }
        $yoyano = sprintf('%02d%05d', $yn, $yr);
        $i = fn (string $c) => (int) ($k[$c] ?? 0);
        $s = fn (string $c) => (string) ($k[$c] ?? '');
        $ymd = fn (int $d) => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100);

        [$sta, $end] = $this->repo->staEnd($yn, $yr);
        $henko = $this->repo->henkoHTMout($yn, $yr);

        // 特記事項（カンマ区切りのコード → 名前を全角空白でつなぐ）
        $tokki = '';
        foreach (array_filter(explode(',', $s('tokkijk')), fn ($x) => $x !== '') as $cd) {
            $n = $this->repo->tokkiName((string) (int) $cd);
            if ($n !== null) {
                $tokki .= $n . '　';
            }
        }

        // 予約段階（コードマスタの名前を、段階と日付・決裁で読み替える）
        $kypymd = $i('kypymd');
        $label = $isNew ? '' : $this->repo->codeName('DANKAI', $dankai);
        if ($dankai === '1' && $kypymd !== 0) {
            $label = '仮予約';
        }
        if ($dankai === '2' && $i('jigyob') !== 0 && $i('jkcflg') !== 1 && $i('jksflg') !== 1) {
            $label = '計画書到着待';
        }
        if ($dankai === '2' && $i('jigyob') !== 0 && $i('jkcflg') === 1 && $i('jksflg') !== 1) {
            $label = '計画書決裁中';
        }
        if ($dankai === '2' && $i('jigyob') !== 0 && $i('jksflg') === 1) {
            $label = '計画書決裁済';
        }
        if ($dankai === '3' && $i('sinseb') !== 0 && $i('ymcflg') === 1 && $i('ymsflg') !== 1) {
            $label = '申込書決裁中';
        }

        // 予約詳細の一覧（予約詳細＋この画面の作業用の詳細）
        [$syosai, $hasWork] = $this->syosaiDisp($yn, $yr, $sdhms, $opecd);

        // 請求の一覧（未納は入金日を出さない）と入金状態の表示
        $seikyu = array_map(fn ($r) => [
            'eda' => (string) $r['枝番'], 'syurui' => (string) $r['種類'], 'kin' => trim((string) $r['金額']),
            'seikyb' => (string) $r['請求日'], 'nouki' => (string) $r['納期日'],
            'nyuymd' => (string) $r['状態'] === '未納' ? '' : (string) ($r['入金日'] ?? ''), 'jotai' => (string) $r['状態'],
        ], $this->repo->seikyuList($yn, $yr));
        $ns = $this->repo->seikyuNyusta($yn, $yr);
        $alertS = implode('、', array_filter([$ns['mino'] ? '未納' : '', $ns['ichibu'] ? '一部' : '', $ns['kano'] ? '過納' : '']));

        // 現行 CheckCancelMati・SShac_chk・Can_chk・ネット/工事・預り金
        $cancelmati = $this->cancelmati($syosai);
        $sup = $this->repo->supports($yn, $yr);
        $can = $this->canCount($yn, $yr);
        // 現行 btnNew_Click：詳細を足すと「キャン中」の全部は一部になる
        if ($hasWork && $can === '全部') {
            $can = '一部';
        }
        $net = '';
        foreach ($this->repo->syosaiNet($yn, $yr) as $r) {
            if ((string) $r['net'] === '0') {
                continue;
            }
            if ((string) $r['kkg'] === '0' && $net === '') {
                $net = 'ネット/工事無';
            } elseif ((string) $r['kkg'] === '1') {
                $net = 'ネット/工事有';
            }
        }
        $mitu = $this->repo->mitumori($yn, $yr);

        $kyokab = $i('kyokab');
        $messages = [];
        if ($i('torflg') !== 0) {
            $messages[] = ['title' => '施設予約', 'message' => '既に取り消されている予約です。'];
        }
        $kakutei = $i('kakflg') === 2 || ($kyokab !== 0 && $kyokab <= 20190930);
        if ($kakutei) {
            if ($kyokab !== 0 && $kyokab <= 20190930) {
                $messages[] = ['title' => '施設予約', 'message' => '予約確認書発行日が2019/09/30以前の場合は、データの変更はできません。'];
            }
            $messages[] = ['title' => '施設予約', 'message' => '収入確定が終わっているため、データの変更はできません。'];
        }

        [$staDisp, $endDisp] = $this->staEndDisp($syosai, $hasWork, $sta !== 0 ? $sta : $i('staymd'), $end !== 0 ? $end : $i('endymd'));
        $btn = $this->buttons($k, $label, $syosai !== [], $kakutei, $sup);
        if ($isNew) {
            // 現行 btnSaiban_Click：サポートサービス入力・料金情報（btnRyokin）・帳票（disp1・disp2）は押せない
            $btn['btnSSinp'] = false;
        }

        return response()->json([
            'yoyano' => $yoyano,
            'isNew' => $isNew,
            'hasWork' => $hasWork,
            // 現行 DaiSyoSai：読み込んだ予約の催事規模がコンボに無い（台帳から新規登録で来た）ときは、登録するまで詳細を開けない
            'daiSyoSai' => $isNew || in_array($i('saiji'), array_map(static fn ($c) => (int) trim((string) $c['cd']), array_filter($this->repo->codes('SAIJI', false), static fn ($c) => trim((string) $c['cd']) !== '')), true),
            'token' => ShisetuTourokuService::token($k),
            'k' => [
                'dankai' => $dankai, 'dankaiNm' => $label, 'jyoutai' => $this->repo->codeName('SEISYU', $s('seiinf')),
                'startDate' => $ymd($staDisp), 'endDate' => $ymd($endDisp),
                'evesu' => $i('evesu'), 'ninzu' => $i('ninzu'), 'moyonm' => $s('moyonm'), 'moyorya' => $s('moyorya'),
                'kokcd' => trim($s('kokcd')), 'kokkj' => $s('kokkj'), 'kokkn' => $s('kokkn'), 'kokrya' => $s('kokrya'), 'kokpst' => $s('kokpst'),
                'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'),
                'daikj' => $s('daikj'), 'daikn' => $s('daikn'), 'daiyak' => $s('daiyak'),
                'renkj' => $s('renkj'), 'renkn' => $s('renkn'), 'rensyo' => $s('rensyo'), 'rentel' => $s('rentel'), 'renfax' => $s('renfax'),
                'renkei' => $s('renkei'), 'mail1' => $s('mail1'), 'seijno' => $s('seijno'),
                'genmcd' => $i('genmcd'), 'genmri' => $i('genmri'), 'saiji' => $i('saiji'), 'mokucd' => $i('mokucd'),
                'tantcd1' => $i('tantcd1'), 'tantcd2' => $i('tantcd2'), 'usenkbn' => trim($s('usenkbn')), 'jankbn' => trim($s('jankbn')), 'ryukbn' => trim($s('ryukbn')),
                'kounou' => $i('kounou'), 'rieflg' => $i('rieflg'), 'uchiflg' => $i('uchiflg'), 'usenflg' => $i('usenflg'),
                'sftnflg' => $i('sftnflg'), 'tekiflg' => $i('tekiflg'), 'otoflg' => $i('otoflg'),
                'jkcflg' => $i('jkcflg'), 'jksflg' => $i('jksflg'), 'ymcflg' => $i('ymcflg'), 'ymsflg' => $i('ymsflg'),
                'biko2' => $s('biko2'), 'biko3' => $s('biko3'), 'memo' => $s('memo'), 'seikyubiko' => $s('seikyubiko'),
                'tokki' => $tokki, 'tokkijk' => $s('tokkijk'),
                // 日付（0 は 0000/00/00 で出す＝現行どおり）
                'yoyakb' => $ymd($i('yoyakb')), 'torib' => $ymd($i('torib')), 'jigyob' => $ymd($i('jigyob')), 'sinseb' => $ymd($i('sinseb')),
                'kyokab' => $ymd($kyokab), 'chgsib' => $ymd($i('chgsib')), 'chgkyb' => $ymd($i('chgkyb')), 'karitb' => $ymd($i('karitb')),
                'kypymd' => $ymd($kypymd), 'kysymd' => $ymd($i('kysymd')),
                'htmout' => $henko === '0' ? '0000/00/00' : $ymd((int) substr($henko, 0, 8)),
                // 金額（現行の合算のしかたのとおり）
                'shisetuR' => $i('skijyr'), 'syoshituR' => $i('syosir'), 'reidanR' => $i('reir') + $i('reihosei'), 'enchoR' => $i('schokr'),
                'syoEnchoR' => $i('syoencho'), 'zatuR' => $i('telr') + $i('zatur'), 'supsR' => $i('ssryo'), 'chosei1R' => $i('mchosgk'),
                'chosei2R' => $i('kchosgk'), 'bihinR' => $i('denkir') + $i('suidor') + $i('bihinr'), 'sonotaR' => $i('cyusyar'),
                'penaltyR' => $i('penar'), 'warikinR' => $i('warikin'), 'totalR' => $i('gokeir'), 'nyukin' => $i('nyukin'),
                'koFTG' => $i('kftng') + $i('ssryo'), 'shFTG' => $i('sftng'),
                'webNum' => $i('wentymd') !== 0 ? sprintf('%08d-%06d', $i('wentymd'), $i('wenthms')) : '',
            ],
            'seikyuZG' => $this->repo->seikyuSum($yn, $yr),
            'alert' => $this->repo->ihanLatest(trim($s('kokcd'))),
            'mituno' => $mitu === [] ? '' : (string) $mitu[0]['mituno'],
            // 見積の件数（現行 intMituCnt。「見積照会」で 1 件なら見積番号、ほかは予約番号で開く）2026-12-03 No.18
            'mituCnt' => count($mitu),
            'syosai' => $syosai,
            'seikyu' => $seikyu,
            'alertS' => $alertS,
            'alertS2' => $this->seikyuPattern($this->repo->seikyuChk($yn, $yr)),
            'cancelmati' => $cancelmati,
            'supports' => $sup,
            'can' => $can,
            'net' => $net,
            'azukin' => $this->repo->azukinAri(trim($s('kokcd'))),
            // 現行：応対履歴のコンボの先頭（コード順）で読む
            'biko1' => $this->biko1($yoyano, (int) ($this->repo->codes('OUTAI', false)[0]['cd'] ?? 0), false),
            'kakutei' => $kakutei,
            // 予約詳細（No.11）に渡す「収入確定済」（現行 kakflg = 2 だけ。2026-12-03 区切り2）
            'kakflg2' => $i('kakflg') === 2,
            'btn' => $btn,
            'messages' => $messages,
        ]);
    }

    /** 顧客の読込（現行 ReadKokyaku・chkAzuzan） */
    public function kokyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:10']]);
        $kokcd = $v['kokcd'];
        $k = $this->repo->kokyaku($kokcd);
        if ($k === null) {
            throw new KikanMessageException('施設予約', '顧客情報が見つかりませんでした。', 404);
        }
        $tanto = array_map(fn ($r) => [
            'no' => (int) $r['no'], 'renkj' => (string) ($r['renkj'] ?? ''), 'renkn' => (string) ($r['renkn'] ?? ''), 'rensyo' => (string) ($r['rensyo'] ?? ''),
            'rentel' => (string) ($r['rentel'] ?? ''), 'renfax' => (string) ($r['renfax'] ?? ''), 'renkei' => (string) ($r['renkei'] ?? ''),
            'mail1' => (string) ($r['mail1'] ?? ''), 'seijno' => (string) ($r['seikyujno'] ?? ''),
        ], $this->repo->tantoList($kokcd));

        return response()->json([
            'kokkj' => (string) ($k['kokkj'] ?? ''), 'kokkn' => (string) ($k['kokkn'] ?? ''), 'kokpst' => (string) ($k['kokpst'] ?? ''),
            'addr1' => (string) ($k['addr1'] ?? ''), 'addr2' => (string) ($k['addr2'] ?? ''), 'addr3' => (string) ($k['addr3'] ?? ''), 'addr4' => (string) ($k['addr4'] ?? ''),
            'daikj' => (string) ($k['daikj'] ?? ''), 'daikn' => (string) ($k['daikn'] ?? ''), 'daiyak' => (string) ($k['daiyak'] ?? ''), 'kokrya' => (string) ($k['kokrya'] ?? ''),
            'biko2' => (string) ($k['biko'] ?? '') . (string) ($k['biko2'] ?? ''),
            'otoflg' => (int) ($k['otoflg'] ?? 0), 'ryucd' => trim((string) ($k['ryucd'] ?? '')), 'sftnflg' => (int) ($k['sftnflg'] ?? 0),
            'gyocd' => (int) ($k['gyocd'] ?? 0), 'genmcd' => trim((string) ($k['genmcd'] ?? '')), 'genmri' => (int) ($k['genmri'] ?? 0),
            'tantcd' => (int) ($k['tantcd'] ?? 0), 'syuflg' => (int) ($k['syuflg'] ?? 0),
            'tanto' => $tanto,
            'alert' => $this->repo->ihanLatest($kokcd),
            'azukin' => $this->repo->azukinAri($kokcd),
        ]);
    }

    /** 応対履歴（現行 biko1Set） */
    /**
     * 備考更新（現行 btnBIKO_Click：顧客備考を顧客マスタに、請求備考を予約共通に、すぐ書く。登録ボタンとは別）
     * 収入確定・取消済の予約で出るボタン。確認（「顧客備考及び請求備考を…」）は画面で聞く
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）備考更新」
     */
    public function bikoUpdate(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'kokcd' => ['nullable', 'string', 'max:10'],
            'biko2' => ['nullable', 'string', 'max:4000'],
            'biko3' => ['nullable', 'string', 'max:4000'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        try {
            $this->trepo->kokyakuBiko((string) ($v['kokcd'] ?? ''), (string) ($v['biko2'] ?? ''));
        } catch (\App\Exceptions\DbException) {
            throw new KikanMessageException('施設予約', '顧客備考の更新に失敗しました。', 500);
        }
        try {
            $this->trepo->kyotuSeikyuBiko((int) substr($no, 0, 2), (int) substr($no, 2, 5), (string) ($v['biko3'] ?? ''));
        } catch (\App\Exceptions\DbException) {
            throw new KikanMessageException('施設予約', '請求備考の更新に失敗しました。', 500);
        }

        return response()->json(['message' => '顧客備考、請求備考の更新が完了しました。']);
    }

    /**
     * イベント済み（現行 btnChkEvent_Click）。2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」
     *   本予約（4）→ イベント済み（5）・karitb に今日。顧客があれば、利用終了日を画面の利用終了日に、
     *   次回利用日を今日以降のいちばん早い本予約の使用開始日にする（無ければ変えない）
     *   イベント済み（5）→ 本予約（4）・karitb を 0（顧客は変えない）
     *   ほかの段階は何もしない（画面は予約を読み直す）。使用人数・OutputCheck の確認は画面で（現行も画面の値で見る）
     * 現行は読んだときの段階で決めていた。Web版は押したときの DB の段階で決める（同じ人が続けて押す分には同じ）
     */
    public function event(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'kokcd' => ['nullable', 'string', 'max:10'],
            'endDate' => ['nullable', 'string', 'max:10'],
        ]);
        $no = $this->yoyanoInt($v['yoyano']);
        $yn = intdiv($no, 100000);
        $yr = $no % 100000;
        $k = $this->repo->kyotu($yn, $yr);
        if ($k === null) {
            throw new KikanMessageException('施設予約', '予約データの読込に失敗しました。', 422);
        }
        $dankai = (string) $k['dankai'];
        $kokcd = (string) ($v['kokcd'] ?? '');
        $end = preg_replace('/\D/', '', (string) ($v['endDate'] ?? '')) ?? '';
        try {
            $this->trepo->tx(function () use ($dankai, $yn, $yr, $kokcd, $end): void {
                $today = (int) now()->format('Ymd');
                if ($dankai === '4') {
                    $this->trepo->kyotuEvent($yn, $yr, $today, '5');
                    if ($kokcd !== '' && strlen($end) === 8 && $this->trepo->kokyaku($kokcd) !== null) {
                        $this->trepo->kokyakuEvent($kokcd, (int) $end, $this->trepo->nextYoyaku($kokcd, $today));
                    }
                } elseif ($dankai === '5') {
                    $this->trepo->kyotuEvent($yn, $yr, 0, '4');
                }
            });
        } catch (\App\Exceptions\DbException) {
            throw new KikanMessageException('施設予約', 'イベント済みの更新に失敗しました。', 500);
        }

        return response()->json(['dankai' => $dankai === '4' ? '5' : ($dankai === '5' ? '4' : $dankai)]);
    }

    /**
     * キャン中設定・キャン中解除（現行 btnCanCyu_Click）。確認のメッセージは画面で出す。
     *   一覧の詳細のうち取消（torflg=2）でないものごとに：
     *   ・予約詳細の canflg1〜3 を、設定なら時間帯（A・P・N、Z は全部）に合わせて 1／0、解除なら全部 0。rewymd は今日
     *   ・予約状況（使用日・施設・部屋、分割部屋ならその分割した部屋も）の canc1〜3 を、時間帯の分だけ 1（解除は 0）
     *   現行は画面の一覧（作業用の詳細も入る）で回すので、Web版もサーバーで同じ一覧（shinki->grid）を作って回す。
     *   予約が無い（予約を読む前）ときは何も書かない（現行は一覧が空でループを通らない）
     * 2026-12-04 古屋さん依頼「施設予約の変更履歴とか 現行は押せるけど WEB は押せないとか違いがあるのはなぜ」（キャン中設定が Web版に無かった）
     */
    public function canCyu(Request $request, \App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository $koshin): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['nullable', 'string', 'max:10'],
            'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
            'on' => ['required', 'boolean'],
        ]);
        $no = preg_replace('/\D/', '', (string) ($v['yoyano'] ?? '')) ?? '';
        if ($no === '') {
            return response()->json(['ok' => true]);
        }
        $no = $this->yoyanoInt($no);
        $yn = intdiv($no, 100000);
        $yr = $no % 100000;
        $on = (bool) $v['on'];
        $rows = $this->shinki->grid($yn, $yr, (string) ($v['sdhms'] ?? ''), $this->opecd($request));
        try {
            $this->trepo->tx(function () use ($rows, $yn, $yr, $on, $koshin): void {
                $today = (int) now()->format('Ymd');
                foreach ($rows as $g) {
                    if ((int) ($g['torflg'] ?? 0) === 2) {
                        continue;
                    }
                    $h = [trim((string) ($g['siyouh1'] ?? '')), trim((string) ($g['siyouh2'] ?? ''))];
                    $f = [];
                    foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $t) {
                        $f[$n] = in_array($t, $h, true) || in_array('Z', $h, true);
                    }
                    $this->trepo->syosaiCanUpdate($yn, $yr, (int) $g['yoyeda'], $on && $f[1] ? 1 : 0, $on && $f[2] ? 1 : 0, $on && $f[3] ? 1 : 0, $today);
                    $set = [];
                    foreach ($f as $n => $hit) {
                        if ($hit) {
                            $set["canc{$n}"] = $on ? 1 : 0;
                        }
                    }
                    if ($set === []) {
                        continue; // 現行は時間帯が無いと SQL が誤りになる（時間帯の無い詳細は無い）
                    }
                    $ymd = (int) $g['siyoub'];
                    $sise = trim((string) $g['sisecd']);
                    $hey = trim((string) $g['heyacd']);
                    $koshin->kiseiSetByHeya($ymd, $sise, $hey, $set);
                    $bun = $koshin->bunkatuheya($sise, $hey);
                    if ($bun !== null) {
                        for ($n = 1; $n <= 30; $n++) {
                            $b = \App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService::buncd($bun, $n);
                            if ($b !== '') {
                                $koshin->kiseiSetByHeya($ymd, $sise, $b, $set);
                            }
                        }
                    }
                }
            });
        } catch (\App\Exceptions\DbException) {
            throw new KikanMessageException('施設予約', 'キャン中の更新に失敗しました。', 500);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * 応対備考（現行 FormBikoOT_UPD「応対備考 登録/更新」）
     *   GET    一覧（区分 0 は全部、desc で降順）。担当名の見出し「(日付 名前)」用にログインした人の名前と今日も返す
     *   POST   新規（区分・備考。登録日時・更新日時はいま、担当はログインした人）
     *   PUT    更新（区分・登録日・登録時刻で選んだ行の備考を書き直す。担当は更新した人になる）
     *   DELETE 削除（区分・登録日・登録時刻・担当で選んだ行）
     * 確認（「…よろしいですか？」）は画面で聞く。2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）応対編集」
     */
    public function outai(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'bikokb' => ['nullable', 'integer', 'min:0', 'max:99'], 'desc' => ['nullable', 'boolean']]);
        $rows = array_map(static fn ($r) => [
            'bikokb' => (int) $r['bikokb'], 'entymd' => (int) $r['entymd'], 'enthms' => (int) $r['enthms'], 'tantcd' => (int) $r['tantcd'],
            'biko' => (string) ($r['biko'] ?? ''), 'updymd' => (string) ($r['updymd'] ?? ''),
        ], $this->repo->outaiList($this->yoyanoInt($v['yoyano']), (int) ($v['bikokb'] ?? 0), (bool) ($v['desc'] ?? false)));

        return response()->json(['rows' => $rows, 'loginName' => (string) $request->session()->get('login_name', ''), 'today' => now()->format('Y/m/d')]);
    }

    public function outaiStore(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'bikokb' => ['required', 'integer', 'min:1', 'max:99'], 'biko' => ['nullable', 'string', 'max:10000']]);
        $t = now();
        $this->trepo->outaiInsert($this->yoyanoInt($v['yoyano']), (int) $v['bikokb'], (int) $t->format('Ymd'), (int) $t->format('His'), $this->loginId($request),
            (string) ($v['biko'] ?? ''), (int) $t->format('YmdHis'));

        return response()->json(['ok' => true]);
    }

    public function outaiUpdate(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'bikokb' => ['required', 'integer'], 'entymd' => ['required', 'integer'], 'enthms' => ['required', 'integer'],
            'biko' => ['nullable', 'string', 'max:10000']]);
        $this->trepo->outaiUpdate($this->yoyanoInt($v['yoyano']), (int) $v['bikokb'], (int) $v['entymd'], (int) $v['enthms'], $this->loginId($request),
            (string) ($v['biko'] ?? ''), (int) now()->format('YmdHis'));

        return response()->json(['ok' => true]);
    }

    public function outaiDestroy(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'bikokb' => ['required', 'integer'], 'entymd' => ['required', 'integer'], 'enthms' => ['required', 'integer'],
            'tantcd' => ['required', 'integer']]);
        $this->trepo->outaiDelete($this->yoyanoInt($v['yoyano']), (int) $v['bikokb'], (int) $v['entymd'], (int) $v['enthms'], (int) $v['tantcd']);

        return response()->json(['ok' => true]);
    }

    /** 予約番号（7 桁の数字。f_yoyakubiko の yoyano は数） */
    private function yoyanoInt(string $yoyano): int
    {
        $no = preg_replace('/\D/', '', $yoyano) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }

        return (int) substr($no, 0, 7);
    }

    private function loginId(Request $request): int
    {
        return No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
    }

    /**
     * 特記事項の候補（現行 TokkiSelect。コードは現行どおり 3 桁にして下 2 桁）
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）特記事項」
     */
    public function tokki(): JsonResponse
    {
        return response()->json(['list' => array_map(static fn ($r) => ['cd' => substr(sprintf('%03d', (int) trim((string) $r['cd'])), -2), 'nm' => (string) ($r['nm'] ?? '')], $this->repo->tokkiList())]);
    }

    /**
     * 預り金情報（現行 FormAzukin。読むだけ）
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）預り金」
     */
    public function azukin(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['nullable', 'string', 'max:10']]);
        $kokcd = trim((string) ($v['kokcd'] ?? ''));
        if ($kokcd === '') {
            // 現行 btnAzukin_Click
            throw new KikanMessageException('施設予約', '顧客コードを入力してください。', 422);
        }

        return response()->json(['rows' => array_map(static fn ($r) => array_map(static fn ($x) => trim((string) ($x ?? '')), $r), $this->repo->azukinList($kokcd))]);
    }

    public function biko(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'outai' => ['nullable', 'integer'], 'desc' => ['nullable', 'boolean']]);

        return response()->json(['biko1' => $this->biko1($v['yoyano'], (int) ($v['outai'] ?? 0), (bool) ($v['desc'] ?? false))]);
    }

    private function biko1(string $yoyano, int $outai, bool $desc): string
    {
        $t = '';
        foreach ($this->repo->biko($yoyano, $outai, $desc) as $b) {
            // 現行 20230920：LF だけの改行も CRLF にそろえて、1件ごとに改行
            $t .= str_replace("\r\n", "\n", $b) . "\n";
        }

        return $t;
    }

    /** 現行 Can_chk：コマ数（A・P・N は 1、Z は 3）とキャンセル中の数 */
    private function canCount(int $yn, int $yr): string
    {
        $all = 0;
        $can = 0;
        foreach ($this->repo->syosaiCan($yn, $yr) as $r) {
            foreach (['siyouh1', 'siyouh2'] as $c) {
                $h = trim((string) $r[$c]);
                $all += in_array($h, ['A', 'P', 'N'], true) ? 1 : ($h === 'Z' ? 3 : 0);
            }
            foreach (['canflg1', 'canflg2', 'canflg3'] as $c) {
                $can += (string) $r[$c] === '1' ? 1 : 0;
            }
        }

        return $can === 0 ? 'なし' : ($all === $can ? '全部' : '一部');
    }

    /**
     * 現行 CheckCancelMati：予約詳細のどれかの「日・時間帯・施設・部屋（分割した部屋・その部屋を含む部屋も）」に
     * キャンセル待ちがあれば true
     *
     * @param  list<array<string, mixed>>  $syosai
     */
    private function cancelmati(array $syosai): bool
    {
        foreach ($syosai as $r) {
            if ($this->repo->hasCancelmati((int) $r['siyoub'], $r['sisecd'], $r['heyacd'], $r['h1'], $r['h2'])) {
                return true;
            }
        }

        return false;
    }

    /** 現行 ReadYoyaku の請求の種類の並びのチェック（同じ種類の続きは1つにまとめ、決まった並び以外は「エラー」） */
    private function seikyuPattern(string $s): string
    {
        $s = str_replace('|', '', $s);
        foreach ([['SS', 'S'], ['ZZ', 'Z'], ['33', '3'], ['77', '7']] as [$from, $to]) {
            while (str_contains($s, $from)) {
                $s = str_replace($from, $to, $s);
            }
        }
        $ok = ['', '3', '3C', '3S', '3CS', '37', '37S', '37C', '37CS', 'Z', 'ZC', 'ZCS', 'ZS', 'C', 'CS', 'S',
            '3S3', '37S3', '37S37', '373', '3737', '373S', '373S7', '37S7', '37S73'];

        return in_array($s, $ok, true) ? '' : 'エラー';
    }

    /**
     * ボタンの押せる・押せない（現行 ReadYoyaku の最初の設定 → 段階ごと → 取消 → 収入確定 の順）
     *
     * @param  array<string, mixed>  $k
     * @param  array{n:int,mihac:int}  $sup
     * @return array<string, bool>
     */
    private function buttons(array $k, string $label, bool $hasSyosai, bool $kakutei, array $sup): array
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

    /** 登録・点検登録・弾込登録（現行 btnTouroku_Click・btnTenkenTouroku_Click・btnHikikomi_Click） */
    public function touroku(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'mode' => ['required', 'string', 'in:登録,点検,弾込'],
            'token' => ['nullable', 'string', 'max:100'],
            'tx' => ['required', 'array'],
            'sel' => ['required', 'array'],
            'chk' => ['required', 'array'],
            'answers' => ['nullable', 'array'],
            'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
        $form = SyosaiForm::fromRequest($v);
        $answers = array_map(static fn ($a) => (bool) $a, is_array($v['answers'] ?? null) ? $v['answers'] : []);
        try {
            $r = $this->touroku->touroku($opecd, $yn, $yr, $v['mode'], (string) ($v['token'] ?? ''), $form, $answers,
                (string) ($v['sdhms'] ?? ''), $this->saibanZumi($request, $yn, $yr));
        } catch (SyosaiStopException $e) {
            return response()->json(['ok' => false, 'messages' => $e->messages, 'confirm' => $e->confirm, 'form' => $e->form, 'warnings' => $e->warnings,
                'reloadGrid' => $this->touroku->reloadGrid]);
        }

        return response()->json(['ok' => true] + $r);
    }

    /**
     * 予約取消（現行 btnYoyakuTorikesi_Click）
     * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4c（予約取消）」
     */
    public function torikesi(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'tx' => ['required', 'array'],
            'sel' => ['required', 'array'],
            'chk' => ['required', 'array'],
            'answers' => ['nullable', 'array'],
            'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        $form = SyosaiForm::fromRequest($v);
        $answers = array_map(static fn ($a) => (bool) $a, is_array($v['answers'] ?? null) ? $v['answers'] : []);
        try {
            $r = $this->touroku->torikesi($this->opecd($request), (int) substr($no, 0, 2), (int) substr($no, 2, 5), $form, $answers, (string) ($v['sdhms'] ?? ''));
        } catch (SyosaiStopException $e) {
            return response()->json(['ok' => false, 'messages' => $e->messages, 'confirm' => $e->confirm, 'form' => $e->form, 'warnings' => $e->warnings,
                'reloadGrid' => false]);
        }

        return response()->json(['ok' => true] + $r);
    }

    // ================================================================ 区切り4b（採番・新規作成・作業用テーブル）2026-12-03

    /** 予約番号の採番（現行 btnSaiban_Click → YoyakuSaiban） */
    public function saiban(Request $request): JsonResponse
    {
        $no = $this->shinki->saiban((int) date('Ymd'));
        $list = (array) $request->session()->get(self::SAIBAN_KEY, []);
        $list[] = $no;
        $request->session()->put(self::SAIBAN_KEY, array_values(array_unique(array_slice($list, -50))));

        return response()->json(['yoyano' => $no]);
    }

    /**
     * 見積作成（現行 btnPrtMitumori_Click の SetMitumoriTable）。作った見積番号を返し、画面は No.18 見積照会を開く
     *   作業用の詳細の確認（「未登録の予約詳細データは、書類に反映されません。」）は画面で行う
     * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
     */
    public function mitumori(Request $request, MitumoriSakuseiService $svc): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:7']]);

        return response()->json($svc->sakusei((string) $v['yoyano'], MitumoriSakusei::NO8, (int) date('Ymd')));
    }

    /** 部屋のコンボ（現行 SetShisetu）。heyacd を付けるとコンボに無い部屋コードを見る（現行 cmbHeya_Validating の m_code_HeyaComboChk） */
    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'siyoub' => ['required', 'integer'], 'heyacd' => ['nullable', 'string', 'max:4']]);
        if (($v['heyacd'] ?? '') !== '') {
            return response()->json(['heya' => $this->trepo->heyaComboChk($v['sisecd'], (string) $v['heyacd'], (int) $v['siyoub'])]);
        }

        return response()->json(['list' => $this->trepo->heyaCombo($v['sisecd'], (int) $v['siyoub'])]);
    }

    /** 新規作成（現行 btnNew_Click） */
    public function shinki(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['nullable', 'string', 'max:10'], 'sdhms' => ['required', 'string', 'regex:/^\d{12}$/'],
            'sisecd' => ['nullable', 'string', 'max:2'], 'heyacd' => ['nullable', 'string', 'max:4'], 'siyoub' => ['required', 'integer', 'between:19000101,29991231'],
            'am' => ['required', 'boolean'], 'pm' => ['required', 'boolean'], 'nt' => ['required', 'boolean'],
            'genmcd' => ['nullable', 'string', 'max:10'], 'genmri' => ['nullable', 'integer'],
        ]);
        $no = preg_replace('/\D/', '', (string) ($v['yoyano'] ?? '')) ?? '';
        if (strlen($no) >= 7) {
            $yn = (int) substr($no, 0, 2);
            $yr = (int) substr($no, 2, 5);
            $k = $this->repo->kyotu($yn, $yr);
            // 現行は、予約が無い番号・取消・収入確定の予約では新規作成のボタンが押せない（念のためサーバーでも見る）
            if ($k === null ? ! $this->saibanZumi($request, $yn, $yr)
                : ((int) $k['torflg'] !== 0 || (int) $k['kakflg'] === 2 || ((int) $k['kyokab'] !== 0 && (int) $k['kyokab'] <= 20190930))) {
                throw new KikanMessageException('施設予約', '予約詳細を追加できない予約です。', 422);
            }
        }
        $warnings = $this->shinki->shinki($this->opecd($request), $v['sdhms'], $no, [
            'sisecd' => trim((string) ($v['sisecd'] ?? '')), 'heyacd' => trim((string) ($v['heyacd'] ?? '')), 'siyoub' => (int) $v['siyoub'],
            'am' => (bool) $v['am'], 'pm' => (bool) $v['pm'], 'nt' => (bool) $v['nt'],
            'genmcd' => trim((string) ($v['genmcd'] ?? '')), 'genmri' => (int) ($v['genmri'] ?? 0),
        ], (int) date('Ymd'));

        return response()->json(['warnings' => $warnings]);
    }

    /** 予約詳細の一覧だけ（新規作成のあと・重なりで作業用の詳細を消したあと） */
    public function grid(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/']]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        [$syosai, $hasWork] = $this->syosaiDisp($yn, $yr, (string) ($v['sdhms'] ?? ''), $this->opecd($request));
        [$sta, $end] = $this->repo->staEnd($yn, $yr);
        $k = $this->repo->kyotu($yn, $yr);
        [$s, $e] = $this->staEndDisp($syosai, $hasWork, $sta !== 0 ? $sta : (int) ($k['staymd'] ?? 0), $end !== 0 ? $end : (int) ($k['endymd'] ?? 0));
        $ymd = fn (int $d) => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100);

        return response()->json(['syosai' => $syosai, 'hasWork' => $hasWork, 'startDate' => $ymd($s), 'endDate' => $ymd($e)]);
    }

    /**
     * 予約詳細枝番情報一覧（現行 btnIchiranP_Click）。印刷・PDF は html、Excel は xlsx。読むだけ
     *   一覧の行はサーバーで作り直す（画面の一覧と同じ。作業用の詳細も入る）。担当者・利用開始日・終了日・顧客名・催事名は画面の値
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
     */
    public function ichiranPrint(Request $request, YoyakuPrint $print, ReportService $report): Response
    {
        $v = $request->validate([
            'yoyano' => ['nullable', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
            'format' => ['required', 'in:xlsx,html'], 'tanto' => ['nullable', 'string', 'max:100'],
            'startDate' => ['nullable', 'string', 'max:10'], 'endDate' => ['nullable', 'string', 'max:10'],
            'kokkj' => ['nullable', 'string', 'max:200'], 'saiji' => ['nullable', 'string', 'max:200'], 'tDisp' => ['boolean'],
        ]);
        $no = preg_replace('/\D/', '', (string) ($v['yoyano'] ?? '')) ?? '';
        // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」：現行は予約を読む前も押せて、行の無い一覧を出す
        if ($no !== '' && strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        [$syosai] = $no === '' ? [[]] : $this->syosaiDisp((int) substr($no, 0, 2), (int) substr($no, 2, 5), (string) ($v['sdhms'] ?? ''), $this->opecd($request));
        $book = $print->ichiran($syosai, [
            'yoyano' => substr($no, 0, 7), 'tanto' => (string) ($v['tanto'] ?? ''), 'startDate' => (string) ($v['startDate'] ?? ''),
            'endDate' => (string) ($v['endDate'] ?? ''), 'kokkj' => (string) ($v['kokkj'] ?? ''), 'saiji' => (string) ($v['saiji'] ?? ''),
            'tDisp' => (bool) ($v['tDisp'] ?? false),
        ]);

        return $v['format'] === 'html' ? $report->htmlResponse($book, true) : $report->xlsxResponse($book, '予約詳細枝番情報一覧');
    }

    /**
     * 書類（区切り6b）：事業計画書・予約申込書・予約確認書・変更確認書・仮予約確認書
     *   POST /api/yoyaku/no008/print/shorui {kind, yoyano, sdhms, format, tanto, yusen?, webNum?, saiji, startDate, endDate, ykakuninDate?, shimeDate?, kigen?, chkMou1}
     *   書類を作り、出したあとの予約共通の出力日・段階と変更申込書用データを書いてから返す（現行は出力が済んでから書いていた）。
     *   書き込み停止中（KIKAN_ALLOW_WRITE=false）は書類だけ返す。
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
     */
    public function shoruiPrint(Request $request, No008YoyakuShorui $shorui, ReportService $report): Response
    {
        $v = $request->validate([
            'kind' => ['required', 'in:' . implode(',', array_keys(No008YoyakuShorui::KINDS))],
            'yoyano' => ['required', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
            'format' => ['required', 'in:xlsx,html'], 'tanto' => ['nullable', 'string', 'max:100'],
            'yusen' => ['nullable', 'array'], 'yusen.cd' => ['nullable', 'string', 'max:10'], 'yusen.nm' => ['nullable', 'string', 'max:100'],
            'webNum' => ['nullable', 'string', 'max:50'], 'saiji' => ['nullable', 'string', 'max:200'],
            'startDate' => ['nullable', 'string', 'max:10'], 'endDate' => ['nullable', 'string', 'max:10'],
            'ykakuninDate' => ['nullable', 'string', 'regex:/^\d{8}$/'], 'shimeDate' => ['nullable', 'string', 'regex:/^\d{8}$/'],
            'kigen' => ['nullable', 'integer', 'min:0', 'max:3'], 'chkMou1' => ['boolean'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        [$yn, $yr] = [(int) substr($no, 0, 2), (int) substr($no, 2, 5)];
        $kind = $v['kind'];
        if ($kind === 'kakunin' && ($v['ykakuninDate'] ?? null) === null) {
            throw new KikanMessageException('施設予約', '予約確認書出力日を設定してください。', 422);
        }
        if ($kind === 'kkakunin' && ($v['shimeDate'] ?? null) === null) {
            throw new KikanMessageException('施設予約', '仮予約締日を設定してください。', 422);
        }
        if ($kind === 'keikaku' && (int) ($v['kigen'] ?? 0) === 0) {
            // 現行 PrintDataForm：回答期限が「未選択」のまま
            throw new KikanMessageException('施設予約帳票出力', '回答期限を選択してください。', 422);
        }
        if (in_array($kind, ['kakunin', 'henkou', 'kkakunin'], true)) {
            $shorui->outputCheck($yn, $yr, (bool) ($v['chkMou1'] ?? false));
        }
        $h = [
            'yoyano' => substr($no, 0, 7), 'tanto' => (string) ($v['tanto'] ?? ''),
            'yusen' => isset($v['yusen']) ? ['cd' => (string) ($v['yusen']['cd'] ?? ''), 'nm' => (string) ($v['yusen']['nm'] ?? '')] : null,
            'webNum' => array_key_exists('webNum', $v) && $v['webNum'] !== null ? (string) $v['webNum'] : null,
            'saiji' => (string) ($v['saiji'] ?? ''), 'startDate' => (string) ($v['startDate'] ?? ''), 'endDate' => (string) ($v['endDate'] ?? ''),
            'ykakuninDate' => (string) ($v['ykakuninDate'] ?? ''), 'shimeDate' => (string) ($v['shimeDate'] ?? ''), 'kigen' => (int) ($v['kigen'] ?? 0),
        ];
        $now = new \DateTimeImmutable();
        $book = $shorui->build($kind, $yn, $yr, $h, $now);
        if (config('kikan.allow_write')) {
            [$grid] = $this->syosaiDisp($yn, $yr, (string) ($v['sdhms'] ?? ''), $this->opecd($request));
            $shorui->record($kind, $yn, $yr, $this->opecd($request), $grid, $h, $now);
        }
        $name = No008YoyakuShorui::KINDS[$kind][0];

        return $v['format'] === 'html' ? $report->htmlResponse($book, true) : $report->xlsxResponse($book, $name);
    }

    /**
     * 変更取消申出（区切り6c）を開く：変更前の候補・変更後（画面の一覧）・請求済額・支払済額
     *   POST /api/yoyaku/no008/htm/open {yoyano, sdhms}
     *   現行は開く前に画面の一覧を f_yoyakuhenko に書いて読み、すぐ消していた。Web版は書かずに同じものを返す
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
     */
    public function htmOpen(Request $request, No008YoyakuHenTori $ht): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/']]);
        [$yn, $yr] = $this->htmNo($v['yoyano']);
        [$grid] = $this->syosaiDisp($yn, $yr, (string) ($v['sdhms'] ?? ''), $this->opecd($request));

        return response()->json($ht->open($yn, $yr, $grid));
    }

    /** 変更前の行（現行 cmbsyosaiBEF_SelectedIndexChanged）。GET /api/yoyaku/no008/htm/bef?yoyano=&ymdhms= */
    public function htmBef(Request $request, No008YoyakuHenTori $ht): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'ymdhms' => ['required', 'string', 'regex:/^\d{14}$/']]);
        [$yn, $yr] = $this->htmNo($v['yoyano']);

        return response()->json(['rows' => $ht->bef($yn, $yr, (int) $v['ymdhms'])]);
    }

    /**
     * 変更取消申込書を出す（現行 FormHenToriMouOut.btnPrint_Click）
     *   POST /api/yoyaku/no008/print/htm {syori(0 事業計画・1 ご利用), yoyano, format, ymdhms?(変更前), aft[], syubetu, cancel, kakunin, seikyu, htt, kigen}
     *   返信期限日が休館日・（ご利用）キャンセル料・確認書・請求書が空なら止める。出したら変更後の全部の行を f_yoyakuhenko に書く
     */
    public function htmPrint(Request $request, No008YoyakuHenTori $ht, ReportService $report): Response
    {
        $v = $request->validate([
            'syori' => ['required', 'integer', 'in:0,1'], 'yoyano' => ['required', 'string', 'max:10'], 'format' => ['required', 'in:xlsx,html'],
            'ymdhms' => ['nullable', 'string', 'regex:/^\d{14}$/'], 'aft' => ['present', 'array'],
            'aft.*.eda' => ['required', 'string', 'max:5'], 'aft.*.sisenm' => ['nullable', 'string', 'max:100'], 'aft.*.heyanm' => ['nullable', 'string', 'max:100'],
            'aft.*.siyou' => ['nullable', 'string', 'max:20'], 'aft.*.youbi' => ['nullable', 'string', 'max:5'], 'aft.*.jikan' => ['nullable', 'string', 'max:5'],
            'aft.*.sta' => ['nullable', 'string', 'max:10'], 'aft.*.end' => ['nullable', 'string', 'max:10'], 'aft.*.can' => ['nullable', 'string', 'max:5'],
            'aft.*.tor' => ['nullable', 'string', 'max:2'], 'aft.*.jkbn' => ['nullable', 'string', 'max:10'], 'aft.*.sisecd' => ['nullable', 'string', 'max:5'],
            'aft.*.heyacd' => ['nullable', 'string', 'max:10'], 'aft.*.naiyo' => ['nullable', 'string', 'max:200'], 'aft.*.inji' => ['required', 'boolean'],
            'syubetu' => ['required', 'in:変更,取消'], 'cancel' => ['nullable', 'string', 'max:50'], 'kakunin' => ['nullable', 'string', 'max:50'],
            'seikyu' => ['nullable', 'string', 'max:50'], 'htt' => ['nullable', 'string', 'max:300'], 'kigen' => ['required', 'string', 'regex:/^\d{8}$/'],
        ]);
        [$yn, $yr] = $this->htmNo($v['yoyano']);
        $syori = (int) $v['syori'];
        if ($ht->kyukan((int) $v['kigen'])) {
            throw new KikanMessageException('変更取消', '返信期限日に休館日が指定されています。', 422);
        }
        if ($syori === 1) {
            foreach (['cancel' => 'キャンセル料が設定されておりません。', 'kakunin' => '確認書指示が設定されておりません。', 'seikyu' => '請求書指示が設定されておりません。'] as $f => $m) {
                if ((string) ($v[$f] ?? '') === '') {
                    throw new KikanMessageException('変更取消', $m, 422);
                }
            }
        }
        $aft = array_map(static fn (array $a): array => [
            'eda' => (string) $a['eda'], 'sisenm' => (string) ($a['sisenm'] ?? ''), 'heyanm' => (string) ($a['heyanm'] ?? ''),
            'siyou' => (string) ($a['siyou'] ?? ''), 'youbi' => (string) ($a['youbi'] ?? ''), 'jikan' => (string) ($a['jikan'] ?? ''),
            'sta' => (string) ($a['sta'] ?? ''), 'end' => (string) ($a['end'] ?? ''), 'can' => (string) ($a['can'] ?? ''), 'tor' => (string) ($a['tor'] ?? ''),
            'jkbn' => (string) ($a['jkbn'] ?? ''), 'sisecd' => (string) ($a['sisecd'] ?? ''), 'heyacd' => (string) ($a['heyacd'] ?? ''),
            'naiyo' => (string) ($a['naiyo'] ?? ''), 'inji' => (bool) $a['inji'],
        ], $v['aft']);
        $bef = ($v['ymdhms'] ?? null) === null ? [] : $ht->bef($yn, $yr, (int) $v['ymdhms']);
        $k = $this->printRepo()->shoruiKyotu($yn, $yr);
        $am = $k === null ? ['seikyuSG' => 'なし', 'siharaiSG' => 'なし'] : $ht->amounts($yn, $yr, $k);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        $now = new \DateTimeImmutable();
        $book = $ht->build($syori, $yn, $yr, $aft, $bef, [
            'syubetu' => $v['syubetu'], 'cancel' => (string) ($v['cancel'] ?? ''), 'kakunin' => (string) ($v['kakunin'] ?? ''),
            'seikyu' => (string) ($v['seikyu'] ?? ''), 'htt' => (string) ($v['htt'] ?? ''), 'kigen' => $v['kigen'],
            'opecd' => $this->opecd($request), 'loginName' => (string) $request->session()->get('login_name', ''), 'yoyano' => substr($no, 0, 7),
        ] + $am, $now);
        if (config('kikan.allow_write')) {
            $ht->record($syori, $yn, $yr, $this->opecd($request), $aft, $now);
        }
        $name = No008YoyakuHenTori::SYORI[$syori][0];

        return $v['format'] === 'html' ? $report->htmlResponse($book, true) : $report->xlsxResponse($book, $name);
    }

    /** @return array{0: int, 1: int} 予約番号 → 年度・連番 */
    private function htmNo(string $yoyano): array
    {
        $no = preg_replace('/\D/', '', $yoyano) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約登録されていないと変更取消申込書は出力できません。', 422);
        }

        return [(int) substr($no, 0, 2), (int) substr($no, 2, 5)];
    }

    private function printRepo(): YoyakuPrintRepository
    {
        return app(YoyakuPrintRepository::class);
    }

    /** 作業用の詳細を消す（現行 DeleteWorkData） */
    public function workDelete(Request $request): JsonResponse
    {
        $v = $request->validate(['sdhms' => ['required', 'string', 'regex:/^\d{12}$/']]);
        $this->trepo->tx(fn () => $this->trepo->workDeleteAll($v['sdhms'], $this->opecd($request)));

        return response()->json(['ok' => true]);
    }

    /**
     * 画面の予約詳細の一覧（予約詳細は現行 ReadYoyaku の一覧。作業用の詳細は現行 btnNew_Click で一覧に足す行）
     *
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function syosaiDisp(int $yn, int $yr, string $sdhms, int $opecd): array
    {
        // 予約詳細（取消（torflg=2）は灰色。メモは台帳メモの有無で上書き＝現行どおり）
        $syosai = [];
        foreach ($this->repo->syosaiList($yn, $yr) as $r) {
            $m = $this->repo->memoCount((string) $r['施設コード'], (string) $r['部屋コード'], (int) $r['処理日付']);
            $memo = ($m['a'] ? 'A' : '') . ($m['p'] ? 'P' : '') . ($m['n'] ? 'N' : '');
            $syosai[] = [
                'eda' => (string) $r['枝番'], 'yoyeda' => (int) $r['処理枝番'],
                'sisecd' => trim((string) $r['施設コード']), 'sisenm' => (string) ($r['使用施設'] ?? ''),
                'heyacd' => trim((string) $r['部屋コード']), 'heyanm' => (string) ($r['使用部屋'] ?? ''),
                'siyou' => (string) $r['使用日'], 'siyoub' => (int) $r['処理日付'], 'youbi' => (string) ($r['曜日'] ?? ''),
                'h1' => trim((string) ($r['時間帯1'] ?? '')), 'h2' => trim((string) ($r['時間帯2'] ?? '')),
                'sta' => (string) ($r['開始時刻'] ?? ''), 'end' => (string) ($r['終了時刻'] ?? ''),
                'torflg' => (int) $r['取消'], 'torDisp' => (string) $r['表示取消'], 'biko' => (string) ($r['備考'] ?? ''),
                'uchi' => (string) $r['打合'], 'syo' => (string) $r['諸室'], 'bih' => (string) $r['備品'], 'zatu' => (string) $r['雑収'],
                'ryo' => trim((string) ($r['使用料'] ?? '')), 'memo' => $memo === 'APN' ? 'Z' : $memo, 'can' => (string) $r['キャン中'], 'work' => false,
            ];
        }
        $hasWork = false;
        $have = array_column($syosai, 'yoyeda');
        $youbi = ['日', '月', '火', '水', '木', '金', '土'];
        foreach ($sdhms === '' ? [] : $this->trepo->workList($sdhms, $opecd) as $w) {
            if ((int) $w['ynendo'] !== $yn || (int) $w['yrenbn'] !== $yr || in_array((int) $w['yoyeda'], $have, true)) {
                continue;
            }
            $d = (int) $w['siyoub'];
            $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $d));
            $hasWork = true;
            // 現行 btnNew_Click で足した行：打合・諸室・備品・雑収・メモ・キャン中は空、使用料は 0
            $syosai[] = [
                'eda' => sprintf('%03d', (int) $w['yoyeda']), 'yoyeda' => (int) $w['yoyeda'],
                'sisecd' => trim((string) $w['sisecd']), 'sisenm' => (string) ($w['sisenm'] ?? ''),
                'heyacd' => trim((string) $w['heyacd']), 'heyanm' => (string) ($w['heyanm'] ?? ''),
                'siyou' => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100), 'siyoub' => $d,
                'youbi' => $dt === false ? '' : $youbi[(int) $dt->format('w')],
                'h1' => trim((string) $w['siyouh1']), 'h2' => trim((string) $w['siyouh2']),
                'sta' => (string) $w['statim'], 'end' => (string) $w['endtim'],
                'torflg' => (int) $w['torflg'], 'torDisp' => '', 'biko' => '',
                'uchi' => '', 'syo' => '', 'bih' => '', 'zatu' => '', 'ryo' => '0', 'memo' => '', 'can' => '', 'work' => true,
            ];
        }
        usort($syosai, static fn ($a, $b) => $a['yoyeda'] <=> $b['yoyeda']);

        return [$syosai, $hasWork];
    }

    /**
     * 使用開始日・終了日の表示（現行 btnNew_Click：詳細を足したら一覧の取消でない詳細の最小・最大。足していなければ読込のとき）
     *
     * @param list<array<string, mixed>> $syosai
     * @return array{0:int,1:int}
     */
    private function staEndDisp(array $syosai, bool $hasWork, int $sta, int $end): array
    {
        if (! $hasWork) {
            return [$sta, $end];
        }
        $s = 0;
        $e = 0;
        foreach ($syosai as $r) {
            if ((int) $r['torflg'] === 2) {
                continue;
            }
            $d = (int) $r['siyoub'];
            $s = $s === 0 || $d < $s ? $d : $s;
            $e = $d > $e ? $d : $e;
        }

        return $s === 0 ? [$sta, $end] : [$s, $e];
    }

    private function opecd(Request $request): int
    {
        return No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
    }

    /** この人が採番した予約番号か（新しい予約として読み・登録してよいか） */
    private function saibanZumi(Request $request, int $yn, int $yr): bool
    {
        return in_array(sprintf('%02d%05d', $yn, $yr), (array) $request->session()->get(self::SAIBAN_KEY, []), true);
    }
}
