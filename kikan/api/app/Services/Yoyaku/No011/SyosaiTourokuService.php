<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No011ShisetuYoyakuSyosaiRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\HanteiService;
use App\Services\Common\Ryokin\PenaCalc;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use App\Services\Common\Ryokin\VbMath;
use App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService;
use App\Services\Yoyaku\No011\YoyakuSubModule;
use App\Services\Common\Yoyaku\YoyakuSyosaiKoshinService;
use DateTimeImmutable;

/**
 * No.11 予約詳細の「登録」「取消」（現行 FormShisetuYoyakuSyosai の btnTouroku_Click・btnTorikesi_Click とその中の処理）
 *
 * 登録（btnTouroku_Click）：
 *   ・取消済（torflg = 2）の詳細：CheckError1 → TorikesiUPdateShori（ペナルティ・調整額だけ直す）
 *   ・それ以外：CheckAndEdit（CheckError1～6・料金の計算し直し）→ TourokuShori
 *     （SetYoyakuSyosaiData → UpdateMaeCheck → 市負担の確認 → 変更の確認 → 予約詳細の更新 → 使用日を変えたときの他部屋規制の付け替え）
 * 取消（btnTorikesi_Click）：台帳メモの確認 → 取消の確認 → 最後の1件・還付の確認 → Web予約の確認 → TorikesiShori
 *
 * 現行は画面の部品の値を読み書きしながら進む。Web版は画面の値（SyosaiForm）を受け取り、同じ順で読み書きして、
 * 止めるときは SyosaiStopException（メッセージ・確認・その時点の画面の値）を投げる。確認（OK／キャンセル・はい／いいえ）は、
 * 画面で出して答えを付けて送り直してもらい、最初からやり直す（答えたものはその答えで進む）。
 * すべて1つのトランザクションの中で行い、止めたら何も書かない。
 *
 * 現行との違い（docs/画面/No008_施設予約.md 区切り3「現行との違い」）：
 *   ・UpdateMaeCheck（ほかの人が変えていないか）は、表示したときの値から作った印（token）と、登録のときの DB の値の印を比べる
 *   ・市負担適用（chkTeki）が押せるかは、現行は画面のイベントで決まる。Web版は登録のときに、現行の chksftn_control と同じ条件で決め直す
 *   ・備品があって、施設・部屋・使用日・使用時間帯・使用時間を変えたとき：現行は「備品移動」の子画面を出す。Web版も同じ（No011BihinDialog、区切り5 で作った。2026-12-04 抜け漏れ調査 4-3 でコメントを直した）
 *   ・Web予約の取消：現行は Web 予約の DB（web_mousikomi）の状態を見て、キャンセルに変えていた。Web版はその DB を見られないので、
 *     確認を出して、Web予約の状態は変えずに取消す（確認事項）
 *   ・料金計算の共有変数（ModuleSiyouryoCalc）は、1回の登録で1つの SiyouryoCalc を使う
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
class SyosaiTourokuService
{
    public const TITLE = '予約詳細';

    /** 市負担適用の期間（現行 KG_StaYMD・KG_EndYMD） */
    private const KG_STA = 20150401;
    private const KG_END = 20990331;

    /** 現行 UpdateMaeCheck で比べる列（この値が表示したときと違えば「ほかの人が変えた」） */
    private const MAE_CHECK = ['ynendo', 'yrenbn', 'yoyeda', 'siyoub', 'youbcd', 'siyouh1', 'siyouh2', 'statim', 'endtim', 'enchob', 'enchoa',
        'sisecd', 'heyacd', 'eiri', 'ryoh1', 'ryoh2', 'ryoh3', 'tantou1', 'tantou2', 'junbih', 'j_sta', 'j_end', 'rihah1', 'r_sta1', 'r_end1',
        'rihah2', 'r_sta2', 'r_end2', 'kaijou1', 'kaijou2', 'honh1', 'h_sta1', 'h_end1', 'honh2', 'h_sta2', 'h_end2', 'nyujou1', 'nyujou2',
        'tekyoh', 't_sta', 't_end', 'sueokih', 's_sta', 's_end', 'reikbn', 'reista1', 'reiend1', 'reista2', 'reiend2', 'kyaflg', 'telkbn',
        'skijyr', 'schokr', 'reir', 'denkis', 'denkir', 'suidos', 'suidor', 'telr', 'penar', 'zatur', 'cyusyar', 'reihosei', 'gokeir',
        'kihonr', 'mokucd1', 'subnm1', 'ninzu1', 'reisyb1', 'mokucd2', 'subnm2', 'ninzu2', 'reisyb2', 'genmcd', 'genmri', 'penkbn', 'bihflg',
        'syoflg', 'hukkbn', 'kyukbn', 'kyurit', 'akijun', 'pkijun', 'nkijun', 'akihon', 'pkihon', 'nkihon', 'atanka', 'ptanka', 'ntanka',
        'rewymd', 'wariflg', 'warikin', 'biko', 'syosir', 'bihinr', 'seisum', 'seiinf', 'mail1', 'mail2', 'karitb', 'torflg', 'hukrit',
        'knukir', 'entymd', 'cantor', 'bihuse'];

    private SyosaiForm $f;

    /** @var array<string, mixed> 予約共通（現行 mdatYoyakuKyotu） */
    private array $K = [];

    /** @var array<string, mixed> 予約詳細（現行 mdatYoyakuSyosai。Web版は登録のときの DB の値） */
    private array $M = [];

    /** @var array<string, mixed> 運用条件（現行 mdatUnyoJyoken） */
    private array $unyo = [];

    /** @var array<string, bool> 確認の答え（id → OK・はい なら true） */
    private array $answers = [];

    /** @var list<array{title:string,message:string}> 現行で、出して先へ進んでいたメッセージ */
    private array $warnings = [];

    private SiyouryoCalc $calc;

    /** 備品移動の画面の値（mode：open／touroku と BihinService::build の値）。2026-12-03 区切り5 備品移動 */
    private ?array $idou = null;

    private int $yn = 0;
    private int $yr = 0;
    private int $eda = 0;

    /**
     * No.17 見積詳細（現行 Act.Yoyaku.MitumoriSyosai の FormMitumoriSyosai）として動くか。
     * 現行の No.17 は No.11 の写しを直したもので、違うところだけをこの印で分ける（No.11 との違いは docs/画面/No017_見積詳細.md）
     * 2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
     */
    private bool $mitu = false;

    /** メッセージの見出し（現行 MessageBox のタイトル） */
    private string $title = self::TITLE;

    public function __construct(
        private readonly YoyakuSyosaiKoshinRepository $repo,
        private readonly No011ShisetuYoyakuSyosaiRepository $repo11,
        private readonly RyokinMasterRepository $master,
        private readonly YoyakuSyosaiKoshinService $koshin,
        private readonly BihinService $bihin,
        private readonly \App\Repositories\Yoyaku\No011WebMousikomiRepository $web,
    ) {
        $this->calc = new SiyouryoCalc();
    }

    /** No.17 見積詳細として動かす（2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」） */
    public function mitu(): static
    {
        $this->mitu = true;
        $this->title = '見積詳細';

        return $this;
    }

    /**
     * 表示したときの印（現行 UpdateMaeCheck で比べる列の値から作る）
     *
     * @param array<string, mixed> $row f_yoyakusyosai の1行
     */
    public static function token(array $row): string
    {
        $v = [];
        foreach (self::MAE_CHECK as $c) {
            $v[] = (string) ($row[$c] ?? '');
        }

        return hash('sha256', json_encode($v, JSON_UNESCAPED_UNICODE) ?: '');
    }

    /**
     * 市負担適用（chkTeki）が押せるか（現行 SetDispData・chksftn_control・EditOff の条件）
     */
    public static function tekiEnabled(bool $editable, int $kgr, bool $eiri, int $nyu1, int $nyu2, int $ymd): bool
    {
        if (! $editable || $eiri) {
            return false;
        }
        // 現行は、表示のとき（顧客が市負担の対象・公益のとき）と、部屋・入場料・使用日を変えたとき（chksftn_control）に同じ条件で決める。
        // 対象でない顧客は表示のときに変えない（画面の初めの値＝押せる）が、Web版は登録のときに同じ条件で決め直す

        return $kgr !== 0 && $ymd >= self::KG_STA && $ymd < self::KG_END && $nyu1 <= 1000 && $nyu2 <= 1000;
    }

    // ================================================================ 登録（btnTouroku_Click）

    /**
     * @param array<string, bool> $answers
     * @return array{message:string, warnings:list<array{title:string,message:string}>}
     */
    public function touroku(int $opecd, int $yn, int $yr, int $eda, bool $kakutei, bool $disp, string $token, SyosaiForm $f, array $answers, bool $sub = false, bool $bflg = false, ?array $idou = null): array
    {
        return $this->repo->tx(function () use ($opecd, $yn, $yr, $eda, $kakutei, $disp, $token, $f, $answers, $sub, $bflg, $idou) {
            $this->load($yn, $yr, $eda, $f, $answers);
            $this->idou = $idou;
            if ($this->mitu) {
                // No.17：収入確定済・編集中は見ない（現行 No.17 の Load・ReadShoriMain でコメントにしてある）。取消済は EditOff で「登録」を押せない
                if (! $this->editable(false, false)) {
                    $this->stop('当予約は、既に取り消されています');
                }
                if ($sub) {
                    $this->checkAndEdit();
                    $this->tourokuShori($opecd, $token, true, $bflg);

                    return $this->done('');
                }
                $this->checkAndEdit();
                $this->tourokuShori($opecd, $token, true);

                return $this->done('登録しました。');
            }
            // 現行は「登録」を押せない状態（ほかの人が編集中・2019/09/30 以前の確認書）。画面を通さずに送られたときのため
            if ($disp) {
                $this->stop('編集中のため閲覧のみ可能です');
            }
            if (! $this->editable($kakutei, $disp) && (int) $this->K['kyokab'] !== 0 && (int) $this->K['kyokab'] <= 20190930) {
                $this->stop('予約確認書発行日が2019/09/30以前の場合は、データの変更はできません');
            }

            // 子画面（諸室・雑収入・備品）を開く前の登録（現行 btnSyosituEdit_Click などの CheckAndEdit → TourokuShori。完了のメッセージは出さない）
            // 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）」
            // $bflg は設備備品のボタン（現行 TourokuShori(True)：施設・部屋・使用日・時間帯を変えたら、備品が無くても備品移動を出す）
            if ($sub) {
                $this->checkAndEdit();
                $this->tourokuShori($opecd, $token, $this->editable($kakutei, $disp), $bflg);

                return $this->done('');
            }

            if ((int) $this->M['torflg'] === 2) {
                // 取消した詳細：ペナルティ・調整額だけ直す
                $this->checkError1();
                $this->torikesiUpdateShori($opecd);

                return $this->done($kakutei ? '使用人数が登録されました。' : '取消内容を更新しました。');
            }

            $this->checkAndEdit();
            $this->tourokuShori($opecd, $token, $this->editable($kakutei, $disp));

            return $this->done($kakutei ? '使用人数が登録されました。' : '登録しました。');
        });
    }

    /**
     * 使用料計算（現行 btnCalc_Click → CheckAndEdit）：入力のチェックと料金の計算だけをして、画面の値を返す（書かない）
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）使用料計算」
     *
     * @param array<string, bool> $answers
     * @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>}
     */
    public function calc(int $yn, int $yr, int $eda, SyosaiForm $f, array $answers): array
    {
        $this->load($yn, $yr, $eda, $f, $answers);
        $this->checkAndEdit();

        return $this->done('');
    }

    /** 編集できる状態か（現行 ReadShoriMain の EditOn・EditOff） */
    private function editable(bool $kakutei, bool $disp): bool
    {
        $cancelled = (int) $this->M['torflg'] !== 0 || trim((string) $this->K['dankai']) === '7';

        return ! $cancelled && ! $kakutei && ! $disp;
    }

    /** 現行 CheckAndEdit */
    private function checkAndEdit(): void
    {
        $f = $this->f;
        $this->checkError1();
        $this->checkError2();
        $this->checkError3();
        $this->checkError4();
        $this->checkError5();
        // キャン中のチェック（CheckError6）は No.17 には無い
        if (! $this->mitu) {
            $this->checkError6();
        }
        $this->editData1And2();

        // 調整額の減算が、指定した費用種別の請求金額を超えないか
        foreach ([1, 2] as $n) {
            if (! $f->c("chkCho{$n}")) {
                continue;
            }
            $cho = $f->n("txtChogk{$n}");
            $f->set("txtChogk{$n}", SyosaiForm::n0($cho));
            if ($cho !== 0 && $f->c("radDec{$n}")) {
                [$box, $nm] = match (SyosaiForm::cint($f->s("cmbHsyu{$n}"))) {
                    1 => ['txtSiser', '施設使用料'],
                    2 => ['txtSyosir', '諸室使用料'],
                    3 => ['txtBihinG', '備品使用料'],
                    4 => ['txtZatuG', '雑収入'],
                    default => [null, ''],
                };
                if ($box !== null && $cho > SyosaiForm::cint($f->t($box))) {
                    $this->stop("指定した費用種別({$nm})の請求金額を超える減算はできません。");
                }
            }
        }
    }

    /** 現行 CheckError1（ペナルティ・直前割引・調整額・使用時間帯・使用時間・減免率） */
    private function checkError1(): void
    {
        $f = $this->f;
        $pen = $f->n('txtPenar');
        if ($f->c('chkPena')) {
            if ($pen === 0) {
                $this->stop('ペナルティ額が入力されていません。');
            }
        } elseif ($pen !== 0) {
            $this->stop('ペナルティ額が入力されています。');
        }
        $wari = $f->n('txtWarikin');
        if ($f->c('chkWariflg')) {
            if ($wari === 0) {
                $this->stop('直前割引額が入力されていません。');
            }
        } elseif ($wari !== 0) {
            $this->stop('直前割引額が入力されています。');
        }
        foreach ([1, 2] as $n) {
            $cho = $f->n("txtChogk{$n}");
            if ($f->c("chkCho{$n}")) {
                if ($cho === 0) {
                    $this->stop("調整額{$n}が入力されていません。");
                }
                // 現行 cmbHsyu.SelectedIndex <= 0（先頭の空の行）
                if (in_array($f->s("cmbHsyu{$n}"), ['', '0'], true)) {
                    $this->stop("調整額{$n}の費用種別を指定してください。");
                }
            } elseif ($cho !== 0) {
                $this->stop("調整額{$n}が入力されています。");
            }
        }

        $h1 = $f->s('cmbSiyouh1');
        $h2 = $f->s('cmbSiyouh2');
        if ($h1 === '' && $h2 === '') {
            $this->stop('使用時間帯が未入力です。');
        }
        if (! in_array([$h1, $h2], [['A', 'P'], ['P', 'N'], ['A', ''], ['P', ''], ['N', ''], ['Z', '']], true)) {
            $this->stop('使用時間帯に誤りがあります。');
        }

        // 使用時間帯か使用日を変えたときは、運用条件から使用時間を出し直す
        $ymd = $f->ymd();
        if (! ($h1 === trim((string) $this->M['siyouh1']) && $h2 === trim((string) $this->M['siyouh2']) && $ymd === (int) $this->M['siyoub'])) {
            $r = YoyakuSubModule::jikantaiHenkan($this->repo->heya($f->s('cmbSisecd'), $f->s('cmbHeyacd')), $this->unyo, $h1, $h2, $ymd);
            if ($r['RET'] !== 0) {
                $this->stop('使用時間算出に失敗しました。');
            }
            $f->set('txtStatim', $r['sta']);
            $f->set('txtEndtim', $r['end']);
        }
        if (YoyakuSubModule::checkTime($f->t('txtStatim')) !== 0) {
            $this->stop('使用開始時間が正しくありません');
        }
        if (YoyakuSubModule::checkTime($f->t('txtEndtim')) !== 0) {
            $this->stop('使用終了時間が正しくありません');
        }

        $genmri = $this->genmri();
        if ($genmri !== 0 && $f->c('chkTeki')) {
            $this->askOrStop('genmriTeki', '市負担適用有で減免率が設定されますが、よろしいですか？', true);
        }
        $f->zeroIfEmpty('txtNyujou1');
        $f->zeroIfEmpty('txtNyujou2');
        $nyu1 = SyosaiForm::cint($f->t('txtNyujou1'));
        $nyu2 = SyosaiForm::cint($f->t('txtNyujou2'));
        if ($genmri !== 0 && $nyu1 !== 0) {
            $this->askOrStop('genmriNyu1', '減免率と入場料が設定されていますが、よろしいですか？', true);
        }
        if ($genmri !== 0 && $nyu2 !== 0) {
            $this->askOrStop('genmriNyu2', '減免率と入場料が設定されていますが、よろしいですか？', true);
        }
    }

    /** 現行 CheckError2（施設・部屋・外線、予約の重なり、営利と入場料、ペナルティの計算） */
    private function checkError2(): void
    {
        $f = $this->f;
        if ($f->s('cmbSisecd') === '') {
            $this->stop('施設コードが入力されていません。');
        }
        if ($f->s('cmbHeyacd') === '') {
            $this->stop('部屋コードが入力されていません。');
        }
        if ($f->s('cmbGaisen') === '') {
            $this->stop('外線区分が選択されていません。');
        }
        // No.17 だけ：休館日（現行 No.17 CheckError2 の ModuleSyukubiHantei.DAYKBN = 3）
        if ($this->mitu) {
            $syu = HanteiService::syukubi($this->master->calendar($f->s('cmbSisecd'), intdiv($f->ymd(), 100)), $f->s('cmbSisecd'), $f->ymd());
            if ($syu['DAYKBN'] === 3) {
                $this->stop('休館日が指定されています。');
            }
        }

        // 点検（予約段階 M）でなければ、予約状況を見て重なりを調べる
        if (trim((string) $this->K['dankai']) !== 'M') {
            $sel = ['A' => 0, 'P' => 0, 'N' => 0];
            foreach ([$f->s('cmbSiyouh1'), $f->s('cmbSiyouh2')] as $x) {
                if (isset($sel[$x])) {
                    $sel[$x] = 1;
                } elseif ($x === 'Z') {
                    $sel = ['A' => 1, 'P' => 1, 'N' => 1];
                }
            }
            $j = $this->jyokyoCheck($f->s('cmbSisecd'), $f->s('cmbHeyacd'), $f->ymd(), $sel);
            if ($j['RET'] !== 0) {
                $this->stop('予約状況チェックが失敗しました。');
            }
            $fl = $j['JFLG'];
            if ($sel['A'] === 1 && $fl[1] === '*') {
                $this->stop('午前の予約が重複します。');
            }
            if ($sel['P'] === 1 && $fl[2] === '*') {
                $this->stop('午後の予約が重複します。');
            }
            if ($sel['N'] === 1 && $fl[3] === '*') {
                $this->stop('夜間の予約が重複します。');
            }
            $kh = false;
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $i => $k) {
                if ($sel[$k] === 1 && in_array($fl[$i], ['ｶ', 'ﾋ'], true)) {
                    $kh = true;
                }
            }
            // キャンセル待ちでなければ、仮予約・保留の予約とも重ねられない
            if ($kh && ! $f->c('chkCancel')) {
                $this->stop('予約が重複します。');
            }
        }

        if ($f->c('chkEiri')) {
            $f->zeroIfEmpty('txtNyujou1');
            $f->zeroIfEmpty('txtNyujou2');
            if ($f->n('txtNyujou1') !== 0 || $f->n('txtNyujou2') !== 0) {
                $this->stop('営利区分有で入場料が入力されています。');
            }
        }

        // ペナルティ（手で変えていなければ計算する。結果＋今のペナルティ額を画面に出す）
        $penar = $f->n('txtPenar');
        if ($f->c('chkPena') && (int) $this->K['kyokab'] !== 0 && $penar === (int) $this->M['penar']) {
            $r = $this->penaCalc(1);
            if ($r['RET'] !== 0) {
                $this->stop('ペナルティ計算が失敗しました。');
            }
            $f->set('txtPenar', SyosaiForm::n0($r['OUTPENAR'] + (int) $this->M['penar']));
        }
    }

    /** 現行 CheckError3（準備・リハの時間） */
    private function checkError3(): void
    {
        $f = $this->f;
        $this->staEnd('txtJsta', 'txtJend', '準備時間が正しくありません。');
        foreach ([1, 2, 3] as $n) {
            $this->staEnd("txtRsta{$n}", "txtRend{$n}", "リハ時間{$n}が正しくありません。");
        }
        if ($f->i('txtRsta2') !== 0) {
            if ($f->i('txtRend1') >= $f->i('txtRsta2')) {
                $this->stop('リハ２「開始時間」がリハ１「終了時間」より前になっています。');
            }
            if ($f->i('txtRsta3') !== 0 && $f->i('txtRend2') >= $f->i('txtRsta3')) {
                $this->stop('リハ３「開始時間」がリハ２「終了時間」より前になっています。');
            }
        } elseif ($f->i('txtRsta3') !== 0) {
            $this->stop('リハ２「終了時間」が未入力ですがリハ３「開始時間」がセットされています。');
        }
    }

    /** 現行 CheckError4（本番・開場・撤去・据置の時間と、時間の並び） */
    private function checkError4(): void
    {
        $f = $this->f;
        foreach ([1, 2, 3] as $n) {
            $this->staEnd("txtHsta{$n}", "txtHend{$n}", "本番時間{$n}が正しくありません。");
        }
        if ($f->i('txtHsta2') !== 0) {
            if ($f->i('txtHend1') >= $f->i('txtHsta2')) {
                $this->stop('本番２「開始時間」が本番１「終了時間」より前になっています。');
            }
            if ($f->i('txtHsta3') !== 0 && $f->i('txtHend2') >= $f->i('txtHsta3')) {
                $this->stop('本番３「開始時間」が本番２「終了時間」より前になっています。');
            }
        } elseif ($f->i('txtHsta3') !== 0) {
            $this->stop('本番２「開始時間」が未入力ですが本番３「開始時間」がセットされています。');
        }

        $k = [1 => $f->i('txtKaijou1'), 2 => $f->i('txtKaijou2'), 3 => $f->i('txtKaijou3')];
        foreach ([1, 2, 3] as $n) {
            if ($k[$n] !== 0 && $f->i("txtHend{$n}") === 0) {
                $this->stop("開場時間{$n}が入力されていますが、本番{$n}「終了時間」が入力されていません。");
            }
        }
        if ($k[2] !== 0) {
            if (! ($k[1] <= $k[2])) {
                $this->stop('開場時間２が開場時間１より前になっています。');
            }
            if ($k[3] !== 0 && ! ($k[2] <= $k[3])) {
                $this->stop('開場時間３が開場時間２より前になっています。');
            }
        } elseif ($k[3] !== 0) {
            $this->stop('開場時間２が未入力ですが開場時間３がセットされています。');
        }
        $sta = $f->i('txtStatim');
        $end = $f->i('txtEndtim');
        foreach ([1, 2, 3] as $n) {
            if ($k[$n] !== 0 && ! ($sta <= $k[$n] && $k[$n] <= $end)) {
                $this->stop("開場時間{$n}が使用時間外になっています。");
            }
        }
        $this->staEnd('txtTsta', 'txtTend', '撤去時間が正しくありません。');
        $this->staEnd('txtSsta', 'txtSend', '据置時間が正しくありません。');

        [$times, $names] = $this->trn2Chk8();
        $this->trn2Chk9($times, $names);
    }

    /** 現行 CheckError5（冷暖房） */
    private function checkError5(): void
    {
        $f = $this->f;
        $s1 = $f->i('txtReista1');
        $e1 = $f->i('txtReiend1');
        $s2 = $f->i('txtReista2');
        $e2 = $f->i('txtReiend2');
        if ($f->c('chkReikbn')) {
            if ($s1 === 0 && $e1 === 0 && $s2 === 0 && $e2 === 0) {
                $this->stop('冷暖房区分が正しくありません。');
            }
            if (($s1 !== 0 && $e1 === 0) || ($s1 === 0 && $e1 !== 0) || ($s2 !== 0 && $e2 === 0) || ($s2 === 0 && $e2 !== 0)) {
                $this->stop('冷暖房時間が正しくありません。');
            }
            if ($e2 !== 0 && $e1 > $s2) {
                $this->stop('冷暖房時間が正しくありません。');
            }
        } elseif (! ($s1 === 0 && $e1 === 0 && $s2 === 0 && $e2 === 0)) {
            $this->stop('冷暖房区分が正しくありません。');
        }
    }

    /** 現行 CheckError6（キャン中の時間帯を外して使用時間帯を変えようとしていないか） */
    private function checkError6(): void
    {
        $f = $this->f;
        $can = ($f->c('chkCanA') ? 'A' : '') . ($f->c('chkCanP') ? 'P' : '') . ($f->c('chkCanN') ? 'N' : '');
        if ($can === '') {
            return;
        }
        $bef = trim((string) $this->M['siyouh1'] . (string) $this->M['siyouh2']);
        $aft = trim($f->s('cmbSiyouh1') . $f->s('cmbSiyouh2'));
        if ($bef === $aft) {
            return;
        }
        $a = $f->c('chkCanA');
        $p = $f->c('chkCanP');
        $n = $f->c('chkCanN');
        // 現行の Select Case のまま（N のときの条件も現行どおり）
        $sj = match ($aft) {
            'A' => ($p || $n) ? 'PまたはN' : '',
            'P' => ($a || $n) ? 'AまたはN' : '',
            'N' => ($n || $p) ? 'AまたはP' : '',
            'AP' => $n ? 'N' : '',
            'PN' => $a ? 'A' : '',
            'AN' => $p ? 'P' : '',
            default => '',
        };
        if ($sj !== '') {
            $this->stop("キャン中（{$sj}）を解除してから選択してください");
        }
    }

    /** 開始・終了の大小（現行 CheckError3・4 の同じ形のチェック） */
    private function staEnd(string $sta, string $end, string $msg): void
    {
        $s = $this->f->i($sta);
        $e = $this->f->i($end);
        if (($s !== 0 || $e !== 0) && $s > $e) {
            $this->stop($msg);
        }
    }

    /**
     * 現行 TRN2_CHK8_SEC（時間を並べる。使っていない所は 1～16 のまま）
     *
     * @return array{0: array<int,int>, 1: array<int,string>}
     */
    private function trn2Chk8(): array
    {
        $f = $this->f;
        $rend2 = $f->i('txtRend2');
        $hend2 = $f->i('txtHend2');
        // 3回目があれば、2回目の終了として扱う（本番が優先）
        if ($f->i('txtHend3') !== 0) {
            $hend2 = $f->i('txtHend3');
        } elseif ($f->i('txtRend3') !== 0) {
            $rend2 = $f->i('txtRend3');
        }
        $times = [];
        $names = [];
        for ($i = 1; $i <= 16; $i++) {
            $times[$i] = $i;
            $names[$i] = '';
        }
        $ix = 16;
        $times[$ix] = $f->i('txtEndtim');
        $names[$ix] = '使用終了時間';
        foreach ([[$hend2, '本番終了時間２'], [$f->i('txtHsta2'), '本番開始時間２'], [$f->i('txtKaijou2'), '開場時間２'],
            [$rend2, 'リハ終了時間２'], [$f->i('txtRsta2'), 'リハ開始時間２'], [$f->i('txtHend1'), '本番終了時間１'],
            [$f->i('txtHsta1'), '本番開始時間１'], [$f->i('txtKaijou1'), '開場時間１'], [$f->i('txtRend1'), 'リハ終了時間１'],
            [$f->i('txtRsta1'), 'リハ開始時間１']] as [$v, $nm]) {
            if ($v !== 0) {
                $ix--;
                $times[$ix] = $v;
                $names[$ix] = $nm;
            }
        }
        $ix--;
        $times[$ix] = $f->i('txtStatim');
        $names[$ix] = '使用開始時間';

        return [$times, $names];
    }

    /**
     * 現行 TRN2_CHK9_SEC（並びの順に時間が増えているか）→ TRN2_CHKD_SEC
     *
     * @param array<int,int>    $t
     * @param array<int,string> $nm
     */
    private function trn2Chk9(array $t, array $nm): void
    {
        for ($i = 16; $i >= 2; $i--) {
            if (! ($t[$i] >= $t[$i - 1])) {
                $this->stop("入力された時間が正しくありません。\n{$nm[$i]}:{$t[$i]} >= {$nm[$i - 1]}:{$t[$i - 1]}");
            }
        }
        $this->trn2ChkD();
    }

    /** 現行 TRN2_CHKD_SEC（使用時間帯ごとの入力できる範囲と、使う時間帯に時間が入っているか） */
    private function trn2ChkD(): void
    {
        $f = $this->f;
        $sta = $f->i('txtStatim');
        $end = $f->i('txtEndtim');
        $jsta = $f->i('txtJsta');
        $jend = $f->i('txtJend');
        $rsta1 = $f->i('txtRsta1');
        $rend1 = $f->i('txtRend1');
        $rsta2 = $f->i('txtRsta2');
        $rend2 = $f->i('txtRend2');
        $hsta1 = $f->i('txtHsta1');
        $hend1 = $f->i('txtHend1');
        $hsta2 = $f->i('txtHsta2');
        $hend2 = $f->i('txtHend2');
        $k1 = $f->i('txtKaijou1');
        $k2 = $f->i('txtKaijou2');
        $tsta = $f->i('txtTsta');
        $tend = $f->i('txtTend');
        $ssta = $f->i('txtSsta');
        $send = $f->i('txtSend');
        if ($f->i('txtRend3') !== 0) {
            $rend2 = $f->i('txtRend3');
        }
        if ($f->i('txtHend3') !== 0) {
            $hend2 = $f->i('txtHend3');
        }

        // 使わない時間帯は「入っている」ことにする
        $h1 = $f->s('cmbSiyouh1');
        $h2 = $f->s('cmbSiyouh2');
        [$fa, $fp, $fn] = match ($h1 . '|' . $h2) {
            'A|' => [0, 1, 1],
            'P|' => [1, 0, 1],
            'N|' => [1, 1, 0],
            'A|P' => [0, 0, 1],
            'P|N' => [1, 0, 0],
            default => [0, 0, 0],
        };

        $heya = $this->repo->heya($f->s('cmbSisecd'), $f->s('cmbHeyacd')) ?? [];
        $ix = RyokinService::jikanKubun($heya, $f->ymd());
        $u = fn (string $c): int => in_array($ix, [1, 2, 3], true) ? (int) ($this->unyo[$c . $ix] ?? 0) : 0;
        [$as, $ae, $ps, $pe, $ns, $ne] = [$u('asta'), $u('aend'), $u('psta'), $u('pend'), $u('nsta'), $u('nend')];

        $range = static fn (string $r): string => "入力された使用時間が正しくありません。\n入力可能範囲は{$r}です。";
        switch (trim($h1 . $h2)) {
            case 'A':
                // No.17 は午前の範囲だけ、使用日で選ばない部屋の時間帯区分で見る（現行 No.17 TRN2_CHKD_SEC の Select Case datHeya.timkbn）
                if (in_array($this->mitu ? (int) ($heya['timkbn'] ?? 0) : $ix, [1, 2], true) && ($sta < 300 || $end > 1300)) {
                    $this->stop($range('3:00～13:00'));
                }
                break;
            case 'AP':
                if ($sta < 300 || $end > 1800) {
                    $this->stop($range('3:00～18:00'));
                }
                break;
            case 'P':
                if ($sta < 1200 || $end > 1800) {
                    $this->stop($range('12:30～18:00'));
                }
                break;
            case 'PN':
                if ($sta < 1200 || $end > 2700) {
                    $this->stop($range('12:00～27:00'));
                }
                break;
            case 'N':
                if ($sta < 1700 || $end > 2700) {
                    $this->stop($range('17:00～27:00'));
                }
                break;
        }

        if ($jsta === 0 && $jend === 0 && $rsta1 === 0 && $rend1 === 0 && $rsta2 === 0 && $rend2 === 0 && $k1 === 0
            && $hsta1 === 0 && $hend1 === 0 && $k2 === 0 && $hsta2 === 0 && $hend2 === 0 && $tsta === 0 && $tend === 0 && $ssta === 0 && $send === 0) {
            return;
        }

        // 開始・終了の時刻が、どの時間帯に入るか
        foreach ([[$jsta, $jend], [$rsta1, $rend1], [$rsta2, $rend2], [$k1, null], [$k2, null], [$hsta1, $hend1], [$hsta2, $hend2],
            [$tsta, $tend], [$ssta, $send]] as [$s, $e]) {
            if ($s >= $as && $s < $ae) {
                $fa = 1;
            }
            if ($s >= $ps && $s < $pe) {
                $fp = 1;
            }
            if ($s >= $ns && $s < $ne) {
                $fn = 1;
            }
            if ($e !== null) {
                if ($e > $as && $e <= $ae) {
                    $fa = 1;
                }
                if ($e > $ps && $e <= $pe) {
                    $fp = 1;
                }
                if ($e > $ns && $e <= $ne) {
                    $fn = 1;
                }
            }
        }
        // 時間帯の開始が、入力した時間の間に入るか（午前の本番２だけは、現行どおり「午後の開始 < 本番終了２」で比べる）
        $inside = static function (int $x, bool $gozen) use ($jsta, $jend, $rsta1, $rend1, $rsta2, $rend2, $k1, $k2, $hsta1, $hend1, $hsta2, $hend2, $tsta, $tend, $ssta, $send, $ps): bool {
            return ($x >= $jsta && $x < $jend) || ($x >= $rsta1 && $x < $rend1) || ($x >= $rsta2 && $x < $rend2)
                || ($k1 !== 0 && $x >= $k1 && $x < $hend1) || ($k2 !== 0 && $x >= $k2 && $x < $hend2)
                || ($x >= $hsta1 && $x < $hend1)
                || ($gozen ? ($x >= $hsta2 && $ps < $hend2) : ($x >= $hsta2 && $x < $hend2))
                || ($x >= $tsta && $x < $tend) || ($x >= $ssta && $x < $send);
        };
        if ($inside($as, true)) {
            $fa = 1;
        }
        if ($inside($ps, false)) {
            $fp = 1;
        }
        if ($inside($ns, false)) {
            $fn = 1;
        }
        if ($fa === 0) {
            $this->stop("入力された時間が正しくありません。\n運用マスタ(午前開始):{$as} 運用マスタ(午前終了):{$ae}");
        }
        if ($fp === 0) {
            $this->stop("入力された時間が正しくありません。\n運用マスタ(午後開始):{$ps} 運用マスタ(午後終了):{$pe}");
        }
        if ($fn === 0) {
            $this->stop("入力された時間が正しくありません。\n運用マスタ(夜間開始):{$ns} 運用マスタ(夜間終了):{$ne}");
        }
    }

    // ---------------------------------------------------------------- 料金の計算し直し（EditData1And2・EditData3・PKGoukei）

    /** 現行 EditData1And2（使用料を計算し直して、画面の料金の欄を書き換える） */
    private function editData1And2(): void
    {
        $f = $this->f;
        $sise = $f->s('cmbSisecd');
        $heyacd = $f->s('cmbHeyacd');
        $heya = $this->repo->heya($sise, $heyacd);
        if ($heya === null) {
            $this->stop('部屋マスタが取得できません。');
        }
        if ((int) $heya['kaskbn'] === 1) {
            $this->stop('貸出区分が「1」の部屋が選択されています。');
        }

        // キャンセル待ち・点検など（料金を取らない）：施設使用料などを 0 にして合計だけ出す
        if ($this->noCharge($f->c('chkCancel'))) {
            $f->set('lblRyoh', '');
            foreach (['txtJunbih', 'txtRihah1', 'txtRihah2', 'txtRihah3', 'txtHonh1', 'txtHonh2', 'txtHonh3', 'txtTekyoh', 'txtSueokih'] as $k) {
                $f->set($k, '');
            }
            foreach (['txtSiser', 'txtEnchob', 'txtEnchoa', 'txtDenkir', 'txtSuidor', 'txtTelr', 'txtSonotr', 'txtSiserKi', 'txtSiserEn',
                'txtpkG', 'txtdsG', 'txttelG', 'txtBihinG', 'txtZatuG'] as $k) {
                $f->set($k, '0');
            }
            $f->set('txtSonotr', (string) ($f->n('txtDenkir') + $f->n('txtSuidor') + $f->n('txtTelr') + $f->n('txtCyusyar') + $f->n('txtZatur')));
            $f->set('txtGokeir', (string) ($f->n('txtSiser') - $f->n('txtWarikin') + $f->n('txtSyosir') + $f->n('txtReir') + $f->n('txtBihinr')
                + $f->n('txtSonotr') + $f->n('txtPenar')));
            $f->set('txtGokeir', (string) $this->choAdjust($f->n('txtGokeir')));

            return;
        }

        $ymd = $f->ymd();
        $hsta1 = $f->i('txtKaijou1') !== 0 ? $f->i('txtKaijou1') : $f->i('txtHsta1');
        $hsta2 = $f->i('txtKaijou2') !== 0 ? $f->i('txtKaijou2') : $f->i('txtHsta2');
        foreach ([1, 2, 3] as $n) {
            $f->zeroIfEmpty("txtNyujou{$n}");
        }
        [$n1, $n2, $n3] = [$f->n('txtNyujou1'), $f->n('txtNyujou2'), $f->n('txtNyujou3')];
        $nyujou = $n1 > $n2 ? ($n1 > $n3 ? $n1 : $n3) : ($n2 > $n3 ? $n2 : $n3);
        $timkbn = RyokinService::jikanKubun($heya, $ymd);

        // 休日区分（土日祝の料金率を使う日か）
        $kyukbn = 0;
        $syu = HanteiService::syukubi($this->master->calendar($sise, intdiv($ymd, 100)), $sise, $ymd);
        if ($syu['RET'] === 0) {
            $kyukbn = $syu['TEKIKBN'];
        }
        if ($syu['RET'] === 9) {
            $this->stop('カレンダーマスターに使用日が存在しません。');
        }
        // 2029/10/01 より前は、展示イベントホールを複数日使う予約は平日扱い（最後の比べは、現行どおり表示したときの使用日）
        // No.17 は日付で分けない（現行 No.17 EditData1And2 には 2029/10/01 の条件が無い）
        if (($this->mitu || $ymd < HanteiService::FUKUSUBI_KIRIKAE) && $kyukbn === 1) {
            $kyuymd = 0;
            foreach ($this->repo->syosaiList2($this->yn, $this->yr, HanteiService::TENJ) as $r) {
                if ((int) $r['kyaflg'] !== 0 || ! in_array((int) $r['torflg'], [0, 1], true) || (int) $r['yoyeda'] === $this->eda) {
                    continue;
                }
                if ($kyuymd === 0) {
                    $kyuymd = (int) $r['siyoub'];
                }
                if ((int) $r['siyoub'] !== $kyuymd) {
                    $kyukbn = 0;
                    break;
                }
            }
            if ($kyuymd !== 0 && (int) $this->M['siyoub'] !== $kyuymd) {
                $kyukbn = 0;
            }
        }

        // 複合利用
        $huk = HanteiService::hukugo($this->repo->syosaiList($this->yn, $this->yr), $this->eda, $ymd, $sise, (int) ($this->unyo['hukugo1'] ?? 0));
        $hukkbn = $huk['RET'] === 0 ? $huk['OUTHKBN'] : 0;

        // リハ2・本番2の終了は、3回目があればそれ
        $rend2 = $f->i('txtRend3') !== 0 ? $f->i('txtRend3') : $f->i('txtRend2');
        $hend2 = $f->i('txtHend3') !== 0 ? $f->i('txtHend3') : $f->i('txtHend2');

        $in = fn (int $siyoymd): array => [
            'indankai' => (string) $this->K['dankai'], 'insisecd' => $sise, 'inheyacd' => $heyacd, 'insiyoymd' => $siyoymd, 'insyukbn' => 0,
            'injtai1' => $f->s('cmbSiyouh1'), 'injtai2' => $f->s('cmbSiyouh2'),
            'instat' => $f->i('txtStatim'), 'inendt' => $f->i('txtEndtim'), 'injstat' => $f->i('txtJsta'), 'injendt' => $f->i('txtJend'),
            'inrstat1' => $f->i('txtRsta1'), 'inrendt1' => $f->i('txtRend1'), 'inrstat2' => $f->i('txtRsta2'), 'inrendt2' => $rend2,
            'inhstat1' => $hsta1, 'inhendt1' => $f->i('txtHend1'), 'inhstat2' => $hsta2, 'inhendt2' => $hend2,
            'intstat' => $f->i('txtTsta'), 'intendt' => $f->i('txtTend'), 'insstat' => $f->i('txtSsta'), 'insendt' => $f->i('txtSend'),
            'innyujou' => $nyujou, 'ingenmri' => $this->genmri(), 'ineiri' => $f->c('chkEiri') ? 1 : 0, 'inhukugo' => $hukkbn,
            'insyukud' => $kyukbn, 'inkeitai' => $timkbn, 'intandok' => $f->c('chkRihaT') ? 1 : 0,
        ];
        $hs = $this->master->heyashiyoryo($sise, $heyacd);
        $ast = str_starts_with((string) ($heya['heyanm'] ?? ''), '＊');

        // 市負担額（市負担適用のとき）
        $sftng = 0;
        if ($f->c('chkTeki')) {
            $o = $this->calc->mainSftn($in($ymd) + ['insftnri' => SyosaiForm::cint($f->t('txtKGR'))], $hs, $this->unyo, $ast);
            $sftng = VbMath::cint((float) $o['OUTSFTN']);
        }

        $o = $this->calc->main($in($ymd), $hs, $this->unyo, $ast);
        if ((int) $o['RET'] !== 0) {
            $this->stop((int) $o['RET'] === 2 ? '使用時間が正しくありません。' : '使用料計算が失敗しました。');
        }
        $f->set('txtEnchob', (string) $o['OUTENCHOB']);
        $f->set('txtEnchoa', (string) $o['OUTENCHOA']);
        $f->set('lblRyoh', $o['OUTKJTAI1'] . ' ' . $o['OUTKJTAI2'] . ' ' . $o['OUTKJTAI3']);
        $f->set('txtJunbih', (string) $o['OUTJJTAI']);
        $f->set('txtRihah1', (string) $o['OUTRJTAI1']);
        $f->set('txtRihah2', (string) $o['OUTRJTAI2']);
        $f->set('txtHonh1', (string) $o['OUTHJTAI1']);
        $f->set('txtHonh2', (string) $o['OUTHJTAI2']);
        $f->set('txtTekyoh', (string) $o['OUTTJTAI']);
        $f->set('txtSueokih', (string) $o['OUTSJTAI']);
        $skj = VbMath::cint((float) $o['OUTSKJRYO']);
        $sch = VbMath::cint((float) $o['OUTSCHORYO']);
        $f->set('txtSiser', SyosaiForm::n0($skj + $sch));
        $f->set('txtSiserKi', SyosaiForm::n0($skj));
        $f->set('txtSiserEn', SyosaiForm::n0($sch));
        $f->set('txtzei1', (string) $o['OUTZRITU']);

        // 延長料金は、現行どおり表示したときの使用日で計算し直す
        if ((int) $o['OUTENCHOB'] !== 0 || (int) $o['OUTENCHOA'] !== 0) {
            $o2 = $this->calc->main($in((int) $this->M['siyoub']), $hs, $this->unyo, $ast);
            if ((int) $o2['RET'] === 0) {
                $sch2 = VbMath::cint((float) $o2['OUTSCHORYO']);
                $f->set('txtSiser', SyosaiForm::n0($skj + $sch2));
                $f->set('txtSiserKi', SyosaiForm::n0($skj));
                $f->set('txtSiserEn', SyosaiForm::n0($sch2));
            } else {
                $this->warn((int) $o2['RET'] === 2 ? '使用時間が正しくありません。' : '使用料計算が失敗しました。');
            }
        }

        $this->editData3($heya);

        $denkir = $f->n('txtDenkir');
        $suidor = $f->n('txtSuidor');
        $cyusyar = $f->n('txtCyusyar');
        $siser = $f->n('txtSiser');
        $syosir = $f->n('txtSyosir');
        $reir = $f->n('txtReir');
        $penar = $f->n('txtPenar');
        $warikin = $f->n('txtWarikin');
        $f->set('txtWarikinD', SyosaiForm::n0($warikin));
        $f->set('txtPenarD', SyosaiForm::n0($penar));
        $f->set('txtPenaltyR', $f->t('txtPenarD'));
        $f->set('txtdsG', SyosaiForm::n0($denkir + $suidor));
        // PKGoukei（駐車券の合計）
        $f->set('txtpkG', SyosaiForm::n0($this->repo11->cyusyaKen($this->yn, $this->yr, $this->eda)));
        $f->set('txtBihinG', SyosaiForm::n0($denkir + $suidor + $f->n('txtBihinr')));
        $bihinG = $f->n('txtBihinG');
        $f->set('txtCyusyarD', $f->t('txtCyusyar'));
        $f->set('txttelG', $f->t('txtTelr'));
        $f->set('txtZatuG', SyosaiForm::n0($f->n('txtZatur') + $f->n('txttelG')));
        $zatuG = $f->n('txtZatuG');
        $f->set('txtGokeir', SyosaiForm::n0($siser - $warikin + $syosir + $reir + $bihinG + $cyusyar + $zatuG + $penar));
        $f->set('txtGokeir', SyosaiForm::n0($this->choAdjust($f->n('txtGokeir'))));
        if ($f->c('chkTeki')) {
            $f->set('txtShFTG', SyosaiForm::n0($sftng));
            $f->set('txtKoFTG', SyosaiForm::n0(SyosaiForm::cint($f->t('txtGokeir')) - SyosaiForm::cint($f->t('txtShFTG'))));
        } else {
            $f->set('txtShFTG', '0');
            $f->set('txtKoFTG', $f->t('txtGokeir'));
        }

        $f->set('txtHukkbn', (string) $hukkbn);
        $f->set('txtKyukbn', (string) $kyukbn);
        $f->set('txtTimkbn', (string) $timkbn);
    }

    /**
     * 現行 EditData3（電気・水道の料金、冷暖房の料金、税率、調整額の表示）
     *
     * @param array<string, mixed> $heya
     */
    private function editData3(array $heya): void
    {
        $f = $this->f;
        $ymd = $f->ymd();
        $ymdS = sprintf('%08d', $ymd);

        // 電気・水道：料金が 0 のときだけ、使用量 × 単価（単価は m_code の SIYOUR。使用日で 1～4 を選ぶ）
        foreach ([['txtDenkir', 'txtDenkis', 'DENKI'], ['txtSuidor', 'txtSuidos', 'SUIDOU']] as [$ryo, $ryou, $cd]) {
            if ($f->n($ryo) !== 0) {
                continue;
            }
            $v = $this->siyourTanka($cd, $ymdS) * $f->n($ryou);
            $f->set($ryo, $v === 0 ? '0' : SyosaiForm::n0($v));
        }

        // 冷暖房：時間（分は切り上げて1時間）× 部屋の冷暖房単価
        $h = static fn (string $c): int => (int) ($heya[$c] ?? 0);
        $tanka = $h('tekib2') <= $ymd ? ($h('tekib3') <= $ymd ? ($h('tekib4') <= $ymd ? $h('reiryo4') : $h('reiryo3')) : $h('reiryo2')) : $h('reiryo1');
        $ryokin = static function (int $s, int $e) use ($tanka): int {
            $sh = (int) floor($s / 100);
            $eh = (int) floor($e / 100);
            $sum = ($eh * 60 + ($e - $eh * 100)) - ($sh * 60 + ($s - $sh * 100));
            $hh = (int) floor($sum / 60);
            $mm = $sum % 60;
            if (0 < $mm) {
                $hh++;
                $mm = 0;
            }

            return VbMath::cint(($hh * $tanka) + ($tanka * $mm / 60));
        };
        if ($f->c('chkReikbn')) {
            $r = [1 => 0, 2 => 0, 3 => 0];
            foreach ([1, 2, 3] as $n) {
                $s = $f->i("txtReista{$n}");
                $e = $f->i("txtReiend{$n}");
                if ($s === 0 && $e === 0) {
                    if ($n === 1) {
                        $f->set('txtReir', '0');
                    }
                    continue;
                }
                $r[$n] = $ryokin($s, $e);
                $f->set('txtReir', SyosaiForm::n0($r[1] + ($n >= 2 ? $r[2] : 0) + ($n >= 3 ? $r[3] : 0)));
            }
        } else {
            $f->set('txtReir', '0');
        }
        $f->set('txtReir', SyosaiForm::n0($f->n('txtReir') + $f->n('txtReihosei')));

        // 税率（使用日で 1～4 を選ぶ）
        $u = fn (string $c): int => (int) ($this->unyo[$c] ?? 0);
        $f->set('txtzei2', (string) ($u('tekib2') <= $ymd ? ($u('tekib3') <= $ymd ? ($u('tekib4') <= $ymd ? $u('zei4') : $u('zei3')) : $u('zei2')) : $u('zei1')));

        // 調整額の表示（明細の欄）
        foreach ([1, 2] as $n) {
            $f->set("txtTokF{$n}", $f->c("radAdd{$n}") ? '' : '▲');
            $f->set("txtTok{$n}", $f->t("txtUchi{$n}"));
            $f->set("txtTokgk{$n}", SyosaiForm::n0($f->n("txtChogk{$n}")));
        }
    }

    /** 電気・水道の単価（m_code SIYOUR の DENKI1～4・SUIDOU1～4。pass の日付から使う。現行の文字の比べのまま） */
    private function siyourTanka(string $cd, string $ymdS): int
    {
        $p = [1 => '99999999', 2 => '99999999', 3 => '99999999', 4 => '99999999'];
        $k = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        for ($i = 1; $i <= 4; $i++) {
            $r = $this->repo->siyourCode($cd . $i);
            if ($r !== null) {
                $p[$i] = $r['pass'];
                $k[$i] = VbMath::cint($r['suuji']);
            }
        }
        if (strcmp($p[2], $ymdS) <= 0) {
            if (strcmp($p[3], $ymdS) <= 0) {
                return strcmp($p[4], $ymdS) <= 0 ? $k[4] : $k[3];
            }

            return $k[2];
        }

        return $k[1];
    }

    /** 調整額1・2を足し引きする（現行 EditData1And2 の intWGokei。調整額の欄は #,##0 に書き直す） */
    private function choAdjust(int $g): int
    {
        $f = $this->f;
        foreach ([1, 2] as $n) {
            if ($f->c("chkCho{$n}")) {
                $cho = $f->n("txtChogk{$n}");
                $f->set("txtChogk{$n}", SyosaiForm::n0($cho));
                $g += $f->c("radAdd{$n}") ? $cho : -$cho;
            }
        }

        return $g;
    }

    /** 料金を取らない予約か（キャンセル待ち、または点検などの決まった予約。現行 EditData1And2・SiyouCalcShori の条件） */
    private function noCharge(bool $kyaflg): bool
    {
        $saiji = (int) $this->K['saiji'];
        $dankai = trim((string) $this->K['dankai']);
        $moku = (int) $this->K['mokucd'];

        // No.17 には予約段階 H の条件が無い
        return $kyaflg || ($saiji === 5 && ((! $this->mitu && $dankai === 'H' && $moku === 97) || ($dankai === '9' && $moku === 98) || ($dankai === 'A' && $moku === 99)));
    }

    /** 減免率（現行 CInt(numGenmri.Value)） */
    private function genmri(): int
    {
        return SyosaiForm::tryParse($this->f->s('numGenmri'));
    }

    // ---------------------------------------------------------------- 登録（TourokuShori）

    /** 現行 TourokuShori */
    private function tourokuShori(int $opecd, string $token, bool $editable, bool $bflg = false): void
    {
        $f = $this->f;
        $m = $this->M;
        $d = $this->setYoyakuSyosaiData($m, true);

        // UpdateMaeCheck：表示してから、ほかの人が変えていないか
        if (! hash_equals(self::token($m), $token)) {
            $this->stop('処理中の予約情報が他の方に変更されたため、再度取得しなおしてください。');
        }

        if ($f->c('chkTeki') && ! self::tekiEnabled($editable, $f->n('txtKGR'), $f->c('chkEiri'), $f->n('txtNyujou1'), $f->n('txtNyujou2'), $f->ymd())) {
            $this->stop('市負担適用できないため、条件を見直してください。');
        }

        $bihin = count($this->repo11->bihinList($this->yn, $this->yr, $this->eda));
        $ne = static fn (string $c): bool => (string) $m[$c] !== (string) $d[$c];
        // 備品移動（現行 FormSubBihinIdou）で予約詳細と備品をいっしょに登録したら、予約詳細の登録はしない（現行 blnTourokuSumi）
        $sumi = false;
        if ($ne('sisecd') || $ne('heyacd') || $ne('siyoub') || $ne('siyouh1') || $ne('siyouh2')) {
            $this->askOrStop('henko', "施設、部屋、使用時間帯が変更されています。\n登録すると諸室予約がクリアされます。");
            if ($bihin > 0 || $bflg) {
                $sumi = $this->bihinIdou($opecd, $m, $d, true);
            }
        } elseif (($ne('statim') || $ne('endtim')) && $bihin > 0) {
            $this->askOrStop('bihinSai', "使用時間が変更されています。\n備品の再登録をします。");
            $sumi = $this->bihinIdou($opecd, $m, $d, false);
        }

        if (! $sumi) {
            $this->koshinMain($opecd, $d, '登録できませんでした。');
        }

        // 使用日を変えたら、他部屋規制（規制元としての印）を新しい使用日へ付け替える（No.17 には無い）
        if (! $this->mitu && (int) $m['siyoub'] !== $f->ymd()) {
            $this->kiseiFollow((int) $m['siyoub'], $f->ymd());
        }
    }

    /**
     * 備品移動（現行 FormSubBihinIdou を出して、OK なら UpdateYoyakuSyosaiMainWithBihin）
     *
     * ・画面の値（$this->idou）が無ければ、備品移動の画面を出してもらう（SyosaiStopException の idou）
     * ・mode が open なら、新しい予約詳細で一覧を作って返す（BihinIdouOpenException。書き込みはしない）
     * ・mode が touroku なら、備品の行を作って（確認・エラーは備品移動の画面に出す）、予約詳細の登録と備品の登録をいっしょにする
     *   消した行の数を予約状況から引くのは、施設・部屋・使用日・時間帯を変えないとき（時間だけ変えたとき）だけ。
     *   現行は時間帯を変えたときだけ引かず、施設・部屋・使用日を変えたときは引いていたが、そのときは予約詳細の登録で備品をもう消して予約状況からも引いてあるため、
     *   新しい使用日の予約状況から二重に引くことになる（確認事項 43）
     * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）備品移動」
     *
     * @param array<string, mixed> $m 今の予約詳細
     * @param array<string, mixed> $d 登録する予約詳細
     * @return bool 登録した
     */
    private function bihinIdou(int $opecd, array $m, array $d, bool $keyChanged): bool
    {
        $mode = (string) ($this->idou['mode'] ?? '');
        if ($mode === 'open') {
            throw new BihinIdouOpenException($this->bihin->listData($d, $this->yn, $this->yr, $this->eda, $opecd, true), $this->warnings);
        }
        if ($mode !== 'touroku') {
            throw new SyosaiStopException([], null, $this->f->toArray(), $this->warnings, true);
        }
        try {
            $b = $this->bihin->build($d, $this->yn, $this->yr, $this->eda, $this->idou, $this->answers, true);
        } catch (KikanMessageException $e) {
            throw new SyosaiStopException([['title' => $e->title, 'message' => $e->getMessage()]], null, $this->f->toArray(), $this->warnings);
        }
        if (isset($b['confirm'])) {
            throw new SyosaiStopException([], $b['confirm'], $this->f->toArray(), $this->warnings);
        }
        try {
            $this->koshin->main($opecd, $d);
            $this->koshin->bihinUpdate($opecd, $this->yn, $this->yr, $this->eda, $b['list'] ?? [], $keyChanged ? [] : ($b['del'] ?? []), 1);
        } catch (KikanMessageException $e) {
            $this->warnings = [...$this->warnings, ...$this->koshin->warnings];
            throw new SyosaiStopException([['title' => $e->title, 'message' => $e->getMessage()], ['title' => '備品予約', 'message' => '登録できませんでした。']],
                null, $this->f->toArray(), $this->warnings);
        }
        $this->warnings = [...$this->warnings, ...$this->koshin->warnings];

        return true;
    }

    /**
     * 使用日を変えたときの他部屋規制の付け替え（現行 TourokuShori の jyokyo_read・o_jyokyo_read と jyokyo_torikesi）
     *
     * 前の使用日で、この予約が規制元になっている予約状況の行ごとに、同じ施設・部屋の新しい使用日の行へ規制の列を写し、前の使用日の行は空にする。
     */
    private function kiseiFollow(int $old, int $new): void
    {
        $no = $this->yoyano();
        foreach (['', 'o_'] as $p) {
            foreach ($this->repo->kiseiJyokyo($old, $no, $this->eda, $p) as $row) {
                $copy = [];
                $clear = [];
                for ($i = 1; $i <= 3; $i++) {
                    if ((int) $row["{$p}c_yoyano{$i}"] !== $no || (int) $row["{$p}c_yoyeda{$i}"] !== $this->eda) {
                        continue;
                    }
                    $copy += [
                        "{$p}c_yoyano{$i}" => (int) $row["{$p}c_yoyano{$i}"], "{$p}c_yoyeda{$i}" => (int) $row["{$p}c_yoyeda{$i}"],
                        "{$p}kisei{$i}" => (string) ($row["{$p}kisei{$i}"] ?? ''), "{$p}kbiko{$i}" => (string) ($row["{$p}kbiko{$i}"] ?? ''),
                        "{$p}jkisei{$i}" => (int) $row["{$p}jkisei{$i}"],
                    ];
                    $clear += ["{$p}c_yoyano{$i}" => 0, "{$p}c_yoyeda{$i}" => 0, "{$p}kisei{$i}" => '', "{$p}kbiko{$i}" => '', "{$p}jkisei{$i}" => 0];
                }
                $this->repo->kiseiSetByHeya($new, (string) $row['sisecd'], (string) $row['heyacd'], $copy);
                $this->repo->kiseiSetByHeya($old, (string) $row['sisecd'], (string) $row['heyacd'], $clear);
            }
        }
    }

    /**
     * 現行 SetYoyakuSyosaiData（画面の値を予約詳細の行に入れる。$calc が false なら SetYoyakuSyosaiData2＝使用料を計算しない）
     *
     * @param array<string, mixed> $d 元の行（登録：表示した詳細の写し 取消：空の行）
     * @return array<string, mixed>
     */
    private function setYoyakuSyosaiData(array $d, bool $calc): array
    {
        $f = $this->f;
        $d['ynendo'] = $this->yn;
        $d['yrenbn'] = $this->yr;
        $d['yoyeda'] = $this->eda;
        $d['siyoub'] = $f->ymd();
        $d['youbcd'] = $f->dayOfWeek() + 1;
        // 担当者は現行どおり 0 にする（画面の担当者は保存しない）
        $d['tantou1'] = 0;
        $d['tantou2'] = 0;
        $d['sisecd'] = $f->s('cmbSisecd');
        $d['heyacd'] = $f->s('cmbHeyacd');
        $d['siyouh1'] = $f->s('cmbSiyouh1');
        $d['siyouh2'] = $f->s('cmbSiyouh2');
        $d['statim'] = $f->i('txtStatim');
        $d['endtim'] = $f->i('txtEndtim');
        $d['junbih'] = $f->t('txtJunbih');
        $d['j_sta'] = $f->i('txtJsta');
        $d['j_end'] = $f->i('txtJend');
        foreach ([1, 2, 3] as $n) {
            $d["rihah{$n}"] = $f->t("txtRihah{$n}");
            $d["r_sta{$n}"] = $f->i("txtRsta{$n}");
            $d["r_end{$n}"] = $f->i("txtRend{$n}");
        }
        foreach ([1, 2, 3] as $n) {
            $d["honh{$n}"] = $f->t("txtHonh{$n}");
            $d["h_sta{$n}"] = $f->i("txtHsta{$n}");
            $d["h_end{$n}"] = $f->i("txtHend{$n}");
        }
        foreach ([1, 2, 3] as $n) {
            $d["kaijou{$n}"] = $f->i("txtKaijou{$n}");
        }
        foreach ([1, 2, 3] as $n) {
            $f->zeroIfEmpty("txtNyujou{$n}");
            $d["nyujou{$n}"] = $f->n("txtNyujou{$n}");
        }
        $d['tekyoh'] = $f->t('txtTekyoh');
        $d['t_sta'] = $f->i('txtTsta');
        $d['t_end'] = $f->i('txtTend');
        $d['sueokih'] = $f->t('txtSueokih');
        $d['s_sta'] = $f->i('txtSsta');
        $d['s_end'] = $f->i('txtSend');
        $d['reikbn'] = $f->c('chkReikbn') ? 1 : 0;
        foreach ([1, 2, 3] as $n) {
            $d["reista{$n}"] = $f->i("txtReista{$n}");
            $d["reiend{$n}"] = $f->i("txtReiend{$n}");
        }
        $d['kyaflg'] = $f->c('chkCancel') ? 1 : 0;
        $d['telkbn'] = SyosaiForm::tryParse($f->s('cmbGaisen'));
        $d['genmri'] = $this->genmri();
        $d['eiri'] = $f->c('chkEiri') ? 1 : 0;
        $d['kyukbn'] = $f->i('txtKyukbn');
        $d['hukkbn'] = $f->i('txtHukkbn');
        if ((int) $d['hukkbn'] === 0) {
            $d['hukrit'] = 0;
        } elseif ((int) $d['hukkbn'] === 1) {
            $d['hukrit'] = (int) ($this->unyo['hukugo1'] ?? 0);
        } elseif ((int) $d['hukkbn'] === 2) {
            $d['hukrit'] = (int) ($this->unyo['hukugo2'] ?? 0);
        }

        if ($calc) {
            $d = $this->siyouCalcShori($d);
        }

        foreach (['denkis' => 'txtDenkis', 'denkir' => 'txtDenkir', 'suidos' => 'txtSuidos', 'suidor' => 'txtSuidor', 'telr' => 'txtTelr',
            'cyusyar' => 'txtCyusyar', 'zatur' => 'txtZatur', 'penar' => 'txtPenar', 'warikin' => 'txtWarikin', 'reir' => 'txtReir',
            'reihosei' => 'txtReihosei'] as $c => $box) {
            $d[$c] = $f->n($box);
        }
        // 画面の冷暖房料は補正を足した額なので、補正を引いて保存する
        $d['reir'] = (int) $d['reir'] - (int) $d['reihosei'];
        $d['syoflg'] = count($this->repo11->syosituList($this->yn, $this->yr, $this->eda)) === 0 ? 0 : 1;
        $d['bihflg'] = count($this->repo11->bihinList($this->yn, $this->yr, $this->eda)) === 0 ? 0 : 1;
        // No.17 は雑収入があっても 1（現行 No.17：mdtBihin.Rows.Count = 0 And mdtZatu.Rows.Count = 0 のときだけ 0）
        if ($this->mitu && count($this->repo11->zatuList($this->yn, $this->yr, $this->eda)) > 0) {
            $d['bihflg'] = 1;
        }
        $i = static fn (string $c): int => (int) $d[$c];
        $d['gokeir'] = $i('skijyr') + $i('schokr') + $i('syosir') + $i('bihinr') + $i('reir') + $i('denkir') + $i('suidor') + $i('telr')
            + $i('reihosei') + $i('cyusyar') + $i('zatur') + $i('penar') - $i('warikin');
        $d['mokucd1'] = SyosaiForm::tryParse($f->s('cmbMokucd1'));
        $d['mokucd2'] = SyosaiForm::tryParse($f->s('cmbMokucd2'));
        $d['subnm1'] = $f->t('txtSubnm1');
        $d['subnm2'] = $f->t('txtSubnm2');
        foreach ([1, 2, 3] as $n) {
            $d["ninzu{$n}"] = $f->n("txtNinzu{$n}");
        }
        $d['reisyb1'] = SyosaiForm::tryParse($f->s('cmbReisyb1'));
        $d['reisyb2'] = SyosaiForm::tryParse($f->s('cmbReisyb2'));
        $d['genmcd'] = SyosaiForm::tryParse($f->s('cmbGenmcd'));
        $d['penkbn'] = $f->c('chkPena') ? 1 : 0;
        $d['wariflg'] = $f->c('chkWariflg') ? 1 : 0;
        $d['rewymd'] = (int) date('Ymd');
        $d['biko'] = $f->t('txtUchibiko');
        $d['zei1'] = $f->n('txtzei1');
        $d['zei2'] = $f->n('txtzei2');
        $d['sskijyg'] = $f->n('txtSyosirKi');
        $d['sschokg'] = $f->n('txtSyosirEn');
        $d['tekiflg'] = $f->c('chkTeki') ? 1 : 0;
        $d['kftng'] = $f->n('txtKoFTG');
        $d['sftng'] = $f->n('txtShFTG');
        $d['kgritu'] = $f->n('txtKGR');
        // 音注意・ネット・看板（No.17 には無いので、元の値のまま）
        if (! $this->mitu) {
            $d['otoflg'] = $f->c('chkOto') ? 1 : 0;
            $d['net'] = $f->c('chkNet') ? 1 : 0;
            $d['kkg'] = $f->c('chkKkg') ? 1 : 0;
        }
        $d['nyukan'] = $f->i('txtINtime');
        $d['taikan'] = $f->i('txtOUTtime');
        $d['rihatan'] = $f->c('chkRihaT') ? 1 : 0;
        // リハーサル室単独利用の率（部屋別使用料の率を使用日で選ぶ）。No.17 は率を入れ直さない（元の値のまま）
        if (! $this->mitu) {
            $d['rihatrit'] = 0;
        }
        if (! $this->mitu && (int) $d['rihatan'] !== 0) {
            $hs = $this->master->heyashiyoryo((string) $d['sisecd'], (string) $d['heyacd']);
            if ($hs !== null) {
                $ymd = $f->ymd();
                $h = static fn (string $c): int => (int) ($hs[$c] ?? 0);
                $d['rihatrit'] = $ymd >= $h('tekib2') ? ($ymd >= $h('tekib3') ? ($ymd >= $h('tekib4') ? $h('rihat4') : $h('rihat3')) : $h('rihat2')) : $h('rihat1');
            }
        }

        // 調整額
        foreach ([1, 2] as $n) {
            $d["cyoflg{$n}"] = $f->c("chkCho{$n}") ? 1 : 0;
            $d["kgflg{$n}"] = $f->c("radDec{$n}") ? 1 : 0;
            $d["uchinm{$n}"] = $f->t("txtUchi{$n}");
            $d["cyosgk{$n}"] = $f->n("txtChogk{$n}");
            $d["hiyosyu{$n}"] = SyosaiForm::cint($f->s("cmbHsyu{$n}"));
        }
        if ($f->c('radDec1')) {
            $d['mchosgk'] = (int) $d['cyosgk1'];
            $d['kchosgk'] = 0;
        } else {
            $d['kchosgk'] = (int) $d['cyosgk1'];
            $d['mchosgk'] = 0;
        }
        if ($f->c('radDec2')) {
            $d['mchosgk'] = (int) $d['mchosgk'] + (int) $d['cyosgk2'];
        } else {
            $d['kchosgk'] = (int) $d['kchosgk'] + (int) $d['cyosgk2'];
        }

        // 案内（催事表示など）
        foreach (['saidisp' => 'cmbSaidisp', 'timedisp' => 'cmbTimedisp', 'rayout' => 'cmbRayout', 'bihinsiyo' => 'cmbBihinsiyo',
            'eizosiji' => 'cmbEizosiji', 'cablesiji' => 'cmbCablesiji', 'mochisiji' => 'cmbMochisiji', 'eatsiji' => 'cmbEatsiji',
            'buppsiji' => 'cmbBuppsiji', 'nimosiji' => 'cmbNimosiji'] as $c => $cmb) {
            $d[$c] = SyosaiForm::cint($f->s($cmb));
        }
        foreach (['saihsk' => 'txtSaihsk', 'timehsk' => 'txtTimehsk', 'eizohsk' => 'txtEizohsk', 'cablehsk' => 'txtCablehsk',
            'mochihsk' => 'txtMochihsk', 'eathsk' => 'txtEathsk', 'gyonm' => 'txtGyonm', 'bupphsk' => 'txtBupphsk', 'nimohsk' => 'txtNimohsk'] as $c => $box) {
            $d[$c] = $f->t($box);
        }
        $d['yotenin1'] = $f->n('txtYotenin1');
        $d['yotenin2'] = $f->n('txtYotenin2');
        $d['pcflg'] = $f->c('chkPC') ? 1 : 0;
        $d['pjflg'] = $f->c('chkPJ') ? 1 : 0;
        // メモボタンの色（Fuchsia なら 1）・キャン中（No.17 には無いので、元の値のまま）
        if (! $this->mitu) {
            $d['memoflg1'] = $f->memo[0] ? 1 : 0;
            $d['memoflg2'] = $f->memo[1] ? 1 : 0;
            $d['memoflg3'] = $f->memo[2] ? 1 : 0;
            $d['canflg1'] = $f->c('chkCanA') ? 1 : 0;
            $d['canflg2'] = $f->c('chkCanP') ? 1 : 0;
            $d['canflg3'] = $f->c('chkCanN') ? 1 : 0;
        }

        // 調整額を費用種別ごとに分ける
        foreach (['sschosgk', 'syochosgk', 'bichosgk', 'zachosgk'] as $c) {
            $d[$c] = 0;
        }
        foreach ([1, 2] as $n) {
            if (! $f->c("chkCho{$n}")) {
                continue;
            }
            $w = SyosaiForm::cint($f->t("txtChogk{$n}"));
            $col = match (SyosaiForm::cint($f->s("cmbHsyu{$n}"))) {
                1 => 'sschosgk', 2 => 'syochosgk', 3 => 'bichosgk', 4 => 'zachosgk', default => null,
            };
            if ($col !== null) {
                $d[$col] = (int) $d[$col] + ($f->c("radDec{$n}") ? -$w : $w);
            }
        }

        return $d;
    }

    /**
     * 現行 SiyouCalcShori（使用料を計算して行に入れる。リハ単独の印・時間区分・休日区分は、この時点の画面の値・前の値を使う＝現行どおり）
     *
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    private function siyouCalcShori(array $d): array
    {
        $f = $this->f;
        $sum = static fn (array $d): int => (int) $d['skijyr'] + (int) $d['schokr'] + (int) $d['syosir'] + (int) $d['bihinr'] + (int) $d['reir']
            + (int) $d['denkir'] + (int) $d['suidor'] + (int) $d['telr'] + (int) $d['reihosei'] + (int) $d['cyusyar'] + (int) $d['zatur'] + (int) $d['penar'];

        if ($this->noCharge((int) $d['kyaflg'] === 1)) {
            foreach (['ryoh1', 'ryoh2', 'ryoh3', 'junbih', 'rihah1', 'rihah2', 'honh1', 'honh2', 'tekyoh', 'sueokih'] as $c) {
                $d[$c] = '';
            }
            // 現行どおり pkijun は 0 にしない（pkihon を2回 0 にしている）
            foreach (['enchob', 'enchoa', 'kihonr', 'akihon', 'pkihon', 'nkihon', 'skijyr', 'akijun', 'nkijun', 'schokr', 'atanka', 'ptanka', 'ntanka'] as $c) {
                $d[$c] = 0;
            }
            $d['gokeir'] = $sum($d);

            return $d;
        }

        $hsta1 = (int) $d['kaijou1'] !== 0 ? (int) $d['kaijou1'] : (int) $d['h_sta1'];
        $hsta2 = (int) $d['kaijou2'] !== 0 ? (int) $d['kaijou2'] : (int) $d['h_sta2'];
        // 入場料は 1・2 の大きい方（現行どおり 3 は見ない）
        $nyujou = (int) $d['nyujou1'] > (int) $d['nyujou2'] ? (int) $d['nyujou1'] : (int) $d['nyujou2'];
        $rend2 = (int) $d['r_end3'] !== 0 ? (int) $d['r_end3'] : (int) $d['r_end2'];
        $hend2 = (int) $d['h_end3'] !== 0 ? (int) $d['h_end3'] : (int) $d['h_end2'];
        $sise = $f->s('cmbSisecd');
        $heyacd = $f->s('cmbHeyacd');
        $in = [
            'indankai' => (string) $this->K['dankai'], 'insisecd' => $sise, 'inheyacd' => $heyacd, 'insiyoymd' => (int) $d['siyoub'], 'insyukbn' => 0,
            'injtai1' => (string) $d['siyouh1'], 'injtai2' => (string) $d['siyouh2'],
            'instat' => (int) $d['statim'], 'inendt' => (int) $d['endtim'], 'injstat' => (int) $d['j_sta'], 'injendt' => (int) $d['j_end'],
            'inrstat1' => (int) $d['r_sta1'], 'inrendt1' => (int) $d['r_end1'], 'inrstat2' => (int) $d['r_sta2'], 'inrendt2' => $rend2,
            'inhstat1' => $hsta1, 'inhendt1' => (int) $d['h_end1'], 'inhstat2' => $hsta2, 'inhendt2' => $hend2,
            'intstat' => (int) $d['t_sta'], 'intendt' => (int) $d['t_end'], 'insstat' => (int) $d['s_sta'], 'insendt' => (int) $d['s_end'],
            'innyujou' => $nyujou, 'ingenmri' => (int) $d['genmri'], 'ineiri' => (int) $d['eiri'], 'inhukugo' => (int) $d['hukkbn'],
            'insyukud' => $f->i('txtKyukbn'), 'inkeitai' => $f->i('txtTimkbn'), 'intandok' => (int) $d['rihatan'],
        ];
        $heya = $this->repo->heya($sise, $heyacd) ?? [];
        $hs = $this->master->heyashiyoryo($sise, $heyacd);
        $ast = str_starts_with((string) ($heya['heyanm'] ?? ''), '＊');

        $o = $this->calc->main($in, $hs, $this->unyo, $ast);
        if ((int) $o['RET'] !== 0) {
            $this->stop((int) $o['RET'] === 2 ? '使用時間が正しくありません。' : '使用料計算が失敗しました。');
        }
        $c = static fn (string $k): int => VbMath::cint((float) $o[$k]);
        $d['ryoh1'] = (string) $o['OUTKJTAI1'];
        $d['ryoh2'] = (string) $o['OUTKJTAI2'];
        $d['ryoh3'] = (string) $o['OUTKJTAI3'];
        $d['enchob'] = (int) $o['OUTENCHOB'];
        $d['enchoa'] = (int) $o['OUTENCHOA'];
        $d['kihonr'] = $c('OUTSKHRYO');
        $d['akihon'] = $c('OUTAKHRYO');
        $d['pkihon'] = $c('OUTPKHRYO');
        $d['nkihon'] = $c('OUTNKHRYO');
        $d['skijyr'] = $c('OUTSKJRYO');
        $d['akijun'] = $c('OUTAKJRYO');
        $d['pkijun'] = $c('OUTPKJRYO');
        $d['nkijun'] = $c('OUTNKJRYO');
        $d['schokr'] = $c('OUTSCHORYO');
        if ((string) $o['OUTKJTAI1'] === 'Z') {
            $d['atanka'] = $c('OUTZTANKA');
            $d['ptanka'] = 0;
            $d['ntanka'] = 0;
        } else {
            $d['atanka'] = $c('OUTATANKA');
            $d['ptanka'] = $c('OUTPTANKA');
            $d['ntanka'] = $c('OUTNTANKA');
        }
        $d['junbih'] = (string) $o['OUTJJTAI'];
        $d['rihah1'] = (string) $o['OUTRJTAI1'];
        $d['rihah2'] = (string) $o['OUTRJTAI2'];
        $d['honh1'] = (string) $o['OUTHJTAI1'];
        $d['honh2'] = (string) $o['OUTHJTAI2'];
        $d['tekyoh'] = (string) $o['OUTTJTAI'];
        $d['sueokih'] = (string) $o['OUTSJTAI'];
        $d['kyurit'] = (int) $o['OUTKRITU'];
        $d['gokeir'] = $sum($d);
        $d['zei1'] = (int) $o['OUTZRITU'];
        if (! $this->mitu && (int) $d['rihatan'] === 1) {
            $d['rihatrit'] = (int) $o['OUTRIHATRIT'];
        }
        // 延長があれば、同じ使用日でもう一度計算して超過料を入れ直す（現行どおり）
        if ((int) $d['enchob'] !== 0 || (int) $d['enchoa'] !== 0) {
            $o2 = $this->calc->main($in, $hs, $this->unyo, $ast);
            if ((int) $o2['RET'] === 0) {
                $d['schokr'] = VbMath::cint((float) $o2['OUTSCHORYO']);
                $d['gokeir'] = $sum($d);
            } else {
                $this->warn((int) $o2['RET'] === 2 ? '使用時間が正しくありません。' : '使用料計算が失敗しました。');
            }
        }

        return $d;
    }

    // ================================================================ 取消（btnTorikesi_Click）

    /**
     * @param array<string, bool> $answers
     * @return array{message:string, warnings:list<array{title:string,message:string}>}
     */
    public function torikesi(int $opecd, int $yn, int $yr, int $eda, bool $kakutei, bool $disp, SyosaiForm $f, array $answers): array
    {
        return $this->repo->tx(function () use ($opecd, $yn, $yr, $eda, $kakutei, $disp, $f, $answers) {
            $this->load($yn, $yr, $eda, $f, $answers);
            $K = $this->K;
            if ($this->mitu) {
                return $this->torikesiMitu($opecd, $yn, $yr);
            }
            // 現行は取消済・収入確定済・編集中のとき「取消」を押せない。画面を通さずに送られたときのため
            if (! $this->editable($kakutei, $disp)) {
                $this->stop((int) $this->M['torflg'] !== 0 || trim((string) $K['dankai']) === '7' ? '当予約は、既に取り消されています' : '取消できません。');
            }

            // 台帳メモの確認（その日・施設・部屋にメモがあれば）
            $sise = $f->s('cmbSisecd');
            $hey = $f->s('cmbHeyacd');
            if (ctype_digit($sise) && ctype_digit($hey) && $this->repo->memoExists($f->ymd(), sprintf('%02d', (int) $sise), sprintf('%04d', (int) $hey))) {
                $this->askOrStop('memo', "台帳メモが登録されている時間帯があります。\n取消する予約に関連したメモ情報は、メモ画面でクリアしてください", false, [
                    'title' => '台帳メモ確認', 'okText' => "メモ情報は確認済み\nそのまま予約を取消する", 'cancelText' => 'メモ情報を確認してから取消します',
                ]);
            }
            $this->askOrStop('torikesi', '取消を実行すると、元に戻せません。');

            if ($this->repo->kensu($yn, $yr) <= 1) {
                $this->askOrStop('saigo', '予約詳細が最後の一件です。予約共通も取消されます。');
                if ((int) $K['seisum'] > 0 && (int) $K['penar'] === 0 && (int) $K['seisum'] === (int) $K['nyukin']) {
                    if (! $this->ask('kanpu', '入金済額を還付しますか？', true)) {
                        $this->stop('請求書を削除するか、ペナルティを登録してから取消してください。');
                    }
                }
            }

            // Web予約：現行と同じく、Web予約の DB（web_mousikomi）の状態を見て、聞いてからキャンセルに変える
            // 2026-12-09 太田さん回答（確認事項 29「web_moushikomi への更新は実装してもらったほうが良い」）。前は状態を見ず、変えなかった
            $web = null;
            if ((int) $K['wentymd'] !== 0 || (int) $K['wenthms'] !== 0) {
                $web = ['wentymd' => (int) $K['wentymd'], 'wenthms' => (int) $K['wenthms'], 'kokcd' => trim((string) $K['kokcd']), 'wno' => $eda];
                $st = $this->web->status(...$web);
                if ($st === null) {
                    // 現行はつなげないと落ちる。Web版は聞いて、取消だけ行えるようにする
                    $this->askOrStop('webNg', "Web予約の状態を読めませんでした（Web予約の DB につながりません）。\nWeb予約の状態は変えずに取消してよろしいですか？", false, ['defaultCancel' => false]);
                    $web = null;
                } elseif ($st !== 2) {
                    $this->askOrStop('web', 'Webキャンセル受付中でありませんが取消してよろしいでしょうか？', false, ['defaultCancel' => false]); // 現行 Button1 が既定
                }
                if ($web !== null && ! $this->ask('webStatus', 'Web予約のステータスをキャンセルにしますか？', false, ['defaultCancel' => false, 'proceedOnCancel' => true])) {
                    $web = null; // キャンセル：状態は変えずに取消は続ける（現行どおり）
                }
            }

            $this->torikesiShori($opecd);

            // 現行は取消の前に Web予約の状態を書いていた（取消が失敗しても状態は変わる）。Web版は取消を書いたあと、
            // 同じまとまりの中で書く（Web予約の書き込みが失敗したら取消も戻す）
            if ($web !== null) {
                if (! $this->web->canWrite()) {
                    $this->warn('この環境では Web予約の DB への書き込みを止めているため、Web予約の状態は変わりません。');
                } else {
                    try {
                        $this->web->cancel(...$web);
                    } catch (\Throwable) {
                        $this->stop('Web予約のステータスの更新に失敗しました。取消は行っていません。');
                    }
                }
            }

            return $this->done('取消しました。');
        });
    }

    /**
     * No.17 の取消（現行 No.17 btnTorikesi_Click → TorikesiShori）
     *   ・台帳メモ・Web予約の確認、予約状況の規制の印をはずすところは無い
     *   ・見積のみの詳細が最後の1件なら取消さない（予約共通は取消さない）
     *   ・ペナルティの確認でキャンセルなら止める。ペナルティがあれば、もう一度確認する（見出しは現行どおり「施設予約」）
     *   ・合計（gokeir）は No.11 のように調整額から出し直さない（予約詳細の更新 UpdateYoyakuSyosaiMain で 0 にした料金から出し直される）。顧客負担額（kftng）は 0
     * 2026-12-03 古屋さん依頼「見積：No.17 見積詳細（予約の残り）」
     *
     * @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>}
     */
    private function torikesiMitu(int $opecd, int $yn, int $yr): array
    {
        $f = $this->f;
        if (! $this->editable(false, false)) {
            $this->stop('当予約は、既に取り消されています');
        }
        $this->askOrStop('torikesi', '取消を実行すると、元に戻せません。');
        if ($this->repo->kensu($yn, $yr) <= 1) {
            // 2022-02-17 現行：取消すと普通の予約の取消と見分けられなくなるため、見積のみの最後の1件は取消させない
            $this->stop('見積のみ詳細の最後の一件のため取消できません。');
        }

        $d = $this->setYoyakuSyosaiData($this->newRow(), true);
        $pen = $f->n('txtPenar');
        $d['penar'] = $pen;
        if ($f->c('chkPena') && $pen === (int) $this->M['penar'] && (int) $this->K['kyokab'] !== 0) {
            $r = $this->penaCalc(2);
            if ($r['RET'] !== 0) {
                $this->stop('ペナルティ額計算に失敗しました');
            }
            $d['penar'] = $r['OUTPENAR'] + $pen;
        }
        if (0 < (int) $d['penar']) {
            $this->askOrStop('pena', "ペナルティ額は、{$d['penar']} 円です。");
            $this->askOrStop('penaToroku', "ペナルティ額が登録されています。\n予約を取消すると、ペナルティ額の変更や取消はできません。\n本当に取消してもよろしいですか？", false, ['title' => '施設予約']);
        }
        foreach (['skijyr', 'schokr', 'syosir', 'bihinr', 'reir', 'denkis', 'denkir', 'suidos', 'suidor', 'telr', 'reihosei', 'cyusyar', 'zatur',
            'syoflg', 'bihflg', 'kihonr', 'akijun', 'pkijun', 'nkijun', 'akihon', 'pkihon', 'nkihon', 'atanka', 'ptanka', 'ntanka',
            'wariflg', 'warikin', 'sskijyg', 'sschokg', 'tekiflg', 'kftng', 'sftng', 'kgritu'] as $c) {
            $d[$c] = 0;
        }
        $d['torflg'] = 2;
        $this->koshinMain($opecd, $d, '取消できませんでした。');

        return $this->done('取消しました。');
    }

    /** 現行 TorikesiShori */
    private function torikesiShori(int $opecd): void
    {
        $f = $this->f;
        // 現行は New した空の構造体に画面の値を入れる（画面に無い列は空・0 になる＝現行どおり）
        $d = $this->setYoyakuSyosaiData($this->newRow(), true);
        $pen = $f->n('txtPenar');
        $d['penar'] = $pen;
        if ($f->c('chkPena') && $pen === (int) $this->M['penar'] && (int) $this->K['kyokab'] !== 0) {
            $r = $this->penaCalc(2);
            if ($r['RET'] !== 0) {
                $this->stop('ペナルティ額計算に失敗しました');
            }
            $d['penar'] = $r['OUTPENAR'] + $pen;
        }
        if (0 < (int) $d['penar']) {
            // 現行は「キャンセル」でも取消を続ける
            $this->ask('pena', "ペナルティ額は、{$d['penar']} 円です。", false, ['proceedOnCancel' => true]);
        }
        $this->toriGokei($d, $pen);
        foreach (['skijyr', 'schokr', 'syosir', 'bihinr', 'reir', 'denkis', 'denkir', 'suidos', 'suidor', 'telr', 'reihosei', 'cyusyar', 'zatur',
            'syoflg', 'bihflg', 'kihonr', 'akijun', 'pkijun', 'nkijun', 'akihon', 'pkihon', 'nkihon', 'atanka', 'ptanka', 'ntanka',
            'wariflg', 'warikin', 'canflg1', 'canflg2', 'canflg3', 'sskijyg', 'sschokg', 'tekiflg', 'sftng', 'kgritu',
            'reikbn', 'reista1', 'reiend1', 'reista2', 'reiend2', 'reista3', 'reiend3'] as $c) {
            $d[$c] = 0;
        }
        $d['torflg'] = 2;
        $this->koshinMain($opecd, $d, '取消できませんでした。');

        // 予約状況の、この予約を規制元にしている印をはずす（使用日の行）
        $ymd = $f->ymd();
        $no = $this->yoyano();
        foreach ([1, 2, 3] as $n) {
            $this->repo->kiseiSetByYoyaku($ymd, '', $n, $no, $this->eda, ["kisei{$n}" => '', "kbiko{$n}" => '', "jkisei{$n}" => 0, "canc{$n}" => 0]);
        }
        foreach ([1, 2, 3] as $n) {
            $this->repo->kiseiSetByYoyaku($ymd, '', $n, $no, $this->eda, ["c_yoyano{$n}" => 0, "c_yoyeda{$n}" => 0]);
        }
        foreach ([1, 2, 3] as $n) {
            $this->repo->kiseiSetByYoyaku($ymd, 'o_', $n, $no, $this->eda, ["o_kisei{$n}" => '', "o_kbiko{$n}" => '', "o_jkisei{$n}" => 0]);
        }
        foreach ([1, 2, 3] as $n) {
            $this->repo->kiseiSetByYoyaku($ymd, 'o_', $n, $no, $this->eda, ["o_c_yoyano{$n}" => 0, "o_c_yoyeda{$n}" => 0]);
        }
    }

    /** 現行 TorikesiUPdateShori（取消済の詳細の、ペナルティ・調整額などの更新） */
    private function torikesiUpdateShori(int $opecd): void
    {
        $f = $this->f;
        $d = $this->setYoyakuSyosaiData($this->newRow(), false);
        $pen = $f->n('txtPenar');
        $d['penar'] = $pen;
        if ($f->c('chkPena') && $pen === (int) $this->M['penar'] && (int) $this->K['kyokab'] !== 0) {
            $r = $this->penaCalc(2);
            if ($r['RET'] !== 0) {
                $this->stop('ペナルティ額計算に失敗しました');
            }
            $d['penar'] = $r['OUTPENAR'] + $pen;
        }
        if (0 < (int) $d['penar']) {
            $this->askOrStop('pena', "ペナルティ額は、{$d['penar']} 円です。");
        }
        $this->toriGokei($d, $pen);
        $d['torflg'] = 2;

        // 現行 f_yoyakusyosaiDAO.UpdateYoyakuSyosaiToriKeshi
        try {
            if ($this->repo->kyotu($this->yn, $this->yr) === null || $this->repo->syosai($this->yn, $this->yr, $this->eda) === null) {
                throw new KikanMessageException('登録エラー', '予約詳細の取消更新に失敗しました。');
            }
            $K = $this->repo->kyotu($this->yn, $this->yr);
            $this->koshin->syosaiAndRireki($opecd, $d);
            foreach ($this->repo->syosaiList($this->yn, $this->yr) as $r) {
                $this->koshin->syosaiAndRireki($opecd, $r);
            }
            [$sta, $end] = $this->repo->staEnd($this->yn, $this->yr);
            if (! ($sta === 0 && $end === 0)) {
                $K['staymd'] = $sta;
                $K['endymd'] = $end;
            }
            $K['ninzu'] = $this->repo->sumNinzu($this->yn, $this->yr);
            $syori = '42';
            if ($this->repo->kensu($this->yn, $this->yr) === 0) {
                $syori = '53';
                $K['torflg'] = 2;
            }
            // 現行どおり、直前割引・ペナルティ・市負担の印と額は 0 にする（集計した値を入れる前の値で書く。確認事項）
            $K['wariflg'] = 0;
            $K['warikin'] = 0;
            $K['penkbn'] = 0;
            $K['tekiflg'] = 0;
            $K['kftng'] = 0;
            $K['sftng'] = 0;
            $this->koshin->kyotuAndRireki($opecd, $syori, $K);
        } catch (KikanMessageException $e) {
            throw new SyosaiStopException([['title' => $e->title, 'message' => $e->getMessage()], ['title' => $this->title, 'message' => '取消できませんでした。']],
                null, $this->f->toArray(), $this->warnings);
        }
    }

    /**
     * 取消の合計（調整額＋ペナルティ。現行は画面のペナルティ額を使い、計算した額は使わない）
     *
     * @param array<string, mixed> $d
     */
    private function toriGokei(array &$d, int $pen): void
    {
        $f = $this->f;
        $cho = 0;
        if ($f->c('chkCho1')) {
            $cho = $f->n('txtChogk1');
            if ($f->c('radDec1')) {
                $cho *= -1;
            }
        }
        if ($f->c('chkCho2')) {
            $v = SyosaiForm::cint($f->t('txtChogk2'));
            $cho += $f->c('radDec2') ? -$v : $v;
        }
        $f->set('txtGokeir', (string) ($cho + $pen));
        $f->set('txtKoFTG', SyosaiForm::n0(SyosaiForm::cint($f->t('txtGokeir'))));
        $d['gokeir'] = SyosaiForm::cint($f->t('txtGokeir'));
        $d['kftng'] = SyosaiForm::cint($f->t('txtKoFTG'));
    }

    // ---------------------------------------------------------------- 道具

    /** @param array<string, bool> $answers */
    private function load(int $yn, int $yr, int $eda, SyosaiForm $f, array $answers): void
    {
        $this->f = $f;
        $this->answers = $answers;
        $this->yn = $yn;
        $this->yr = $yr;
        $this->eda = $eda;
        $K = $this->repo->kyotu($yn, $yr);
        $M = $K === null ? null : $this->repo->syosai($yn, $yr, $eda);
        if ($K === null || $M === null) {
            throw new KikanMessageException($this->title, '該当の予約番号は未登録です。', 404);
        }
        $this->K = $K;
        $this->M = $M;
        $this->unyo = $this->master->unyojyoken() ?? [];
    }

    private function yoyano(): int
    {
        return $this->yn * 100000 + $this->yr;
    }

    /** 空の予約詳細（現行 New YoyakuSyosaiData：文字は ''・数は 0） @return array<string, mixed> */
    private function newRow(): array
    {
        $r = [];
        foreach ($this->repo->syosaiColumns() as $c => $type) {
            $r[$c] = in_array($type, ['character varying', 'character', 'text'], true) ? '' : 0;
        }

        return $r;
    }

    /**
     * 予約詳細の更新（現行 UpdateYoyakuSyosaiMain。失敗したら DAO のメッセージと画面のメッセージを出して止める）
     *
     * @param array<string, mixed> $d
     */
    private function koshinMain(int $opecd, array $d, string $failMsg): void
    {
        try {
            $this->koshin->main($opecd, $d);
        } catch (KikanMessageException $e) {
            $this->warnings = [...$this->warnings, ...$this->koshin->warnings];
            throw new SyosaiStopException([['title' => $e->title, 'message' => $e->getMessage()], ['title' => $this->title, 'message' => $failMsg]],
                null, $this->f->toArray(), $this->warnings);
        }
        $this->warnings = [...$this->warnings, ...$this->koshin->warnings];
    }

    /**
     * 予約状況チェック（現行 ModuleYoyakuJyokyoCheck.MAIN_SEC）
     *
     * @param array{A:int,P:int,N:int} $sel
     * @return array{RET:int, JFLG:array{1:string,2:string,3:string}}
     */
    private function jyokyoCheck(string $sisecd, string $heyacd, int $ymd, array $sel): array
    {
        $fl = [1 => '', 2 => '', 3 => ''];
        $heya = $this->repo->heya($sisecd, $heyacd);
        if ($heya === null || (int) $heya['kaskbn'] !== 0) {
            return ['RET' => 1, 'JFLG' => $fl];
        }
        $list = [];
        if ((int) $heya['bunkbn'] === 0) {
            $list[] = (string) $heya['heyacd'];
        } else {
            $bun = $this->repo->bunkatuheya($sisecd, $heyacd);
            if ($bun === null) {
                return ['RET' => 1, 'JFLG' => $fl];
            }
            for ($i = 1; $i <= 30; $i++) {
                $b = YoyakuJyokyoSyosaiService::buncd($bun, $i);
                if ($b === '') {
                    break;
                }
                $list[] = $b;
            }
        }
        $no = $this->yoyano();
        foreach ($list as $h) {
            $j = $this->repo->jyokyo($ymd, $sisecd, $h);
            if ($j === null) {
                // 現行どおり、予約状況の行が無い部屋があれば、そこで見るのをやめる
                break;
            }
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $i => $k) {
                if ($sel[$k] === 0) {
                    continue;
                }
                $flg = trim((string) ($j["yoyflg{$i}"] ?? ''));
                $same = (int) $j["yoyano{$i}"] === $no && (int) $j["yoyeda{$i}"] === $this->eda;
                switch ($flg) {
                    case '*':
                        if (! $same) {
                            $fl[$i] = '*';
                        }
                        break;
                    case 'S':
                        if ((int) $j["yoyano{$i}"] !== $no) {
                            $fl[$i] = '*';
                        }
                        break;
                    case 'ｶ':
                    case 'ﾋ':
                        if (! $same && $fl[$i] === '') {
                            $fl[$i] = $flg;
                        }
                        break;
                }
            }
        }

        return ['RET' => 0, 'JFLG' => $fl];
    }

    /**
     * ペナルティの計算（現行 ModulePenaCalc.MAIN_SEC。予約詳細は DB の値を使う）
     *
     * @return array{RET:int, OUTPENAR:int}
     */
    private function penaCalc(int $kbn): array
    {
        if ($kbn !== 1) {
            return ['RET' => 0, 'OUTPENAR' => 0];
        }
        $heya = $this->master->heya((string) $this->M['sisecd'], (string) $this->M['heyacd']);
        $hs = $this->master->heyashiyoryo((string) $this->M['sisecd'], (string) $this->M['heyacd']);
        if ($heya === null || $hs === null) {
            return ['RET' => 1, 'OUTPENAR' => 0];
        }

        return PenaCalc::main($kbn, $this->K, $this->M, $heya, $hs, new DateTimeImmutable());
    }

    /** @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>} */
    private function done(string $message): array
    {
        return ['message' => $message, 'warnings' => $this->warnings, 'form' => $this->f->toArray()];
    }

    private function warn(string $message): void
    {
        $this->warnings[] = ['title' => $this->title, 'message' => $message];
    }

    /** メッセージを出して止める（空なら出さずに止める） */
    private function stop(string $message): never
    {
        throw new SyosaiStopException($message === '' ? [] : [['title' => $this->title, 'message' => $message]], null, $this->f->toArray(), $this->warnings);
    }

    /**
     * 確認（答えがまだなら画面に聞く。答えてあればその答え）
     *
     * @param array{title?:string, okText?:string, cancelText?:string, proceedOnCancel?:bool, defaultCancel?:bool} $opt（defaultCancel：現行 MessageBoxDefaultButton.Button2 なら true。省くと true）
     */
    private function ask(string $id, string $message, bool $yesNo = false, array $opt = []): bool
    {
        if (array_key_exists($id, $this->answers)) {
            return (bool) $this->answers[$id];
        }
        throw new SyosaiStopException([], [
            'id' => $id, 'title' => $opt['title'] ?? $this->title, 'message' => $message, 'yesNo' => $yesNo,
            'okText' => $opt['okText'] ?? null, 'cancelText' => $opt['cancelText'] ?? null,
            'defaultCancel' => $opt['defaultCancel'] ?? true, 'proceedOnCancel' => $opt['proceedOnCancel'] ?? false,
        ], $this->f->toArray(), $this->warnings);
    }

    /** 確認して、キャンセル・いいえなら何も出さずに止める @param array{title?:string, okText?:string, cancelText?:string} $opt */
    private function askOrStop(string $id, string $message, bool $yesNo = false, array $opt = []): void
    {
        if (! $this->ask($id, $message, $yesNo, $opt)) {
            $this->stop('');
        }
    }
}
