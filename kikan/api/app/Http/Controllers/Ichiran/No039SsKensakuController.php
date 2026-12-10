<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No039SsKensakuRepository;
use App\Services\Common\KanriService;
use App\Services\Ichiran\No039SsKensakuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.39 サポートサービス検索（現行 基幹システム/Act.SS.KensakuStart の FormSSKensaku「サポートサービス検索」）
 *
 *   GET  /api/ichiran/no039/init     コンボ（CombTkigyoInit・CombTantoInit・combInit・GyocdInit・MenuCmbInit）
 *   GET  /api/ichiran/no039/syubetu  種別のコンボ（cmbSyuInit2）
 *   GET  /api/ichiran/no039/service  サービスのコンボ（SetService2）
 *   GET  /api/ichiran/no039/heya     部屋のコンボ（SetShisetu：予約の部屋・提供場所）
 *   POST /api/ichiran/no039/search   検索（Kensaku：1 検索開始・取消済除く、2 予約番号単位、3 発注書単位）
 *   GET  /api/ichiran/no039/dankai   発注・施設予約／見積のみ登録の前に段階を見る（moveForm）
 *   POST /api/ichiran/no039/output   印刷・Excel（OutpuKensaku。テンプレート サポートサービス一覧.xlsx）
 *   POST /api/ichiran/no039/csv      CSV（create_CsvMake）
 *
 * 帳票・CSV は現行と同じく、画面の一覧（datResult）から作る。DB に書くところは無い。
 * 2026-12-04 古屋さん依頼「サポート：No.39 サポートサービス検索」
 */
class No039SsKensakuController extends Controller
{
    private const TPL = No039SsKensakuService::TPL;

    /** 帳票のページ数の上限（Web版で足した。メモリのため） */
    private const MAX_PAGES = 50;

    /** 現行 datdgvInit の列（提供施設・取消フラグは一覧では隠す） */
    public const COLS = ['予約番号', '予約担当者', '顧客名', '催事名', '団体名', '担当者名', '提供日', '時刻', 'サービス名', '数量', '提携企業名', '提供施設', '提供場所', '備考', '発注No', '発注日', '確認日', '取消フラグ'];

    public function __construct(
        private readonly No039SsKensakuRepository $repo,
        private readonly KanriService $kanri,
        private readonly No039SsKensakuService $svc,
    ) {
    }

    /**
     * 現行 Form1_Load のコンボ
     *   ・提携企業：備品の提携企業コードに名前を付けたもの「コード:名前」。名前が見つからないコードは、前のコードの名前が付く（現行どおり）
     *   ・メニュー：現行の SQL で読んだ先頭の 2 行「コード : 名前」
     */
    public function init(): JsonResponse
    {
        $tkiName = [];
        foreach ($this->repo->codes('TKIGYO') as $r) {
            $tkiName[(string) $r['cd']] ??= (string) $r['nihong'];
        }
        $tkigyo = [];
        $nm = '';
        foreach ($this->repo->tkigyoCodes() as $r) {
            $cd = (string) ($r['tkigyo'] ?? '');
            if (array_key_exists($cd, $tkiName)) {
                $nm = $tkiName[$cd];
            }
            if ($nm !== '') {
                $tkigyo[] = $cd . ':' . $nm;
            }
        }
        $menu = [];
        $m = $this->repo->menuRows();
        if (count($m) >= 2) {
            $menu = [$m[0]['cd'] . ' : ' . $m[0]['nihong'], $m[1]['cd'] . ' : ' . $m[1]['nihong']];
        }

        return response()->json([
            'tkigyo' => $tkigyo,
            'tanto' => array_map(fn ($r) => $r['担当者コード'] . ' : ' . $r['担当者名'], $this->repo->tantoCombo()),
            'shisetu' => array_map(fn ($r) => $r['施設コード'] . ' : ' . $r['施設名'], $this->repo->shisetuCombo()),
            'gyocd' => array_map(fn ($r) => $r['cd'] . ':' . $r['nihong'], $this->repo->gyoCombo()),
            'menu' => $menu,
        ]);
    }

    /** 現行 cmbSyuInit2：中分類「コード : 名前」（同じ中分類が続くときは最初だけ） */
    public function syubetu(Request $request): JsonResponse
    {
        $v = $request->validate(['menu' => ['required', 'string', 'max:100']]);
        $items = [];
        $old = '';
        foreach ($this->repo->daichu(mb_substr($v['menu'], 0, 2)) as $r) {
            $chu = substr((string) $r['cd'], 2, 2);
            if ($old !== $chu) {
                $items[] = $chu . ' : ' . $r['nihong'];
                $old = $chu;
            }
        }

        return response()->json(['items' => $items]);
    }

    /** 現行 SetService2：サービス「コード : 名前」 */
    public function service(Request $request): JsonResponse
    {
        $v = $request->validate(['menu' => ['required', 'string', 'max:100'], 'syubetu' => ['required', 'string', 'max:100']]);

        return response()->json(['items' => array_map(fn ($r) => $r['cd'] . ' : ' . $r['nihong'],
            $this->repo->bihsyb(mb_substr($v['menu'], 0, 2) . mb_substr($v['syubetu'], 0, 2)))]);
    }

    /** 現行 SetShisetu（kind=yoyaku：予約情報の部屋、teikyo：申込情報の提供場所） */
    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:10'], 'kind' => ['required', 'in:yoyaku,teikyo']]);

        return response()->json(['items' => array_map(fn ($r) => $r['部屋コード'] . ' : ' . $r['部屋名'], $this->repo->heyaCombo($v['sisecd'], $v['kind'] === 'teikyo'))]);
    }

    /**
     * 現行 Kensaku（mode 1：Read_supp、2：Read_supp_yoyakutani、3：Read_supp_hacytani_kensaku）
     *   ・予約情報の条件（業種・顧客CD・顧客名・催事名・担当者・利用終了日・施設・部屋・見積のみ）があれば、その予約のサポートだけ。
     *     予約が 1 件も無ければ何も出さない。
     *   ・顧客CD（6 桁でない）が予約情報の最初の条件だと、現行の SQL が「Where」の無い形になり読込エラー（現行どおり。確認事項 85）
     *   ・「見積のみ」でないときは段階 M の予約のサポートを出さない
     *   ・名前（予約担当者・顧客名・催事名・サービス名・提携企業名・提供施設・提供場所）は、見つからないときは前の行の名前のまま。
     *     予約の条件があるときは予約ごとに空に戻る（現行は予約ごとに読み直すため）。予約担当者は名前が「*」で始まる人は見つからない扱い（現行どおり。確認事項 84）
     *   ・件数などの欄：データ件数・予約数・発注数（発注Noの種類。発注の無い行があれば 1 引く）・サービス料・手数料
     */
    public function search(Request $request): JsonResponse
    {
        $v = $request->validate(self::searchRules());
        $mode = (int) $v['mode'];
        $torikesi = (bool) $v['torikesi'];
        $messages = [];

        [$yw, $yp, $blYoya, $blSyosai, $dankaiflag] = $this->yoyakuWhere($v);
        [$sw, $sp] = $this->supportWhere($v, $torikesi);

        // labels が null のときは下の欄をそのまま（現行は読んだ行が無いと出し直さない。最初に 4 つは 0 にしている）
        $result = ['rows' => [], 'labels' => null];
        $byYoyaku = $blYoya || $blSyosai;
        if ($byYoyaku) {
            if (str_starts_with($yw, ' AND ')) {
                // 現行は SQL の形が正しくなく、読込エラーのメッセージのあと 0 件
                $messages[] = ['title' => '読込エラー', 'message' => 'データの読込に失敗しました'];

                return response()->json($result + ['messages' => $messages]);
            }
            if ($this->repo->yoyakuCount($yw, $yp, $blSyosai) === 0) {
                return response()->json($result + ['messages' => $messages]);
            }
            $src = $this->repo->supports($sw, $yw, $blSyosai, $sp + $yp, $mode === 3);
        } else {
            // 現行は「発注書単位」で予約の条件が無いとき、申込情報・処理状況の条件も付けずに全部を読む（そのあと発注番号が大きいと落ちる）。
            // Web版は「検索開始」と同じく条件を付ける（確認事項 83）
            $src = $this->repo->supports($sw, null, false, $sp, $mode === 3);
        }

        $result = $this->svc->rowsOf($src, $mode, $byYoyaku, $dankaiflag) + $result;

        return response()->json($result + ['messages' => $messages]);
    }

    /** search の入力の決まり */
    private static function searchRules(): array
    {
        return [
            'mode' => ['required', 'in:1,2,3'], 'torikesi' => ['required', 'boolean'],
            'gyocd' => ['present', 'nullable', 'string', 'max:100'], 'kokcd' => ['present', 'nullable', 'string', 'max:6'],
            'kokyaku' => ['present', 'nullable', 'string', 'max:200'], 'moyoshi' => ['present', 'nullable', 'string', 'max:200'],
            'tanto' => ['present', 'nullable', 'string', 'max:100'], 'siyoub' => ['required', 'boolean'],
            'staymd' => ['required', 'date_format:Y-m-d'], 'endymd' => ['required', 'date_format:Y-m-d'],
            'yshisetu' => ['present', 'nullable', 'string', 'max:100'], 'yheya' => ['present', 'nullable', 'string', 'max:100'], 'ymitun' => ['required', 'boolean'],
            'kokkj' => ['present', 'nullable', 'string', 'max:200'], 'renkj' => ['present', 'nullable', 'string', 'max:200'], 'biko' => ['present', 'nullable', 'string', 'max:500'],
            'tkigyo' => ['present', 'nullable', 'string', 'max:100'], 'menu' => ['present', 'nullable', 'string', 'max:100'],
            'syubetu' => ['present', 'nullable', 'string', 'max:100'], 'service' => ['present', 'nullable', 'string', 'max:100'],
            'riyo' => ['present', 'nullable', 'string', 'max:100'], 'shisetu' => ['present', 'nullable', 'string', 'max:100'], 'heya' => ['present', 'nullable', 'string', 'max:100'],
            'teikyo' => ['required', 'boolean'], 'tsymd1' => ['required', 'date_format:Y-m-d'], 'tsymd2' => ['required', 'date_format:Y-m-d'],
            'tstime1' => ['present', 'nullable', 'string', 'max:10'], 'tstime2' => ['present', 'nullable', 'string', 'max:10'],
            'kaisyu' => ['required', 'boolean'], 'kstime1' => ['required', 'date_format:Y-m-d'], 'kstime2' => ['required', 'date_format:Y-m-d'],
            'ketime1' => ['present', 'nullable', 'string', 'max:10'], 'ketime2' => ['present', 'nullable', 'string', 'max:10'],
            'moshikomi' => ['required', 'boolean'], 'moymd1' => ['required', 'date_format:Y-m-d'], 'moymd2' => ['required', 'date_format:Y-m-d'],
            'henkoh' => ['required', 'boolean'], 'heymd1' => ['required', 'date_format:Y-m-d'], 'heymd2' => ['required', 'date_format:Y-m-d'],
            'hac' => ['required', 'in:all,zumi,mihako'], 'hacybi' => ['required', 'boolean'], 'hacymd1' => ['required', 'date_format:Y-m-d'], 'hacymd2' => ['required', 'date_format:Y-m-d'],
            'kak' => ['required', 'in:all,zumi,mihako'], 'kakbi' => ['required', 'boolean'], 'kakymd1' => ['required', 'date_format:Y-m-d'], 'kakymd2' => ['required', 'date_format:Y-m-d'],
            'hen' => ['required', 'in:all,ari,nasi'], 'henbi' => ['required', 'boolean'], 'henymd1' => ['required', 'date_format:Y-m-d'], 'henymd2' => ['required', 'date_format:Y-m-d'],
            'torizumi' => ['required', 'boolean'], 'syunyu' => ['required', 'in:all,kak,mikak'],
        ];
    }

    /**
     * 予約情報の条件（現行 strSql_yoyaku）。現行は最初の条件だけ「Where」、ほかは「And」で付ける
     *
     * @return array{0:string,1:array<string,mixed>,2:bool,3:bool,4:bool} [WHERE, パラメータ, 予約の条件あり, 詳細の条件あり, 段階 M を外すか]
     */
    private function yoyakuWhere(array $v): array
    {
        $t = fn (string $k) => (string) ($v[$k] ?? '');
        $ymd = fn (string $k) => (int) str_replace('-', '', (string) $v[$k]);
        $yw = '';
        $yp = [];
        $yadd = function (string $frag, bool $canWhere = true) use (&$yw) {
            $yw .= ($yw === '' && $canWhere) ? ' WHERE ' . $frag : ' AND ' . $frag;
        };
        $blYoya = false;
        $blSyosai = false;
        $gyocd = $t('gyocd');
        if (mb_strlen($gyocd) > 2) {
            $gyocd = mb_substr($gyocd, 0, 2);
        }
        $ysise = $t('yshisetu');
        if (mb_strlen($ysise) > 2) {
            $ysise = mb_substr($ysise, 0, 2);
        }
        $yheya = $t('yheya');
        if (mb_strlen($yheya) > 4) {
            $yheya = mb_substr($yheya, 0, 4);
        }
        if ($gyocd !== '') {
            // gyocd は数の列。現行は '12' のように文字で比べる（PostgreSQL が数にする）
            $yadd('f_yoyakukyotu.gyocd = CAST(:y_gyocd AS integer)', mb_strlen($gyocd) === 2);
            $yp['y_gyocd'] = No039SsKensakuService::intText($gyocd);
            $blYoya = true;
        }
        if ($t('kokcd') !== '') {
            $yadd('f_yoyakukyotu.kokcd LIKE :y_kokcd', mb_strlen($t('kokcd')) === 6);
            $yp['y_kokcd'] = '%' . $t('kokcd') . '%';
            $blYoya = true;
        }
        if ($t('kokyaku') !== '') {
            $yadd('f_yoyakukyotu.kokkj LIKE :y_kokkj');
            $yp['y_kokkj'] = '%' . $t('kokyaku') . '%';
            $blYoya = true;
        }
        if ($t('moyoshi') !== '') {
            $yadd('f_yoyakukyotu.moyonm LIKE :y_moyonm');
            $yp['y_moyonm'] = '%' . $t('moyoshi') . '%';
            $blYoya = true;
        }
        $rewtan = (int) No039SsKensakuService::val($t('tanto'));
        if ($rewtan !== 0) {
            $yadd('f_yoyakukyotu.tantcd1 = :y_tantcd1');
            $yp['y_tantcd1'] = $rewtan;
            $blYoya = true;
        }
        if ($v['siyoub']) {
            $yadd('f_yoyakukyotu.endymd >= :y_end1 AND f_yoyakukyotu.endymd <= :y_end2');
            $yp['y_end1'] = $ymd('staymd');
            $yp['y_end2'] = $ymd('endymd');
            $blYoya = true;
        }
        if ($ysise !== '') {
            $yadd('f_yoyakusyosai.sisecd = :y_sisecd');
            $yp['y_sisecd'] = $ysise;
            $blSyosai = true;
        }
        if ($yheya !== '') {
            $yadd('f_yoyakusyosai.heyacd = :y_heyacd');
            $yp['y_heyacd'] = $yheya;
            $blSyosai = true;
        }
        $dankaiflag = false;
        if ($v['ymitun']) {
            $yadd("f_yoyakukyotu.dankai = 'M'");
            $blYoya = true;
        } else {
            $dankaiflag = true;
        }

        return [$yw, $yp, $blYoya, $blSyosai, $dankaiflag];
    }

    /**
     * 申込情報・処理状況の条件（現行 strSql_support）
     *
     * @return array{0:string,1:array<string,mixed>} [WHERE, パラメータ]
     */
    private function supportWhere(array $v, bool $torikesi): array
    {
        $t = fn (string $k) => (string) ($v[$k] ?? '');
        $ymd = fn (string $k) => (int) str_replace('-', '', (string) $v[$k]);
        $sw = '';
        $sp = [];
        $sadd = function (string $frag) use (&$sw) {
            $sw .= ($sw === '' ? ' WHERE ' : ' AND ') . $frag;
        };
        if ($t('tkigyo') !== '') {
            $sadd('s.tkigyo = :s_tkigyo');
            $sp['s_tkigyo'] = mb_substr($t('tkigyo'), 0, 4);
        }
        $cdmen = '';
        if ($t('menu') !== '') {
            $cdmen = mb_substr($t('menu'), 0, 2);
            $sadd('s.cdmen = :s_cdmen');
            $sp['s_cdmen'] = $cdmen;
        }
        if ($t('syubetu') !== '' && $t('menu') !== '') {
            $sadd('s.cdsbt = :s_cdsbt');
            $sp['s_cdsbt'] = $cdmen . mb_substr($t('syubetu'), 0, 2);
        }
        if ($t('service') !== '' && $t('syubetu') !== '' && $t('menu') !== '') {
            $sadd('s.cdsvn = :s_cdsvn');
            $sp['s_cdsvn'] = mb_substr($t('service'), 0, 6);
        }
        // 団体名・担当者名・備考はいつも LIKE '%…%'（空でも付く。null の行は出ない。現行どおり）
        $sadd('s.kokkj LIKE :s_kokkj');
        $sp['s_kokkj'] = '%' . $t('kokkj') . '%';
        $sadd('s.renkj LIKE :s_renkj');
        $sp['s_renkj'] = '%' . $t('renkj') . '%';
        $sadd('s.biko LIKE :s_biko');
        $sp['s_biko'] = '%' . $t('biko') . '%';
        if ($t('riyo') !== '') {
            $sadd('s.rhsiscd = :s_rhsiscd');
            $sp['s_rhsiscd'] = mb_substr($t('riyo'), 0, 2);
        }
        if ($t('shisetu') !== '') {
            $sadd('s.hsiscd = :s_hsiscd');
            $sp['s_hsiscd'] = mb_substr($t('shisetu'), 0, 2);
        }
        if ($t('heya') !== '') {
            $sadd('s.hheycd = :s_hheycd');
            $sp['s_hheycd'] = mb_substr($t('heya'), 0, 4);
        }
        $between = function (string $col, string $n, int $a, int $b) use ($sadd, &$sp) {
            $sadd(":{$n}1 <= s.{$col} AND s.{$col} <= :{$n}2");
            $sp[$n . '1'] = $a;
            $sp[$n . '2'] = $b;
        };
        if ($v['teikyo']) {
            $between('tsymd', 's_tsymd', $ymd('tsymd1'), $ymd('tsymd2'));
            $between('tstime', 's_tstime', (int) No039SsKensakuService::val($t('tstime1')), (int) No039SsKensakuService::val($t('tstime2')));
        }
        if ($v['kaisyu']) {
            $between('kstime', 's_kstime', $ymd('kstime1'), $ymd('kstime2'));
            $between('ketime', 's_ketime', (int) No039SsKensakuService::val($t('ketime1')), (int) No039SsKensakuService::val($t('ketime2')));
        }
        if ($v['moshikomi']) {
            $between('moymd', 's_moymd', $ymd('moymd1'), $ymd('moymd2'));
        }
        if ($v['henkoh']) {
            $between('heymd', 's_heymd', $ymd('heymd1'), $ymd('heymd2'));
        }
        self::supportStatus($v, $torikesi, $sadd, $between, $ymd);

        return [$sw, $sp];
    }

    /** 申込情報・処理状況の条件のうち、発注書・確認書・変更確認書・取消・収入確定（現行 strSql_support の後ろ半分。並びは現行どおり） */
    private static function supportStatus(array $v, bool $torikesi, callable $sadd, callable $between, callable $ymd): void
    {
        if ($v['hac'] === 'zumi' && ! $v['hacybi']) {
            $sadd('0 < s.hacymd');
        }
        if ($v['hac'] === 'mihako') {
            $sadd('0 = s.hacymd');
        }
        if ($v['hacybi']) {
            $between('hacymd', 's_hacymd', $ymd('hacymd1'), $ymd('hacymd2'));
        }
        if ($v['kak'] === 'zumi' && ! $v['kakbi']) {
            $sadd('0 < s.hakymd');
        }
        if ($v['kak'] === 'mihako') {
            $sadd('0 = s.hakymd');
        }
        if ($v['kakbi']) {
            $between('hakymd', 's_hakymd', $ymd('kakymd1'), $ymd('kakymd2'));
        }
        // 現行は「変更確認書あり」でも「確認書発行日」のチェックを見ている（現行どおり）
        if ($v['hen'] === 'ari' && ! $v['kakbi']) {
            $sadd('0 < s.hahymd');
        }
        if ($v['hen'] === 'nasi') {
            $sadd('0 = s.hahymd');
        }
        if ($v['henbi']) {
            $between('hahymd', 's_hahymd', $ymd('henymd1'), $ymd('henymd2'));
        }
        if ($torikesi) {
            $sadd('0 = s.torflg');
        }
        if ($v['torizumi'] && ! $torikesi) {
            $sadd('1 = s.torflg');
        }
        if ($v['syunyu'] === 'kak') {
            $sadd('s.kakflg > 0');
        }
        if ($v['syunyu'] === 'mikak') {
            $sadd('s.kakflg = 0');
        }
    }

    /** 現行 moveForm：選んだ行の予約の段階（M：見積のみ） */
    public function dankai(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyakuno' => ['required', 'string', 'regex:/^\d{7}$/']]);

        return response()->json(['mitumori' => $this->repo->isMitumori((int) substr($v['yoyakuno'], 0, 2), (int) substr($v['yoyakuno'], 2, 5))]);
    }

    /**
     * 現行 OutpuKensaku（テンプレート サポートサービス一覧.xlsx。印刷・Excel）
     *   ・1 ページ 36 行。ページ数は 行数 ÷ 36 ＋ 1（ちょうど 36 行は 1 ページ、72 行など 36 の倍数は最後のページが空。現行どおり）
     *   ・予約番号は数にする（頭の 0 が落ちる）。提供日は「0000/00/00」、提供時刻は「#0:00」の形（空の行は 0000/00/00・0:00）
     */
    public function output(Request $request): Response
    {
        $v = $request->validate(['format' => ['required', 'in:html,xlsx'], 'rows' => ['present', 'array']]);
        $rows = KanriService::rows($v['rows']);
        // 1 ページが約 6,000 セルあり、ページが多いとメモリが足りなくなる（50 ページで印刷の画面は約 800MB）。
        // Web版は 50 ページ（1,800 行）までにし、多いときは条件を絞ってもらう（現行は何ページでも出せる。確認事項 86）
        if (count($rows) > self::MAX_PAGES * 36) {
            throw new KikanMessageException('検索結果出力', '行が多いため出力できません（' . self::MAX_PAGES . ' ページ・' . number_format(self::MAX_PAGES * 36) . ' 行まで）。' . "\n" . '条件を絞って検索するか、CSV で出力してください。');
        }
        ini_set('memory_limit', '1024M');
        try {
            return $this->kanri->output($this->svc->report($rows), $v['format'], self::TPL . '.xlsx');
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }
    }

    /**
     * 現行 create_CsvMake（Shift_JIS。値は "" で囲まない。取消フラグの列は出さない）
     *   ・値に「,」があると、その値は数として読んだもの（「,」を外して前から読める数。読めなければ 0）にする（現行どおり）
     *   ・現行はデスクトップに「kensaku＋日時.csv」で保存。Web版はその名前でダウンロード
     */
    public function csv(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array']]);
        $rows = KanriService::rows($v['rows']);
        $lines = ['予約番号,予約担当者,顧客名,催事名,申込団体名,担当者名,提供日,提供時刻,サービス名,数量,提携企業名,提供施設,提供場所,備考,発注No,発注日,確認日'];
        foreach ($rows as $r) {
            $vals = [];
            foreach (self::COLS as $j => $k) {
                if ($j === 17) {
                    continue;
                }
                $s = (string) ($r[$k] ?? '');
                $vals[] = str_contains($s, ',') ? (string) No039SsKensakuService::otoI($s) : $s;
            }
            $lines[] = implode(',', $vals);
        }
        $text = mb_convert_encoding(implode("\r\n", $lines) . "\r\n", 'SJIS-win', 'UTF-8');

        return response()->streamDownload(function () use ($text) {
            echo $text;
        }, 'kensaku' . date('YmdHis') . '.csv', ['Content-Type' => 'text/csv; charset=Shift_JIS']);
    }
}
