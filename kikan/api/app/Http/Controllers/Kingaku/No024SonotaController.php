<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Kingaku\No024SonotaRepository;
use App\Services\Kingaku\No024Print;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.24 その他使用料（現行 Act.Kakutei.Sonota の FormSonotaKakutei。画面の題名「その他使用料確定」）
 *
 * その他使用料（雑収入）タブ
 *   GET    /api/kingaku/no024/init?date=          消費税率（入金日で決まる）・入金口座の一覧
 *   GET    /api/kingaku/no024/list?date=&basyo=&mika=   入金一覧（setdgvSelect）
 *   GET    /api/kingaku/no024/input?entno=&date=  内訳（setting_dgvInput）
 *   GET    /api/kingaku/no024/kokyaku?kokcd=      顧客（txtKokyakuCode_TextChanged）
 *   GET    /api/kingaku/no024/yoyaku?yoybn=       予約（txtYoybn_TextChanged）
 *   POST   /api/kingaku/no024/touroku             登録/更新（btnUpdate_Click → InsertSonotaData・UpdateSonotaData）
 *   DELETE /api/kingaku/no024/sonota?entno=       削除（btnDelete_Click）
 *   POST   /api/kingaku/no024/ryosyu              領収書（PrintRyosyu。番号の採番・発行回数・消費税を書いてから出す）
 * その他使用料確定処理
 *   GET    /api/kingaku/no024/kakutei-list        対象を表示（btnDispTaisyo_Click）
 *   POST   /api/kingaku/no024/kakutei             表示データを確定する（btnKakutei_Click → f_sonotashiyoryoDAO.SonotaKakutei）
 *   POST   /api/kingaku/no024/torikesi            表示データを確定取消（btnCancel_Click → SonotaKakuteiTorikesi）
 *   POST   /api/kingaku/no024/jogai               選択行除外（btnJyogai_Click）
 *   POST   /api/kingaku/no024/check-print         チェック表出力（btnChkPR_Click：出したあと処理前の行を処理中に）
 * 駐車場使用料タブ
 *   POST   /api/kingaku/no024/cyusya/saiban       採番（YoyakuSaiban。押した時点で予約番号を進める＝現行どおり）
 *   GET    /api/kingaku/no024/cyusya/list         表示（btnDispC_Click）・呼出（btnSaibanC_Click の番号あり）
 *   GET    /api/kingaku/no024/cyusya/kokyaku      顧客（txtKokcd_TextChanged）
 *   POST   /api/kingaku/no024/cyusya              登録（btnTourokuC_Click）
 *   DELETE /api/kingaku/no024/cyusya?seino=       削除（btnDelC_Click）
 *
 * Web版で変えたところ（docs/画面/No024_その他使用料.md・確認事項 59）：
 *   ・書き込みはすべて1つのトランザクション（現行は1行ずつ・途中の失敗でも「登録しました。」が出る所がある）
 *   ・登録・削除・領収書の前に、DB の今の状態（領収書発行済・確定済）でも止める（画面を開いたあとにほかの人が変えた場合）
 *   ・SQL はすべてバインド（顧客名の「'」も書ける）
 *
 * 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
 */
class No024SonotaController extends Controller
{
    private const T = 'その他使用料';

    public function __construct(
        private readonly No024SonotaRepository $repo,
        private readonly No024Print $print,
    ) {
    }

    // ================= その他使用料（雑収入） =================

    public function init(Request $request): JsonResponse
    {
        $v = $request->validate(['date' => ['required', 'integer']]);

        return response()->json([
            'zei' => $this->zei((int) $v['date']),
            'nyukoz' => array_map(fn ($r) => ['cd' => (string) $r['cd'], 'nihong' => (string) ($r['nihong'] ?? '')], $this->repo->codeList('NYUKOZ')),
        ]);
    }

    /** 入金一覧（現行 setdgvSelect）。合計は金額の和 */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['date' => ['required', 'integer'], 'basyo' => ['nullable', 'in:,A,D'], 'mika' => ['boolean']]);
        $date = (int) $v['date'];
        $basyo = (string) ($v['basyo'] ?? '');
        $rows = $this->repo->selectList($date, self::addDays($date, -1), (bool) ($v['mika'] ?? false), $basyo);
        // 並び：A のみ・D のみは登録通番、全ては入金場所・登録通番
        usort($rows, fn ($a, $b) => ($basyo === '' ? strcmp((string) $a['入金場所'], (string) $b['入金場所']) : 0) ?: ((int) $a['登録通番'] <=> (int) $b['登録通番']));
        $out = array_map(fn ($r) => [
            'snendo' => $r['年度'], 'srenbn' => $r['連番'], 'seieda' => $r['枝番'], 'entno' => (int) $r['登録通番'], 'kakflg' => (int) $r['処理フラグ'],
            'kakymd' => (int) $r['確定日'], 'ryosyu' => (int) $r['領収書発行フラグ'], 'ryono' => (int) $r['領収書番号'], 'ryoeda' => (int) $r['領収書枝番'],
            'basyo' => (string) $r['入金場所'], 'kokcd' => (string) $r['顧客コード'], 'kokkj' => (string) $r['顧客名称'], 'kingaku' => (int) $r['金額'],
            'jyotai' => (string) $r['状態'], 'zenjitu' => (string) $r['前日未確定'],
        ], $rows);

        return response()->json(['rows' => $out, 'sum' => array_sum(array_column($out, 'kingaku'))]);
    }

    /** 内訳（現行 setting_dgvInput：数量が無い行は 0） */
    public function input(Request $request): JsonResponse
    {
        $v = $request->validate(['entno' => ['required', 'integer'], 'date' => ['required', 'integer']]);

        return response()->json(['rows' => $this->inputRows((int) $v['entno'], (int) $v['date'])]);
    }

    public function kokyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['nullable', 'string', 'max:20']]);
        $k = $this->repo->kokyaku((string) ($v['kokcd'] ?? ''));
        if ($k === null) {
            return response()->json(['found' => false]);
        }

        return response()->json(['found' => true, 'kokkj' => (string) ($k['kokkj'] ?? ''), 'kokpst' => (string) ($k['kokpst'] ?? ''),
            'addr1' => (string) ($k['addr1'] ?? ''), 'addr2' => (string) ($k['addr2'] ?? '')]);
    }

    /** 予約（現行 txtYoybn_TextChanged：7 桁のとき） */
    public function yoyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['yoybn' => ['required', 'string', 'size:7']]);
        if (! ctype_digit($v['yoybn'])) {
            return response()->json(['found' => false]);
        }
        $y = $this->repo->yoyaku((int) substr($v['yoybn'], 0, 2), (int) substr($v['yoybn'], 2, 5));
        if ($y === null) {
            return response()->json(['found' => false]);
        }

        return response()->json(['found' => true, 'kokcd' => (string) ($y['kokcd'] ?? ''), 'kokkj' => (string) ($y['kokkj'] ?? ''),
            'kokpst' => (string) ($y['kokpst'] ?? ''), 'addr1' => (string) ($y['addr1'] ?? ''), 'addr2' => (string) ($y['addr2'] ?? ''),
            'moyonm' => (string) ($y['moyonm'] ?? ''), 'staymd' => (int) ($y['staymd'] ?? 0), 'endymd' => (int) ($y['endymd'] ?? 0)]);
    }

    /**
     * 登録/更新（現行 btnUpdate_Click）。確認（「登録します」「登録済みデータが上書き更新されますが…」）は画面で出す
     *   入力：date 入金日・basyo 入金場所・kokcd・kokkj・entno（選んだ行。新しいときは null）・kakflg と kakymd（画面の値：
     *   「その他使用料確定済にする」なら 3 と確定日）・snendo/srenbn/seieda（選んだ行が処理前でないとき）・rows（備品種別と数量）
     */
    public function touroku(Request $request): JsonResponse
    {
        $v = $request->validate([
            'date' => ['required', 'integer'], 'basyo' => ['nullable', 'string'], 'kokcd' => ['nullable', 'string', 'max:20'], 'kokkj' => ['nullable', 'string', 'max:200'],
            'entno' => ['nullable', 'integer'], 'kakflg' => ['required', 'integer'], 'kakymd' => ['required', 'integer'],
            'snendo' => ['nullable', 'integer'], 'srenbn' => ['nullable', 'integer'], 'seieda' => ['nullable', 'integer'],
            'rows' => ['present', 'array'], 'rows.*.cd' => ['required', 'string'], 'rows.*.suryo' => ['required', 'integer', 'min:0', 'max:999999'],
        ]);
        $basyo = (string) ($v['basyo'] ?? '');
        $kokkj = (string) ($v['kokkj'] ?? '');
        if ($basyo === '') {
            throw new KikanMessageException(self::T, '収入場所を選択してください。');
        }
        if ($kokkj === '') {
            throw new KikanMessageException(self::T, '顧客名を入力してください。');
        }
        $entno = isset($v['entno']) ? (int) $v['entno'] : null;
        $kakflg = (int) $v['kakflg'];
        $kakymd = (int) $v['kakymd'];
        if ($entno !== null) {
            $now = $this->repo->byEntno($entno);
            if ($now !== [] && (int) $now[0]['ryosyu'] !== 0) {
                throw new KikanMessageException(self::T, '領収書発行済のため更新できません。');
            }
            if ($now !== [] && (int) $now[0]['kakflg'] === 2) {
                throw new KikanMessageException(self::T, '確定しているため更新できません。');
            }
        }
        if ($kakflg === 2) {
            throw new KikanMessageException(self::T, '確定しているため更新できません。');
        }
        if ($kakflg === 3 && $this->repo->kakymdNotTorikesi($kakymd) > 0) {
            throw new KikanMessageException(self::T, '指定された確定処理日は取消中ではありません。');
        }
        $date = (int) $v['date'];
        // 単価・単位・通番は DB から読み直す（現行は画面の内訳の値。開いたあとの変更は同じ）
        $master = [];
        foreach ($this->inputRows($entno ?? 0, $date) as $r) {
            $master[$r['cd']] = $r;
        }
        $suryo = [];
        foreach ($v['rows'] as $r) {
            $suryo[(string) $r['cd']] = (int) $r['suryo'];
        }
        if (array_filter($suryo) === []) {
            throw new KikanMessageException(self::T, 'データが入力されていません。');
        }
        $sum = 0;
        foreach ($master as $cd => $m) {
            $sum += ($suryo[$cd] ?? 0) * (int) $m['tanka'];
        }
        $syozei = intdiv($sum * 10, 110);
        $zei = $this->zei($date);
        $today = (int) date('Ymd');
        $kokcd = (string) ($v['kokcd'] ?? '');
        $isNew = $entno === null;

        $entno = $this->repo->tx(DbException::INSERT, function () use ($isNew, $entno, $master, $suryo, $syozei, $zei, $today, $date, $basyo, $kokcd, $kokkj, $kakflg, $kakymd, $v) {
            $no = $isNew ? $this->repo->entnoMax() : (int) $entno;
            $first = true;
            foreach ($master as $cd => $m) {
                $q = $suryo[$cd] ?? 0;
                if (! $isNew && $m['id'] !== null) {
                    // 現行 UpdateSonotaData：通番のある行は数量 0 でも書く
                    $this->repo->sonotaUpdate([
                        'id' => (int) $m['id'], 'kokcd' => $kokcd, 'kokkj' => $kokkj, 'suryo' => $q, 'siryo' => $q * (int) $m['tanka'],
                        'kakymd' => $kakymd, 'rewymd' => $today, 'zei' => $zei, 'syozei' => $first ? $syozei : 0,
                    ]);
                    $first = false;
                    continue;
                }
                if ($q === 0) {
                    continue;
                }
                $this->repo->sonotaInsert([
                    'entno' => $no,
                    // 現行：新しいときは null。更新で選んだ行が処理前でなければ、その行の請求番号
                    'snendo' => $isNew ? null : ($v['snendo'] ?? null), 'srenbn' => $isNew ? null : ($v['srenbn'] ?? null), 'seieda' => $isNew ? null : ($v['seieda'] ?? null),
                    'siyoub' => $date, 'basyo' => $basyo, 'kokcd' => $kokcd, 'kokkj' => $kokkj, 'bihsyb' => $cd, 'suryo' => $q, 'tani' => (string) ($m['tani'] ?? ''),
                    'tanka' => (int) $m['tanka'], 'siryo' => $q * (int) $m['tanka'], 'rewymd' => $today, 'entymd' => $today, 'ryosyu' => 0,
                    'kakflg' => $kakflg, 'kakymd' => $kakymd, 'zei' => $zei, 'syozei' => $first ? $syozei : 0,
                ]);
                $first = false;
            }

            return $no;
        });

        return response()->json(['entno' => $entno, 'messages' => [['title' => self::T, 'message' => $isNew ? '登録しました。' : '更新しました。']]]);
    }

    /** 削除（現行 btnDelete_Click）。確認は画面で出す */
    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['entno' => ['required', 'integer']]);
        $now = $this->repo->byEntno((int) $v['entno']);
        $flg = (int) ($now[0]['kakflg'] ?? 0);
        if ($flg === 1) {
            throw new KikanMessageException(self::T, 'その他使用料確定処理中のため削除できません。');
        }
        if ($flg === 2) {
            throw new KikanMessageException(self::T, '確定しているため削除できません。');
        }
        $this->repo->tx(DbException::DELETE, fn () => $this->repo->sonotaDelete((int) $v['entno']));

        return response()->json(['messages' => [['title' => self::T, 'message' => 'データを削除しました。']]]);
    }

    /**
     * 領収書（現行 PrintRyosyu）。登録のあとの印刷・「領収書再発」の両方
     *   領収書番号が 0 なら RYONO を採番、発行回数（枝番）を 1 つ増やし、消費税を書いてから出す。
     *   書き込みできない環境（閲覧用のサーバー）では番号・回数は変えずに出す。
     */
    public function ryosyu(Request $request): Response
    {
        $v = $request->validate([
            'entno' => ['required', 'integer'], 'format' => ['required', 'in:html,xlsx'], 'date' => ['required', 'integer'],
            'kokkj' => ['nullable', 'string'], 'kokpst' => ['nullable', 'string'], 'addr1' => ['nullable', 'string'], 'addr2' => ['nullable', 'string'],
            'yoymn' => ['nullable', 'string'], 'symd' => ['nullable', 'integer'], 'eymd' => ['nullable', 'integer'],
        ]);
        $entno = (int) $v['entno'];
        $rows = $this->repo->byEntno($entno);
        if ($rows === []) {
            throw new KikanMessageException(self::T, 'データがありません。', 404);
        }
        $sum = array_sum(array_map(fn ($r) => (int) $r['siryo'], $rows));
        $ryono = (int) $rows[0]['ryono'];
        $ryoeda = (int) $rows[0]['ryoeda'] + 1;
        try {
            $ryono = $this->repo->tx(DbException::UPDATE, function () use ($ryono, $ryoeda, $entno, $sum) {
                if ($ryono === 0) {
                    $sb = $this->repo->saibanLock('RYONO');
                    if ($sb === null) {
                        throw new KikanMessageException(self::T, '領収書の採番に失敗しました。', 500);
                    }
                    $ryono = (int) $sb['newno'] + 1;
                    $this->repo->saibanUpdate('RYONO', $ryono, (int) date('Ymd'));
                }
                $this->repo->ryosyuUpdate($entno, $ryono, $ryoeda);
                $this->repo->syozeiUpdate($entno, intdiv($sum * 10, 110));

                return $ryono;
            });
        } catch (WriteDisabledException) {
            // 閲覧用：番号・回数は変えない
        }
        usort($rows, fn ($a, $b) => strcmp((string) $a['bihsyb'], (string) $b['bihsyb']));
        $items = [];
        foreach ($rows as $r) {
            if ((int) $r['siryo'] === 0) {
                continue;
            }
            $items[] = ['name' => (string) ($this->repo->codeName('BIHSYB', (string) $r['bihsyb']) ?? ''), 'siryo' => (int) $r['siryo']];
        }
        $book = $this->print->ryosyu([
            'ryono' => $ryono, 'ryoeda' => $ryoeda, 'kokpst' => (string) ($v['kokpst'] ?? ''), 'addr1' => (string) ($v['addr1'] ?? ''),
            'addr2' => (string) ($v['addr2'] ?? ''), 'kokkj' => (string) ($v['kokkj'] ?? ''), 'sum' => $sum, 'yoymn' => (string) ($v['yoymn'] ?? ''),
            'symd' => (int) ($v['symd'] ?? 0), 'eymd' => (int) ($v['eymd'] ?? 0), 'date' => (int) $v['date'],
        ], $items, $this->tmpDir());

        return $this->output($book, $v['format'], '領収書.xlsx');
    }

    // ================= その他使用料確定処理 =================

    /** 対象を表示（現行 btnDispTaisyo_Click） */
    public function kakuteiList(Request $request): JsonResponse
    {
        $v = $request->validate([
            'kak0' => ['boolean'], 'kak1' => ['boolean'], 'kak2' => ['boolean'], 'kak3' => ['boolean'], 'nyuymd' => ['boolean'],
            'sta' => ['required', 'integer'], 'end' => ['required', 'integer'], 'zend' => ['boolean'],
        ]);
        $f = [
            'kak0' => (bool) ($v['kak0'] ?? false), 'kak1' => (bool) ($v['kak1'] ?? false), 'kak2' => (bool) ($v['kak2'] ?? false), 'kak3' => (bool) ($v['kak3'] ?? false),
            'nyuymd' => (bool) ($v['nyuymd'] ?? false), 'sta' => (int) $v['sta'], 'end' => (int) $v['end'], 'zend' => (bool) ($v['zend'] ?? false),
            'zenday' => self::addDays((int) $v['sta'], -1),
        ];
        if (! $f['kak0'] && ! $f['kak1'] && ! $f['kak2'] && ! $f['kak3']) {
            throw new KikanMessageException(self::T, '状態チェックボックスは必ず1箇所はチェックしてください');
        }
        if (! $f['nyuymd'] && $f['kak2']) {
            throw new KikanMessageException(self::T, '確定済データを表示対象とする場合は入金日を指定してください');
        }
        $rows = array_map(fn ($r) => self::kakuteiRow($r), $this->repo->kakuteiList(self::addDays((int) $v['sta'], -1), $f));

        return response()->json(['rows' => $rows, 'sum' => array_sum(array_column($rows, 'siryo'))]);
    }

    /**
     * 表示データを確定する（現行 btnKakutei_Click → SonotaKakutei）。確認は画面で出す
     *   ids：一覧の通番、shoriDate：その他使用料確定日、kakymd2：「入金確定日を指定する」のときの確定日（無ければ 0）
     */
    public function kakutei(Request $request): JsonResponse
    {
        $v = $request->validate(['ids' => ['present', 'array'], 'ids.*' => ['integer'], 'shoriDate' => ['required', 'integer'], 'kakymd2' => ['nullable', 'integer']]);
        if ($v['ids'] === []) {
            throw new KikanMessageException(self::T, '対象データがありません');
        }
        $shori = (int) $v['shoriDate'];
        $kakymd2 = (int) ($v['kakymd2'] ?? 0);
        $date = $kakymd2 !== 0 ? $kakymd2 : $shori;
        $login = (string) $request->session()->get('login_id', '0');
        $opecd = (int) $login;
        $today = (int) date('Ymd');
        $seikyuno = $this->repo->tx(DbException::UPDATE, function () use ($v, $shori, $kakymd2, $date, $opecd, $today) {
            $list = $this->repo->byIds(array_map('intval', $v['ids']));
            if ($list === []) {
                throw new KikanMessageException(self::T, '対象データがありません');
            }
            foreach ($list as $r) {
                if ((int) $r['kakflg'] === 2 && (int) $r['kakymd'] === $shori) {
                    throw new KikanMessageException(self::T, '既に確定済みの日と同一の確定日を指定した場合は確定不可');
                }
                if ((int) $r['kakflg'] === 2) {
                    throw new KikanMessageException(self::T, '既に確定済の内訳がリストに含まれている場合は確定処理は行なえません');
                }
            }
            $bihin = $this->repo->bihinSyukei();
            // 予約番号・入金番号（現行：どちらも年度は予約番号の採番の使用年）
            $yb = $this->repo->saibanLock('YOYANO');
            $nb = $this->repo->saibanLock('NYUNO');
            if ($yb === null || $nb === null) {
                throw new KikanMessageException(self::T, '確定できませんでした', 500);
            }
            $yn = (int) substr((string) $yb['siyouy'], 2, 2);
            $yr = (int) $yb['newno'] + 1;
            $this->repo->saibanUpdate('YOYANO', $yr, $today);
            $nr = (int) $nb['newno'] + 1;
            $this->repo->saibanUpdate('NYUNO', $nr, $today);

            // 備品予約（処理中・確定取消の行を、使用日・備品種別・単価ごとに）
            $tbn = 1;
            foreach ($bihin as $b) {
                $cd = (string) $b['bihsyb'];
                $this->repo->insertRow('bihin_Insert', 'f_bihinyoyaku', [
                    'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 1, 'bihtbn' => $tbn++, 'syosyb' => (int) $b['siyoub'],
                    'daibun' => substr($cd, 0, 2), 'chubun' => substr($cd, 2, 2), 'syobun' => substr($cd, 4, 2), 'kikacd' => 1,
                    'hsiscd' => '09', 'hheycd' => '9400', 'gozen' => (int) $b['suryo'], 'gokei' => (int) $b['suryo'], 'bihryo' => (int) $b['gokei'],
                    'uketuk' => $opecd, 'bihkbn' => 5, 'jitusu' => (int) $b['suryo'], 'tanka' => (int) $b['tanka'], 'kakina' => 1, 'entymd' => $date,
                ]);
            }

            $recno = 1;
            $zatur = $cyusyar = $gokei = 0;
            $zei = 0;
            foreach ($list as $r) {
                $flg = (int) $r['kakflg'];
                $r['snendo'] = $yn;
                $r['srenbn'] = $yr;
                $r['seieda'] = 1;
                if ($flg <= 1) {
                    $r['kakflg'] = 2;
                    $r['kakymd'] = $date;
                } elseif ($flg === 3) {
                    $r['kakflg'] = 2;
                }
                if ($kakymd2 !== 0) {
                    $r['kakymd'] = $kakymd2;
                }
                $this->repo->sonotaUpdateAll($r);
                $this->repo->insertRow('meisai_Insert', 'f_seikyumeisai', [
                    'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'recno' => $recno++, 'siyoym' => (int) $r['siyoub'],
                    'mei1' => $this->repo->codeName('BIHSYB', (string) $r['bihsyb']) ?? '', 'suryo' => (int) $r['suryo'], 'tanka' => (int) $r['tanka'],
                    'siryo' => (int) $r['siryo'], 'bisykb' => '1', 'hsiscd' => '09', 'hheycd' => '9400', 'entymd' => $date,
                ]);
                if (str_starts_with((string) $r['bihsyb'], '8805')) {
                    $cyusyar += (int) $r['siryo'];
                } else {
                    $zatur += (int) $r['siryo'];
                }
                $gokei += (int) $r['siryo'];
                $zei = (int) $r['zei'];
            }

            // 現行：使用日が変わっても分けない（比べる相手が同じ行のため）ので、予約・請求・入金は最後に1つだけ作る
            $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $date));
            $this->repo->insertRow('syosai_Insert', 'f_yoyakusyosai', [
                'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 1, 'siyoub' => $date, 'youbcd' => $d ? (int) $d->format('w') + 1 : 0,
                'siyouh1' => 'A', 'statim' => 900, 'endtim' => 1230, 'sisecd' => '21', 'heyacd' => '7101', 'ryoh1' => 'A', 'tantou1' => $opecd,
                'honh1' => 'A', 'h_sta1' => 900, 'h_end1' => 1230, 'telkbn' => 2, 'seiinf' => 'S', 'bihflg' => 1, 'bihinr' => $cyusyar,
                'zatur' => $zatur, 'gokeir' => $gokei, 'entymd' => $date, 'zei1' => $zei, 'zei2' => $zei,
            ]);
            $ent = $kakymd2 !== 0 ? $kakymd2 : $today;
            $this->repo->insertRow('kyotu_Insert', 'f_yoyakukyotu', [
                'ynendo' => $yn, 'yrenbn' => $yr, 'maxeda' => 1, 'staymd' => $date, 'endymd' => $date,
                'entymd' => $ent, 'yoyakb' => $ent, 'sinseb' => $ent, 'kyokab' => $ent, 'jisymd' => $ent,
                'saiji' => 3, 'dankai' => '5', 'moyonm' => '別紙のとおり', 'mokucd' => 99, 'gyocd' => 99, 'kokcd' => '950143',
                'kokkj' => '別紙のとおり', 'kokkn' => 'ベッシノトオリ', 'kounou' => 1, 'tantcd1' => $opecd, 'seiinf' => 'S', 'seieda' => 1,
                'nyukin' => $gokei, 'bihinr' => $cyusyar, 'zatur' => $zatur, 'gokeir' => $gokei, 'seisum' => $gokei, 'jisflg' => 1, 'jiyokn' => 1,
                'kenkn1' => 'ベッシノトオリ',
            ]);
            $this->henko($yn, $yr, $opecd, $today);
            $this->repo->insertRow('seikyu_Insert', 'f_seikyu', [
                'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'seisyu' => 'S', 'seikbn' => 0, 'bunkbn' => 0, 'bunkok' => '',
                'seikj' => '別紙のとおり', 'seikn' => 'ベッシノトオリ', 'bihinr' => $gokei, 'gokeir' => $gokei, 'bihins' => $gokei, 'gokeis' => $gokei,
                'seikyb' => $date, 'nouki' => $date, 'seiflg' => 1, 'bihinn' => $gokei, 'gokein' => $gokei, 'nyusta' => 3, 'entymd' => $date,
            ]);
            $this->repo->insertRow('nyukin_Insert', 'f_nyukin', [
                'nnendo' => $yn, 'nrenbn' => $nr, 'snendo' => $yn, 'srenbn' => $yr, 'seieda' => 1, 'nyukbn' => 0, 'nyuho' => 0, 'nyukoz' => 0,
                'bihkin' => $gokei, 'gokkin' => $gokei, 'nyuymd' => $date, 'syorib' => $date, 'entymd' => $date, 'zei' => $zei,
                'kakflg' => $kakymd2 !== 0 ? 2 : 0, 'kakymd' => $kakymd2,
            ]);

            return sprintf('%02d%05d001', $yn, $yr);
        });

        // 現行：確定日を指定したときは、その日に確定済があれば異動情報（請求番号は採番の今の値から作る）
        if ($kakymd2 !== 0 && $this->repo->kakymdKakutei($date) > 0) {
            $now = new \DateTimeImmutable();
            $this->repo->tx(DbException::INSERT, fn () => $this->repo->idojyohounkInsert([
                'entymd' => (int) $now->format('Ymd'), 'enttim' => (int) $now->format('His'), 'title' => 'その他使用料確定日指定',
                'kakymd' => $date, 'seikyuno' => $seikyuno, 'sumi' => 0,
            ]));
        }

        return response()->json(['messages' => [['title' => self::T, 'message' => '確定しました']]]);
    }

    /** 表示データを確定取消（現行 btnCancel_Click → SonotaKakuteiTorikesi）。確認は画面で出す */
    public function torikesi(Request $request): JsonResponse
    {
        $v = $request->validate(['ids' => ['present', 'array'], 'ids.*' => ['integer'], 'date' => ['required', 'integer']]);
        if ($v['ids'] === []) {
            throw new KikanMessageException(self::T, '呼出されている確定済データがありません');
        }
        $date = (int) $v['date'];
        $this->repo->tx(DbException::UPDATE, function () use ($v, $date) {
            foreach ($this->repo->byIds(array_map('intval', $v['ids'])) as $r) {
                if ((int) $r['kakflg'] !== 2) {
                    continue; // 現行：確定フラグが 2 以外は何もしない
                }
                $r['kakflg'] = 3;
                $this->repo->sonotaUpdateAll($r);
                $this->repo->torikesi((int) $r['snendo'], (int) $r['srenbn'], (int) $r['kakymd'], $date);
            }
        });

        return response()->json(['messages' => []]);
    }

    /** 選択行除外（現行 btnJyogai_Click：確定済でなければ処理前に戻す。一覧からは外す） */
    public function jogai(Request $request): JsonResponse
    {
        $v = $request->validate(['id' => ['required', 'integer']]);
        $this->repo->tx(DbException::UPDATE, fn () => $this->repo->jogai((int) $v['id']));

        return response()->json(['ok' => true]);
    }

    /** チェック表出力（現行 btnChkPR_Click → PrintCheckReport → 処理前の行を処理中に） */
    public function checkPrint(Request $request): Response
    {
        $v = $request->validate(['ids' => ['present', 'array'], 'ids.*' => ['integer'], 'sta' => ['required', 'integer'], 'format' => ['required', 'in:html,xlsx']]);
        if ($v['ids'] === []) {
            throw new KikanMessageException(self::T, '処理中のデータが存在しません');
        }
        $ids = array_map('intval', $v['ids']);
        // 並びは画面の一覧と同じ（使用日・通番）
        $rows = $this->repo->byIds($ids);
        $book = $this->print->check(array_map(fn ($r) => [
            'basyo' => (string) $r['basyo'], 'siyoub' => (int) $r['siyoub'], 'kokcd' => (string) $r['kokcd'], 'kokkj' => (string) $r['kokkj'],
            'siryo' => (int) $r['siryo'], 'ryono' => (int) $r['ryono'],
        ], $rows), (int) $v['sta'], (string) $request->session()->get('login_name', ''));
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($ids) {
                foreach ($ids as $id) {
                    $this->repo->checkUpdateStart($id);
                }
            });
        } catch (WriteDisabledException) {
            // 閲覧用：処理中にはしない
        }

        return $this->output($book, $v['format'], 'その他使用料チェック表.xlsx');
    }

    // ================= 駐車場使用料 =================

    /** 採番（現行 YoyakuSaiban：押した時点で予約番号を 1 つ進める） */
    public function cyusyaSaiban(): JsonResponse
    {
        $no = $this->repo->tx(DbException::UPDATE, function () {
            $sb = $this->repo->saibanLock('YOYANO');
            if ($sb === null) {
                throw new KikanMessageException(self::T, '採番情報が見つかりません。', 500);
            }
            $n = (int) $sb['newno'] + 1;
            if ((int) $sb['maxno'] < $n) {
                throw new KikanMessageException(self::T, "採番が最大値を超えました。\n管理者へ連絡してください。", 500);
            }
            $this->repo->saibanUpdate('YOYANO', $n, (int) date('Ymd'));

            return substr((string) $sb['siyouy'], 2, 2) . sprintf('%05d', $n);
        });

        return response()->json(['yoybn' => $no]);
    }

    /** 表示（btnDispC_Click）・呼出（btnSaibanC_Click の予約番号あり） */
    public function cyusyaList(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoybn' => ['nullable', 'string', 'max:7'], 'nyu' => ['boolean'], 'nsta' => ['nullable', 'integer'], 'nend' => ['nullable', 'integer'],
            'kei' => ['boolean'], 'ksta' => ['nullable', 'integer'], 'kend' => ['nullable', 'integer'],
        ]);
        $f = [
            'nyu' => (bool) ($v['nyu'] ?? false), 'nsta' => (int) ($v['nsta'] ?? 0), 'nend' => (int) ($v['nend'] ?? 0),
            'kei' => (bool) ($v['kei'] ?? false), 'ksta' => (int) ($v['ksta'] ?? 0), 'kend' => (int) ($v['kend'] ?? 0),
        ];
        $yoybn = (string) ($v['yoybn'] ?? '');
        if ($yoybn !== '') {
            if (strlen($yoybn) !== 7 || ! ctype_digit($yoybn)) {
                throw new KikanMessageException(self::T, '予約番号を正しく入力してください。');
            }
            $f = ['nyu' => false, 'nsta' => 0, 'nend' => 0, 'kei' => false, 'ksta' => 0, 'kend' => 0, 'ynendo' => (int) substr($yoybn, 0, 2), 'yrenbn' => (int) substr($yoybn, 2, 5)];
        }
        $rows = array_map(fn ($r) => [
            'seino' => (string) $r['seino'], 'nyuymd' => (int) ($r['nyuymd'] ?? 0), 'kokcd' => (string) ($r['kokcd'] ?? ''), 'kokkj' => (string) ($r['kokkj'] ?? ''),
            'keiymd' => (int) ($r['keiymd'] ?? 0), 'kingaku' => (int) ($r['kingaku'] ?? 0), 'nyukin' => (int) ($r['nyukin'] ?? 0),
            'nyuho' => (string) ($r['nyuho'] ?? ''), 'kouza' => (string) ($r['kouza'] ?? ''), 'jyotai' => (string) ($r['jyotai'] ?? ''),
        ], $this->repo->cyusyaList($f));
        if ($rows === []) {
            throw new KikanMessageException(self::T, $yoybn !== '' ? '駐車場入金データではありません' : '対象データが存在しません');
        }

        return response()->json(['rows' => $rows, 'sum' => $yoybn !== '' ? $rows[0]['kingaku'] : array_sum(array_column($rows, 'kingaku'))]);
    }

    public function cyusyaKokyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['nullable', 'string', 'max:20']]);
        $k = $this->repo->kokyakuAll((string) ($v['kokcd'] ?? ''));

        return response()->json($k === null ? ['found' => false] : ['found' => true, 'kokkj' => (string) ($k['kokkj'] ?? '')]);
    }

    /** 登録（現行 btnTourokuC_Click）。確認（「登録してもよろしいですか？」）は画面で出す */
    public function cyusyaStore(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoybn' => ['required', 'string', 'size:7'], 'nyuymd' => ['required', 'integer'], 'keiymd' => ['required', 'integer'],
            'kokcd' => ['nullable', 'string', 'max:20'], 'kokkj' => ['nullable', 'string', 'max:200'], 'gaku' => ['nullable', 'string', 'max:12'],
            'chkNyu' => ['boolean'], 'nyukin' => ['nullable', 'string', 'max:12'], 'nyuho' => ['nullable', 'string'], 'nyukoz' => ['nullable', 'string'],
            'nyuKak' => ['boolean'], 'kakymd' => ['nullable', 'integer'],
        ]);
        $kokcd = (string) ($v['kokcd'] ?? '');
        $kokkj = (string) ($v['kokkj'] ?? '');
        $gakuS = trim((string) ($v['gaku'] ?? ''));
        $nyuho = (string) ($v['nyuho'] ?? '');
        $koz = (string) ($v['nyukoz'] ?? '');
        $chkNyu = (bool) ($v['chkNyu'] ?? false);
        if ($kokcd === '') {
            throw new KikanMessageException(self::T, '顧客コードを入力してください');
        }
        if ($kokkj === '') {
            throw new KikanMessageException(self::T, '顧客名を入力してください');
        }
        if ($nyuho !== '現金' && $nyuho !== '振込') {
            throw new KikanMessageException(self::T, '入力方法を選択してください');
        }
        if ($gakuS === '0' || $gakuS === '') {
            throw new KikanMessageException(self::T, '駐車場使用料を入力してください');
        }
        if (! preg_match('/^-?\d+$/', $gakuS)) {
            throw new KikanMessageException(self::T, '入力された数値が不正です');
        }
        $gaku = (int) $gakuS;
        $nyukin = $gaku;
        if ($chkNyu) {
            $ns = trim((string) ($v['nyukin'] ?? ''));
            if ($ns === '') {
                throw new KikanMessageException(self::T, '入金額を入力してください');
            }
            if (! preg_match('/^-?\d+$/', $ns) || (int) $ns <= 0 || (int) $ns >= $gaku) {
                throw new KikanMessageException(self::T, '入力された数値が不正です');
            }
            $nyukin = (int) $ns;
        }
        if ($nyuho === '振込' && $koz === '') {
            throw new KikanMessageException(self::T, '入金先口座が選択されていません');
        }
        if ($nyuho === '現金' && $koz !== '') {
            throw new KikanMessageException(self::T, '入金方法：現金で口座は指定できません');
        }
        $yoybn = (string) $v['yoybn'];
        $yn = (int) substr($yoybn, 0, 2);
        $yr = (int) substr($yoybn, 2, 5);
        $kak = (bool) ($v['nyuKak'] ?? false);
        $kakymd = (int) ($v['kakymd'] ?? 0);
        $opecd = (int) $request->session()->get('login_id', '0');
        $today = (int) date('Ymd');
        $nyuymd = (int) $v['nyuymd'];
        $keiymd = (int) $v['keiymd'];
        // 顧客の住所など（現行は顧客コードを入れたときに隠れた欄へ読んでいる）
        $k = $this->repo->kokyakuAll($kokcd) ?? [];
        $s = static fn (string $c) => (string) ($k[$c] ?? '');

        $this->repo->tx(DbException::INSERT, function () use ($yn, $yr, $nyuymd, $keiymd, $today, $gaku, $nyukin, $chkNyu, $kokcd, $kokkj, $s, $k, $opecd, $kak, $kakymd, $nyuho, $koz) {
            $nb = $this->repo->saibanLock('NYUNO');
            if ($nb === null) {
                throw new KikanMessageException(self::T, 'DBの更新が失敗しました', 500);
            }
            $nr = (int) $nb['newno'] + 1;
            $this->repo->saibanUpdate('NYUNO', $nr, $today);
            $this->repo->insertRow('syosai_Insert', 'f_yoyakusyosai', [
                'ynendo' => $yn, 'yrenbn' => $yr, 'siyoub' => $keiymd, 'rewymd' => $today, 'entymd' => $today, 'cyusyar' => $gaku, 'gokeir' => $gaku,
                'kftng' => $gaku, 'yoyeda' => 1, 'siyouh1' => 'A', 'statim' => 900, 'endtim' => 1230, 'sisecd' => '03', 'heyacd' => '5105',
                'ryoh1' => 'A', 'tantou1' => $opecd, 'zei1' => 8, 'zei2' => 8,
            ]);
            $this->repo->insertRow('kyotu_Insert', 'f_yoyakukyotu', [
                'ynendo' => $yn, 'yrenbn' => $yr, 'staymd' => $keiymd, 'endymd' => $keiymd, 'yoyakb' => $today, 'sinseb' => $today, 'kyokab' => $today,
                'entymd' => $today, 'nyukin' => $gaku, 'cyusyar' => $gaku, 'gokeir' => $gaku, 'seisum' => $gaku, 'kftng' => $gaku,
                'kokkj' => $kokkj, 'kokrya' => $s('kokrya'), 'gyocd' => (int) ($k['gyocd'] ?? 0), 'kokcd' => $kokcd, 'kokkn' => $s('kokkn'),
                'kokpst' => $s('kokpst'), 'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'),
                'daikj' => $s('daikj'), 'daikn' => $s('daikn'), 'daiyak' => $s('daiyak'), 'tantcd1' => $opecd,
                'kakflg' => $kak ? 1 : 0, 'rewymd' => $kak ? $kakymd : 0,
                'maxeda' => 1, 'dankai' => '5', 'moyonm' => '月極駐車場', 'saiji' => 3, 'mokucd' => 99, 'seiinf' => 'S', 'seieda' => 1,
                'moyorya' => '月極駐車場', 'jiyokn' => 1,
            ]);
            $this->henko($yn, $yr, $opecd, $today);
            $this->repo->insertRow('seikyu_Insert', 'f_seikyu', [
                'snendo' => $yn, 'srenbn' => $yr, 'seikj' => $kokkj, 'seikn' => $s('kokkn'), 'seipst' => $s('kokpst'), 'addr1' => $s('addr1'),
                'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'), 'seitel' => $s('daitel'),
                'sonotr' => $gaku, 'gokeir' => $gaku, 'sonots' => $gaku, 'gokeis' => $gaku, 'seikyb' => $nyuymd, 'nouki' => $keiymd,
                'rewymd' => $today, 'entymd' => $today, 'seieda' => 1, 'seisyu' => 'S',
                'sonotn' => $nyukin, 'gokein' => $nyukin, 'nyusta' => $chkNyu ? 1 : 3,
            ]);
            $this->repo->insertRow('nyukin_Insert', 'f_nyukin', [
                // 現行：入金番号の年度は予約番号の年度
                'nnendo' => $yn, 'nrenbn' => $nr, 'snendo' => $yn, 'srenbn' => $yr,
                'nyuho' => $nyuho === '現金' ? 0 : 1, 'nyukoz' => $nyuho === '現金' ? 0 : (int) $koz,
                'nyuymd' => $nyuymd, 'syorib' => $today, 'rewymd' => $today, 'entymd' => $today,
                'kakflg' => $kak ? 2 : 0, 'kakymd' => $kak ? $kakymd : 0, 'seieda' => 1, 'zei' => 8, 'takin' => $nyukin, 'gokkin' => $nyukin,
            ]);
            if ($kak && $this->repo->nyukinKakymdCnt($kakymd) > 0) {
                $now = new \DateTimeImmutable();
                $this->repo->idojyohounkInsert([
                    'entymd' => (int) $now->format('Ymd'), 'enttim' => (int) $now->format('His'), 'title' => '駐車場使用料確定日指定',
                    'kakymd' => $kakymd, 'seikyuno' => sprintf('%02d%05d001', $yn, $yr), 'sumi' => 0,
                ]);
            }
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '登録しました。']]]);
    }

    /** 削除（現行 btnDelC_Click：予約共通・予約詳細・請求・入金をその番号で消す）。確認は画面で出す */
    public function cyusyaDestroy(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:12']]);
        $no = substr($v['seino'], 0, 7);
        if (strlen($no) !== 7 || ! ctype_digit($no)) {
            throw new KikanMessageException(self::T, '行を選択してください');
        }
        $this->repo->tx(DbException::DELETE, fn () => $this->repo->cyusyaDelete((int) substr($no, 0, 2), (int) substr($no, 2, 5)));

        return response()->json(['messages' => [['title' => self::T, 'message' => 'データを削除しました。']]]);
    }

    // ================= 共通 =================

    /** 消費税率（現行 SyohizeiSet：入金日と運用条件の適用日 2〜4 で決める） */
    private function zei(int $date): int
    {
        $u = $this->repo->unyo() ?? [];
        if ((int) ($u['tekib2'] ?? 0) <= $date) {
            if ((int) ($u['tekib3'] ?? 0) <= $date) {
                return (int) ((int) ($u['tekib4'] ?? 0) <= $date ? ($u['zei4'] ?? 0) : ($u['zei3'] ?? 0));
            }

            return (int) ($u['zei2'] ?? 0);
        }

        return (int) ($u['zei1'] ?? 0);
    }

    /** @return list<array{cd:string,name:string,suryo:int,tani:string,tanka:int,siryo:int,id:int|null}> */
    private function inputRows(int $entno, int $date): array
    {
        return array_map(fn ($r) => [
            'cd' => (string) $r['cd'], 'name' => (string) ($r['name'] ?? ''), 'suryo' => (int) ($r['suryo'] ?? 0), 'tani' => (string) ($r['tani'] ?? ''),
            'tanka' => (int) ($r['tanka'] ?? 0), 'siryo' => (int) ($r['siryo'] ?? 0), 'id' => $r['id'] === null ? null : (int) $r['id'],
        ], $this->repo->inputRows($entno, $date));
    }

    /** 予約変更履歴（現行 InsertYoyakuKyotuTrn → InsertYoyakuHenkoRirekiKyotuTrn：前の予約番号を 0 として比べた「予約番号」の1行） */
    private function henko(int $yn, int $yr, int $opecd, int $today): void
    {
        $this->repo->insertRow('henko_Insert', 'f_yoyakuhenkorireki', [
            'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 0, 'chgymd' => $today, 'chgcd' => $opecd, 'chgnm' => '予約番号', 'chgkbn' => 'X',
            'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => sprintf('%02d%05d', $yn, $yr), 'wsid' => '', 'rewymd' => 0, 'entymd' => $today,
        ]);
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    private static function kakuteiRow(array $r): array
    {
        $flg = (int) $r['kakflg'];

        return [
            'jyotai' => [0 => '処理前', 1 => '処理中', 2 => '確定済'][$flg] ?? '確定取消', 'id' => (int) $r['id'], 'entno' => (int) $r['entno'],
            'siyoub' => (int) $r['siyoub'], 'basyo' => (string) $r['basyo'], 'kokcd' => (string) $r['kokcd'], 'kokkj' => (string) $r['kokkj'],
            'bihnm' => (string) ($r['bihnm'] ?? ''), 'suryo' => (int) $r['suryo'], 'tanka' => (int) $r['tanka'], 'zenjitu' => (string) $r['zenjitu'],
            'siryo' => (int) $r['siryo'], 'rewymd' => (int) $r['rewymd'], 'entymd' => (int) $r['entymd'], 'kakymd' => (int) $r['kakymd'],
            'kakflg' => $flg, 'ryono' => (int) $r['ryono'],
        ];
    }

    private static function addDays(int $ymd, int $n): int
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));

        return $d ? (int) $d->modify("{$n} day")->format('Ymd') : 0;
    }

    private function tmpDir(): string
    {
        $tmp = storage_path('app/tmp');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        return $tmp;
    }

    private function output(Spreadsheet $book, string $format, string $name): Response
    {
        if ($format === 'html') {
            return response()->stream(function () use ($book) {
                $w = new Html($book);
                $w->writeAllSheets();
                $w->setEmbedImages(true);
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), $name,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
