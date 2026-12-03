<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seikyu;

use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Seikyu\No023SeikyuJohoRepository;
use App\Services\Common\Nyukin\NyukinFuriwake;
use App\Services\Common\Ryokin\HanteiService;
use App\Services\Common\Seikyu\SeikyuMeisaiBuilder;
use App\Services\Common\Seikyu\SeikyuSakusei;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.23 請求情報（画面の題名は「料金情報」。現行 Act.Seikyu.SeikyuNyuryoku の FormSeikyuNyuryoku）
 *
 * 区切り1（表示）：
 *   GET    /api/seikyu/no023/combos               請求種類・区分・入金方法・口座・取消理由・預り金区分
 *   GET    /api/seikyu/no023/search?yoyano=&kokcd=&seikj=&moyonm=&gokeis=&kannogai=   検索（btnKread_Click）
 *   GET    /api/seikyu/no023/detail?seino=1234567-01   行を選んだとき（FuncRyokinGridSelectSet）
 *   GET    /api/seikyu/no023/nyukin?nno=12-123456       入金番号を選び直したとき（FuncNyukinChangeDisp）
 *   GET    /api/seikyu/no023/rireki?yoyano=             削除情報表示（btnDelDisp_Click）
 *   GET    /api/seikyu/no023/rireki-detail?seino=       削除情報照会（FormSeikyuSakujyo）
 *   POST   /api/seikyu/no023/lock   {yoyano}            編集中の印（FuncDispchkCheck）
 *   DELETE /api/seikyu/no023/lock                       自分の印を消す（画面を閉じたとき。FuncBeforeDispchkDelete）
 *
 * 現行の動き・文言は docs/画面/No023_請求情報.md。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
 */
class No023SeikyuJohoController extends Controller
{
    /** 画面の題名（現行 Me.Text。MsgBox のタイトルに使っていた） */
    private const TITLE = '料金情報';

    /** 現行 _seikbn・_nyuho・_nyusta・_nyusyu */
    private const SEIKBN = ['通常', '還付'];
    private const NYUHO = ['現金', '振込'];
    private const NYUSTA = ['未納', '一部', '過納', '完納'];
    private const NYUSYU = ['完納', '一部入金', '追加完納', '取消', '還付'];

    /** 編集中の印を、この時間より古ければないものとして扱う（確認事項 18 のおすすめ A。仮） */
    private const LOCK_HOURS = 12;

    private const SESSION_LOCK = 'no023_lock';

    /** @var array<string, string>|null 請求種類（コード → 名称）。現行 _seisyuM（m_code SEISYU ＋ K・M・N・E） */
    private ?array $seisyuM = null;

    public function __construct(
        private readonly No023SeikyuJohoRepository $repo,
        private readonly \App\Repositories\Common\RyokinMasterRepository $master,
        private readonly \App\Repositories\Common\SeikyuMeisaiSourceRepository $src,
    ) {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'seisyu' => $this->repo->codeList('SEISYU'),
            'nyukoz' => $this->repo->codeList('NYUKOZ'),
            'toriyu' => $this->repo->codeList('TORIYU'),
            'azukbn' => $this->repo->codeList('AZUKBN'),
            'seikbn' => self::SEIKBN,
            'nyuho'  => self::NYUHO,
            'nyusyu' => self::NYUSYU,
        ]);
    }

    /**
     * 検索（現行 btnKread_Click）
     *   予約番号があればその予約、なければ顧客CD、どちらもなければ請求者名・催物名・請求金額のあいまい検索
     */
    public function search(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['nullable', 'string', 'max:20'], 'kokcd' => ['nullable', 'string', 'max:20'],
            'seikj' => ['nullable', 'string', 'max:100'], 'moyonm' => ['nullable', 'string', 'max:100'],
            'gokeis' => ['nullable', 'string', 'max:20'], 'kannogai' => ['nullable', 'boolean'],
        ]);
        $yoyanoText = trim((string) ($v['yoyano'] ?? ''));
        $kokcdText = trim((string) ($v['kokcd'] ?? ''));

        if ($yoyanoText !== '') {
            return $this->searchYoyano(self::valInt($yoyanoText));
        }
        if ($kokcdText !== '') {
            return $this->searchKokcd(str_pad((string) self::valInt($kokcdText), 6, '0', STR_PAD_LEFT));
        }

        $seikj = (string) ($v['seikj'] ?? '');
        $moyonm = (string) ($v['moyonm'] ?? '');
        $gokeis = (string) ($v['gokeis'] ?? '');
        if (trim($seikj) === '' && trim($moyonm) === '' && trim($gokeis) === '') {
            // 現行：どれも入っていなければ何もしない
            return response()->json(['kind' => 'none', 'rows' => []]);
        }

        return $this->searchAimai($seikj, $moyonm, $gokeis, (bool) ($v['kannogai'] ?? false));
    }

    private function searchYoyano(int $yoyano): JsonResponse
    {
        // 現行：Strings.Right(yoyano.ToString("D9"), 7)
        $yoyanoStr = substr(str_pad((string) $yoyano, 9, '0', STR_PAD_LEFT), -7);
        $ynendo = intdiv($yoyano, 100000);
        $yrenbn = $yoyano % 100000;

        $kyotu = $this->repo->kyotu($ynendo, $yrenbn); // FuncAzukinInfoCheck
        if ($kyotu === null || trim((string) $kyotu['dankai']) === 'M') {
            // 予約がない・見積のみ（2021-11-08 の修正で対象外）
            return $this->msg(self::TITLE, '該当する請求データがありません。', 404, ['yoyano' => $yoyanoStr]);
        }
        $kokcd = (string) $kyotu['kokcd'];

        if (trim((string) $kyotu['moyonm']) === '預り金') {
            // 預り金のダミー予約の番号で検索された
            return response()->json([
                'kind' => 'azukin', 'yoyano' => $yoyanoStr, 'kokcd' => $kokcd, 'rows' => [], 'azukinAri' => true,
                'messages' => [['title' => '検索', 'message' => "預り金番号で検索されました。\n\n預り金ありボタンを押下して内容を確認後、預り金情報で処理してください。"]],
            ]);
        }

        $rows = $this->withNyukin(array_map(fn ($s) => $this->resultRow($s), $this->repo->seikyuList($ynendo, $yrenbn)));
        $yoyaku = $this->yoyakuInfo($kyotu);

        return response()->json([
            'kind'      => 'yoyano',
            'yoyano'    => $yoyanoStr,
            'kokcd'     => $kokcd,
            'rows'      => $rows,
            'gokei'     => self::gokei($rows),
            'mino'      => self::mino($rows),
            'rirekiAri' => $this->repo->rirekiList($ynendo, $yrenbn) !== [],
            'azukinAri' => $this->repo->azukinAri($kokcd),
            'yoyaku'    => $yoyaku,
        ]);
    }

    private function searchKokcd(string $kokcd): JsonResponse
    {
        $kyotuList = $this->repo->kyotuByKokcd($kokcd);
        if ($kyotuList === []) {
            return $this->msg(self::TITLE, '該当する請求データがありません。', 404, ['kokcd' => $kokcd]);
        }
        // 現行：予約共通があれば、請求が0件でも一覧を出す（メッセージなし）
        $rows = [];
        foreach ($kyotuList as $k) {
            foreach ($this->repo->seikyuList((int) $k['ynendo'], (int) $k['yrenbn']) as $s) {
                $rows[] = $this->resultRow($s);
            }
        }
        $rows = self::sortRows($this->withNyukin($rows));

        return response()->json([
            'kind' => 'kokcd', 'kokcd' => $kokcd, 'rows' => $rows, 'gokei' => self::gokei($rows), 'mino' => self::mino($rows),
            'azukinAri' => $this->repo->azukinAri($kokcd),
        ]);
    }

    /** 現行 FuncSeikyuAimaiSearch */
    private function searchAimai(string $seikj, string $moyonm, string $gokeis, bool $kannogai): JsonResponse
    {
        $seikyuList = $this->repo->seikyuAimai(trim($seikj) === '' ? '' : $seikj, trim($gokeis) === '' ? null : self::valInt($gokeis));
        $kyotuList = trim($moyonm) === '' ? [] : $this->repo->kyotuByMoyonm($moyonm);
        $seiFlag = $seikyuList !== [];
        $kyotuFlag = $kyotuList !== [];

        $rows = [];
        if ($seiFlag && $kyotuFlag) {
            // 両方あれば、予約ごとに「最初に見つかった請求」1件だけ（現行どおり）
            foreach ($kyotuList as $k) {
                foreach ($seikyuList as $s) {
                    if ((int) $s['snendo'] === (int) $k['ynendo'] && (int) $s['srenbn'] === (int) $k['yrenbn']) {
                        if (! ($kannogai && (int) $s['nyusta'] === 3)) {
                            $rows[] = $this->resultRow($s);
                        }
                        break;
                    }
                }
            }
        } elseif ($seiFlag) {
            foreach ($seikyuList as $s) {
                if (! ($kannogai && (int) $s['nyusta'] === 3)) {
                    $rows[] = $this->resultRow($s);
                }
            }
        } else {
            // 催物名だけ（完納除くは効かない。現行どおり）
            foreach ($kyotuList as $k) {
                foreach ($this->repo->seikyuList((int) $k['ynendo'], (int) $k['yrenbn']) as $s) {
                    $rows[] = $this->resultRow($s);
                }
            }
        }
        if ($rows === []) {
            return $this->msg(self::TITLE, '該当する請求データがありません。', 404);
        }
        $rows = self::sortRows($this->withNyukin($rows));

        return response()->json(['kind' => 'aimai', 'rows' => $rows, 'gokei' => self::gokei($rows), 'mino' => self::mino($rows), 'azukinAri' => false]);
    }

    /**
     * 行を選んだとき（現行 FuncRyokinGridSelectSet）：予約情報・予約使用料・請求情報・請求金額・請求内訳・入金情報
     */
    public function detail(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:20']]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $ynendo = intdiv($seino, 100000);
        $yrenbn = $seino % 100000;

        $kyotu = $this->repo->kyotu($ynendo, $yrenbn);
        $seikyu = $this->repo->seikyu($ynendo, $yrenbn, $seieda);

        return response()->json([
            'yoyano'    => str_pad((string) $seino, 7, '0', STR_PAD_LEFT),
            'rirekiAri' => $this->repo->rirekiList($ynendo, $yrenbn) !== [],
            'yoyaku'    => $kyotu === null ? null : $this->yoyakuInfo($kyotu),
            'seikyu'    => $seikyu === null ? null : $this->seikyuInfo($seikyu, $kyotu),
            'nyukin'    => $seikyu === null ? null : $this->nyukinInfo($seikyu),
            // 入金登録のとき、画面を開いたあとに予約共通が変わっていないかを見る（現行 InsertNyukinWithSaiban の比較）
            'kyotuHash' => $kyotu === null ? '' : self::rowHash($kyotu),
        ]);
    }

    private static function rowHash(array $row): string
    {
        return md5((string) json_encode($row, JSON_UNESCAPED_UNICODE));
    }

    // ── 区切り3：入金・取消入金（2026-12-02 古屋さん依頼「No.23 請求情報 区切り3」）

    /**
     * 入金登録・取消入金登録（現行 btnNyukinInfoRegist_Click・btnNyukinInfoCancelRegist_Click → FuncNyukinTouroku）
     *
     * checkOnly：チェックと確認の文言だけ返す（現行の順：チェック → 市負担の確認 → 「残高＝…円で登録されます。」→ 登録）
     */
    public function nyukinStore(Request $request): JsonResponse
    {
        $v = $request->validate([
            'seino' => ['required', 'string', 'max:20'], 'kind' => ['required', 'in:add,cancel'],
            'gokkin' => ['required', 'integer'], 'nyuymd' => ['required', 'integer'],
            'nyuho' => ['nullable', 'integer'], 'nyukoz' => ['nullable', 'integer'],
            'biko' => ['nullable', 'string', 'max:200'], 'kakutei' => ['boolean'], 'kakymd' => ['nullable', 'integer'],
            'torkbn' => ['nullable', 'integer'], 'jyoyano' => ['nullable', 'string', 'max:20'],
            'kyotuHash' => ['nullable', 'string', 'max:64'], 'checkOnly' => ['boolean'],
            // 入金充当（区切り4）：充当する預り金の番号（7桁）。登録のあと、その預り金を消す（現行 btnAnyujyu_Click → 入金登録 → DeleteAzukarikin）
            'jutoSeino' => ['nullable', 'string', 'max:10'],
        ]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $ynendo = intdiv($seino, 100000);
        $yrenbn = $seino % 100000;
        $s = $this->repo->seikyu($ynendo, $yrenbn, $seieda);
        if ($s === null) {
            return $this->msg('入金入力', '請求データがありません。', 404);
        }
        $kind = $v['kind'];
        $gokkin = (int) $v['gokkin'];
        $nyuho = isset($v['nyuho']) ? (int) $v['nyuho'] : null;
        $nyukoz = isset($v['nyukoz']) ? (int) $v['nyukoz'] : null;
        $kakutei = (bool) ($v['kakutei'] ?? false);
        $torkbn = (int) ($v['torkbn'] ?? 0);
        $jyoyanoTxt = trim((string) ($v['jyoyano'] ?? ''));
        $seisyu = trim((string) $s['seisyu']);
        $seikbn = (int) $s['seikbn'];
        $shifutanConfirm = false;

        if ($kind === 'add') {
            // 現行 FuncNyukinTourokuCheck
            if ($nyuho === null) {
                return $this->msg('入金入力', '入力方法を選択してください', 422);
            }
            if ($gokkin === 0) {
                return $this->msg('入金入力', '入金金額を入力してください', 422);
            }
            if ($nyuho === 1 && $nyukoz === null) {
                return $this->msg('入金入力', '入金先口座が選択されていません', 422);
            }
            if ($nyuho === 0 && $nyukoz !== null) {
                return $this->msg('入金入力', '入金方法：現金で口座は指定できません', 422);
            }
            if ($seikbn === 1 && ! $kakutei) {
                return $this->msg('入金入力', '還付請求への入金は確定処理日を指定してください', 422);
            }
            if ($seisyu === 'C') {
                $kozName = $nyukoz === null ? '' : (string) $this->repo->codeName('NYUKOZ', (string) $nyukoz);
                $shifutanConfirm = ! ($nyuho === 1 && $kozName === '市負担');
            }
            $torkbn = 0;
            $jyoyanoTxt = '';
        } else {
            // 現行 btnNyukinInfoCancelRegist_Click のチェック
            if ($torkbn === 0) {
                return $this->msg('入金入力', '取消入金の場合、取消理由を選択してください', 422);
            }
            if ($this->repo->codeName('TORIYU', (string) $torkbn) === '充当' && $jyoyanoTxt === '') {
                return $this->msg('入金入力', '取消理由が「充当」の場合は充当先予約番号を入力してください', 422);
            }
            if ($seikbn === 1 && ! $kakutei) {
                return $this->msg('入金入力', '還付請求の取消入金登録は確定処理日を指定してください', 422);
            }
        }
        $seizan = (int) $s['gokeis'] - (int) $s['gokein'];
        $zandak = $seizan - $gokkin;
        $confirm = $kind === 'add'
            ? ['title' => '入金入力', 'message' => '残高 ＝ ' . number_format(max(0, $zandak)) . '円で登録されます。']
            : ['title' => '取消入金', 'message' => number_format(-$gokkin) . '円で取消入金登録されます。'];
        $juto = trim((string) ($v['jutoSeino'] ?? ''));
        if ($kind === 'add' && $juto !== '') {
            $confirm = ['title' => '円で入金充当します', 'message' => number_format($gokkin) . '円を入金充当します。預り金は削除されます。'];
        }
        if ($request->boolean('checkOnly')) {
            return response()->json(['shifutanConfirm' => $shifutanConfirm, 'confirm' => $confirm]);
        }

        $biko = (string) ($v['biko'] ?? '');
        $nno = $this->repo->tx(\App\Exceptions\DbException::INSERT, function () use ($ynendo, $yrenbn, $seieda, $v, $gokkin, $nyuho, $nyukoz, $kakutei, $torkbn, $jyoyanoTxt, $biko, $kind, $juto) {
            $now = now();
            $today = (int) $now->format('Ymd');
            $k = $this->repo->kyotu($ynendo, $yrenbn);
            if ($k === null) {
                throw new \App\Exceptions\KikanMessageException('読込エラー', '予約詳細の読込に失敗しました。', 404);
            }
            if (($v['kyotuHash'] ?? '') !== self::rowHash($k)) {
                throw new \App\Exceptions\KikanMessageException('登録エラー', '予約共通のデータが変更されたため、登録を中止します。', 409);
            }
            $s = $this->repo->seikyuForUpdate($ynendo, $yrenbn, $seieda);
            if ($s === null) {
                throw new \App\Exceptions\KikanMessageException('入金入力', '請求データがありません。', 404);
            }
            // 採番（現行 FuncNyukinSaibanShori）
            $sb = $this->repo->saibanNyunoLock();
            if ($sb === null) {
                throw new \App\Exceptions\KikanMessageException('採番エラー', '採番情報が見つかりません。', 500);
            }
            $nrenbn = (int) $sb['newno'] + 1;
            if ((int) $sb['maxno'] < $nrenbn) {
                throw new \App\Exceptions\KikanMessageException('採番エラー', "採番が最大値を超えました。\n管理者へ連絡してください。", 500);
            }
            $siyouy = trim((string) $sb['siyouy']);
            if (! ctype_digit($siyouy) || strlen($siyouy) < 4) {
                throw new \App\Exceptions\KikanMessageException('採番エラー', "採番管理マスターの年度が正しくありません\n管理者へ連絡してください。", 500);
            }
            $nnendo = (int) substr($siyouy, 2, 2);

            // 振り分け（現行 FuncNyukinDataSet）
            $orig = null;
            if ($gokkin < 0 && $torkbn !== 0) {
                $sp = explode('-', trim($biko));
                if (count($sp) >= 2 && ctype_digit($sp[0]) && ctype_digit($sp[1])) {
                    $orig = $this->repo->nyukin((int) $sp[0], (int) $sp[1]);
                }
            }
            $chos = $gokkin >= 0 ? $this->repo->meisaiChos($ynendo, $yrenbn, $seieda) : ['ae' => 0, 'bf' => 0, 'cg' => 0, 'dh' => 0];
            $o = NyukinFuriwake::calc($s, $chos, $gokkin, $torkbn, $orig);
            $unyo = $this->master->unyojyoken();
            if ($unyo === null) {
                throw new \App\Exceptions\KikanMessageException('入金入力', '運用条件が読めません。', 500);
            }
            $seisyu = trim((string) $s['seisyu']);
            $kakymd = $kakutei ? (int) ($v['kakymd'] ?? 0) : 0;
            $row = $o + [
                'nnendo' => $nnendo, 'nrenbn' => $nrenbn, 'snendo' => $ynendo, 'srenbn' => $yrenbn, 'seieda' => $seieda,
                'nyukbn' => 0, 'nyuho' => (int) $nyuho === 0 ? 0 : 1, 'nyukoz' => $nyukoz ?? 0, 'nyuymd' => (int) $v['nyuymd'],
                'denkin' => 0, 'azukin' => 0, 'gokkin' => $gokkin,
                'zandak' => ((int) $s['gokeis'] - (int) $s['gokein']) - $gokkin,
                'ryosyu' => 0, 'ryono' => 0, 'ryoeda' => 0, 'kincd' => '', 'kinnm' => '', 'sitecd' => '', 'sitenm' => '', 'kousyb' => 0, 'kouno' => 0, 'koukn' => '',
                'syorib' => $today, 'kakflg' => $kakutei ? 2 : 0, 'kakymd' => $kakymd, 'keiflg' => 0, 'keijob' => 0, 'kanmeb' => 0,
                'rewymd' => $today, 'entymd' => $today, 'henkbn' => '0', 'biko' => $biko, 'chukbn' => '', 'chuymd' => '0', 'chutim' => '0',
                'seikbn' => (int) $s['seikbn'], 'zei' => NyukinFuriwake::zei($unyo, $k, $seisyu), 'azukbn' => 0,
                'torkbn' => $torkbn, 'jyoyano' => self::valInt($jyoyanoTxt), 'syozei' => NyukinFuriwake::syozei($gokkin),
            ];
            $this->repo->saibanNyunoUpdate($nrenbn, $today);
            $this->repo->nyukinInsert($row);
            $this->repo->kyotuAddNyukin($ynendo, $yrenbn, $gokkin, $today);
            $gokein = (int) $s['gokein'] + $gokkin;
            $this->repo->seikyuUpdateNyukin([
                'snendo' => $ynendo, 'srenbn' => $yrenbn, 'seieda' => $seieda,
                'sisetn' => (int) $s['sisetn'] + $o['siskin'], 'syosin' => (int) $s['syosin'] + $o['syokin'], 'bihinn' => (int) $s['bihinn'] + $o['bihkin'],
                'rein' => (int) $s['rein'] + $o['reikin'], 'sonotn' => (int) $s['sonotn'] + $o['takin'], 'ssrn' => (int) $s['ssrn'] + $o['sazukin'],
                'gokein' => $gokein, 'nyusta' => NyukinFuriwake::nyusta((int) $s['gokeis'], $gokein), 'rewymd' => $today,
            ]);
            // 確定処理日を指定したとき：異動情報（還付請求へのマイナスの入金は除く。2018.02.05[931]）
            if ($kakutei && ! ((int) $s['seikbn'] === 1 && $gokkin < 0)) {
                $this->repo->idojyohounkInsert([
                    'entymd' => $today, 'enttim' => (int) $now->format('His'), 'title' => '確定処理日指定登録', 'kakymd' => $kakymd,
                    'seikyuno' => sprintf('%02d%05d%02d', $ynendo, $yrenbn, $seieda), 'sumi' => 0,
                ]);
            }

            // 入金充当：充当した預り金を消す（現行は入金の登録とは別に消す。Web 版は同じトランザクションで消す）
            if ($kind === 'add' && $juto !== '') {
                $this->repo->azukinDelete(self::valInt(substr($juto, 0, 2)), self::valInt(substr($juto, 2)));
            }

            return sprintf('%02d-%06d', $nnendo, $nrenbn);
        });

        // 現行は現金の入金のあと領収書を自動で印刷する（区切り5）。Web 版は画面から印刷の画面を開く（ryosyu を返す）
        $ryosyu = $kind === 'add' && (int) $nyuho === 0;

        return response()->json(['nno' => $nno, 'messages' => [], 'ryosyu' => $ryosyu]);
    }

    /** 取消理由の更新（現行 btnNyukinUPD_Click → FuncNyukinUpdate） */
    public function nyukinTkriyu(Request $request): JsonResponse
    {
        $v = $request->validate(['nno' => ['required', 'string', 'max:20'], 'torkbn' => ['required', 'integer'], 'jyoyano' => ['nullable', 'string', 'max:20']]);
        $jyoyano = trim((string) ($v['jyoyano'] ?? ''));
        if ($this->repo->codeName('TORIYU', (string) $v['torkbn']) === '充当' && $jyoyano === '') {
            return $this->msg('入金入力', '取消理由が「充当」の場合は充当先予約番号を入力してください', 422);
        }
        $sp = explode('-', $v['nno']);
        $this->repo->tx(\App\Exceptions\DbException::UPDATE, function () use ($sp, $v, $jyoyano) {
            $this->repo->nyukinUpdateTKriyu(self::valInt($sp[0]), self::valInt($sp[1] ?? '0'), (int) $v['torkbn'], self::valInt($jyoyano));
        });

        return response()->json(['messages' => []]);
    }

    /**
     * 入金履歴（現行 FormNyuukinrireki・「複数入金あり」）：その請求の入金を入金番号の順に
     *
     * 入金種別・状態の決め方は現行の FormNyuukinrireki_Load・FuncNyusyuGet のまま（請求残高フラグは行をまたいで持ち越す）。
     * 現行は画面の請求額（料金情報検索結果の請求金額）を使う。Web 版は同じ値（請求の gokeis）を DB から読む。
     * 2026-12-03 古屋さん依頼「お金：No.23 請求情報の残り（入金履歴）」
     */
    public function nyukinRireki(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:20']]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $s = $this->repo->seikyu(intdiv($seino, 100000), $seino % 100000, $seieda);
        if ($s === null) {
            return $this->msg('入金履歴', '請求データがありません。', 404);
        }
        $list = $this->repo->nyukinList(intdiv($seino, 100000), $seino % 100000, $seieda);
        $kanpu = (int) $s['seikbn'] !== 0;
        $seigaku = (int) $s['gokeis'];
        $koz = array_column($this->repo->codeList('NYUKOZ'), 'nihong', 'cd');
        $tor = array_column($this->repo->codeList('TORIYU'), 'nihong', 'cd');
        $zanflg = false;
        $rows = [];
        foreach ($list as $n) {
            $gokkin = (int) $n['gokkin'];
            $zandak = (int) $n['zandak'];
            $torkbn = (int) ($n['torkbn'] ?? 0);
            // 入金種別（現行 FuncNyusyuGet）
            if (! $kanpu) {
                if ($gokkin >= 0) {
                    if ($zandak === 0) {
                        $nyusyu = $zanflg ? self::NYUSYU[$seigaku === $gokkin ? 0 : 2] : ($torkbn === 0 ? self::NYUSYU[0] : '取消');
                    } else {
                        $nyusyu = self::NYUSYU[1];
                        $zanflg = true;
                    }
                } else {
                    $nyusyu = self::NYUSYU[3];
                    $zanflg = -$gokkin !== $zandak;
                }
            } elseif ($gokkin >= 0) {
                $nyusyu = self::NYUSYU[3];
                $zanflg = $gokkin !== $zandak;
            } else {
                $nyusyu = self::NYUSYU[4];
            }
            // 状態（現行 FormNyuukinrireki_Load）
            if (! $kanpu) {
                if ($gokkin <= 0) {
                    $sta = $zandak === $seigaku ? 0 : 1;
                } else {
                    $sta = $seigaku > $gokkin ? 1 : ($seigaku < $gokkin ? 2 : 3);
                }
                if ($zandak === 0) {
                    $sta = 3;
                }
            } else {
                $sta = $gokkin > 0 ? 0 : ($gokkin === $seigaku ? 3 : 1);
            }
            $jyoyano = (int) ($n['jyoyano'] ?? 0);
            $rows[] = [
                'syorib' => (int) $n['syorib'],
                'no' => sprintf('%02d-%06d', $n['nnendo'], $n['nrenbn']),
                'nyusyu' => $nyusyu,
                'nyuho' => self::NYUHO[(int) $n['nyuho']] ?? '',
                // 現金は空。振込はコードが合う口座名（2020-08-27 の対応）
                'nyukoz' => (int) $n['nyuho'] === 0 ? '' : (string) ($koz[(string) $n['nyukoz']] ?? ''),
                'nyuymd' => (int) $n['nyuymd'],
                'gokkin' => $gokkin,
                'zandak' => $zandak,
                'sta' => self::NYUSTA[$sta],
                'torkbn' => (string) ($tor[(string) $torkbn] ?? ''),
                'jyoyano' => $jyoyano === 0 ? '' : str_pad((string) $jyoyano, 7, '0', STR_PAD_LEFT),
                'biko' => (string) ($n['biko'] ?? ''),
            ];
        }

        return response()->json(['bunkbn' => (int) $s['bunkbn'], 'rows' => $rows]);
    }

    /** 入金番号を選び直したとき（現行 FuncNyukinChangeDisp） */
    public function nyukin(Request $request): JsonResponse
    {
        $v = $request->validate(['nno' => ['required', 'string', 'max:20']]);
        $sp = explode('-', $v['nno']);
        $n = $this->repo->nyukin(self::valInt($sp[0]), self::valInt($sp[1] ?? '0'));
        if ($n === null) {
            return response()->json(['nyukin' => null]);
        }

        return response()->json(['nyukin' => self::nyukinFields($n)]);
    }

    /** 削除情報表示（現行 btnDelDisp_Click）：請求履歴の一覧 */
    public function rireki(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:20']]);
        $yoyano = self::valInt($v['yoyano']);
        if ($yoyano <= 100000) {
            return $this->msg(self::TITLE, '請求番号がありません。', 404);
        }
        $list = $this->repo->rirekiList(intdiv($yoyano, 100000), $yoyano % 100000);
        if ($list === []) {
            return $this->msg(self::TITLE, '請求履歴がありません。', 404);
        }
        // 現行：最新入金日・入金方法・入金処理日は 0（空）、合計は出さない
        $rows = array_map(fn ($s) => $this->resultRow($s), $list);

        return response()->json(['rows' => $rows]);
    }

    /** 削除情報照会（現行 FormSeikyuSakujyo） */
    public function rirekiDetail(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:20']]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $ynendo = intdiv($seino, 100000);
        $yrenbn = $seino % 100000;
        $r = $this->repo->rireki($ynendo, $yrenbn, $seieda);
        if ($r === null) {
            return $this->msg('削除済請求情報', '請求データエラーです。', 404);
        }
        $kyotu = $this->repo->kyotu($ynendo, $yrenbn);
        if ($kyotu === null) {
            return $this->msg('削除済請求情報', '予約共通データエラーです。', 404);
        }
        $gokeis = (int) $r['gokeis'];

        return response()->json([
            'seino'    => sprintf('%02d%05d-%02d', $r['snendo'], $r['srenbn'], $r['seieda']),
            'hakosu'   => (int) $r['hakosu'],
            'rewymd'   => (int) $r['rewymd'],
            // 削除者の名前（OPECD。担当者コードを5桁にして引く。現行どおり）
            'deltannm' => $this->repo->codeName('OPECD', str_pad(trim((string) ($r['deltan'] ?? '')), 5, '0', STR_PAD_LEFT)) ?? '',
            'seikj'    => (string) $r['seikj'], 'seikn' => (string) $r['seikn'], 'seipst' => (string) $r['seipst'],
            'addr1'    => (string) $r['addr1'], 'addr2' => (string) $r['addr2'], 'addr3' => (string) $r['addr3'], 'addr4' => (string) $r['addr4'],
            'seisyunm' => $this->seisyuName((string) $r['seisyu']),
            'seikbnnm' => self::SEIKBN[(int) $r['seikbn']] ?? '',
            'seikyb'   => (int) $r['seikyb'], 'nouki' => (int) $r['nouki'],
            'gokeir'   => (int) $r['gokeir'], 'seigaku' => (int) $r['seigaku'], 'kabusk' => (int) $r['kabusk'],
            'kongos'   => (int) $r['kongos'], 'azuzan' => (int) $r['azuzan'],
            'sftng'    => trim((string) $r['seisyu']) === 'S' ? (int) $kyotu['sftng'] : 0,
            'konkas'   => $gokeis >= 0 ? $gokeis : 0,
            'konkak'   => $gokeis >= 0 ? 0 : $gokeis,
            'sisetr'   => (int) $r['sisetr'], 'syosir' => (int) $r['syosir'], 'reir' => (int) $r['reir'],
            'bihinr'   => (int) $r['bihinr'], 'ssryor' => (int) $r['ssryor'], 'bunsei' => (int) $r['bunsei'],
        ]);
    }

    // ── 区切り2：請求書の修正・削除（2026-12-02 古屋さん依頼「No.23 請求情報 区切り2」）

    /**
     * 請求書削除の前のチェック（現行 btnSdelete_Click の前半：FuncSeikyuDeleteCheck・FuncSeikyuBunkatuCheck）
     *   収入確定済なら止める。分割の子の請求なら何もしない（現行どおり、メッセージも出ない）。
     *   削除できるなら確認の文言を返す。
     */
    public function deleteCheck(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:20']]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $ynendo = intdiv($seino, 100000);
        $yrenbn = $seino % 100000;
        $k = $this->repo->kyotu($ynendo, $yrenbn);
        if ($k === null || (int) $k['kakflg'] === 2) {
            return $this->msg('請求書削除', '収入確定が終わっているため請求書の削除はできません。', 409);
        }
        [$bunFlag, $delFlag] = self::bunkatuCheck($this->repo->seikyuList($ynendo, $yrenbn), $seieda);
        if (! $delFlag) {
            return response()->json(['ok' => false]);
        }
        $message = "請求書を削除します。\n\n" . ($bunFlag ? "分割請求された全てのデータが削除されます。\n" : '') . "削除すると元には戻せません。\n\nよろしいですか？";

        return response()->json(['ok' => true, 'bunFlag' => $bunFlag, 'message' => $message]);
    }

    /**
     * 請求書削除（現行 btnSdelete_Click の後半 → f_seikyuDAO.DeleteSeikyuMain）
     *   分割があれば、あとの枝番の分割の請求（同じ請求種類）も消す。
     *   明細と請求は履歴へ写してから消し、予約共通の請求済額＝残りの請求の合計、請求状態＝前の請求の種類にする。
     */
    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:20']]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $ynendo = intdiv($seino, 100000);
        $yrenbn = $seino % 100000;
        $deltan = (string) $request->session()->get('login_id', '');

        $this->repo->tx(\App\Exceptions\DbException::DELETE, function () use ($ynendo, $yrenbn, $seieda, $deltan) {
            $k = $this->repo->kyotu($ynendo, $yrenbn);
            if ($k === null || (int) $k['kakflg'] === 2) {
                throw new \App\Exceptions\KikanMessageException('請求書削除', '収入確定が終わっているため請求書の削除はできません。', 409);
            }
            $list = $this->repo->seikyuList($ynendo, $yrenbn);
            [$bunFlag, $delFlag] = self::bunkatuCheck($list, $seieda);
            $parent = $this->repo->seikyuForUpdate($ynendo, $yrenbn, $seieda);
            if (! $delFlag || $parent === null) {
                throw new \App\Exceptions\KikanMessageException('請求書削除', '請求データの削除中にエラーが発生し、削除できませんでした。', 409);
            }
            // 消す請求：選んだ請求と、分割があればあとの枝番の分割の請求（同じ請求種類）。現行 FuncF_SEIKYU_READLIST2
            $targets = [[(int) $parent['seieda'], false]];
            if ($bunFlag) {
                foreach ($list as $s) {
                    if ((int) $s['seieda'] > $seieda && (int) $s['bunkbn'] === 1 && trim((string) $s['seisyu']) === trim((string) $parent['seisyu'])) {
                        $targets[] = [(int) $s['seieda'], true];
                    }
                }
            }
            // 前回請求種類（現行 FuncBeforeSeisyuGet。消す前の一覧で求める）
            $seiinf = self::beforeSeisyu($list, $seieda);

            foreach ($targets as [$eda]) {
                $this->repo->meisaiToRireki($ynendo, $yrenbn, $eda);
            }
            foreach ($targets as [$eda]) {
                $this->repo->meisaiDelete($ynendo, $yrenbn, $eda);
            }
            foreach ($targets as [$eda, $child]) {
                $this->repo->seikyuToRireki($ynendo, $yrenbn, $eda, $deltan, $child);
            }
            foreach ($targets as [$eda]) {
                $this->repo->seikyuDelete($ynendo, $yrenbn, $eda);
            }
            $this->repo->kyotuUpdateSeiinf($ynendo, $yrenbn, $this->repo->seisum($ynendo, $yrenbn), $seiinf);
        });

        return response()->json(['messages' => [['title' => '請求書削除', 'message' => '削除しました。']]]);
    }

    /**
     * 請求情報修正の登録（現行 btnSregist_Click の更新：FuncIdorirekiSyori → f_seikyuDAO.UpdateSeikyu）
     *   請求者名を変えて、最新の入金が確定済（確定日あり）なら、異動情報「請求者名変更」を足す。
     *   現行どおり、修正では登録のチェック（納期と請求日の前後など）はしない。
     */
    public function update(Request $request): JsonResponse
    {
        $v = $request->validate([
            'seino' => ['required', 'string', 'max:20'],
            'seikj' => ['nullable', 'string', 'max:200'], 'seikn' => ['nullable', 'string', 'max:200'],
            'seitel' => ['nullable', 'string', 'max:50'], 'seipst' => ['nullable', 'string', 'max:20'],
            'addr1' => ['nullable', 'string', 'max:200'], 'addr2' => ['nullable', 'string', 'max:200'],
            'addr3' => ['nullable', 'string', 'max:200'], 'addr4' => ['nullable', 'string', 'max:200'],
            'seikyb' => ['required', 'integer'], 'nouki' => ['required', 'integer'],
        ]);
        [$seino, $seieda] = self::splitSeino($v['seino']);
        $ynendo = intdiv($seino, 100000);
        $yrenbn = $seino % 100000;
        $s = fn (string $k) => (string) ($v[$k] ?? '');

        $this->repo->tx(\App\Exceptions\DbException::UPDATE, function () use ($ynendo, $yrenbn, $seieda, $v, $s) {
            $old = $this->repo->seikyuForUpdate($ynendo, $yrenbn, $seieda);
            if ($old === null) {
                throw new \App\Exceptions\KikanMessageException('請求書更新', '請求データの更新中にエラーが発生し、更新できませんでした。', 404);
            }
            $now = now();
            if (trim($s('seikj')) !== trim((string) $old['seikj'])) {
                $list = $this->repo->nyukinList($ynendo, $yrenbn, $seieda);
                $last = $list === [] ? null : $list[count($list) - 1];
                if ($last !== null && (int) $last['kakymd'] !== 0 && (int) $last['kakflg'] === 2) {
                    $this->repo->idojyohounkInsert([
                        'entymd' => (int) $now->format('Ymd'), 'enttim' => (int) $now->format('His'), 'title' => '請求者名変更',
                        'kakymd' => (int) $last['kakymd'], 'seikyuno' => sprintf('%02d%05d%02d', $ynendo, $yrenbn, $seieda), 'sumi' => 0,
                    ]);
                }
            }
            $this->repo->updateSeikyusaki([
                'snendo' => $ynendo, 'srenbn' => $yrenbn, 'seieda' => $seieda,
                'seikj' => $s('seikj'), 'seikn' => $s('seikn'), 'seitel' => $s('seitel'), 'seipst' => $s('seipst'),
                'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'),
                'seikyb' => (int) $v['seikyb'], 'nouki' => (int) $v['nouki'], 'rewymd' => (int) $now->format('Ymd'),
            ]);
        });

        return response()->json(['messages' => [['title' => '請求書更新', 'message' => '更新しました。']]]);
    }

    // ── 区切り2b：請求書作成（2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b」）

    /** 市負担の請求者（現行 cmbSKseisyu_SelectedValueChanged で入れる固定の文字） */
    private const SFTN_SEIKYUSAKI = ['seikj' => '浜松市（軽減負担）', 'seikn' => 'ハママツシ（ケイゲンフタン）', 'seitel' => '', 'seipst' => '430-8652',
        'addr1' => '静岡県', 'addr2' => '浜松市中区', 'addr3' => '元城町１０３-２', 'addr4' => ''];

    /**
     * 請求書作成を押したとき（現行 btnScreate_Click）：請求先住所 No.（予約共通の seijno）の請求先を入れる
     */
    public function createInit(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:20']]);
        $yoyano = self::valInt($v['yoyano']);
        $k = $this->repo->kyotu(intdiv($yoyano, 100000), $yoyano % 100000);
        $no = $k === null ? 1 : (int) ($k['seijno'] ?? 0);
        $j = $k === null ? null : $this->repo->seikyuj((string) $k['kokcd'], $no);
        $empty = ['seikj' => '', 'seikn' => '', 'seitel' => '', 'seipst' => '', 'addr1' => '', 'addr2' => '', 'addr3' => '', 'addr4' => ''];
        if ($j === null) {
            return response()->json(['seikyusaki' => $empty, 'today' => (int) now()->format('Ymd')]);
        }
        if (trim((string) $j['delflg']) !== '0') {
            return response()->json([
                'seikyusaki' => $empty, 'today' => (int) now()->format('Ymd'),
                'messages' => [['title' => '請求書作成', 'message' => "請求先情報が非表示設定となっているため初期セット出来ませんでした。\n請求先選択を行うか請求先情報を手入力してください。"]],
            ]);
        }

        return response()->json([
            'seikyusaki' => [
                'seikj' => (string) $j['seikj'], 'seikn' => (string) $j['seikn'], 'seitel' => (string) $j['seitel'], 'seipst' => (string) $j['kokpst'],
                'addr1' => (string) $j['addr1'], 'addr2' => (string) $j['addr2'], 'addr3' => (string) $j['addr3'], 'addr4' => (string) $j['addr4'],
            ],
            'today' => (int) now()->format('Ymd'),
        ]);
    }

    /**
     * 請求種類・請求区分を選んだとき（現行 cmbSKseisyu_SelectedValueChanged → SubSeikyuKingakuCalc）
     *   画面の金額と納期（請求日は現行どおり今日の日付で計算）。市負担なら請求者を市にする。
     */
    public function calc(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:20'], 'seisyu' => ['required', 'string', 'max:1'], 'seikbn' => ['required', 'integer']]);
        $yoyano = self::valInt($v['yoyano']);
        $c = $this->calcFor($yoyano, $v['seisyu'], (int) $v['seikbn']);
        if ($c === null) {
            return $this->msg('請求入力', '予約データがありません。', 404);
        }
        [$k, $calc] = $c;
        $today = (int) now()->format('Ymd');

        return response()->json([
            'disp' => $calc['disp'],
            'nouki' => SeikyuSakusei::nouki((int) $k['staymd'], (int) $k['endymd'], $today, $v['seisyu']),
            'seikyusaki' => $v['seisyu'] === 'C' ? self::SFTN_SEIKYUSAKI : null,
            // 2017.11.07 [863] 今回還付額が 0 でなければ請求区分を「還付」にする
            'seikbn' => $calc['disp']['konkak'] === 0 ? 0 : 1,
        ]);
    }

    /** 同じ種類の請求があるか（現行 btnSregist：「○○は請求済ですが、登録しますか？」） */
    public function createCheck(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:20'], 'seisyu' => ['required', 'string', 'max:1']]);
        $yoyano = self::valInt($v['yoyano']);

        return response()->json(['exists' => $this->repo->hasSeisyu(intdiv($yoyano, 100000), $yoyano % 100000, $v['seisyu'])]);
    }

    /**
     * 請求書の登録（現行 btnSregist_Click の作成：TourokuErrorCheck → FuncAddSeikyuShori → InsertSeikyuMain）
     *   請求・請求明細を追加し、予約共通の請求済額・請求状態を書く。予約詳細は、現行は読んだ値をそのまま書き戻すだけなので書かない。
     */
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:20'], 'seisyu' => ['nullable', 'string', 'max:1'], 'seikbn' => ['nullable', 'integer'],
            'seikj' => ['nullable', 'string', 'max:200'], 'seikn' => ['nullable', 'string', 'max:200'], 'seitel' => ['nullable', 'string', 'max:50'],
            'seipst' => ['nullable', 'string', 'max:20'], 'addr1' => ['nullable', 'string', 'max:200'], 'addr2' => ['nullable', 'string', 'max:200'],
            'addr3' => ['nullable', 'string', 'max:200'], 'addr4' => ['nullable', 'string', 'max:200'],
            'seikyb' => ['required', 'integer'], 'nouki' => ['required', 'integer'],
        ]);
        $yoyano = self::valInt($v['yoyano']);
        $ynendo = intdiv($yoyano, 100000);
        $yrenbn = $yoyano % 100000;
        $seisyu = (string) ($v['seisyu'] ?? '');
        $seikbn = $v['seikbn'] === null ? -1 : (int) $v['seikbn'];
        $s = fn (string $key) => (string) ($v[$key] ?? '');

        // 現行の順番（チェック → 「登録します。よろしいですか？」→ 登録）のため、チェックだけを先に呼べるようにする
        if ($request->boolean('checkOnly')) {
            $c = $this->calcFor($yoyano, $seisyu === '' ? '3' : $seisyu, max(0, $seikbn));
            if ($c === null) {
                return $this->msg('請求書登録', '請求データの登録中にエラーが発生し、登録できませんでした。', 404);
            }
            $this->tourokuErrorCheck($c[0], $seisyu, $seikbn, $c[1]['disp'], (int) $v['seikyb'], (int) $v['nouki']);

            return response()->json(['ok' => true, 'exists' => $seisyu !== '' && $this->repo->hasSeisyu($ynendo, $yrenbn, $seisyu)]);
        }

        $result = $this->repo->tx(\App\Exceptions\DbException::INSERT, function () use ($ynendo, $yrenbn, $seisyu, $seikbn, $v, $s) {
            $c = $this->calcFor($ynendo * 100000 + $yrenbn, $seisyu === '' ? '3' : $seisyu, max(0, $seikbn));
            if ($c === null) {
                throw new \App\Exceptions\KikanMessageException('請求書登録', '請求データの登録中にエラーが発生し、登録できませんでした。', 404);
            }
            [$k, $calc, $syosai] = $c;
            $this->tourokuErrorCheck($k, $seisyu, $seikbn, $calc['disp'], (int) $v['seikyb'], (int) $v['nouki']);

            $today = (int) now()->format('Ymd');
            $svc = new SeikyuSakusei();
            $built = $svc->row($seisyu, $seikbn, $calc, $k, (int) $v['seikyb'], (int) $v['nouki'], $today);
            $eda = $this->repo->maxEda($ynendo, $yrenbn) + 1;
            $row = $built['row'] + [
                'snendo' => $ynendo, 'srenbn' => $yrenbn, 'seieda' => $eda,
                'seikj' => $s('seikj'), 'seikn' => $s('seikn'), 'seipst' => $s('seipst'),
                'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'), 'seitel' => $s('seitel'),
            ];
            $this->repo->seikyuInsert($row);
            $meisai = (new SeikyuMeisaiBuilder($this->src->sources()))->build($seisyu, $k, $syosai, $today);
            foreach ($meisai as $m) {
                $this->repo->meisaiInsert($m + ['snendo' => $ynendo, 'srenbn' => $yrenbn, 'seieda' => $eda]);
            }
            $this->repo->kyotuUpdateSeiinf($ynendo, $yrenbn, $built['seisum'], $seisyu);

            return ['eda' => $eda, 'row' => $row, 'konkas' => $calc['disp']['konkas'], 'kyotu' => $k];
        });

        $messages = [['title' => '請求書登録', 'message' => '登録しました。']];
        // 2017.08.07 精算でサポートサービス料があり、施設基準の請求額がマイナスになったとき
        $row = $result['row'];
        $ssryoDisp = ($seisyu === 'S' && $row['gokeis'] < 0 && $row['ssryo'] > 0) ? 0 : $row['ssryo'];
        $kijunsDisp = $row['gokeis'] < 0 ? $row['gokeis'] : $row['kijuns'];
        if ($seisyu === 'S' && (int) $result['kyotu']['ssryo'] > 0 && $result['konkas'] > 0 && $result['konkas'] < $ssryoDisp && $kijunsDisp < 0) {
            $messages[] = ['title' => '請求書作成', 'message' => '３割・７割または全額請求書の修正が必要な場合があるので確認してください。'];
        }

        return response()->json(['messages' => $messages, 'seino' => sprintf('%02d%05d-%02d', $ynendo, $yrenbn, $result['eda'])]);
    }

    /**
     * 計算に要るものを読んで SeikyuSakusei::calc を呼ぶ
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: list<array<string, mixed>>}|null
     */
    private function calcFor(int $yoyano, string $seisyu, int $seikbn): ?array
    {
        $y = intdiv($yoyano, 100000);
        $r = $yoyano % 100000;
        $k = $this->repo->kyotu($y, $r);
        if ($k === null) {
            return null;
        }
        $syosai = $this->src->syosaiList($y, $r);
        $calc = (new SeikyuSakusei())->calc($seisyu, $seikbn, $k, $syosai, $this->repo->seikyuList($y, $r), $this->repo->sumSftn($y, $r),
            fn (string $sc, string $hc) => $this->master->heyashiyoryo($sc, $hc));

        return [$k, $calc, $syosai];
    }

    /**
     * 現行 TourokuErrorCheck（作成のとき）。文言・順番は現行どおり。止めるときは KikanMessageException
     *
     * @param array<string, mixed> $k
     * @param array<string, int>   $disp 画面の金額（calc の disp）
     */
    private function tourokuErrorCheck(array $k, string $seisyu, int $seikbn, array $disp, int $seikyb, int $nouki): void
    {
        $stop = static function (string $m): never {
            throw new \App\Exceptions\KikanMessageException('請求入力', $m, 422);
        };
        $sta = (int) $k['staymd'];
        if (! checkdate(intdiv($sta, 100) % 100, $sta % 100, intdiv($sta, 10000))) {
            $stop('使用開始日が日付に変換できません');
        }
        $konkas = $disp['konkas'];
        $konkak = $disp['konkak'];
        $azuzan = $disp['azuzan'];
        if ($nouki < $seikyb) {
            $stop('納期が請求日より前になっています');
        }
        foreach ([[$seikyb, '請求日に休館日が指定されています。'], [$nouki, '納期日に休館日が指定されています。']] as [$ymd, $m]) {
            $h = HanteiService::syukubi($this->repo->calendar('97', intdiv($ymd, 100)), '97', $ymd);
            if ($h['DAYKBN'] === 3) {
                $stop($m);
            }
        }
        if ($seikbn < 0) {
            $stop('請求区分が選択されていません');
        }
        if ($seisyu === '') {
            $stop('請求種類が選択されていません');
        }
        $saiji = (int) $k['saiji'];
        $seiinf = trim((string) $k['seiinf']);
        $tekiflg = (int) $k['tekiflg'];
        if ($saiji !== 1 && $saiji !== 2 && $seisyu === '3') {
            $stop('催事規模「1」「2」以外で３割請求が指定されています');
        }
        switch ($seisyu) {
            case '3':
                if ($seiinf !== '' && $seiinf !== '3') {
                    $stop('３割請求できない請求状態です');
                }
                if ($seiinf === '3' && $konkas === 0 && $konkak === 0) {
                    $stop('３割請求書は作成済で今回請求が「0円」です');
                }
                break;
            case '7':
                if ($seiinf !== '3' && $seiinf !== '7') {
                    $stop('７割請求できない請求状態です');
                }
                if ($seiinf === '7' && $konkas === 0 && $konkak === 0) {
                    $stop('７割請求書は作成済で今回請求が「0円」です');
                }
                break;
            case 'Z':
                if ($seiinf !== '' && $seiinf !== 'Z') {
                    $stop('全額請求できない請求状態です');
                }
                if ($seiinf === 'Z' && $konkas === 0 && $konkak === 0) {
                    $stop('全額請求書は作成済で今回請求が「0円」です');
                }
                break;
            case 'C':
                if ($seiinf === 'S') {
                    $stop('市負担請求できない請求状態です');
                }
                if ($tekiflg !== 1) {
                    $stop('市負担請求できない予約です');
                }
                if ($seiinf === 'C' && $konkas === 0 && $konkak === 0) {
                    $stop('市負担請求は作成済で今回請求は「0円」です');
                }
                break;
            case 'S':
                if ($seiinf === 'S') {
                    $dankai = trim((string) $k['dankai']);
                    if ($dankai !== '5' && $dankai !== '7' && (int) $k['gokeir'] === (int) $k['seisum']) {
                        $stop('精算請求できない請求状態です');
                    }
                    if ($konkas === 0 && $konkak === 0) {
                        $stop('精算請求書は作成済で今回請求が「0円」です');
                    }
                } else {
                    if ($tekiflg === 1 && ! ($seiinf === 'C' || $seiinf === 'Z')) {
                        $stop('精算請求できない請求状態です');
                    }
                    // 市負担額がすべて請求済でない（現行：予約使用料の市負担額と請求済市負担額の文字を比べる）
                    if ($tekiflg === 1 && (int) $k['sftng'] !== $disp['sftng']) {
                        $stop('精算請求できない請求状態です');
                    }
                }
                break;
        }
        // 還付額のチェック（現行：還付区分は請求区分と同じ）
        if ($seikbn === 0) {
            // 請求区分が通常なら還付区分は「非」なので、ここで止まることはない（現行どおり）
        } elseif ($konkak >= 0) {
            $stop('今回還付額が正しくありません');
        }
        if (in_array($seisyu, ['3', '7', 'Z'], true) && (int) $k['kounou'] === 1) {
            $stop('後納で市負担または精算請求以外が指定されています');
        }
        if ($tekiflg === 1 && $seiinf !== '' && $seiinf !== 'C' && $seisyu === 'S') {
            $stop('精算請求できない請求状態です');
        }
    }

    /**
     * 現行 FuncSeikyuBunkatuCheck：[分割あり, 削除できる]
     *
     * @param list<array<string, mixed>> $list 予約の請求（枝番の順）
     * @return array{0:bool,1:bool}
     */
    public static function bunkatuCheck(array $list, int $seieda): array
    {
        $pos = -1;
        foreach ($list as $i => $s) {
            if ((int) $s['seieda'] === $seieda) {
                $pos = $i;
                break;
            }
        }
        if ($pos < 0) {
            return [false, false];
        }
        $p = $list[$pos];
        if ((int) $p['bunkbn'] !== 0) {
            return [true, false]; // 分割の子
        }
        $bun = false;
        for ($i = $pos; $i < count($list); $i++) {
            if ((int) $list[$i]['bunkbn'] === 1 && trim((string) $list[$i]['seisyu']) === trim((string) $p['seisyu'])) {
                $bun = true;
            }
        }

        return [$bun, true];
    }

    /**
     * 現行 FuncBeforeSeisyuGet：その請求より前の、分割でない請求の種類（なければ空）
     *
     * @param list<array<string, mixed>> $list
     */
    public static function beforeSeisyu(array $list, int $seieda): string
    {
        if (count($list) <= 1) {
            return '';
        }
        $idx = -1;
        foreach ($list as $i => $s) {
            if ((int) $s['seieda'] === $seieda) {
                $idx = $i;
                break;
            }
        }
        for ($i = $idx - 1; $i >= 0; $i--) {
            if ((int) $list[$i]['bunkbn'] === 0) {
                return trim((string) $list[$i]['seisyu']);
            }
        }

        return '';
    }

    /**
     * 編集中の印（現行 FuncDispchkCheck）
     *   前の自分の印を消し、ほかの人が同じ予約を開いていればその名前を返す。いなければ自分の印を書く。
     *   書き込み停止中（本物の DB）は印を書かず、読むだけ。
     */
    public function lock(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['nullable', 'string', 'max:20']]);
        $this->release($request);
        $yoyano = self::valInt((string) ($v['yoyano'] ?? ''));
        if ($yoyano === 0) {
            return response()->json(['editName' => '']);
        }
        $now = now();
        $cutoff = (int) $now->copy()->subHours(self::LOCK_HOURS)->format('YmdHis');
        $other = $this->repo->dispchkOther($yoyano, $cutoff);
        if ($other !== null) {
            return response()->json(['editName' => trim($other)]);
        }
        $f = [
            'entymd'    => (int) $now->format('Ymd'),
            'enttim'    => (int) $now->format('His'),
            'loginid'   => self::valInt((string) $request->session()->get('login_id', '0')),
            'loginname' => (string) $request->session()->get('login_name', ''),
            'yoybn'     => $yoyano,
        ];
        try {
            $this->repo->dispchkInsert($f);
            $request->session()->put(self::SESSION_LOCK, $f);
        } catch (WriteDisabledException) {
            // 本物の DB では印を書かない（読むだけ）
        }

        return response()->json(['editName' => '']);
    }

    public function unlock(Request $request): JsonResponse
    {
        $this->release($request);

        return response()->json(['ok' => true]);
    }

    private function release(Request $request): void
    {
        $f = $request->session()->pull(self::SESSION_LOCK);
        if (! is_array($f)) {
            return;
        }
        try {
            $this->repo->dispchkDelete(['entymd' => $f['entymd'], 'enttim' => $f['enttim'], 'loginid' => $f['loginid'], 'yoybn' => $f['yoybn']]);
        } catch (WriteDisabledException) {
        }
    }

    // ── 表示用の組み立て

    /** 料金情報検索結果の1行（現行 udtRyokinInfoSerchResultFields。入金は withNyukin で足す） */
    private function resultRow(array $s): array
    {
        return [
            'seisyu' => trim((string) $s['seisyu']),
            'seisyunm' => $this->seisyuName((string) $s['seisyu']),
            'seikbn' => (int) $s['seikbn'],
            'bunkbn' => (int) $s['bunkbn'],
            'seino' => self::seinoStr((int) $s['snendo'], (int) $s['srenbn'], (int) $s['seieda']),
            'seikj' => trim((string) $s['seikj']),
            'gokeis' => (int) $s['gokeis'],
            'seikyb' => (int) $s['seikyb'],
            'nouki' => (int) $s['nouki'],
            'gokein' => (int) $s['gokein'],
            'nyuymd' => 0,
            'nyuho' => 0,
            'nyusta' => (int) $s['nyusta'],
            'syorib' => 0,
        ];
    }

    /** 現行 FuncResultListNukinInfoAdd：最後の入金の入金日・方法・処理日 */
    private function withNyukin(array $rows): array
    {
        foreach ($rows as &$r) {
            [$seino, $seieda] = self::splitSeino($r['seino']);
            $list = $this->repo->nyukinList(intdiv($seino, 100000), $seino % 100000, $seieda);
            if ($list !== []) {
                $last = $list[count($list) - 1];
                $r['nyuymd'] = (int) $last['nyuymd'];
                $r['nyuho'] = (int) $last['nyuho'];
                $r['syorib'] = (int) $last['syorib'];
            }
        }

        return $rows;
    }

    /** 予約情報・予約使用料（現行 FuncYoyakuInfoDisp・FuncYoyakuSiyoryoUchiwakeDisp） */
    private function yoyakuInfo(array $k): array
    {
        $ynendo = (int) $k['ynendo'];
        $yrenbn = (int) $k['yrenbn'];
        $genm = $this->codeName2('GENMCD', sprintf('%02d', (int) $k['genmcd']));
        $list = $this->repo->seikyuList($ynendo, $yrenbn);
        $target = null;
        if ($list !== []) {
            // 分割でない最後の請求を次回請求種類に使う（2017.06.29）。1件ならそれ
            $n = 0;
            if (count($list) > 1) {
                for ($i = count($list) - 1; $i >= 0; $i--) {
                    if ((int) $list[$i]['bunkbn'] === 0) {
                        $n = $i;
                        break;
                    }
                }
            } else {
                $n = count($list) - 1;
            }
            $target = $list[$n];
        }
        $jikai = self::jikaiSeikyuSyurui($k, $target);
        $syosai = $this->repo->syosaiExists($ynendo, $yrenbn);

        return [
            'yoyano'   => sprintf('%02d%05d', $ynendo, $yrenbn),
            'kokcd'    => (string) $k['kokcd'],
            'kokkj'    => (string) $k['kokkj'],
            'moyonm'   => (string) $k['moyonm'],
            'kounou'   => (int) $k['kounou'] === 1 ? '後納' : '',
            'genm'     => $genm ?? '',
            'genmri'   => ($genm ?? '') !== '' ? (string) (int) round((float) $k['genmri']) : '',
            'tekiflg'  => (int) $k['tekiflg'],
            'saiji'    => (int) $k['saiji'],
            'dankainm' => $this->codeName2('DANKAI', trim((string) $k['dankai'])) ?? '',
            'staymd'   => $syosai ? (int) $k['staymd'] : 0,
            'endymd'   => $syosai ? (int) $k['endymd'] : 0,
            'jikai'    => $jikai,
            'jikainm'  => $jikai === '' ? 'エラー' : ($this->seisyuName($jikai) ?: ''),
            'seisaku'  => $jikai !== '' && $jikai !== 'M',
            'seikyubiko' => (string) ($k['seikyubiko'] ?? ''),
            'kakflg'   => (int) $k['kakflg'],
            'sftng'    => (int) $k['sftng'],
            // 予約使用料（右の枠）
            'uchi' => [
                'skijyr' => (int) $k['skijyr'],
                'schokr' => (int) $k['schokr'],
                'syosir' => (int) $k['syosir'],
                'syoencho' => (int) $k['syoencho'],
                'reir' => (int) $k['reir'] + (int) $k['reihosei'],
                'bihinr' => (int) $k['denkir'] + (int) $k['suidor'] + (int) $k['bihinr'],
                'cyusyar' => (int) $k['cyusyar'],
                'zatur' => (int) $k['telr'] + (int) $k['zatur'],
                'ssryo' => (int) $k['ssryo'],
                'warikin' => (int) $k['warikin'],
                'mchosgk' => (int) $k['mchosgk'],
                'kchosgk' => (int) $k['kchosgk'],
                'penar' => (int) $k['penar'],
                'gokeir' => (int) $k['gokeir'],
                'kftng' => (int) $k['kftng'] + (int) $k['ssryo'],
                'sftng' => (int) $k['sftng'],
            ],
        ];
    }

    /**
     * 次回請求種類（現行 FuncJikaiSeikyuSyuruiGet2）。決められなければ ''（画面は「エラー」）
     *
     * @param array<string, mixed>|null $s 分割でない最後の請求（なければ null）
     */
    public static function jikaiSeikyuSyurui(array $k, ?array $s): string
    {
        $seisyu = $s === null ? '' : trim((string) $s['seisyu']);
        $kounou = (int) $k['kounou'];
        $tekiflg = (int) $k['tekiflg'];
        // 予約段階は文字で比べる（現行 String の >= "4"）
        if (strcmp(trim((string) $k['dankai']), '4') < 0) {
            return 'M'; // 確認書未発行
        }
        if ($seisyu === 'S') {
            $value = (int) $s['gokeir'] - (int) $k['gokeir']; // 請求の合計使用料 − 予約共通の合計使用料
            return $value < 0 ? 'S' : ($value === 0 ? 'N' : 'K');
        }
        $saiji = (string) (int) $k['saiji'];
        if ($saiji === '1' || $saiji === '2') {
            if ($tekiflg === 0) {
                if ($kounou === 0) {
                    return match ($seisyu) { '3' => '7', '7' => 'S', 'Z' => 'S', default => '3' };
                }

                return 'S';
            }

            return match ($seisyu) { '3', '7' => 'C', 'C' => 'S', default => 'C' };
        }
        if (in_array($saiji, ['3', '4', '5'], true)) {
            if ($tekiflg === 0) {
                if ($kounou === 0) {
                    return $seisyu === 'Z' ? 'S' : 'Z';
                }

                return 'S';
            }
            if ($kounou === 0) {
                return match ($seisyu) { 'Z' => 'C', 'C' => 'S', default => 'C' };
            }

            // 現行は「3割の場合」と書いてあるが、結果はほかと同じ市負担
            return match ($seisyu) { '3' => 'C', 'C' => 'S', default => 'C' };
        }

        return '';
    }

    /** 請求情報・請求金額情報・請求内訳（現行 FuncSeikyuInfoDisp・FuncSeikyuKinInfoDisp・FuncSeikyuUchiwakeDisp） */
    private function seikyuInfo(array $s, ?array $kyotu): array
    {
        $gokeis = (int) $s['gokeis'];
        $gokein = (int) $s['gokein'];
        $seisyu = trim((string) $s['seisyu']);

        return [
            'seisyu' => $seisyu,
            'seisyunm' => $this->seisyuName($seisyu),
            'seikbn' => (int) $s['seikbn'],
            'bunkbn' => (int) $s['bunkbn'],
            'gokeis' => $gokeis,
            'gokein' => $gokein,
            'kanpu' => (int) $s['seikbn'] === 1 ? $gokein : 0,
            'seizan' => $gokeis - $gokein,
            'seikj' => (string) $s['seikj'], 'seikn' => (string) $s['seikn'], 'seitel' => (string) $s['seitel'],
            'seipst' => (string) $s['seipst'],
            'addr1' => (string) $s['addr1'], 'addr2' => (string) $s['addr2'], 'addr3' => (string) $s['addr3'], 'addr4' => (string) $s['addr4'],
            'hakosu' => (int) $s['hakosu'],
            // 請求金額情報
            'seino' => self::seinoStr((int) $s['snendo'], (int) $s['srenbn'], (int) $s['seieda']),
            'seikyb' => (int) $s['seikyb'],
            'nouki' => (int) $s['nouki'],
            'gokeir' => (int) $s['gokeir'],
            'seigaku' => (int) $s['seigaku'],
            'kabusk' => (int) $s['kabusk'],
            'kongos' => (int) $s['kongos'],
            'azuzan' => (int) $s['azuzan'],
            'sftngSei' => $seisyu === 'S' ? (int) ($kyotu['sftng'] ?? 0) : 0,
            'konkas' => $gokeis >= 0 ? $gokeis : 0,
            'konkak' => $gokeis >= 0 ? 0 : $gokeis,
            // 請求内訳
            'uchi' => [
                'kijuns' => $gokeis < 0 ? $gokeis : (int) $s['kijuns'],
                'chokas' => (int) $s['chokas'],
                'syosis' => (int) $s['syosis'],
                'syoencho' => (int) $s['syoencho'],
                'reis' => (int) $s['reis'],
                'bihins' => (int) $s['bihins'],
                'cyusyar' => (int) $s['cyusyar'],
                'zatusyu' => (int) $s['zatusyu'] + (int) $s['sonots'],
                // 還付の精算ではサポートサービス料を 0 と出す（2023-03-03）
                'ssryo' => ($seisyu === 'S' && $gokeis < 0 && (int) $s['ssryo'] > 0) ? 0 : (int) $s['ssryo'],
                'warikin' => (int) $s['warikin'],
                'mchosgk' => (int) $s['mchosgk'],
                'kchosgk' => (int) $s['kchosgk'],
                'penar' => (int) $s['penar'],
                'seigaku' => (int) $s['seigaku'],
                'bunsei' => (int) $s['bunsei'],
                'gokeis' => $gokeis,
                'kftng' => (int) $s['kftng'],
                'sftng' => (int) $s['sftng'],
            ],
        ];
    }

    /** 入金情報（現行 FuncNyukinInfoDisp）。最後の入金を出す */
    private function nyukinInfo(array $s): ?array
    {
        $list = $this->repo->nyukinList((int) $s['snendo'], (int) $s['srenbn'], (int) $s['seieda']);
        if ($list === []) {
            return null;
        }
        $last = $list[count($list) - 1];

        // 入金種別（現行 FuncNyusyuGet）
        if ((int) $s['seikbn'] === 0) {
            if ((int) $s['gokein'] > 0) {
                $nyusyu = (int) $last['gokkin'] === (int) $s['gokeis'] ? 1 : 2;
            } else {
                $nyusyu = 4;
            }
        } else {
            $nyusyu = 5;
        }

        return [
            'nos' => array_map(static fn ($n) => sprintf('%02d-%06d', $n['nnendo'], $n['nrenbn']), $list),
            'count' => count($list),
            'nyusyunm' => self::NYUSYU[$nyusyu - 1],
            'detail' => self::nyukinFields($last),
        ];
    }

    private static function nyukinFields(array $n): array
    {
        $jyoyano = (int) ($n['jyoyano'] ?? 0);

        return [
            'no' => sprintf('%02d-%06d', $n['nnendo'], $n['nrenbn']),
            'nyuymd' => (int) $n['nyuymd'],
            'gokkin' => (int) $n['gokkin'],
            'zandak' => (int) $n['zandak'],
            'nyuho' => (int) $n['nyuho'],
            'nyukoz' => (int) $n['nyukoz'],
            'biko' => (string) ($n['biko'] ?? ''),
            'ryoeda' => (int) $n['ryoeda'],
            'torkbn' => (int) ($n['torkbn'] ?? 0),
            'jyoyano' => $jyoyano !== 0 ? substr(str_pad((string) $jyoyano, 9, '0', STR_PAD_LEFT), -7) : '',
            'kakflg' => (int) $n['kakflg'],
            'kakymd' => (int) $n['kakymd'],
        ];
    }

    // ── 小さい道具

    private function seisyuName(string $cd): string
    {
        if ($this->seisyuM === null) {
            $this->seisyuM = [];
            foreach ($this->repo->codeList('SEISYU') as $c) {
                $this->seisyuM[(string) $c['cd']] = (string) $c['nihong'];
            }
            // 現行 FuncSeisyuDataAdd：還付・確認書未発行・なし・エラーを足す
            $this->seisyuM += ['K' => '還付', 'M' => '確認書未発行', 'N' => 'なし', 'E' => 'エラー'];
        }

        return $this->seisyuM[trim($cd)] ?? '';
    }

    private function codeName2(string $cdsyu, string $cd): ?string
    {
        foreach ($this->repo->codeList($cdsyu) as $c) {
            if ((string) $c['cd'] === $cd) {
                return (string) $c['nihong'];
            }
        }

        return null;
    }

    /** 料金情報検索結果の合計（請求済額・納入済額・未入金） */
    private static function gokei(array $rows): array
    {
        $s = array_sum(array_column($rows, 'gokeis'));
        $n = array_sum(array_column($rows, 'gokein'));

        return ['seizai' => $s, 'nouzai' => $n, 'minyu' => $s - $n];
    }

    /** 未納の表示（現行 FuncMinoAlertDisp）：未納・一部で納期日が今日より前の行がある */
    private static function mino(array $rows): bool
    {
        $today = (int) now()->format('Ymd');
        foreach ($rows as $r) {
            if (in_array($r['nyusta'], [0, 1], true) && $r['nouki'] < $today) {
                return true;
            }
        }

        return false;
    }

    /** 現行 FuncRyokinResultDataSort：「請求番号-枝番(2桁)…」の文字列の降順 */
    private static function sortRows(array $rows): array
    {
        usort($rows, static function ($a, $b) {
            $ka = sprintf('%07d-%02d', ...self::splitSeino($a['seino']));
            $kb = sprintf('%07d-%02d', ...self::splitSeino($b['seino']));

            return strcmp($kb, $ka);
        });

        return $rows;
    }

    /** 請求番号の文字（現行：番号は7桁、枝番は 100 未満なら2桁） */
    private static function seinoStr(int $snendo, int $srenbn, int $seieda): string
    {
        return sprintf('%02d%05d', $snendo, $srenbn) . '-' . ($seieda < 100 ? sprintf('%02d', $seieda) : (string) $seieda);
    }

    /** @return array{0:int,1:int} */
    private static function splitSeino(string $v): array
    {
        $sp = explode('-', $v);

        return [self::valInt($sp[0]), self::valInt($sp[1] ?? '0')];
    }

    /** 現行 FuncObjToInt：CInt(Val(文字.Replace(",", "")))。先頭の数字だけ読む */
    public static function valInt(string $v): int
    {
        $v = str_replace(',', '', $v);
        if (! preg_match('/^\s*([+-]?\d+(?:\.\d+)?)/', $v, $m)) {
            return 0;
        }
        $f = (float) $m[1];

        return (int) round($f, 0, PHP_ROUND_HALF_EVEN);
    }

    private function msg(string $title, string $message, int $status, array $extra = []): JsonResponse
    {
        return response()->json(['messages' => [['title' => $title, 'message' => $message]]] + $extra, $status);
    }
}
