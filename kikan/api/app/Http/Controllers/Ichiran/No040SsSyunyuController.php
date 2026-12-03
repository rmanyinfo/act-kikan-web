<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Ichiran\No040SsSyunyuRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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
    private const T = '収入確定';

    private const TPL_CHECK = 'チェック表';

    private const TPL_NIKKEI = '収入日計表';

    public function __construct(private readonly No040SsSyunyuRepository $repo, private readonly KanriService $kanri)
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
        [$ym, $kak] = $this->cond($request->query());
        $y = array_map([self::class, 'yRow'], $this->repo->yoyakubetu($ym, $kak));
        $t = array_map([self::class, 'tRow'], $this->repo->teikeibetu($ym, $kak));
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
        $book = $v['format'] === 'none' ? null : $this->checkReport($rows, (string) $v['ym'], (string) $request->session()->get('login_name', ''));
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
        [$ym, $kak, $nos] = $this->writeCond($request);
        $rows = array_values(array_filter($this->repo->yoyakubetu($ym, $kak), static fn ($r) => isset($nos[(string) $r['予約番号']])));
        if ($rows === []) {
            throw new KikanMessageException(self::T, '対象データがありません');
        }
        $list = array_values(array_filter($rows, static fn ($r) => in_array((int) $r['kakflg'], [0, 1, 3], true)));
        if ($list === []) {
            throw new KikanMessageException(self::T, '確定対象データがありません。');
        }
        $end = self::monthEnd($ym);
        $today = (int) date('Ymd');
        $opecd = (int) $request->session()->get('login_id', '0');
        $this->repo->tx(DbException::UPDATE, function () use ($list, $end, $today, $opecd) {
            foreach ($list as $r) {
                [$yn, $yr, $nn, $nr] = $this->saiban($today);
                $gokei = -(int) $r['手数料'];
                $this->dummy($yn, $yr, $nn, $nr, $gokei, $opecd, $today, [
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
        [$ym, $kak, $nos] = $this->writeCond($request);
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
        [$ym, $kak, $nos] = $this->writeCond($request);
        $tki = (string) $request->input('tkigyo');
        $rows = $this->teikeiOf($ym, $kak, $nos, $tki);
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
                [$yn, $yr, $nn, $nr] = $this->saiban($today);
                $gokei = -(int) $r['預り金'];
                $this->dummy($yn, $yr, $nn, $nr, $gokei, $opecd, $today, [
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
        [$ym, $kak, $nos] = $this->writeCond($request);
        $tki = (string) $request->input('tkigyo');
        $rows = $this->teikeiOf($ym, $kak, $nos, $tki);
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
            $book = $this->nikkeiReport($sheet, self::riyouRows($rows), $ym, $login, false);
        } else {
            $sheet = '収入日計表（業者別）';
            $book = $this->nikkeiReport($sheet, self::gyouRows($rows), $ym, $login, true);
        }

        return $this->kanri->output($book, $v['format'], $sheet . $ym . '.xlsx');
    }

    // ---------- 中で使うもの ----------

    /**
     * 画面の条件（対象月・状態のチェック）
     *
     * @param array<string, mixed> $q
     * @return array{0:string,1:list<int>}
     */
    private function cond(array $q): array
    {
        $ym = (string) ($q['ym'] ?? '');
        if (preg_match('/^\d{6}$/', $ym) !== 1) {
            throw new KikanMessageException(self::T, '処理対象月を選択してください。');
        }
        $kak = [];
        foreach ([0, 1, 2, 3] as $k) {
            if (filter_var($q["k{$k}"] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $kak[] = $k;
            }
        }
        if ($kak === []) {
            throw new KikanMessageException(self::T, '処理対象を選択してください。');
        }

        return [$ym, $kak];
    }

    /**
     * 書く処理の条件：表示したときの条件と、表示していた予約番号
     *
     * @return array{0:string,1:list<int>,2:array<string,true>}
     */
    private function writeCond(Request $request): array
    {
        $request->validate(['nos' => ['present', 'array'], 'nos.*' => ['string']]);
        [$ym, $kak] = $this->cond($request->all());
        $nos = [];
        foreach ((array) $request->input('nos', []) as $n) {
            $nos[(string) $n] = true;
        }

        return [$ym, $kak, $nos];
    }

    /**
     * 提携企業別の、選んだ提携企業の行（現行 SetSiharaiDatai：その提携企業の行は、状態・支払日にかかわらず全部）
     *
     * @param list<int>          $kak
     * @param array<string,true> $nos
     * @return list<array<string, mixed>>
     */
    private function teikeiOf(string $ym, array $kak, array $nos, string $tki): array
    {
        return array_values(array_filter($this->repo->teikeibetu($ym, $kak),
            static fn ($r) => (string) $r['tkigyo_cd'] === $tki && isset($nos[(string) $r['予約番号']])));
    }

    /**
     * 採番（現行：予約番号 YOYANO と入金番号 NYUNO を 1 つずつ進める。入金番号の年度も予約番号の採番の使用年＝現行どおり）
     *
     * @return array{0:int,1:int,2:int,3:int}
     */
    private function saiban(int $today): array
    {
        $yb = $this->repo->saibanLock('YOYANO');
        if ($yb === null) {
            throw new KikanMessageException(self::T, '採番できませんでした', 500);
        }
        $yn = (int) substr((string) $yb['siyouy'], 2, 2);
        $yr = (int) $yb['newno'] + 1;
        $this->repo->saibanUpdate('YOYANO', $yr, $today);
        $nb = $this->repo->saibanLock('NYUNO');
        if ($nb === null) {
            throw new KikanMessageException(self::T, '採番できませんでした', 500);
        }
        $nr = (int) $nb['newno'] + 1;
        $this->repo->saibanUpdate('NYUNO', $nr, $today);

        return [$yn, $yr, $yn, $nr];
    }

    /**
     * ダミーの請求明細・予約詳細・予約共通（＋変更履歴）・請求・入金（現行 SyunyuKakutei・Siharai の 1 行分。順も現行どおり）
     *
     * @param array{meisai:array<string,mixed>,syosai:array<string,mixed>,kyotu:array<string,mixed>,seikyu:array<string,mixed>,nyukin:array<string,mixed>} $x 確定と支払で違う値
     */
    private function dummy(int $yn, int $yr, int $nn, int $nr, int $gokei, int $opecd, int $today, array $x): void
    {
        $this->repo->insertRow('meisai_Insert', 'f_seikyumeisai', [
            'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'recno' => 1, 'mei1' => ' ', 'siryo' => $gokei,
            'bisykb' => '1', 'hsiscd' => '09', 'hheycd' => '9400',
        ] + $x['meisai']);
        $siyoub = (int) $x['syosai']['siyoub'];
        $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $siyoub));
        // 現行：曜日は使用日の DayOfWeek＋1（日曜 1〜土曜 7）
        $this->repo->syosaiInsert($yn, $yr, $siyoub, $dt ? (int) $dt->format('w') + 1 : 1, $opecd, $gokei, (int) $x['syosai']['entymd']);
        $st = (int) $x['kyotu']['staymd'];
        $this->repo->insertRow('kyotu_Insert', 'f_yoyakukyotu', [
            'ynendo' => $yn, 'yrenbn' => $yr, 'maxeda' => 1, 'saiji' => 3, 'dankai' => '5', 'mokucd' => 99, 'gyocd' => 99,
            'kokcd' => '999998', 'kokkj' => 'サポートサービス預り金', 'kokkn' => 'サポートサービスアズカリキン', 'kounou' => 1, 'tantcd1' => $opecd,
            'seiinf' => 'S', 'seieda' => 1, 'nyukin' => $gokei, 'bihinr' => 0, 'zatur' => 0, 'gokeir' => $gokei, 'seisum' => $gokei,
            'yoyakb' => $st, 'sinseb' => $st, 'kyokab' => $st, 'jisflg' => 1, 'jisymd' => $st, 'jiyokn' => 1, 'kenkn1' => 'サポートサービスアズカリキン',
        ] + $x['kyotu']);
        // 現行 InsertYoyakuKyotuTrn：予約変更履歴に「予約番号」の 1 行
        $this->repo->insertRow('henko_Insert', 'f_yoyakuhenkorireki', [
            'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 0, 'chgymd' => $today, 'chgcd' => $opecd, 'chgnm' => '予約番号', 'chgkbn' => 'X',
            'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => sprintf('%02d%05d', $yn, $yr), 'wsid' => '', 'rewymd' => 0, 'entymd' => $today,
        ]);
        $this->repo->insertRow('seikyu_Insert', 'f_seikyu', [
            'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'seisyu' => 'S', 'seikbn' => 0, 'bunkbn' => 0, 'bunkok' => '',
            'seikj' => 'サポートサービス預り金', 'seikn' => 'サポートサービスアズカリキン', 'bihinr' => $gokei, 'gokeir' => $gokei,
            'bihins' => $gokei, 'gokeis' => $gokei, 'seiflg' => 1, 'bihinn' => 0, 'gokein' => 0, 'sazukin' => $gokei, 'nyusta' => 3, 'entymd' => $today,
        ] + $x['seikyu']);
        $this->repo->insertRow('nyukin_Insert', 'f_nyukin', [
            'nnendo' => $nn, 'nrenbn' => $nr, 'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'nyukbn' => 0, 'nyuho' => 1,
            'bihkin' => 0, 'gokkin' => 0, 'sazukin' => $gokei,
        ] + $x['nyukin']);
    }

    /** 対象月の末日（yyyymmdd） */
    private static function monthEnd(string $ym): int
    {
        $y = (int) substr($ym, 0, 4);
        $m = (int) substr($ym, 4, 2);

        return (int) ($ym . (new \DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t'));
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    private static function yRow(array $r): array
    {
        return [
            '状態' => (string) $r['状態'], '予約番号' => (string) $r['予約番号'], '利用終了日' => (string) $r['利用終了日'], '顧客名' => (string) ($r['顧客名'] ?? ''),
            'サポートサービス料' => (int) $r['サポートサービス料'], '預り金' => (int) $r['預り金'], '手数料' => (int) $r['手数料'],
            'kakflg' => (int) $r['kakflg'], 'ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn'],
        ];
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    private static function tRow(array $r): array
    {
        return [
            '状態' => (string) $r['状態'], '予約番号' => (string) $r['予約番号'], '利用終了日' => (string) $r['利用終了日'], '提携企業名' => (string) ($r['提携企業名'] ?? ''),
            '顧客名' => (string) ($r['顧客名'] ?? ''), 'サポートサービス料' => (int) $r['サポートサービス料'], '預り金' => (int) $r['預り金'], '手数料' => (int) $r['手数料'],
            '支払日' => (string) ($r['支払日'] ?? ''), 'kakflg' => (int) $r['kakflg'], 'ynendo' => (int) $r['ynendo'], 'yrenbn' => (int) $r['yrenbn'],
            'tkigyo_cd' => (string) ($r['tkigyo_cd'] ?? ''),
        ];
    }

    /** 対象月の末日を「yyyy年MM月dd日」（帳票の **処理年月） */
    private static function shoriYmd(string $ym): string
    {
        $e = (string) self::monthEnd($ym);

        return substr($e, 0, 4) . '年' . substr($e, 4, 2) . '月' . substr($e, 6, 2) . '日';
    }

    /** 現行 CInt(…).ToString("###,0") */
    private static function money(mixed $v): string
    {
        return number_format((int) $v);
    }

    /**
     * 現行のページの分け方（OutputCheck・OutputNikkeiRiyou・OutputNikkeiGyou 共通）
     *   ページ数は 行数 ÷ 1 ページの行数 ＋ 1（ちょうど割り切れると最後のページが空。現行どおり）
     *
     * @return list<array{0:int,1:int}> ページごとの [始め, 終わり（含まない）]
     */
    private static function pages(int $count, int $def): array
    {
        $pages = intdiv($count, $def) + 1;
        $r = [];
        for ($i = 0; $i < $pages; $i++) {
            if ($i === 0 && $i === $pages - 1) {
                $r[] = [0, $count % $def];
            } elseif ($i === 0) {
                $r[] = [0, $def];
            } elseif ($i < $pages - 1) {
                $r[] = [$i * $def, $i * $def + $def];
            } else {
                $r[] = [$i * $def, $i * $def + $count % $def];
            }
        }

        return $r;
    }

    /**
     * 現行 OutputCheck（チェック表.xlsx。1 ページ 39 行。最後のページの行の下に合計。**page は書かない＝現行どおり）
     *
     * @param list<array<string, mixed>> $rows 予約別の表示中の行
     */
    private function checkReport(array $rows, string $ym, string $login): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_CHECK . '.xlsx'));
        $sum = ['s' => 0, 'a' => 0, 't' => 0];
        foreach ($rows as $r) {
            $sum['s'] += (int) ($r['サポートサービス料'] ?? 0);
            $sum['a'] += (int) ($r['預り金'] ?? 0);
            $sum['t'] += (int) ($r['手数料'] ?? 0);
        }
        $y = 0;
        foreach (self::pages(count($rows), 39) as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart(self::TPL_CHECK);
            $y = 0;
            $x->text('**処理年月', self::shoriYmd($ym));
            $x->text('**出力日', date('y.m.d'));
            $x->text('**職員名称', $login);
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $x->text('**状態', (string) ($r['状態'] ?? ''), 0, $y);
                $x->text('**確定', (int) ($r['kakflg'] ?? 0) === 2 ? '済' : '未', 0, $y);
                $x->text('**予約番号', (string) ($r['予約番号'] ?? ''), 0, $y);
                $x->text('**利用終了日', (string) ($r['利用終了日'] ?? ''), 0, $y);
                $x->text('**顧客名', (string) ($r['顧客名'] ?? ''), 0, $y);
                $x->text('**サポートサービス料', self::money($r['サポートサービス料'] ?? 0), 0, $y);
                $x->text('**預り金', self::money($r['預り金'] ?? 0), 0, $y);
                $x->text('**手数料', self::money($r['手数料'] ?? 0), 0, $y);
                $y++;
            }
        }
        $x->text('**顧客名', '　合　　計', 0, $y);
        $x->text('**サポートサービス料', number_format($sum['s']), 0, $y);
        $x->text('**預り金', number_format($sum['a']), 0, $y);
        $x->text('**手数料', number_format($sum['t']), 0, $y);
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 NikkeiHyou_dataset の利用者別（予約別の確定済の行と、最後に合計の行）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function riyouRows(array $rows): array
    {
        $out = [];
        $s = $a = $t = 0;
        foreach ($rows as $r) {
            if ((int) ($r['kakflg'] ?? 0) !== 2) {
                continue;
            }
            $out[] = ['予約番号' => (string) ($r['予約番号'] ?? ''), '利用終了日' => (string) ($r['利用終了日'] ?? ''), '顧客名' => (string) ($r['顧客名'] ?? ''),
                'サポートサービス料' => (int) ($r['サポートサービス料'] ?? 0), '預り金' => (int) ($r['預り金'] ?? 0), '手数料' => (int) ($r['手数料'] ?? 0)];
            $s += (int) ($r['サポートサービス料'] ?? 0);
            $a += (int) ($r['預り金'] ?? 0);
            $t += (int) ($r['手数料'] ?? 0);
        }
        $out[] = ['予約番号' => '', '利用終了日' => '', '顧客名' => '　合計　　', 'サポートサービス料' => $s, '預り金' => $a, '手数料' => $t];

        return $out;
    }

    /**
     * 現行 NikkeiHyou_dataset の業者別（提携企業別の確定済の行。提携企業が変わるところに小計、最後に小計と合計）
     *   確定済の行が 1 つも無いときも「小計（）」と合計の 2 行（現行どおり）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function gyouRows(array $rows): array
    {
        $out = [];
        $cd = '';
        $nm = '';
        $s = $a = $t = 0;
        $gs = $ga = $gt = 0;
        $sub = function () use (&$out, &$nm, &$s, &$a, &$t, &$gs, &$ga, &$gt) {
            $out[] = ['予約番号' => '', '利用終了日' => '', '業者名' => '', '顧客名' => '　小計（' . $nm . '）', 'サポートサービス料' => $s, '預り金' => $a, '手数料' => $t];
            $gs += $s;
            $ga += $a;
            $gt += $t;
            $s = $a = $t = 0;
        };
        foreach ($rows as $r) {
            if ((int) ($r['kakflg'] ?? 0) !== 2) {
                continue;
            }
            if ((string) ($r['tkigyo_cd'] ?? '') !== $cd && $cd !== '') {
                $sub();
            }
            $cd = (string) ($r['tkigyo_cd'] ?? '');
            $nm = (string) ($r['提携企業名'] ?? '');
            $out[] = ['予約番号' => (string) ($r['予約番号'] ?? ''), '利用終了日' => (string) ($r['利用終了日'] ?? ''), '業者名' => $nm, '顧客名' => (string) ($r['顧客名'] ?? ''),
                'サポートサービス料' => (int) ($r['サポートサービス料'] ?? 0), '預り金' => (int) ($r['預り金'] ?? 0), '手数料' => (int) ($r['手数料'] ?? 0)];
            $s += (int) ($r['サポートサービス料'] ?? 0);
            $a += (int) ($r['預り金'] ?? 0);
            $t += (int) ($r['手数料'] ?? 0);
        }
        $sub();
        $out[] = ['予約番号' => '', '利用終了日' => '', '業者名' => '', '顧客名' => '　合計　　', 'サポートサービス料' => $gs, '預り金' => $ga, '手数料' => $gt];

        return $out;
    }

    /**
     * 現行 OutputNikkeiRiyou・OutputNikkeiGyou（収入日計表.xlsx。1 ページ 40 行。**Page は「何ページ/全ページ」）
     *
     * @param list<array<string, mixed>> $rows riyouRows・gyouRows で作った行
     */
    private function nikkeiReport(string $sheet, array $rows, string $ym, string $login, bool $gyou): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Ichiran/' . self::TPL_NIKKEI . '.xlsx'));
        $pages = self::pages(count($rows), 40);
        foreach ($pages as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart($sheet);
            $x->text('**処理年月', self::shoriYmd($ym));
            $x->text('**出力日', date('y.m.d'));
            $x->text('**職員名称', $login);
            $x->text('**Page', ($i + 1) . '/' . count($pages));
            $y = 0;
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $x->text('**予約番号', (string) $r['予約番号'], 0, $y);
                $x->text('**利用終了日', (string) $r['利用終了日'], 0, $y);
                if ($gyou) {
                    $x->text('**業者名', (string) $r['業者名'], 0, $y);
                }
                $x->text('**顧客名', (string) $r['顧客名'], 0, $y);
                $x->text('**サポートサービス料', self::money($r['サポートサービス料']), 0, $y);
                $x->text('**預り金', self::money($r['預り金']), 0, $y);
                $x->text('**手数料', self::money($r['手数料']), 0, $y);
                $y++;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }
}
