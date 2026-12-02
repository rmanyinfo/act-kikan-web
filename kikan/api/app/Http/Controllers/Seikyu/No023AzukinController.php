<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seikyu;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Seikyu\No023SeikyuJohoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.23 請求情報（料金情報）の預り金（現行 FormSeikyuNyuryoku の「預り金情報」と FormSeikyuAzukin）
 *
 *   GET    /api/seikyu/no023/azukin/saiban                 採番（btnAsaiyobi_Click の新規：予約番号の見込み）
 *   GET    /api/seikyu/no023/azukin?seino=&seieda=         呼出（btnAsaiyobi_Click の呼び出し → FuncAzukinInfoDisp）
 *   GET    /api/seikyu/no023/azukin/kokkj?kokcd=           顧客コードを入れたときの顧客名（txtAkokcd_Leave）
 *   GET    /api/seikyu/no023/azukin/list?kokcd=            預り金あり（FormSeikyuAzukin）
 *   POST   /api/seikyu/no023/azukin                        新規登録（btnAzukinInfoRegist_Click → FuncAzukinTourokuShori(True)）
 *   PUT    /api/seikyu/no023/azukin                        修正/更新（btnAedit_Click → FuncAzukinTourokuShori(False)）
 *   DELETE /api/seikyu/no023/azukin                        預り金を削除（btnAdelete_Click → DeleteAzukarikin）
 *   POST   /api/seikyu/no023/azukin/henkin                 返金登録（btnAhenkintouroku_Click → FuncAzukinHenkinShori）
 *   入金充当（btnAnyujyu_Click）は入金登録（No023SeikyuJohoController::nyukinStore の jutoSeino）で行う
 *
 * 現行の動き・くせは docs/画面/No023_請求情報.md の 5-6。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
 */
class No023AzukinController extends Controller
{
    private const T = '預り金入力';

    /** 預り金のダミー予約の催物名（現行 _AZUKIN_KEY） */
    public const AZUKIN_KEY = '預り金';

    public function __construct(private readonly No023SeikyuJohoRepository $repo)
    {
    }

    /** 採番（現行 FuncYoyakuSaibanShori：最終値＋1 を見せるだけ。番号を取るのは登録のとき） */
    public function saiban(): JsonResponse
    {
        [$nendo, $renbn] = $this->nextNo('YOYANO', false);

        return response()->json(['seino' => sprintf('%02d%05d', $nendo, $renbn), 'seieda' => '01']);
    }

    /** 呼出（現行 btnAsaiyobi_Click の呼び出し → FuncAzukinInfoDisp） */
    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:10'], 'seieda' => ['nullable', 'string', 'max:5']]);
        [$nendo, $renbn] = self::splitSeino($v['seino']);
        $seieda = No023SeikyuJohoController::valInt((string) ($v['seieda'] ?? '0'));
        $seikyu = $this->repo->seikyu($nendo, $renbn, $seieda);
        if ($seikyu === null) {
            return $this->msg(self::T, '該当する預り金データが見つかりません。', 404);
        }

        return response()->json(['azukin' => $this->disp($nendo, $renbn, $seieda, $seikyu)]);
    }

    /**
     * 預り金情報の表示（現行 FuncAzukinInfoDisp）。預り金のダミー予約でなければ null（現行は何も表示しない）
     *
     * @param  array<string, mixed>  $seikyu
     * @return array<string, mixed>|null
     */
    private function disp(int $nendo, int $renbn, int $seieda, array $seikyu): ?array
    {
        $k = $this->repo->kyotu($nendo, $renbn);
        if ($k === null || trim((string) $k['moyonm']) !== self::AZUKIN_KEY) {
            return null;
        }
        $d = [
            'seino' => sprintf('%02d%05d', $nendo, $renbn), 'seieda' => sprintf('%02d', $seieda),
            'kokcd' => trim((string) ($k['kokcd'] ?? '')), 'kokkj' => (string) ($k['kokkj'] ?? ''),
            'azuzan' => (int) $seikyu['azuzan'], 'nyuymd' => (int) $seikyu['seikyb'],
            'nyukin' => null, 'azkbn' => '', 'nyuho' => '', 'nyukoz' => '', 'biko' => '', 'kakutei' => false, 'kakymd' => 0,
            'nyukinno' => '', 'henkinymd' => 0,
        ];
        $list = $this->repo->azukinNyukinList($nendo, $renbn, $seieda);
        if ($list !== []) {
            // 一番新しい入金（現行 lstNyukin の最後の行）
            $n = $list[count($list) - 1];
            $d['nyuymd'] = (int) $n['nyuymd'];
            $d['nyukin'] = (int) $n['azukin'];
            $d['azkbn'] = (string) $n['azukbn'];
            $d['nyuho'] = (string) $n['nyuho'];
            $d['nyukoz'] = (int) $n['nyuho'] === 0 ? '' : (string) $n['nyukoz'];
            $d['kakutei'] = (int) $n['kakflg'] !== 0;
            $d['biko'] = (string) ($n['biko'] ?? '');
            $d['kakymd'] = (int) $n['kakymd'];
            if ((int) $n['azukbn'] === 5 && count($list) >= 2) {
                // 返金済：入金日・入金金額・入金方法・口座・入金番号・備考は、その前の入金（預かったとき）を出す
                $b = $list[count($list) - 2];
                $d['nyuymd'] = (int) $b['nyuymd'];
                $d['nyukin'] = (int) $b['azukin'];
                $d['nyuho'] = (string) $b['nyuho'];
                $d['nyukoz'] = (int) $b['nyuho'] === 0 ? '' : (string) $b['nyukoz'];
                // 現行は「0埋めなし」で出す（例：26-123）
                $d['nyukinno'] = (int) $b['nnendo'] . '-' . (int) $b['nrenbn'];
                $d['biko'] = (string) ($b['biko'] ?? '');
                // 返金日：区分が返金済の最初の入金の入金日（現行 FuncHenkinBiGet）
                foreach ($list as $x) {
                    if ((int) $x['azukbn'] === 5) {
                        $d['henkinymd'] = (int) $x['nyuymd'];
                        break;
                    }
                }
            }
        }

        return $d;
    }

    public function kokkj(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:10']]);

        return response()->json(['kokkj' => $this->repo->kokkj($v['kokcd']) ?? '']);
    }

    /** 預り金あり（現行 FormSeikyuAzukin の FuncAzukinListDisp） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['nullable', 'string', 'max:10']]);
        $kokcd = (string) ($v['kokcd'] ?? '');
        $rows = $this->repo->azukinDialogList($kokcd);
        // 2017.06.20 預り金残高が 0 の行は出さない。ただし全部 0 なら全部出す
        $nonZero = array_values(array_filter($rows, fn ($r) => (int) ($r['azuzan'] ?? 0) !== 0));
        if ($nonZero !== []) {
            $rows = $nonZero;
        }
        $out = [
            'kokcd' => $kokcd, 'kokkj' => $this->repo->kokkj($kokcd) ?? '',
            'rows' => array_map(fn ($r) => [
                'seino' => (string) ($r['seino'] ?? ''), 'nyukinno' => (string) ($r['nyukinno'] ?? ''), 'azukbn' => (string) ($r['azukbn'] ?? ''),
                'nyuymd' => (int) ($r['nyuymd'] ?? 0), 'azukin' => (int) ($r['azukin'] ?? 0), 'azuzan' => (int) ($r['azuzan'] ?? 0),
                'nyuho' => (int) ($r['nyuho'] ?? 0), 'nyukoz' => (int) ($r['nyukoz'] ?? 0), 'rewymd' => (int) ($r['rewymd'] ?? 0), 'biko' => (string) ($r['biko'] ?? ''),
            ], $rows),
        ];
        if ($rows === []) {
            // 現行はここで表の0行目に書こうとしてシステムエラーになり、この文は出ない。Web 版は文を出す
            $out['messages'] = [['title' => '請求対象検索', 'message' => '対象データがありません。']];
        }

        return response()->json($out);
    }

    /** 入力のチェック（現行 FuncAzukinErrorCheckTouroku） */
    private function check(array $v, bool $fromNyukin): void
    {
        $nyuho = $v['nyuho'] ?? null;
        if (! in_array((string) $nyuho, ['0', '1'], true)) {
            throw new KikanMessageException(self::T, '入力方法を選択してください', 422);
        }
        if (trim((string) ($v['azkbn'] ?? '')) === '') {
            throw new KikanMessageException(self::T, '預り金区分を選択してください。', 422);
        }
        if (! $fromNyukin) {
            if ((int) ($v['nyukin'] ?? 0) === 0) {
                throw new KikanMessageException(self::T, '入金金額を入力してください', 422);
            }
            if ((string) $nyuho === '1' && trim((string) ($v['nyukoz'] ?? '')) === '') {
                throw new KikanMessageException(self::T, '入金先口座が選択されていません', 422);
            }
        }
    }

    private const RULES = [
        'seino' => ['nullable', 'string', 'max:10'], 'seieda' => ['nullable', 'string', 'max:5'],
        'kokcd' => ['nullable', 'string', 'max:10'], 'kokkj' => ['nullable', 'string', 'max:60'],
        'nyuymd' => ['required', 'integer'], 'azkbn' => ['nullable', 'string', 'max:5'], 'nyukin' => ['nullable', 'integer'],
        'azuzan' => ['nullable', 'integer'], 'nyuho' => ['nullable', 'string', 'max:2'], 'nyukoz' => ['nullable', 'string', 'max:5'],
        'biko' => ['nullable', 'string', 'max:30'], 'kakutei' => ['boolean'], 'kakymd' => ['nullable', 'integer'],
        'nkakutei' => ['boolean'], 'nkakymd' => ['nullable', 'integer'], 'nyukinno' => ['nullable', 'string', 'max:20'],
        'mode' => ['nullable', 'in:add,nyukin'], 'checkOnly' => ['boolean'],
    ];

    /** 新規登録（現行 FuncAzukinTourokuShori(True) → InsertAzukarikin） */
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate(self::RULES);
        $fromNyukin = ($v['mode'] ?? 'add') === 'nyukin';
        $this->check($v, $fromNyukin);
        $amount = (int) ($v['nyukin'] ?? 0);
        [$nendo, $renbn] = self::splitSeino((string) ($v['seino'] ?? ''));
        $seieda = No023SeikyuJohoController::valInt((string) ($v['seieda'] ?? '0'));
        if ($request->boolean('checkOnly')) {
            // 確認の文（現行：請求番号と、その時点の入金番号の見込み）
            if ($nendo === 0 && $renbn === 0) {
                [$nendo, $renbn] = $this->nextNo('YOYANO', false);
                $seieda = 1;
            }
            [$nn, $nr] = $this->nextNo('NYUNO', false);

            return response()->json(['confirm' => [
                'title' => self::T, 'okOnly' => $fromNyukin,
                'message' => sprintf("請求番号：%02d%05d-%02d\n\n入金番号：%02d%06d\n\nこの内容で登録します。", $nendo, $renbn, $seieda, $nn, $nr),
            ]]);
        }

        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
        $seino = $this->repo->tx(DbException::INSERT, function () use ($v, $amount, $nendo, $renbn, $seieda, $opecd) {
            $now = now();
            $today = (int) $now->format('Ymd');
            // 予約番号：採番した番号を使い、採番の最終値をその番号にする（現行 UpdateSaibankanri("YOYANO", yrenbn)）
            $sb = $this->repo->saibanLock('YOYANO');
            if ($sb === null) {
                throw new KikanMessageException('採番エラー', '採番情報が見つかりません。', 500);
            }
            if ($nendo === 0 && $renbn === 0) {
                // 採番せずに登録したとき（現行はここでシステムエラーになる）。Web 版はここで採番する
                [$nendo, $renbn] = $this->nextNo('YOYANO', true, $sb);
                $seieda = 1;
            } elseif ($this->repo->yoyanoUsed($nendo, $renbn)) {
                // Web 版で足した：ほかの人が同じ番号で先に登録した
                throw new KikanMessageException(self::T, "この預り金番号はほかで使われました。\n採番/呼出からやり直してください。", 409);
            }
            $this->repo->saibanUpdate('YOYANO', $renbn, $today);
            [$nn, $nr] = $this->nextNo('NYUNO', true);
            $this->repo->saibanUpdate('NYUNO', $nr, $today);

            $nyuymd = (int) $v['nyuymd'];
            $row = $this->nyukinRow($v, $amount, $nn, $nr, $nendo, $renbn, $seieda, 0, $today);
            $this->repo->nyukinInsert($row);

            $kokkj = (string) ($v['kokkj'] ?? '');
            $kyotu = [
                'ynendo' => $nendo, 'yrenbn' => $renbn, 'maxeda' => $seieda, 'staymd' => $nyuymd, 'endymd' => $nyuymd,
                'saiji' => 3, 'dankai' => '5', 'moyonm' => self::AZUKIN_KEY, 'mokucd' => 99, 'gyocd' => 99,
                'kokcd' => (string) ($v['kokcd'] ?? ''), 'kokkj' => $kokkj, 'kokkn' => '', 'kounou' => 1, 'tantcd1' => $opecd,
                'seiinf' => 'S', 'seieda' => 1, 'nyukin' => $amount, 'gokeir' => $amount, 'seisum' => $amount,
                'yoyakb' => $nyuymd, 'sinseb' => $nyuymd, 'kyokab' => $nyuymd, 'jisflg' => 1, 'jisymd' => $nyuymd, 'jiyokn' => 1,
                'entymd' => $today, 'kenkn1' => 'ベッシノトオリ',
            ];
            $this->repo->kyotuInsertAzukin($kyotu);
            // 予約変更履歴：前の予約番号を 0 として比べるので「予約番号」の1行だけ（現行 InsertYoyakuHenkoRirekiKyotuTrn）
            $this->repo->henkoInsert([
                'ynendo' => $nendo, 'yrenbn' => $renbn, 'yoyeda' => 0, 'chgymd' => $today, 'chgcd' => $opecd, 'chgnm' => '予約番号', 'chgkbn' => 'X',
                'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => sprintf('%02d%05d', $nendo, $renbn), 'wsid' => '', 'rewymd' => 0, 'entymd' => $today,
            ]);
            // ダミーの予約詳細（現行 InsertAzukarikin：21・7101、9:00〜12:30、曜日は 日=1〜土=7）
            $youbcd = (int) \DateTimeImmutable::createFromFormat('Ymd', sprintf('%08d', $nyuymd))->format('w') + 1;
            $this->repo->syosaiInsertAzukin([
                'ynendo' => $nendo, 'yrenbn' => $renbn, 'yoyeda' => 1, 'siyoub' => $nyuymd, 'youbcd' => $youbcd, 'siyouh1' => 'A',
                'statim' => 900, 'endtim' => 1230, 'sisecd' => '21', 'heyacd' => '7101', 'ryoh1' => 'A', 'tantou1' => $opecd,
                'honh1' => 'A', 'h_sta1' => 900, 'h_end1' => 1230, 'telkbn' => 2, 'seiinf' => 'S', 'bihflg' => 1, 'entymd' => $today,
            ]);
            $this->repo->seikyuInsert(self::seikyuRow([
                'snendo' => $nendo, 'srenbn' => $renbn, 'seieda' => $seieda, 'seikj' => $kokkj, 'seisyu' => 'S', 'seikbn' => 1,
                'seigaku' => $amount, 'azukin' => $amount, 'azuzan' => $amount, 'gokein' => $amount, 'nyusta' => 0,
                'seikyb' => $nyuymd, 'nouki' => $nyuymd, 'rewymd' => $today, 'entymd' => $today,
            ]));
            // 確定処理日を指定したとき：異動情報。確定日は入金情報の「確定処理日を指定」を見る（現行のまま。2017.11.09[872]）
            if ((bool) ($v['kakutei'] ?? false)) {
                $this->repo->idojyohounkInsert([
                    'entymd' => $today, 'enttim' => (int) $now->format('His'), 'title' => '確定処理日指定登録',
                    'kakymd' => (bool) ($v['nkakutei'] ?? false) ? (int) ($v['nkakymd'] ?? 0) : $row['kakymd'],
                    // 現行はこの場合だけ「1234567-01」の形で書く
                    'seikyuno' => sprintf('%02d%05d-%02d', $nendo, $renbn, $seieda), 'sumi' => 0,
                ]);
            }

            return sprintf('%02d%05d-%02d', $nendo, $renbn, $seieda);
        });

        return response()->json(['seino' => $seino, 'messages' => [['title' => self::T, 'message' => '登録しました。']]]);
    }

    /** 修正/更新（現行 FuncAzukinTourokuShori(False) → UpdateSeikyu・UpdateNyukin） */
    public function update(Request $request): JsonResponse
    {
        $v = $request->validate(self::RULES);
        $this->check($v, false);
        // 現行は入金番号（txtAnyukinno）が空だと、ここでシステムエラーになり更新しない。
        // 入金番号が入るのは「預り金あり」から開いたときと、返金済の預り金を表示したとき
        $sp = explode('-', trim((string) ($v['nyukinno'] ?? '')));
        if (count($sp) < 2) {
            return $this->msg(self::T, '更新できませんでした。', 422);
        }
        [$nendo, $renbn] = self::splitSeino((string) ($v['seino'] ?? ''));
        $seieda = No023SeikyuJohoController::valInt((string) ($v['seieda'] ?? '0'));
        $amount = (int) ($v['nyukin'] ?? 0);
        $this->repo->tx(DbException::UPDATE, function () use ($v, $sp, $nendo, $renbn, $seieda, $amount) {
            $today = (int) now()->format('Ymd');
            $s = $this->repo->seikyuForUpdate($nendo, $renbn, $seieda);
            if ($s === null) {
                throw new KikanMessageException(self::T, '更新できませんでした。', 404);
            }
            // 現行のまま：合計入金額に入金金額を足す。預り金残高は変えない（入金状態だけ残高で決める）
            $azuzan = (int) $s['azuzan'];
            $this->repo->azukinSeikyuUpdate([
                'snendo' => $nendo, 'srenbn' => $renbn, 'seieda' => $seieda,
                'azuzan' => $azuzan, 'gokein' => (int) $s['gokein'] + $amount, 'nyusta' => $azuzan === 0 ? 3 : 0,
            ]);
            $nn = No023SeikyuJohoController::valInt($sp[0]);
            $nr = No023SeikyuJohoController::valInt($sp[1]);
            $row = $this->nyukinRow($v, $amount, $nn, $nr, $nendo, $renbn, $seieda, 0, $today);
            unset($row['seikbn']); // 現行の f_nyukin_Update.sql は請求区分を書かない
            $this->repo->azukinNyukinUpdate($row);
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '更新しました。']]]);
    }

    /** 預り金を削除（現行 btnAdelete_Click → DeleteAzukarikin） */
    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['seino' => ['required', 'string', 'max:10']]);
        [$nendo, $renbn] = self::splitSeino($v['seino']);
        // 現行の SQL は「年度AND」と空白が足りず、PostgreSQL 15 以降では失敗する（docs 5-6）。Web 版は意図どおり消す
        $this->repo->tx(DbException::UPDATE, fn () => $this->repo->azukinDelete($nendo, $renbn));

        return response()->json(['messages' => [['title' => self::T, 'message' => '削除しました。']]]);
    }

    /** 返金登録（現行 btnAhenkintouroku_Click → FuncAzukinHenkinShori → InsertNyukinWithSaiban） */
    public function henkin(Request $request): JsonResponse
    {
        $v = $request->validate(self::RULES);
        if (! (bool) ($v['kakutei'] ?? false)) {
            return $this->msg('預り金', '「確定処理日を指定」のチェックが外れているので、返金登録ができません', 422);
        }
        $this->check($v, false);
        [$nendo, $renbn] = self::splitSeino((string) ($v['seino'] ?? ''));
        $seieda = No023SeikyuJohoController::valInt((string) ($v['seieda'] ?? '0'));
        $amount = (int) ($v['nyukin'] ?? 0);
        $this->repo->tx(DbException::INSERT, function () use ($v, $nendo, $renbn, $seieda, $amount) {
            $today = (int) now()->format('Ymd');
            $k = $this->repo->kyotu($nendo, $renbn);
            $s = $this->repo->seikyuForUpdate($nendo, $renbn, $seieda);
            if ($k === null || $s === null) {
                throw new KikanMessageException('読込エラー', '予約詳細の読込に失敗しました。', 404);
            }
            [$nn, $nr] = $this->nextNo('NYUNO', true);
            $this->repo->saibanUpdate('NYUNO', $nr, $today);
            // 請求区分は請求のもの（現行 InsertNyukinWithSaiban は vdatSeikyu.seikbn を書く）
            $this->repo->nyukinInsert($this->nyukinRow($v, $amount, $nn, $nr, $nendo, $renbn, $seieda, (int) $s['seikbn'], $today));
            // 予約共通の入金金額は、画面の預り金残高（返金のときは 0）
            $this->repo->kyotuUpdateAzukin($nendo, $renbn, (int) ($v['azuzan'] ?? 0), $today);
            $azuzan = (int) $s['azuzan'] + $amount;
            $this->repo->azukinSeikyuUpdate([
                'snendo' => $nendo, 'srenbn' => $renbn, 'seieda' => $seieda,
                'azuzan' => $azuzan, 'gokein' => (int) $s['gokein'] + $amount, 'nyusta' => $azuzan === 0 ? 3 : 0,
            ]);
        });

        return response()->json(['messages' => [['title' => self::T, 'message' => '更新しました。']]]);
    }

    /**
     * 入金の行（現行 FuncAzukinDataSet）
     *
     * @return array<string, mixed>
     */
    private function nyukinRow(array $v, int $amount, int $nn, int $nr, int $nendo, int $renbn, int $seieda, int $seikbn, int $today): array
    {
        $nyuho = (string) ($v['nyuho'] ?? '') === '0' ? 0 : 1;
        $koz = trim((string) ($v['nyukoz'] ?? ''));
        $kakutei = (bool) ($v['kakutei'] ?? false);

        return [
            'nnendo' => $nn, 'nrenbn' => $nr, 'snendo' => $nendo, 'srenbn' => $renbn, 'seieda' => $seieda,
            'nyukbn' => $amount >= 0 ? 0 : 1, 'nyuho' => $nyuho, 'nyukoz' => $nyuho === 0 || $koz === '' ? 0 : (int) $koz,
            'nyuymd' => (int) $v['nyuymd'], 'siskin' => 0, 'syokin' => 0, 'bihkin' => 0, 'reikin' => 0, 'denkin' => 0, 'takin' => 0,
            'azukin' => $amount, 'gokkin' => $amount, 'zandak' => (int) ($v['azuzan'] ?? 0),
            'ryosyu' => 0, 'ryono' => 0, 'ryoeda' => 0, 'kincd' => '', 'kinnm' => '', 'sitecd' => '', 'sitenm' => '', 'kousyb' => 0, 'kouno' => 0, 'koukn' => '',
            'syorib' => $today, 'kakflg' => $kakutei ? 2 : 0, 'kakymd' => $kakutei ? (int) ($v['kakymd'] ?? 0) : 0,
            'keiflg' => 0, 'keijob' => 0, 'kanmeb' => 0, 'rewymd' => $today, 'entymd' => $today, 'henkbn' => '0',
            'biko' => (string) ($v['biko'] ?? ''), 'chukbn' => '', 'chuymd' => '0', 'chutim' => '0',
            'seikbn' => $seikbn, 'zei' => 0, 'sazukin' => 0, 'azukbn' => No023SeikyuJohoController::valInt((string) ($v['azkbn'] ?? '0')),
            'torkbn' => 0, 'jyoyano' => 0, 'syozei' => 0,
        ];
    }

    /**
     * 請求の行（現行 SeikyuData：決めない文字の列は NULL、数の列は 0）
     *
     * @param  array<string, mixed>  $set
     * @return array<string, mixed>
     */
    private static function seikyuRow(array $set): array
    {
        $text = ['seisyu', 'bunkok', 'seikj', 'seikn', 'seipst', 'addr1', 'addr2', 'addr3', 'addr4', 'seitel'];
        $cols = ['snendo', 'srenbn', 'seieda', 'seisyu', 'seikbn', 'bunkbn', 'bunkok', 'seikj', 'seikn', 'seipst', 'addr1', 'addr2', 'addr3', 'addr4', 'seitel',
            'sisetr', 'syosir', 'bihinr', 'reir', 'sonotr', 'gokeir', 'seigaku', 'bunsei', 'kabusk', 'kongos', 'azukin', 'azuzan', 'kijuns', 'chokas', 'syosis',
            'bihins', 'reis', 'denkis', 'sonots', 'gokeis', 'seikyb', 'nouki', 'seiflg', 'hakosu', 'sisetn', 'syosin', 'bihinn', 'rein', 'sonotn', 'gokein',
            'nyusta', 'nougak', 'rewymd', 'entymd', 'sazukin', 'sazuzan', 'sseencho', 'syoencho', 'cyusyar', 'zatusyu', 'ssryo', 'warikin', 'mchosgk', 'kchosgk',
            'penar', 'sseikyuz', 'sgokeir', 'kftng', 'sftng', 'bngrp', 'ssryor', 'ayoyano', 'ssrn', 'syozei'];
        $row = [];
        foreach ($cols as $c) {
            $row[$c] = array_key_exists($c, $set) ? $set[$c] : (in_array($c, $text, true) ? null : 0);
        }

        return $row;
    }

    /**
     * 次の番号（現行 FuncYoyakuSaibanShori・FuncNyukinSaibanShori：最終値＋1、年度は採番管理の使用年の下2桁）
     *
     * @param  array<string, mixed>|null  $locked  すでにロックして読んだ行
     * @return array{0:int,1:int} [年度, 連番]
     */
    private function nextNo(string $saisyu, bool $lock, ?array $locked = null): array
    {
        $sb = $locked ?? ($lock ? $this->repo->saibanLock($saisyu) : $this->repo->saibanRead($saisyu));
        if ($sb === null) {
            throw new KikanMessageException('採番エラー', '採番情報が見つかりません。', 500);
        }
        $no = (int) $sb['newno'] + 1;
        if ((int) $sb['maxno'] < $no) {
            throw new KikanMessageException('採番エラー', "採番が最大値を超えました。\n管理者へ連絡してください。", 500);
        }
        $siyouy = trim((string) $sb['siyouy']);
        if (! ctype_digit($siyouy) || strlen($siyouy) < 4) {
            throw new KikanMessageException('採番エラー', "採番管理マスターの年度が正しくありません\n管理者へ連絡してください。", 500);
        }

        return [(int) substr($siyouy, 2, 2), $no];
    }

    /** 「2603050」→ [26, 3050]（現行 Substring(0, 2)・Substring(2)） */
    private static function splitSeino(string $seino): array
    {
        $s = trim(explode('-', $seino)[0]);
        if ($s === '') {
            return [0, 0];
        }

        return [No023SeikyuJohoController::valInt(substr($s, 0, 2)), No023SeikyuJohoController::valInt(substr($s, 2))];
    }

    private function msg(string $title, string $message, int $status): JsonResponse
    {
        return response()->json(['messages' => [['title' => $title, 'message' => $message]]], $status);
    }
}
