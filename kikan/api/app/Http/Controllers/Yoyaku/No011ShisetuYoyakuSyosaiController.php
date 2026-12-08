<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Seikyu\No023SeikyuJohoController;
use App\Repositories\Common\MasterRepository;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Repositories\Yoyaku\No011ShisetuYoyakuSyosaiRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\HanteiService;
use App\Services\Yoyaku\No011\BihinIdouOpenException;
use App\Services\Yoyaku\No011\BihinService;
use App\Services\Yoyaku\No011\SyosaiForm;
use App\Services\Yoyaku\No011\SyosaiHyojiService;
use App\Services\Yoyaku\No011\SyosaiStopException;
use App\Services\Yoyaku\No011\SyosaiTourokuService;
use App\Services\Yoyaku\No011\SyoshituService;
use App\Services\Yoyaku\No011\TaheyaKiseiService;
use App\Services\Yoyaku\No011\ZatuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.11 予約詳細（現行 Act.Yoyaku.ShisetuYoyakuSyosai の FormShisetuYoyakuSyosai）
 *
 * 区切り2（表示）で現行のまま再現したもの：
 *   GET /api/yoyaku/no011/combos   コンボの候補（SetComboBoxData のうち DB から読むもの。決まった並びのものは画面に持つ）
 *   GET /api/yoyaku/no011/syosai?yoyano=&eda=&kakutei=&disp=
 *       予約詳細の読込（Load → ReadShoriMain → SetDispData → EditOn/EditOff → SetHeyaName → SetMemoBTN）。
 *       kakutei・disp は、現行で No.8 から渡していた「収入確定済（kakflg = 2）」「ほかの人が編集中」。
 * 現行は値を画面の部品に入れながら、イベント（値の変更）で押せる・押せないを変えていた。
 * Web版は、その結果（最後にどうなっているか）を同じ順で組み立てて返す（en：部品名 → 押せるか）。
 * 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
 *
 * 区切り3（登録・取消）で足したもの：
 *   POST /api/yoyaku/no011/touroku   登録（btnTouroku_Click）
 *   POST /api/yoyaku/no011/torikesi  取消（btnTorikesi_Click）
 *       送るもの：yoyano・eda・kakutei・disp・token（表示したときの印）・tx・sel・chk・memo（画面の値）・answers（確認の答え）
 *       返すもの：できた → { ok:true, message, warnings, form }
 *                 止めた → { ok:false, messages, confirm, form, warnings }
 *       confirm が来たら、画面で確認を出し、OK（はい）なら「押したときの画面の値」に答えを足して送り直す。
 *       キャンセル（いいえ）なら、proceedOnCancel が true のときは false を足して送り直し、そうでなければ form を画面に入れて終わる。
 *   GET syosai に token（表示したときの印）と、市負担適用（chkTeki）が押せるかを足した。
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 *
 * No.17 見積詳細（現行 Act.Yoyaku.MitumoriSyosai）も、このクラスを No017MitumoriSyosaiController で $mitu にして使う。
 * 現行の No.17 は No.11 の写しを直したもので、違うところだけを $mitu で分ける。
 * 2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
 */
class No011ShisetuYoyakuSyosaiController extends Controller
{
    private const TITLE = '予約詳細';

    /** No.17 見積詳細として動かす */
    protected bool $mitu = false;

    /** メッセージの見出し */
    protected string $title = self::TITLE;

    /** No.17 の印を付ける（登録・取消のサービスも No.17 として動かす） */
    protected function forMitu(): void
    {
        $this->mitu = true;
        $this->title = '見積詳細';
        $this->touroku->mitu();
    }

    public function __construct(
        private readonly No011ShisetuYoyakuSyosaiRepository $repo,
        private readonly No008ShisetuYoyakuRepository $yoyaku,
        private readonly MasterRepository $master,
        private readonly RyokinMasterRepository $ryokin,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
        private readonly SyosaiTourokuService $touroku,
        private readonly SyoshituService $syoshitu,
        private readonly ZatuService $zatu,
        private readonly BihinService $bihin,
        private readonly TaheyaKiseiService $taheya,
        private readonly SyosaiHyojiService $hyoji,
    ) {
    }

    public function combos(): JsonResponse
    {
        $c = fn (string $cdsyu) => array_map(fn ($r) => ['cd' => trim((string) $r['cd']), 'nm' => (string) ($r['nihong'] ?? '')], $this->repo->codes($cdsyu));

        return response()->json([
            'tanto' => $c('OPECD'),
            'genmen' => $c('GENMCD'),
            'mokuteki' => $c('MOKUCD'),
            'reisyb' => $c('REISYB'),
            'shisetu' => array_map(fn ($r) => ['cd' => trim((string) $r['sisecd']), 'nm' => (string) $r['sisenm']], $this->repo->shisetu()),
        ]);
    }

    /**
     * メモボタンの色を直す（現行 SetMemoBTN：台帳メモ作成を閉じたあと。画面の使用日・施設・部屋・時間帯で f_memo を見る）
     * 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
     */
    public function memoBtn(Request $request): JsonResponse
    {
        $memo = array_values(array_map(fn ($x) => (bool) $x, (array) $request->input('memo', [])));
        $memo = array_pad(array_slice($memo, 0, 3), 3, false);
        $sisecd = (string) $request->input('sisecd', '');
        $heyacd = (string) $request->input('heyacd', '');
        $ymd = (int) str_replace(['-', '/'], '', (string) $request->input('siyoub', ''));
        $h1 = (string) $request->input('siyouh1', '');
        $h2 = (string) $request->input('siyouh2', '');
        $memoD = 'メモ';
        if ($sisecd !== '' && $heyacd !== '' && ctype_digit($sisecd) && ctype_digit($heyacd) && $ymd > 0) {
            $m = $this->yoyaku->memoCount(sprintf('%02d', (int) $sisecd), sprintf('%04d', (int) $heyacd), $ymd);
            foreach ([[0, 'a', ['A', 'Z'], []], [1, 'p', ['P', 'Z'], ['P']], [2, 'n', ['N', 'Z'], ['N']]] as [$ix, $key, $on1, $on2]) {
                if (in_array($h1, $on1, true) || in_array($h2, $on2, true)) {
                    $memo[$ix] = $m[$key] > 0;
                    if ($m[$key] > 0) {
                        $memoD = 'メモあり';
                    }
                }
            }
        }

        return response()->json(['memo' => $memo, 'memoD' => $memoD]);
    }

    /**
     * キャン中 A・P・N を 1 つ設定・解除する（現行 chkCanA_UPDATE・chkCanP_UPDATE・chkCanN_UPDATE。確認と完了のメッセージは画面で出す）
     *   POST /api/yoyaku/no011/can {yoyano, eda, slot: A|P|N, on, siyoub, sisecd, heyacd}
     *   ・予約状況（画面の使用日・施設・部屋。分割部屋ならその分割した部屋も）の canc{n} を 1／0
     *   ・予約詳細（予約番号・枝番）の canflg{n} を 1／0
     *   現行は登録とは別に、押したときにすぐ書く（画面の値は登録していなくてもそのまま使う）
     * 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」（No.11 のキャン中が押せなかった）
     */
    public function canPost(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'], 'eda' => ['required', 'integer', 'min:0', 'max:999'],
            'slot' => ['required', 'in:A,P,N'], 'on' => ['required', 'boolean'],
            'siyoub' => ['required', 'string', 'max:10'], 'sisecd' => ['required', 'string', 'max:5'], 'heyacd' => ['required', 'string', 'max:10'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException(SyosaiTourokuService::TITLE, '該当の予約番号は未登録です。', 404);
        }
        [$yn, $yr] = [(int) substr($no, 0, 2), (int) substr($no, 2, 5)];
        $n = ['A' => 1, 'P' => 2, 'N' => 3][$v['slot']];
        $on = (bool) $v['on'];
        $ymd = (int) str_replace(['-', '/'], '', $v['siyoub']);
        $sise = sprintf('%02d', (int) $v['sisecd']);
        $hey = sprintf('%04d', (int) $v['heyacd']);
        $this->koshinRepo->tx(function () use ($yn, $yr, $v, $n, $on, $ymd, $sise, $hey): void {
            $set = ["canc{$n}" => $on ? 1 : 0];
            $this->koshinRepo->kiseiSetByHeya($ymd, $sise, $hey, $set);
            $bun = $this->koshinRepo->bunkatuheya($sise, $hey);
            if ($bun !== null) {
                for ($i = 1; $i <= 30; $i++) {
                    $b = \App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService::buncd($bun, $i);
                    if ($b !== '') {
                        $this->koshinRepo->kiseiSetByHeya($ymd, $sise, $b, $set);
                    }
                }
            }
            $this->repo->syosaiCanOne($yn, $yr, (int) $v['eda'], $n, $on);
        });

        return response()->json(['ok' => true]);
    }

    /**
     * 音注意を押したとき（現行 chkOto_CheckedChanged → OTOKiseiAUTO）。確認は無く、押すとすぐ書く
     *   POST /api/yoyaku/no011/oto {yoyano, eda, on, siyoub, sisecd, heyacd, siyouh1, siyouh2}
     *   ・規制マスタにその施設・部屋が無い（m_kisei_chk）：印を付けられない →「「音注意」規制元部屋ではありません」
     *   ・規制マスタにあって、はずすとき、顧客が音注意（m_kokyaku.otoflg = 1）→「音注意顧客のため解除できません。」
     *   ・規制マスタにあれば：分割部屋なら分けた部屋ごとに音規制（マスタ自動）を付け・消し → 予約詳細の otoflg を書く
     *     → 他部屋規制ボタンの色（手動の規制あり／隣接・音規制だけ／無し）を返す
     *   規制マスタに無くて、はずすときは何もしない（現行どおり）
     * 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」
     */
    public function otoPost(Request $request, \App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService $jyokyo, \App\Repositories\Yoyaku\No008ShisetuTourokuRepository $trepo): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'], 'eda' => ['required', 'integer', 'min:0', 'max:999'], 'on' => ['required', 'boolean'],
            'siyoub' => ['required', 'string', 'max:10'], 'sisecd' => ['required', 'string', 'max:5'], 'heyacd' => ['required', 'string', 'max:10'],
            'siyouh1' => ['nullable', 'string', 'max:2'], 'siyouh2' => ['nullable', 'string', 'max:2'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException(SyosaiTourokuService::TITLE, '該当の予約番号は未登録です。', 404);
        }
        [$yn, $yr] = [(int) substr($no, 0, 2), (int) substr($no, 2, 5)];
        $ye = (int) $v['eda'];
        $on = (bool) $v['on'];
        $sise = sprintf('%02d', (int) $v['sisecd']);
        $hey = substr(sprintf('%04d', (int) $v['heyacd']), 0, 4);
        if (! $trepo->kiseiExists($sise, $hey)) {
            return response()->json(['ok' => false, 'checked' => false, 'message' => $on ? '「音注意」規制元部屋ではありません' : null]);
        }
        if (! $on) {
            $k = $this->yoyaku->kyotu($yn, $yr);
            if ($k !== null && (int) ($this->repo->kokyakuOto((string) ($k['kokcd'] ?? '')) ?? 0) === 1) {
                return response()->json(['ok' => false, 'checked' => true, 'message' => '音注意顧客のため解除できません。']);
            }
        }
        $ymd = (int) str_replace(['-', '/'], '', $v['siyoub']);
        $yoyano = (int) $no;
        $h1 = (string) ($v['siyouh1'] ?? '');
        $h2 = (string) ($v['siyouh2'] ?? '');
        $this->koshinRepo->tx(function () use ($jyokyo, $on, $ymd, $sise, $hey, $yoyano, $ye, $h1, $h2, $yn, $yr): void {
            $bun = $this->koshinRepo->bunkatuheya($sise, $hey);
            if ($bun !== null) {
                for ($x = 1; $x <= 30; $x++) {
                    $b = \App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService::buncd($bun, $x);
                    if ($b !== '') {
                        $jyokyo->otoAuto($on, $ymd, $sise, $b, $yoyano, $ye, $h1, $h2, true, $hey);
                    }
                }
            } else {
                $jyokyo->otoAuto($on, $ymd, $sise, $hey, $yoyano, $ye, $h1, $h2, false, $hey);
            }
            $this->repo->otoSet($yn, $yr, $ye, $on);
        });
        // 他部屋規制ボタンの色（現行 OTOKiseiAUTO の終わり）
        $kc = $this->repo->kiseiCount($yoyano, $ye);
        $back = $kc['n1'] > 0 ? ($kc['n2'] > 0 ? 'GradientInactiveCaption' : 'ControlLightLight') : 'ControlLight';

        return response()->json(['ok' => true, 'checked' => $on, 'message' => null, 'tkiseiBack' => $back]);
    }
    /** 予約詳細の読込（現行 Load） */
    public function syosai(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'eda' => ['required', 'integer', 'min:0', 'max:999'],
            'kakutei' => ['nullable', 'boolean'],
            'disp' => ['nullable', 'boolean'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException($this->title, '該当の予約番号は未登録です。', 404);
        }
        $no = substr($no, 0, 7);
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        $eda = (int) $v['eda'];
        // No.17 は収入確定済・編集中を見ない（現行 No.17 は受け取らない・コメントにしてある）
        $kakutei = ! $this->mitu && (bool) ($v['kakutei'] ?? false);
        $disp = ! $this->mitu && (bool) ($v['disp'] ?? false);

        return response()->json($this->hyoji->hyoji($no, $yn, $yr, $eda, $kakutei, $disp, $this->mitu, $this->title));
    }

    /** 登録（現行 btnTouroku_Click） */
    public function tourokuPost(Request $request): JsonResponse
    {
        return $this->post($request, true);
    }

    /** 取消（現行 btnTorikesi_Click） */
    public function torikesiPost(Request $request): JsonResponse
    {
        return $this->post($request, false);
    }

    /** 使用料計算（現行 btnCalc_Click → CheckAndEdit。書かない）2026-12-03 区切り5 */
    public function calcPost(Request $request): JsonResponse
    {
        return $this->post($request, true, true);
    }

    private function post(Request $request, bool $touroku, bool $calc = false): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'eda' => ['required', 'integer', 'min:0', 'max:999'],
            'kakutei' => ['nullable', 'boolean'],
            'disp' => ['nullable', 'boolean'],
            'token' => ['nullable', 'string', 'max:100'],
            'tx' => ['required', 'array'],
            'sel' => ['required', 'array'],
            'chk' => ['required', 'array'],
            'memo' => ['nullable', 'array'],
            'answers' => ['nullable', 'array'],
            'sub' => ['nullable', 'boolean'],
            'bflg' => ['nullable', 'boolean'],
            // 備品移動（現行 FormSubBihinIdou）の画面の値。open は画面を開く値をもらう、touroku は画面の値で登録する（2026-12-03 区切り5）
            'idou' => ['nullable', 'array'],
            'idou.mode' => ['required_with:idou', 'string', 'in:open,touroku'],
        ] + ($request->input('idou.mode') === 'touroku' ? self::bihinRules('idou.') : []));
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException($this->title, '該当の予約番号は未登録です。', 404);
        }
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        $eda = (int) $v['eda'];
        $kakutei = ! $this->mitu && (bool) ($v['kakutei'] ?? false);
        $disp = ! $this->mitu && (bool) ($v['disp'] ?? false);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
        $form = SyosaiForm::fromRequest($v);
        $answers = array_map(static fn ($a) => (bool) $a, is_array($v['answers'] ?? null) ? $v['answers'] : []);
        $idou = null;
        if (is_array($v['idou'] ?? null)) {
            $idou = ['mode' => (string) $v['idou']['mode']] + ($v['idou']['mode'] === 'touroku' ? self::bihinInput($v['idou']) : []);
        }

        try {
            $r = $calc
                ? $this->touroku->calc($yn, $yr, $eda, $form, $answers)
                : ($touroku
                ? $this->touroku->touroku($opecd, $yn, $yr, $eda, $kakutei, $disp, (string) ($v['token'] ?? ''), $form, $answers, (bool) ($v['sub'] ?? false), (bool) ($v['bflg'] ?? false), $idou)
                : $this->touroku->torikesi($opecd, $yn, $yr, $eda, $kakutei, $disp, $form, $answers));
        } catch (SyosaiStopException $e) {
            return response()->json(['ok' => false, 'messages' => $e->messages, 'confirm' => $e->confirm, 'form' => $e->form, 'warnings' => $e->warnings, 'idou' => $e->idou]);
        } catch (BihinIdouOpenException $e) {
            return response()->json(['ok' => false, 'messages' => [], 'confirm' => null, 'form' => null, 'warnings' => $e->warnings, 'idouData' => $e->data]);
        }

        return response()->json(['ok' => true] + $r);
    }

    // ================================================================ 区切り5 子画面「諸室予約一覧」（現行 FormSubSyoshitu）2026-12-03

    /** @return array{0:int,1:int,2:int} */
    private function key3(Request $request): array
    {
        $no = preg_replace('/\D/', '', (string) $request->input('yoyano', '')) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException($this->title, '該当の予約番号は未登録です。', 404);
        }

        return [(int) substr($no, 0, 2), (int) substr($no, 2, 5), (int) $request->input('eda', 0)];
    }

    /** 諸室の画面の値（一覧の行は決まった項目だけ受け取る） */
    private static function syoshituState(array $st): array
    {
        $rows = [];
        foreach (is_array($st['rows'] ?? null) ? $st['rows'] : [] as $r) {
            $rows[] = [
                'yoyaku' => (bool) ($r['yoyaku'] ?? false), 'heyanm' => (string) ($r['heyanm'] ?? ''), 'syohey' => (string) ($r['syohey'] ?? ''),
                'kai' => (string) ($r['kai'] ?? ''), 'statim' => (string) ($r['statim'] ?? ''), 'endtim' => (string) ($r['endtim'] ?? ''),
                'siyour' => (string) ($r['siyour'] ?? ''), 'gaisen' => (int) ($r['gaisen'] ?? 0), 'gaisnm' => (string) ($r['gaisnm'] ?? ''),
                'timkbn' => (int) ($r['timkbn'] ?? 0), 'syosis' => (string) ($r['syosis'] ?? ''), 'syucd' => (string) ($r['syucd'] ?? ''),
                'heyakbn' => (int) ($r['heyakbn'] ?? 0),
            ];
        }
        $s = static fn (string $k): string => (string) ($st[$k] ?? '');

        return ['statim' => $s('statim'), 'endtim' => $s('endtim'), 'intim' => $s('intim'), 'outtim' => $s('outtim'), 'genmri' => $s('genmri'),
            'tgenmri' => $s('tgenmri'), 'chkGT' => (bool) ($st['chkGT'] ?? false), 'total' => $s('total'), 'daichu' => (bool) ($st['daichu'] ?? false), 'rows' => $rows];
    }

    /** 開く（FormSubSyoshitu_Load） */
    public function syoshitu(Request $request): JsonResponse
    {
        [$yn, $yr, $ye] = $this->key3($request);

        return response()->json($this->syoshitu->load($yn, $yr, $ye));
    }

    /**
     * 部屋・使用日を変えたときの軽減率（現行 cmbHeyacd_Validating・gamen_click の keigen_Check。読むだけ）。
     * kgr が null のときは率を変えない（カレンダーに使用日が無い）
     * 2026-12-04 古屋さん依頼（待ちのうちソースで決められる分）「No.11・17 部屋を変えたときの市負担の確認」
     */
    public function keigen(Request $request): JsonResponse
    {
        $sisecd = trim((string) $request->query('sisecd', ''));
        $heyacd = trim((string) $request->query('heyacd', ''));
        $ymd = (int) preg_replace('/\D/', '', (string) $request->query('siyoub', ''));
        $messages = [];
        $kgr = $this->hyoji->keigenRitu($sisecd, $heyacd, $ymd, function (string $m) use (&$messages) {
            $messages[] = $m;
        });

        return response()->json(['kgr' => $kgr, 'messages' => $messages]);
    }
    /**
     * 直前割引に印を付けたときの割引額（現行 chkWariflg_CheckedChanged：部屋別使用料の wkingk を使用日の期間と時間帯で選ぶ。
     * A・P・N・Z はその値、AP は A＋P、PN は P＋N。ほかの時間帯は金額を変えない＝null）。読むだけ
     * 2026-12-04 古屋さん依頼（待ちのうち人を待たずに進められる分：開いたあとのボタン状態）
     */
    public function warikin(Request $request): JsonResponse
    {
        $sisecd = trim((string) $request->query('sisecd', ''));
        $heyacd = trim((string) $request->query('heyacd', ''));
        $ymd = (int) preg_replace('/\D/', '', (string) $request->query('siyoub', ''));
        $jikan = trim((string) $request->query('siyouh1', '')) . trim((string) $request->query('siyouh2', ''));
        $messages = [];
        $hs = $heyacd === '' ? null : $this->ryokin->heyashiyoryo($sisecd, $heyacd);
        if ($hs === null) {
            $messages[] = '部屋使用料の読込に失敗しました';
            $hs = [];
        }
        $hv = fn (string $c) => (int) ($hs[$c] ?? 0);
        $t = $ymd >= $hv('tekib2') ? ($ymd >= $hv('tekib3') ? ($ymd >= $hv('tekib4') ? 4 : 3) : 2) : 1;
        $w = fn (string $x) => $hv("wkingk{$t}{$x}");
        $kin = match ($jikan) {
            'A' => $w('a'), 'P' => $w('p'), 'N' => $w('n'), 'Z' => $w('z'),
            'AP' => $w('a') + $w('p'), 'PN' => $w('p') + $w('n'),
            default => null,
        };

        return response()->json(['warikin' => $kin === null ? null : number_format($kin), 'messages' => $messages]);
    }
    /** 一覧の操作（予約のチェック・開始・終了・全クリア・再計算） */
    public function syoshituCell(Request $request): JsonResponse
    {
        $v = $request->validate([
            'act' => ['required', 'string', 'in:check,sta,end,clear,calc,inout'],
            'idx' => ['nullable', 'integer'],
            'value' => ['nullable'],
            'state' => ['required', 'array'],
        ]);
        [$yn, $yr, $ye] = $this->key3($request);

        return response()->json($this->syoshitu->cell($yn, $yr, $ye, self::syoshituState($v['state']), $v['act'], (int) ($v['idx'] ?? -1), $v['value'] ?? null));
    }

    /** 登録（TourokuShori） */
    public function syoshituTouroku(Request $request): JsonResponse
    {
        $v = $request->validate(['state' => ['required', 'array']]);
        [$yn, $yr, $ye] = $this->key3($request);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));

        return response()->json($this->syoshitu->touroku($opecd, $yn, $yr, $ye, self::syoshituState($v['state'])));
    }
    // ================================================================ 区切り5 子画面「雑収入一覧」（現行 FormSubZatu）2026-12-03

    /** 開く（予約詳細の備品使用中を付ける。使用中なら確認を返す） */
    public function zatuOpen(Request $request): JsonResponse
    {
        $v = $request->validate(['force' => ['nullable', 'boolean']]);
        [$yn, $yr, $ye] = $this->key3($request);

        return response()->json($this->zatu->open($yn, $yr, $ye, (bool) ($v['force'] ?? false)));
    }

    /** 閉じる（備品使用中をはずす） */
    public function zatuClose(Request $request): JsonResponse
    {
        [$yn, $yr, $ye] = $this->key3($request);
        $this->zatu->close($yn, $yr, $ye);

        return response()->json(['ok' => true]);
    }

    /** 登録（行のキー → 越前〜越後の数） */
    public function zatuTouroku(Request $request): JsonResponse
    {
        $v = $request->validate([
            'q' => ['present', 'array'],
            'q.*' => ['array', 'size:5'],
            'q.*.*' => ['nullable', 'string', 'max:10'],
            'uketuk' => ['nullable', 'string', 'max:5'],
            'saisyu' => ['nullable', 'string', 'max:5'],
            'answers' => ['nullable', 'array'],
        ]);
        [$yn, $yr, $ye] = $this->key3($request);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
        $answers = array_map(static fn ($x) => (bool) $x, (array) ($v['answers'] ?? []));
        $q = array_map(static fn ($r) => array_map(static fn ($x) => (string) ($x ?? ''), array_values((array) $r)), (array) $v['q']);

        return response()->json($this->zatu->touroku($opecd, $yn, $yr, $ye, $q, (string) ($v['uketuk'] ?? ''), (string) ($v['saisyu'] ?? ''), $answers));
    }

    // ================================================================ 区切り5 子画面「設備／備品予約一覧」（現行 FormSubBihin）2026-12-03

    /** 開く（予約詳細の備品使用中を付ける。使用中なら確認を返す。受付担当はログインした人） */
    public function bihinOpen(Request $request): JsonResponse
    {
        $v = $request->validate(['force' => ['nullable', 'boolean']]);
        [$yn, $yr, $ye] = $this->key3($request);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));

        return response()->json($this->bihin->open($yn, $yr, $ye, (bool) ($v['force'] ?? false), $opecd));
    }

    /** 閉じる（備品使用中をはずす） */
    public function bihinClose(Request $request): JsonResponse
    {
        [$yn, $yr, $ye] = $this->key3($request);
        $this->bihin->close($yn, $yr, $ye);

        return response()->json(['ok' => true]);
    }

    /** 登録（行のキー → 越前〜越後の数。出し直した行・再計算の有無・担当・減免） */
    public function bihinTouroku(Request $request): JsonResponse
    {
        $v = $request->validate(['answers' => ['nullable', 'array']] + self::bihinRules(''));
        [$yn, $yr, $ye] = $this->key3($request);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
        $answers = array_map(static fn ($x) => (bool) $x, (array) ($v['answers'] ?? []));

        return response()->json($this->bihin->touroku($opecd, $yn, $yr, $ye, self::bihinInput($v), $answers));
    }

    // ================================================================ 区切り5 子画面「他部屋規制」（現行 FormTaheyaKisei）2026-12-03

    /** 一覧とコンボの候補 */
    public function taheya(Request $request): JsonResponse
    {
        [$yn, $yr, $ye] = $this->key3($request);

        return response()->json($this->taheya->load($yn, $yr, $ye));
    }

    /** 登録（開いたときの一覧 before と、いまの一覧 rows） */
    public function taheyaTouroku(Request $request): JsonResponse
    {
        $rules = [];
        foreach (['before', 'rows'] as $k) {
            $rules += [
                $k => ['present', 'array', 'max:500'],
                "{$k}.*.ymd" => ['required', 'integer', 'min:19000101', 'max:29991231'],
                "{$k}.*.h1" => ['present', 'nullable', 'string', 'in:A,P,N,Z'],
                "{$k}.*.h2" => ['present', 'nullable', 'string', 'in:A,P,N'],
                "{$k}.*.sisecd" => ['required', 'string', 'max:2'],
                "{$k}.*.heyacd" => ['required', 'string', 'max:4'],
                "{$k}.*.kisei" => ['present', 'nullable', 'string', 'max:2'],
                "{$k}.*.biko" => ['present', 'nullable', 'string', 'max:200'],
                "{$k}.*.sisenm" => ['present', 'nullable', 'string', 'max:100'],
                "{$k}.*.heyanm" => ['present', 'nullable', 'string', 'max:100'],
            ];
        }
        $v = $request->validate($rules);
        [$yn, $yr, $ye] = $this->key3($request);
        $norm = static fn (array $xs): array => array_map(static fn (array $r): array => [
            'ymd' => (int) $r['ymd'], 'h1' => (string) ($r['h1'] ?? ''), 'h2' => (string) ($r['h2'] ?? ''),
            'sisecd' => (string) $r['sisecd'], 'heyacd' => (string) $r['heyacd'], 'kisei' => (string) ($r['kisei'] ?? ''),
            'biko' => (string) ($r['biko'] ?? ''), 'sisenm' => (string) ($r['sisenm'] ?? ''), 'heyanm' => (string) ($r['heyanm'] ?? ''),
        ], array_values($xs));

        return response()->json($this->taheya->touroku(self::yoyanoInt($yn, $yr), $ye, $norm((array) $v['before']), $norm((array) $v['rows'])));
    }

    /** 閉じたとき（他部屋規制ボタンの色・押せるか・音注意） */
    public function taheyaClose(Request $request): JsonResponse
    {
        [$yn, $yr, $ye] = $this->key3($request);

        return response()->json($this->taheya->close($yn, $yr, $ye));
    }

    /** 予約番号（年度 2 桁＋連番 5 桁）を数にする */
    private static function yoyanoInt(int $yn, int $yr): int
    {
        return (int) (sprintf('%02d', $yn) . sprintf('%05d', $yr));
    }

    /**
     * 設備備品・備品移動の画面の値の検査（$p は前に付ける名前。備品移動は「idou.」）
     *
     * @return array<string, list<string>>
     */
    private static function bihinRules(string $p): array
    {
        return [
            "{$p}q" => ['present', 'array'],
            "{$p}q.*" => ['array', 'size:5'],
            "{$p}q.*.*" => ['nullable', 'string', 'max:10'],
            "{$p}dirty" => ['present', 'array'],
            "{$p}dirty.*" => ['string', 'max:60'],
            "{$p}all" => ['required', 'boolean'],
            "{$p}keisan" => ['required', 'boolean'],
            "{$p}uketuk" => ['nullable', 'string', 'max:5'],
            "{$p}saisyu" => ['nullable', 'string', 'max:5'],
            "{$p}genmcd" => ['nullable', 'string', 'max:2'],
            "{$p}genmri" => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * @param array<string, mixed> $v 検査した値
     * @return array<string, mixed> BihinService::build の $in
     */
    private static function bihinInput(array $v): array
    {
        return [
            'q' => array_map(static fn ($r) => array_map(static fn ($x) => (string) ($x ?? ''), array_values((array) $r)), (array) ($v['q'] ?? [])),
            'dirty' => array_values(array_map('strval', (array) ($v['dirty'] ?? []))),
            'all' => (bool) ($v['all'] ?? false), 'keisan' => (bool) ($v['keisan'] ?? false),
            'uketuk' => (string) ($v['uketuk'] ?? ''), 'saisyu' => (string) ($v['saisyu'] ?? ''),
            'genmcd' => (string) ($v['genmcd'] ?? ''), 'genmri' => (int) ($v['genmri'] ?? 0),
        ];
    }
}
