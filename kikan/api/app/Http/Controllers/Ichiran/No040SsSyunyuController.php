<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Ichiran\No040SsSyunyuRepository;
use App\Services\Common\KanriService;
use App\Services\Ichiran\No040SsSyunyuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.40 サポートサービス収入確定・支払（現行 基幹システム/Act.SS.SyunyuStart の FormSSSyunyuStart「サポートサービス料 収入確定・支払」）
 *
 *   GET  /api/ichiran/no040/init        対象月・口座のコンボと処理状況（InitComboBox・Init_Shorijoukyou）
 *   GET  /api/ichiran/no040/status      処理状況だけ（Init_Shorijoukyou）
 *   GET  /api/ichiran/no040/list        対象を表示（grid_data_hyouji：予約別・提携企業別）
 *   POST /api/ichiran/no040/check       収入チェック表（OutputCheck のあと、表示中の予約を処理中にする）
 *   POST /api/ichiran/no040/kakutei     収入確定する（btnKakutei_Click → f_SupportsKakuteiDAO.SyunyuKakutei）
 *   POST /api/ichiran/no040/torikesi    確定取消する（Btn_torikesi_Click → SyunyuKakuteiTorikesi）
 *   POST /api/ichiran/no040/nikkei      収入日計表（利用者別・業者別。OutputNikkeiRiyou・OutputNikkeiGyou）
 *   POST /api/ichiran/no040/siharai     未払金支払（Btn_siharai_Click → f_SupportsSiharaiDAO.Siharai）
 *   POST /api/ichiran/no040/siharaiTorikesi  支払取消（Btn_siharai_torikesi_Click → SiharaiTorikesi）
 *
 * 確定・取消・支払は、現行と同じく「表示した一覧」の行を対象にする（Web版は表示した条件で読み直し、表示していた予約番号の行だけを使う）。
 * 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
 */
class No040SsSyunyuController extends Controller
{
    private const T = No040SsSyunyuService::T;

    private const TPL_CHECK = No040SsSyunyuService::TPL_CHECK;

    private const TPL_NIKKEI = No040SsSyunyuService::TPL_NIKKEI;

    public function __construct(private readonly No040SsSyunyuRepository $repo, private readonly KanriService $kanri, private readonly No040SsSyunyuService $svc)
    {
    }

    /** 現行 InitComboBox・Init_Shorijoukyou */
    public function init(): JsonResponse
    {
        $kouza = array_map(static fn ($r) => ['value' => (string) $r['cd'], 'label' => (string) ($r['nihong'] ?? '')], $this->repo->kouza());

        return response()->json(['months' => $this->repo->months(), 'kouza' => $kouza, 'status' => $this->statusOf()]);
    }

    public function status(): JsonResponse
    {
        return response()->json($this->statusOf());
    }

    /**
     * 現行 Init_Shorijoukyou
     *   ・確定未処理は、最新収入確定月までの月だけ（最新収入確定月が無いときは出さない。現行どおり）
     *
     * @return array{saisin:string,mishori:list<string>,torikesi:list<string>}
     */
    private function statusOf(): array
    {
        $saisin = $this->repo->saisin();
        $mi = $saisin === '' ? [] : array_values(array_filter($this->repo->mishori(), static fn (string $m) => strcmp($saisin, $m) >= 0));

        return ['saisin' => $saisin, 'mishori' => $mi, 'torikesi' => $this->repo->torikesiMonths()];
    }

    /**
     * 現行 grid_data_hyouji（予約別・提携企業別を読む）
     *   ・どちらかが 0 件なら ok=false（現行は「該当データがありません。」のあと画面をクリア）
     *   ・確定済でない行があれば「収入確定されていない予約があります。」
     */
    public function list(Request $request): JsonResponse
    {
        [$ym, $kak] = $this->svc->cond($request->query());
        $y = array_map([No040SsSyunyuService::class, 'yRow'], $this->repo->yoyakubetu($ym, $kak));
        $t = array_map([No040SsSyunyuService::class, 'tRow'], $this->repo->teikeibetu($ym, $kak));
        if ($y === [] || $t === []) {
            return response()->json(['ok' => false, 'yoyaku' => [], 'teikei' => [], 'messages' => []]);
        }
        $mi = false;
        foreach ([...$y, ...$t] as $r) {
            if ($r['kakflg'] !== 2) {
                $mi = true;
            }
        }

        return response()->json(['ok' => true, 'yoyaku' => $y, 'teikei' => $t,
            'messages' => $mi ? [['title' => self::T, 'message' => '収入確定されていない予約があります。']] : []]);
    }

    /**
     * 現行 Btn_check_hyou_Click：チェック表を出し、表示中の予約のサポートを処理中にする
     *   ・出力様式でキャンセルしても処理中にする（現行は OutputCheck の戻り値を見ていない）。format=none がキャンセル
     */
    public function check(Request $request): Response
    {
        $v = $request->validate(['ym' => ['required', 'regex:/^\d{6}$/'], 'rows' => ['present', 'array'], 'format' => ['required', 'in:html,xlsx,none']]);
        $rows = KanriService::rows($v['rows']);
        $book = $v['format'] === 'none' ? null : $this->svc->checkReport($rows, (string) $v['ym'], (string) $request->session()->get('login_name', ''));
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($rows) {
                foreach ($rows as $r) {
                    $this->repo->checkUpdate((int) ($r['ynendo'] ?? 0), (int) ($r['yrenbn'] ?? 0));
                }
            });
        } catch (WriteDisabledException) {
            // 閲覧用：処理中にはしない
        }
        if ($book === null) {
            return response()->json(['messages' => [['title' => self::T, 'message' => '収入確定状態を更新しました。']]]);
        }

        return $this->kanri->output($book, $v['format'], self::TPL_CHECK . $v['ym'] . '.xlsx');
    }

    /**
     * 現行 btnKakutei_Click → SetSyunyuKakuteiDatai → SyunyuKakutei → f_supports の更新
     *   ・処理前・処理中・確定取消の行ごとに、ダミーの予約（予約共通・詳細・変更履歴）・請求・請求明細・入金を作る（金額は −手数料）
     *   ・日付は対象月の末日（確定日・予約共通の登録日は今日）
     *   ・その予約のサポート（取消の行も）を確定済にし、ダミーの番号を書く
     *   現行は予約詳細だけトランザクションの外、f_supports の更新もコミットのあと。Web版は全部を 1 つのトランザクションにした
     */
    public function kakutei(Request $request): JsonResponse
    {
        [$ym, $kak, $nos] = $this->svc->writeCond($request);
        $rows = array_values(array_filter($this->repo->yoyakubetu($ym, $kak), static fn ($r) => isset($nos[(string) $r['予約番号']])));
        if ($rows === []) {
            throw new KikanMessageException(self::T, '対象データがありません');
        }
        $list = array_values(array_filter($rows, static fn ($r) => in_array((int) $r['kakflg'], [0, 1, 3], true)));
        if ($list === []) {
            throw new KikanMessageException(self::T, '確定対象データがありません。');
        }
        $end = No040SsSyunyuService::monthEnd($ym);
        $today = (int) date('Ymd');
        $opecd = (int) $request->session()->get('login_id', '0');
        $this->repo->tx(DbException::UPDATE, function () use ($list, $end, $today, $opecd) {
            foreach ($list as $r) {
                [$yn, $yr, $nn, $nr] = $this->svc->saiban($today);
                $gokei = -(int) $r['手数料'];
                $this->svc->dummy($yn, $yr, $nn, $nr, $gokei, $opecd, $today, [
                    'meisai' => ['siyoym' => $end, 'entymd' => $end],
                    'syosai' => ['siyoub' => $end, 'entymd' => $end],
                    'kyotu' => ['staymd' => $end, 'endymd' => $end, 'moyonm' => 'サポートサービス確定', 'entymd' => $today, 'kakflg' => 2],
                    'seikyu' => ['seikyb' => $end, 'nouki' => $end],
                    'nyukin' => ['nyukoz' => 1, 'nyuymd' => $end, 'syorib' => $end, 'entymd' => $end, 'kakflg' => 2, 'kakymd' => $end],
                ]);
                $this->repo->supportsKakutei([
                    'kakymd' => $today, 'dnendo' => $yn, 'drenbn' => $yr, 'nnendo' => $nn, 'nrenbn' => $nr,
                    'ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn'],
                ]);
            }
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '収入確定状態を更新しました。']]]);
    }

    /**
     * 現行 Btn_torikesi_Click → SetSyunyuTorikesiData → SyunyuKakuteiTorikesi → f_supports を確定取消に
     *   ・確定済の行のダミーの予約共通・詳細は取消の形にし、請求・請求明細・入金は消す
     *   ・Web版：ダミーの番号が 0 の行は、ダミーの取消をしない（現行は 0 番の請求明細などを消しに行く）
     */
    public function torikesi(Request $request): JsonResponse
    {
        [$ym, $kak, $nos] = $this->svc->writeCond($request);
        $rows = array_values(array_filter($this->repo->yoyakubetu($ym, $kak), static fn ($r) => isset($nos[(string) $r['予約番号']])));
        if ($rows === []) {
            throw new KikanMessageException(self::T, '対象データがありません');
        }
        $list = array_values(array_filter($rows, static fn ($r) => (int) $r['kakflg'] === 2));
        if ($list === []) {
            throw new KikanMessageException(self::T, '確定取消対象データがありません。');
        }
        $today = (int) date('Ymd');
        $this->repo->tx(DbException::UPDATE, function () use ($list, $today) {
            foreach ($list as $r) {
                if ((int) $r['dnendo'] !== 0 || (int) $r['drenbn'] !== 0) {
                    $this->repo->dummyTorikesi((int) $r['dnendo'], (int) $r['drenbn'], (int) $r['nnendo'], (int) $r['nrenbn'], $today);
                }
                $this->repo->supportsTorikesi((int) $r['ynendo'], (int) $r['yrenbn']);
            }
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '収入確定状態を更新しました。']]]);
    }

    /**
     * 現行 Btn_siharai_Click → SetSiharaiDatai → Siharai → f_supports に支払日
     *   ・選んだ提携企業の行ごとに、ダミーの予約・請求・請求明細・入金を作る（金額は −預り金、日付は支払日、口座は選んだ口座、備考 1 に提携企業名）
     */
    public function siharai(Request $request): JsonResponse
    {
        $request->validate(['tkigyo' => ['required', 'string'], 'name' => ['present', 'nullable', 'string'], 'date' => ['required', 'integer'], 'koza' => ['required', 'integer']]);
        [$ym, $kak, $nos] = $this->svc->writeCond($request);
        $tki = (string) $request->input('tkigyo');
        $rows = $this->svc->teikeiOf($ym, $kak, $nos, $tki);
        if ($rows === []) {
            throw new KikanMessageException(self::T, '支払対象データがありません。');
        }
        $d = (int) $request->input('date');
        $koza = (int) $request->input('koza');
        $name = (string) $request->input('name', '');
        $today = (int) date('Ymd');
        $opecd = (int) $request->session()->get('login_id', '0');
        $this->repo->tx(DbException::UPDATE, function () use ($rows, $d, $koza, $name, $today, $opecd, $tki) {
            foreach ($rows as $r) {
                [$yn, $yr, $nn, $nr] = $this->svc->saiban($today);
                $gokei = -(int) $r['預り金'];
                $this->svc->dummy($yn, $yr, $nn, $nr, $gokei, $opecd, $today, [
                    'meisai' => ['siyoym' => $d, 'entymd' => $today],
                    'syosai' => ['siyoub' => $d, 'entymd' => $today],
                    'kyotu' => ['staymd' => $d, 'endymd' => $d, 'moyonm' => 'サポートサービス支払', 'entymd' => $d, 'biko1' => $name],
                    'seikyu' => ['seikyb' => $d, 'nouki' => $d],
                    'nyukin' => ['nyukoz' => $koza, 'nyuymd' => $d, 'syorib' => $today, 'entymd' => $today],
                ]);
                $this->repo->supportsSiharai([
                    'sihaymd' => $d, 'sdnendo' => $yn, 'sdrenbn' => $yr, 'snnendo' => $nn, 'snrenbn' => $nr,
                    'ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn'], 'tkigyo' => $tki,
                ]);
            }
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '支払処理を更新しました。']]]);
    }

    /**
     * 現行 Btn_siharai_torikesi_Click → SetSiharaiTorikesiData → SiharaiTorikesi → f_supports の支払日を 0 に
     *   ・Web版：ダミーの番号が 0 の行（支払っていない行）は、ダミーの取消をしない
     */
    public function siharaiTorikesi(Request $request): JsonResponse
    {
        $request->validate(['tkigyo' => ['required', 'string']]);
        [$ym, $kak, $nos] = $this->svc->writeCond($request);
        $tki = (string) $request->input('tkigyo');
        $rows = $this->svc->teikeiOf($ym, $kak, $nos, $tki);
        if ($rows === []) {
            throw new KikanMessageException(self::T, '支払取消対象データがありません。');
        }
        $today = (int) date('Ymd');
        $this->repo->tx(DbException::UPDATE, function () use ($rows, $today, $tki) {
            foreach ($rows as $r) {
                if ((int) $r['sdnendo'] !== 0 || (int) $r['sdrenbn'] !== 0) {
                    $this->repo->dummyTorikesi((int) $r['sdnendo'], (int) $r['sdrenbn'], (int) $r['snnendo'], (int) $r['snrenbn'], $today);
                }
                $this->repo->supportsSiharaiTorikesi((int) $r['ynendo'], (int) $r['yrenbn'], $tki);
            }
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '支払取消状態を更新しました。']]]);
    }

    /**
     * 現行 Btn_nikkei_hyou_Click：利用者別・業者別を続けて出す（現行は 2 つの出力様式を続けて聞く）
     *   sheet=riyou は予約別の確定済の行＋合計、sheet=gyou は提携企業別の確定済の行を提携企業ごとに小計＋合計
     */
    public function nikkei(Request $request): Response
    {
        $v = $request->validate(['ym' => ['required', 'regex:/^\d{6}$/'], 'rows' => ['present', 'array'], 'sheet' => ['required', 'in:riyou,gyou'], 'format' => ['required', 'in:html,xlsx']]);
        $rows = KanriService::rows($v['rows']);
        $ym = (string) $v['ym'];
        $login = (string) $request->session()->get('login_name', '');
        if ($v['sheet'] === 'riyou') {
            $sheet = '収入日計表（利用者別）';
            $book = $this->svc->nikkeiReport($sheet, No040SsSyunyuService::riyouRows($rows), $ym, $login, false);
        } else {
            $sheet = '収入日計表（業者別）';
            $book = $this->svc->nikkeiReport($sheet, No040SsSyunyuService::gyouRows($rows), $ym, $login, true);
        }

        return $this->kanri->output($book, $v['format'], $sheet . $ym . '.xlsx');
    }

    // ---------- 中で使うもの ----------
}
