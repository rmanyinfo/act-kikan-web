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

    /** No.17 の EditOff で押せなくする部品（収入確定後も入場者数を変えられるようにした現行 No.11 の作りの残り。打合せ情報（grp5）も） */
    private const EDIT_OFF_MITU = ['pnlSub1', 'grp1', 'cmbMokucd1', 'cmbMokucd2', 'txtSubnm1', 'txtSubnm2', 'cmbReisyb1', 'cmbReisyb2', 'txtBiko',
        'txtNinzu1', 'txtNinzu2', 'txtNinzu3', 'grp3', 'grp4', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit', 'btnTorikesi', 'btnTouroku', 'GroupBox1'];

    /** 収入確定後もペナルティなどを変えられるようにした部品（現行 EditOff で押せなくするもの） */
    private const EDIT_OFF = ['numGenmri', 'cmbGenmcd', 'chkTeki', 'chkEiri', 'chkRihaT', 'chkPena', 'txtPenar', 'chkWariflg', 'txtWarikin',
        'dtpSiyoub', 'cmbSisecd', 'cmbHeyacd', 'cmbSiyouh1', 'cmbSiyouh2', 'txtStatim', 'txtEndtim', 'txtINtime', 'txtJsta', 'txtJend',
        'txtRsta1', 'txtRend1', 'txtKaijou1', 'txtHsta1', 'txtHend1', 'txtNyujou1', 'txtReista1', 'txtReiend1', 'txtNinzu1',
        'txtRsta2', 'txtRend2', 'txtKaijou2', 'txtHsta2', 'txtHend2', 'txtNyujou2', 'txtReista2', 'txtReiend2', 'txtNinzu2',
        'txtRsta3', 'txtRend3', 'txtKaijou3', 'txtHsta3', 'txtHend3', 'txtNyujou3', 'txtReista3', 'txtReiend3', 'txtNinzu3',
        'chkReikbn', 'txtTsta', 'txtTend', 'txtSsta', 'txtSend', 'txtOUTtime', 'chkOto', 'chkNet', 'chkKkg', 'grp3', 'grp4', 'GroupBox1',
        'chkCho1', 'grpCho1', 'chkCho2', 'grpCho2', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit', 'btnTorikesi', 'btnTouroku', 'btnCMSyokai'];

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

        // ReadYoyakuKyotu・ReadYoyakuSyosai（無ければ現行と同じメッセージ）
        $k = $this->yoyaku->kyotu($yn, $yr);
        $s = $k === null ? null : $this->repo->syosai($yn, $yr, $eda);
        if ($k === null || $s === null) {
            throw new KikanMessageException($this->title, '該当の予約番号は未登録です。', 404);
        }
        $ki = fn (string $c) => (int) ($k[$c] ?? 0);
        $i = fn (string $c) => (int) ($s[$c] ?? 0);
        $t = fn (string $c) => trim((string) ($s[$c] ?? ''));
        $h = fn (int $n) => $n === 0 ? '' : (string) $n;              // 現行 ToString("#")
        $n0 = fn (int $n) => number_format($n);                      // 現行 ToString("#,##0")
        $messages = [];
        $msg = function (string $m) use (&$messages) {
            $messages[] = ['title' => $this->title, 'message' => $m];
        };

        // ── SetDispData
        $dankai = trim((string) $k['dankai']);
        $label = $this->yoyaku->codeName('DANKAI', $dankai);
        if ($dankai === '1' && $ki('kypymd') !== 0) {
            $label = '仮予約';
        }
        if ($dankai === '2' && $ki('jigyob') !== 0 && $ki('jkcflg') === 1 && $ki('jksflg') !== 1) {
            $label = '計画書決裁中';
        }
        if ($dankai === '2' && $ki('jigyob') !== 0 && $ki('jkcflg') === 1 && $ki('jksflg') === 1) {
            $label = '計画書決裁済';
        }
        if ($dankai === '3' && $ki('sinseb') !== 0 && $ki('ymcflg') === 1 && $ki('ymsflg') !== 1) {
            $label = '申込書決裁中';
        }

        // 使用日（日付にならなければ今日。現行どおり）
        $siyoub = $i('siyoub');
        $ymdOk = checkdate(intdiv($siyoub, 100) % 100, $siyoub % 100, intdiv($siyoub, 10000));
        $ymd = $ymdOk ? $siyoub : (int) date('Ymd');
        $date = sprintf('%04d-%02d-%02d', intdiv($ymd, 10000), intdiv($ymd, 100) % 100, $ymd % 100);
        $youbi = ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'][(int) date('w', (int) strtotime($date))];

        // 部屋のコンボ（SetSisetuName：貸出しする部屋で、主室か、諸室のうち表示区分 2 のもの。名前は使用日に合わせる）
        $sisecd = $t('sisecd');
        $heyaItems = [];
        foreach ($this->master->heya($sisecd, $ymd) as $r) {
            $syukbn = (int) $r['syukbn'];
            if ((int) $r['kaskbn'] === 0 && ($syukbn === 0 || ($syukbn === 1 && (int) $r['heyakbn'] === 2))) {
                $heyaItems[] = ['cd' => trim((string) $r['heyacd']), 'nm' => (string) $r['heyanm_siyoub']];
            }
        }
        // 予約の部屋がコンボに無ければ、その部屋を足す（現行 m_code_HeyaComboChk。貸出ししない部屋なら空）
        $heyacd = $t('heyacd');
        $heyaSel = '';
        if (ctype_digit($heyacd)) {
            $code4 = sprintf('%04d', (int) $heyacd);
            foreach ($heyaItems as $it) {
                if ($it['cd'] !== '' && str_starts_with($code4, $it['cd'])) {
                    $heyaSel = $it['cd'];
                    break;
                }
            }
            if ($heyaSel === '') {
                $add = $this->repo->heyaComboChk($sisecd, $code4, $ymd);
                if ($add !== null) {
                    $heyaItems[] = ['cd' => trim((string) $add['heyacd']), 'nm' => (string) $add['heyanm']];
                }
            }
        }
        // 最後に予約の部屋コードを選ぶ（コンボに無ければ空のまま）
        $heyaSel = in_array($heyacd, array_column($heyaItems, 'cd'), true) ? $heyacd : '';

        // 料金の欄
        $siyouh1 = $t('siyouh1');
        $siyouh2 = $t('siyouh2');
        $ryoh = implode(' ', array_filter([$t('ryoh1'), $t('ryoh2'), $t('ryoh3')], fn ($x) => $x !== ''));
        $pk = $this->repo->cyusyaKen($yn, $yr, $eda);

        // 軽減率（keigen_Check：部屋別使用料の率を使用日で選び、休日区分で平日・休日の率を使う）
        $kgr = $this->keigenRitu($sisecd, $heyaSel, $ymd, $msg) ?? $i('kgritu');

        // 部屋の情報（SetHeyaName のうち値。時間帯区分は使用日で選ぶ）
        $heya = $heyaSel === '' ? null : $this->ryokin->heya($sisecd, $heyaSel);
        $timkbn = '';
        if ($heya !== null) {
            $hy = fn (string $c) => (int) ($heya[$c] ?? 0);
            $timkbn = (string) ($ymd >= $hy('btekib2')
                ? ($ymd >= $hy('btekib3') ? ($ymd >= $hy('btekib4') ? $hy('timkbn4') : $hy('timkbn3')) : $hy('timkbn2'))
                : $hy('timkbn'));
        }

        // キャン中（A・P・N）：時間帯で押せるものが決まり、押せるときだけ印を付ける
        $canEn = match ($siyouh1 . $siyouh2) {
            'A' => [true, false, false], 'P' => [false, true, false], 'N' => [false, false, true],
            'AP' => [true, true, false], 'PN' => [false, true, true], 'AN' => [true, false, true], 'Z' => [true, true, true],
            default => [false, false, false],
        };
        $canChk = [$i('canflg1') === 1 && $canEn[0], $i('canflg2') === 1 && $canEn[1], $i('canflg3') === 1 && $canEn[2]];
        if ($this->mitu) {
            // No.17 にはキャン中が無い（時間帯・部屋はいつも選べる）
            $canEn = [false, false, false];
            $canChk = [false, false, false];
        }

        // 減免の印
        $genmri = $i('genmri');
        $genTeki = '';
        if ($genmri === 0) {
            $genTeki = $i('genmcd') === 0 ? '' : '減免非適用';
        } else {
            $genTeki = $genmri === $i('tgenmri') ? '減免適用中' : ($i('tgenmri') === 0 ? '減免非適用' : '減免変更要');
        }

        // ── 押せる・押せない（現行の順のとおり。書いていない部品は押せる）
        $en = ['chkKkg' => false, 'btnCMSyokai' => false, 'chkCanA' => false, 'chkCanP' => false, 'chkCanN' => false];
        // 2026-12-04：SetDispData で印を付けたときのイベント（現行 chkNet_CheckedChanged：ネット利用に印 → 回線工事が押せる（Designer では押せない）。
        // chkTeki_CheckedChanged：市負担適用に印 → 営利目的は押せない）
        $en['chkKkg'] = $i('net') !== 0;
        if ($i('tekiflg') !== 0) {
            $en['chkEiri'] = false;
        }
        // 市負担適用（SetDispData：顧客が市負担の対象で公益のときだけ決める。営利の印があれば押せない。2026-12-03 区切り3）
        if ($ki('sftnflg') === 1 && $ki('rieflg') === 0) {
            $en['chkTeki'] = $kgr !== 0 && $ymd >= 20150401 && $ymd < 20990331 && $i('nyujou1') <= 1000 && $i('nyujou2') <= 1000;
        }
        if ($i('eiri') !== 0 && $i('tekiflg') === 0) {
            $en['chkTeki'] = false;
        }
        // 時間帯を入れたとき（SetSiyou2）
        if ($siyouh1 === 'Z') {
            $en['cmbSiyouh2'] = false;
        } elseif (! $kakutei) {
            $en['cmbSiyouh2'] = true;
        }
        $en['grpCho1'] = $i('cyoflg1') !== 0;
        $en['grpCho2'] = $i('cyoflg2') !== 0;
        [$en['chkCanA'], $en['chkCanP'], $en['chkCanN']] = $canEn;
        // Can_chk
        $all = 0;
        foreach ([$siyouh1, $siyouh2] as $x) {
            $all += in_array($x, ['A', 'P', 'N'], true) ? 1 : ($x === 'Z' ? 3 : 0);
        }
        $cnt = count(array_filter($canChk));
        $canC = 'なし';   // 画面の初めの値（収入確定済でキャン中が無いときはこのまま）
        if ($cnt === 0) {
            if (! $kakutei) {
                $canC = 'なし';
                $en['cmbHeyacd'] = $en['cmbSiyouh1'] = $en['cmbSiyouh2'] = true;
            }
        } elseif ($all === $cnt) {
            $canC = '全部';
            $en['cmbHeyacd'] = $en['cmbSiyouh1'] = $en['cmbSiyouh2'] = false;
        } else {
            $canC = '一部';
            $en['cmbHeyacd'] = false;
            $en['cmbSiyouh1'] = $en['cmbSiyouh2'] = true;
        }

        // ReadShoriMain の残り（取消済・収入確定済・編集中なら編集させない）
        $torflg = $i('torflg');
        $cancelled = $torflg !== 0 || $dankai === '7';
        if ($cancelled) {
            $msg('当予約は、既に取り消されています');
        }
        $editable = ! $cancelled && ! $kakutei && ! $disp;
        $updateChk = $editable;
        $cancelmati = false;
        if ($this->mitu) {
            if ($editable) {
                // No.17 EditOn（見積のみ作成は打合せ情報を入力させない。キャンセル待ちのボタンは無い）
                foreach (['pnlSub1', 'grp1', 'grp3', 'grp4', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit'] as $c) {
                    $en[$c] = true;
                }
                $en['GroupBox1'] = false;
            } else {
                // No.17 EditOff（取消済のメッセージだけ。収入確定済・確認書の日付は見ない）
                foreach (self::EDIT_OFF_MITU as $c) {
                    $en[$c] = false;
                }
            }
        } elseif ($editable) {
            // EditOn
            foreach (['pnlSub1', 'grp1', 'grp3', 'grp4', 'GroupBox1', 'GroupBox2', 'btnBihinMeisai', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit', 'pnlAction'] as $c) {
                $en[$c] = true;
            }
            $cancelmati = $sisecd !== '' && $heyaSel !== '' && $this->yoyaku->hasCancelmati($siyoub, $sisecd, $heyaSel, $siyouh1, $siyouh2);
            $en['btnCMSyokai'] = $cancelmati;
        } else {
            // EditOff
            foreach (self::EDIT_OFF as $c) {
                $en[$c] = false;
            }
            if ($torflg === 2) {
                // 取消した詳細：前の規制の元として残っていれば「他部屋規制」を押せる
                $en['btnTKisei'] = $this->repo->jyokyoChk((int) $no, $eda);
            }
            $en['btnBihinMeisai'] = true;
            $en['btnCancelmati'] = true;
            if ($disp) {
                $msg('編集中のため閲覧のみ可能です');
            } elseif ($ki('kyokab') !== 0 && $ki('kyokab') <= 20190930) {
                $msg('予約確認書発行日が2019/09/30以前の場合は、データの変更はできません');
                $en['btnTouroku'] = false;
            } elseif ($kakutei) {
                $msg('収入確定済みのため使用人数の登録のみ可能です');
                $en['txtNinzu1'] = $en['txtNinzu2'] = $en['txtNinzu3'] = true;
                $en['btnTouroku'] = true;
            } else {
                // 取消済でも、ペナルティ・調整額は変えられる
                $updateChk = true;
                $en['chkPena'] = true;
                $en['txtPenar'] = $i('penkbn') !== 0;
                $en['chkCho1'] = true;
                $en['grpCho1'] = $i('cyoflg1') !== 0;
                $en['chkCho2'] = true;
                $en['grpCho2'] = $i('cyoflg2') !== 0;
                $en['btnTouroku'] = true;
            }
        }

        // SetHeyaName（外線・諸室入力・リハーサル室単独利用）
        // （部屋が選べていなければ、現行は何もしないで抜ける）
        if ($heyaSel !== '') {
            $en['cmbGaisen'] = $heya !== null && (int) $heya['gaikbn'] !== 0;
        }
        $rihaT = $i('rihatan') !== 0;
        $touColor = false;
        if (! $disp && $heyaSel !== '') {
            $en['btnSyosituEdit'] = $this->repo->syoshituUmu($sisecd, $heyaSel === '0004' ? '0002' : $heyaSel);
            $riha = ($sisecd === '01' && in_array($heyaSel, ['1001', '1002'], true)) || ($sisecd === '02' && $heyaSel === '1001');
            $en['chkRihaT'] = $riha;
            if (! $riha && $rihaT) {
                // 現行：印を外したイベントで、編集できるときは「登録」がピンクになる
                $rihaT = false;
                if ($updateChk) {
                    $touColor = true;
                    $en['btnTouroku'] = true;
                }
            }
        }

        // SetMemoBTN（その日・部屋・時間帯の台帳メモ）
        $memoColor = [$i('memoflg1') === 1, $i('memoflg2') === 1, $i('memoflg3') === 1];
        $memoD = 'メモ';
        if ($sisecd !== '' && $heyaSel !== '' && ctype_digit($sisecd) && ctype_digit($heyaSel)) {
            $m = $this->yoyaku->memoCount(sprintf('%02d', (int) $sisecd), sprintf('%04d', (int) $heyaSel), $ymd);
            foreach ([[0, 'a', ['A', 'Z'], []], [1, 'p', ['P', 'Z'], ['P']], [2, 'n', ['N', 'Z'], ['N']]] as [$ix, $key, $on1, $on2]) {
                if (in_array($siyouh1, $on1, true) || in_array($siyouh2, $on2, true)) {
                    $memoColor[$ix] = $m[$key] > 0;
                    if ($m[$key] > 0) {
                        $memoD = 'メモあり';
                    }
                }
            }
        }

        // 他部屋規制のボタンの色（Load。No.17 には無い）
        $kc = $this->mitu ? ['n1' => 0, 'n2' => 0] : $this->repo->kiseiCount((int) $no, $eda);
        $tkiseiBack = $kc['n1'] > 0 ? ($kc['n2'] > 0 ? 'GradientInactiveCaption' : 'ControlLightLight') : 'ControlLight';

        $sumSonota = $i('denkir') + $i('suidor') + $i('cyusyar') + $i('zatur') + $i('telr');
        $tx = [
            'txtYoyakuNo' => $no, 'txtYoyakuNoEda' => (string) $eda, 'txtMaxEda' => (string) $ki('maxeda'), 'txtDankai' => $dankai,
            'txtYoyakuDankai' => $label, 'txtMoyonm' => (string) ($k['moyonm'] ?? ''), 'txtKokkj' => (string) ($k['kokkj'] ?? ''),
            'txtYoubi' => $youbi,
            'txtStatim' => $h($i('statim')), 'txtINtime' => $h($i('nyukan') !== 0 ? $i('nyukan') : $i('statim')),
            'txtEndtim' => $h($i('endtim')), 'txtOUTtime' => $h($i('taikan') !== 0 ? $i('taikan') : $i('endtim')),
            'txtEnchob' => (string) $i('enchob'), 'txtEnchoa' => (string) $i('enchoa'),
            'txtJunbih' => $t('junbih'), 'txtJsta' => $h($i('j_sta')), 'txtJend' => $h($i('j_end')),
            'txtTekyoh' => $t('tekyoh'), 'txtTsta' => $h($i('t_sta')), 'txtTend' => $h($i('t_end')),
            'txtSueokih' => $t('sueokih'), 'txtSsta' => $h($i('s_sta')), 'txtSend' => $h($i('s_end')),
            'txtSubnm1' => $t('subnm1'), 'txtSubnm2' => $t('subnm2'),
            'txtPenar' => $n0($i('penar')), 'txtWarikin' => $n0($i('warikin')),
            'txtDenkis' => $n0($i('denkis')), 'txtDenkir' => $n0($i('denkir')), 'txtSuidos' => $n0($i('suidos')), 'txtSuidor' => $n0($i('suidor')),
            'txtTelr' => $n0($i('telr')), 'txtReihosei' => $n0($i('reihosei')), 'txtCyusyar' => $n0($i('cyusyar')), 'txtZatur' => $n0($i('zatur')),
            'txtSiser' => $n0($i('skijyr') + $i('schokr')), 'txtSyosir' => $n0($i('syosir')), 'txtReir' => $n0($i('reir') + $i('reihosei')),
            'txtBihinr' => $n0($i('bihinr')), 'txtSonotr' => $n0($sumSonota), 'txtGokeir' => $n0($i('gokeir')),
            'txtSiserKi' => $n0($i('skijyr')), 'txtSiserEn' => $n0($i('schokr')), 'txtSyosirKi' => $n0($i('sskijyg')), 'txtSyosirEn' => $n0($i('sschokg')),
            'txtCyusyarD' => $n0($i('cyusyar')), 'txtWarikinD' => $n0($i('warikin')), 'txtPenarD' => $n0($i('penar')), 'txtPenaltyR' => '',
            'txtKGR' => $n0($kgr), 'txtKoFTG' => $n0($i('kftng')), 'txtShFTG' => $n0($i('sftng')),
            'txtBihinG' => $n0($i('bihinr') + $i('denkir') + $i('suidor')), 'txtpkG' => $n0($pk), 'txtdsG' => $n0($i('denkir') + $i('suidor')),
            'txtZatuG' => $n0($i('zatur') + $i('telr')), 'txttelG' => $n0($i('telr')),
            'txtTimkbn' => $timkbn, 'txtKyukbn' => (string) $i('kyukbn'), 'txtHukkbn' => (string) $i('hukkbn'),
            'txtUchibiko' => (string) ($s['biko'] ?? ''), 'txtzei1' => (string) ($s['zei1'] ?? ''), 'txtzei2' => (string) ($s['zei2'] ?? ''),
            'txtSyukbn' => $heya === null ? '' : (string) (int) $heya['syukbn'],
            'txtSyukbnnm' => $heya === null ? '' : ((int) $heya['syukbn'] === 0 ? '主室' : '諸室'),
            'txtUchi1' => $i('cyoflg1') === 0 ? '' : $t('uchinm1'), 'txtChogk1' => $i('cyoflg1') === 0 ? '' : $n0($i('cyosgk1')),
            'txtTok1' => $i('cyoflg1') === 0 ? '' : $t('uchinm1'), 'txtTokgk1' => $i('cyoflg1') === 0 ? '' : $n0($i('cyosgk1')),
            'txtTokF1' => $i('cyoflg1') !== 0 && $i('kgflg1') !== 0 ? '▲' : '',
            'txtUchi2' => $i('cyoflg2') === 0 ? '' : $t('uchinm2'), 'txtChogk2' => $i('cyoflg2') === 0 ? '' : $n0($i('cyosgk2')),
            'txtTok2' => $i('cyoflg2') === 0 ? '' : $t('uchinm2'), 'txtTokgk2' => $i('cyoflg2') === 0 ? '' : $n0($i('cyosgk2')),
            'txtTokF2' => $i('cyoflg2') !== 0 && $i('kgflg2') !== 0 ? '▲' : '',
            'txtSaihsk' => $t('saihsk'), 'txtTimehsk' => $t('timehsk'),
            'txtYotenin1' => $n0($i('yotenin1')), 'txtYotenin2' => $n0($i('yotenin2')),
            'txtEizohsk' => $t('eizohsk'), 'txtCablehsk' => $t('cablehsk'), 'txtMochihsk' => $t('mochihsk'),
            'txtEathsk' => $t('eathsk'), 'txtGyonm' => $t('gyonm'), 'txtBupphsk' => $t('bupphsk'), 'txtNimohsk' => $t('nimohsk'),
            'txtCanC' => $canC, 'txtMemoD' => $memoD,
        ];
        foreach ([1, 2, 3] as $j) {
            $tx += [
                "txtRihah{$j}" => $t("rihah{$j}"), "txtRsta{$j}" => $h($i("r_sta{$j}")), "txtRend{$j}" => $h($i("r_end{$j}")),
                "txtKaijou{$j}" => $h($i("kaijou{$j}")),
                "txtHonh{$j}" => $t("honh{$j}"), "txtHsta{$j}" => $h($i("h_sta{$j}")), "txtHend{$j}" => $h($i("h_end{$j}")),
                "txtNyujou{$j}" => $n0($i("nyujou{$j}")), "txtReista{$j}" => $h($i("reista{$j}")), "txtReiend{$j}" => $h($i("reiend{$j}")),
                "txtNinzu{$j}" => $n0($i("ninzu{$j}")),
            ];
        }
        $code2 = fn (int $n) => $n === 0 ? '' : sprintf('%02d', $n);

        return response()->json([
            'yoyano' => $no,
            'eda' => $eda,
            // 表示したときの印（登録のとき、ほかの人が変えていないかを見る。現行 UpdateMaeCheck）
            'token' => SyosaiTourokuService::token($this->koshinRepo->syosai($yn, $yr, $eda) ?? []),
            'kokcd' => (string) ($k['kokcd'] ?? ''),
            'tx' => $tx,
            // コンボの値（現行 SelectedValue に入れた値。候補に無ければ空になる）
            'sel' => [
                'cmbTanto1' => $i('tantou1') === 0 ? '' : sprintf('%05d', $i('tantou1')),
                'cmbTanto2' => $i('tantou2') === 0 ? '' : sprintf('%05d', $i('tantou2')),
                'cmbGenmcd' => $code2($i('genmcd')), 'cmbSisecd' => $sisecd, 'cmbHeyacd' => $heyaSel,
                'cmbGaisen' => $heya === null ? '' : (string) (int) $heya['gaikbn'],
                'cmbSiyouh1' => $siyouh1, 'cmbSiyouh2' => $siyouh2,
                'cmbMokucd1' => $code2($i('mokucd1')), 'cmbMokucd2' => $code2($i('mokucd2')),
                'cmbReisyb1' => $code2($i('reisyb1')), 'cmbReisyb2' => $code2($i('reisyb2')),
                'cmbHsyu1' => $i('cyoflg1') === 0 ? '0' : (string) $i('hiyosyu1'), 'cmbHsyu2' => $i('cyoflg2') === 0 ? '0' : (string) $i('hiyosyu2'),
                'cmbSaidisp' => (string) $i('saidisp'), 'cmbTimedisp' => (string) $i('timedisp'), 'cmbRayout' => (string) $i('rayout'),
                'cmbBihinsiyo' => (string) $i('bihinsiyo'), 'cmbEizosiji' => (string) $i('eizosiji'), 'cmbCablesiji' => (string) $i('cablesiji'),
                'cmbMochisiji' => (string) $i('mochisiji'), 'cmbEatsiji' => (string) $i('eatsiji'), 'cmbBuppsiji' => (string) $i('buppsiji'),
                'cmbNimosiji' => (string) $i('nimosiji'),
                'numGenmri' => (string) max(0, min(100, $genmri)),
                'dtpSiyoub' => $date,
            ],
            // チェックの印
            'chk' => [
                'chkReikbn' => $i('reikbn') !== 0, 'chkCancel' => $i('kyaflg') !== 0, 'chkEiri' => $i('eiri') !== 0 && $i('tekiflg') === 0,
                'chkPena' => $i('penkbn') !== 0, 'chkWariflg' => $i('wariflg') !== 0, 'chkTeki' => $i('tekiflg') !== 0,
                'chkOto' => $i('otoflg') !== 0, 'chkNet' => $i('net') !== 0, 'chkKkg' => $i('kkg') !== 0, 'chkRihaT' => $rihaT,
                'chkCho1' => $i('cyoflg1') !== 0, 'radAdd1' => $i('cyoflg1') === 0 || $i('kgflg1') === 0, 'radDec1' => $i('cyoflg1') !== 0 && $i('kgflg1') !== 0,
                'chkCho2' => $i('cyoflg2') !== 0, 'radAdd2' => $i('cyoflg2') === 0 || $i('kgflg2') === 0, 'radDec2' => $i('cyoflg2') !== 0 && $i('kgflg2') !== 0,
                'chkPC' => $i('pcflg') !== 0, 'chkPJ' => $i('pjflg') !== 0,
                'chkCanA' => $canChk[0], 'chkCanP' => $canChk[1], 'chkCanN' => $canChk[2], 'chkCAN' => false,
            ],
            'en' => $en,
            // 見た目
            'ryoh' => $ryoh,
            'genTeki' => $genTeki,
            'kgrShow' => $i('tekiflg') !== 0,
            'memo' => $memoColor,
            'tkiseiBack' => $tkiseiBack,
            'touColor' => $touColor,
            'cancelmati' => $cancelmati,
            'editable' => $editable,
            // 一覧
            'syositu' => array_map(fn ($r) => [
                'heyanm' => (string) ($r['heyanm'] ?? ''), 'sta' => (string) (int) $r['statim'], 'end' => (string) (int) $r['endtim'], 'ryo' => $n0((int) $r['siyour']),
            ], $this->repo->syosituList($yn, $yr, $eda)),
            'bihin' => array_map(fn ($r) => [
                'basyo' => (string) ($r['basyo'] ?? ''), 'kbn' => (string) ($r['bihkbnnm'] ?? ''), 'nm' => (string) ($r['bihinm'] ?? ''),
                'tanka' => $n0((int) $r['tanka']), 'q' => [(int) $r['chozen'], (int) $r['gozen'], (int) $r['gogo'], (int) $r['yakan'], (int) $r['chogo']],
                'ryo' => $n0((int) $r['bihryo']),
            ], $this->repo->bihinList($yn, $yr, $eda)),
            'zatu' => array_map(fn ($r) => [
                'nm' => (string) ($r['zatunm'] ?? ''), 'tanka' => $n0((int) $r['tanka']),
                'q' => [(int) $r['chozen'], (int) $r['gozen'], (int) $r['gogo'], (int) $r['yakan'], (int) $r['chogo']], 'ryo' => $n0((int) $r['bihryo']),
            ], $this->repo->zatuList($yn, $yr, $eda)),
            // 部屋のコンボ（使用日に合わせた名前）
            'heya' => $heyaItems,
            'messages' => $messages,
        ]);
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
     * 軽減率（現行 keigen_Check）：部屋別使用料の率を使用日で選び、休日区分で平日・休日の率を使う。
     * 部屋使用料が読めなければ率は 0 でメッセージ。カレンダーに使用日が無ければメッセージを出して率は変えない（null）
     */
    private function keigenRitu(string $sisecd, string $heyacd, int $ymd, callable $msg): ?int
    {
        $hs = $heyacd === '' ? null : $this->ryokin->heyashiyoryo($sisecd, $heyacd);
        if ($hs === null) {
            $msg('部屋使用料の読込に失敗しました');
            $hs = [];
        }
        $hv = fn (string $c) => (int) ($hs[$c] ?? 0);
        if ($ymd >= $hv('tekib2')) {
            [$kr, $dkr] = $ymd >= $hv('tekib3')
                ? ($ymd >= $hv('tekib4') ? [$hv('hkrit4'), $hv('dkrit4')] : [$hv('hkrit3'), $hv('dkrit3')])
                : [$hv('hkrit2'), $hv('dkrit2')];
        } else {
            [$kr, $dkr] = [$hv('hkrit1'), $hv('dkrit1')];
        }
        $syu = HanteiService::syukubi($this->ryokin->calendar($sisecd, intdiv($ymd, 100)), $sisecd, $ymd);
        if ($syu['RET'] === 9) {
            $msg('カレンダーマスターに使用日が存在しません。');

            return null;
        }

        return ($syu['RET'] === 0 && $syu['DAYKBN'] === 1) ? $kr : $dkr;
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
        $kgr = $this->keigenRitu($sisecd, $heyacd, $ymd, function (string $m) use (&$messages) {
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
