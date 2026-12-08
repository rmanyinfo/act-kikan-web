<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No008;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No008ShisetuTourokuRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\HanteiService;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use App\Services\Common\Ryokin\VbMath;
use App\Services\Yoyaku\No011\SyosaiForm;
use App\Services\Yoyaku\No011\SyosaiStopException;
use App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService;
use App\Services\Common\Yoyaku\YoyakuSyosaiKoshinService;

/**
 * No.8 施設予約の「登録」「点検登録」「弾込登録」（現行 FormShisetuYoyaku の btnTouroku_Click・btnTenkenTouroku_Click・btnHikikomi_Click）
 *
 * 登録（btnTouroku_Click → TourokuShori）：
 *   顧客略称が空なら顧客名の先頭15文字 → 予約詳細が1件以上 → UpdateMaeCheck → 優先解除の確認 → 市負担と減免率の確認 → 減免率の変更の確認
 *   → 使用目的 01～39 は内容が必須 → 略称は15文字まで → InputCheck → 音注意のお知らせ → 「このまま予約登録してもよろしいですか？」
 *   → 利用終了日が変わっていれば異動情報 → KyotuTouroku → SyosaiDispTouroku → 顧客備考 → 「登録が完了しました。」
 * 点検登録・弾込登録：予約詳細が1件以上 → InputCheck → 「このまま登録してもよろしいですか？」→ KyotuTouroku → SyosaiDispTouroku → 「登録が完了しました。」
 *
 * 区切り4a：「読み込んだ予約」の登録。
 * 区切り4b：新しい予約番号（採番した番号。予約共通がまだ無い）の登録と、作業用テーブル（w_yoyakusyosai。新規作成で足した詳細）を予約詳細に書くところ。
 *   ・画面の一覧（現行 mdtSyosai）は、予約詳細と、この画面（sdhms）の作業用の詳細を合わせたもの
 *   ・登録の確認のあと、作業用の詳細の時間帯に予約状況が入っていないかを見る（現行 TourokuShori）。入っていれば
 *     「{日付} 「{部屋}」の予約が重複しました。」「登録に失敗しました。」を出し、その詳細とそれより後の枝番の作業用の詳細を消す（消すのは確定する＝現行どおり）
 *   ・新しい予約は予約共通を追加し（段階は 登録＝1・点検＝9・弾込＝H、登録日は今日）、変更履歴に「予約番号」を1件書く（現行 InsertYoyakuKyotuTrn）
 *   ・作業用の詳細は、予約詳細に書いて作業用テーブルから消し、その部屋の予約状況を作り直す（現行 SyosaiDispTouroku）
 *
 * 現行は画面の部品の値を読みながら進む。Web版は画面の値（SyosaiForm：tx・sel・chk）を受け取り、同じ順で読み書きして、
 * 止めるときは SyosaiStopException（メッセージ・確認・画面の値）を投げる（No.11 予約詳細と同じやり方）。
 * 現行との違い（docs/画面/No008_施設予約.md 区切り4「現行との違い」）：
 *   ・UpdateMaeCheck（ほかの人が変えていないか）は、読み込んだときの予約共通の値から作った印（token）と、登録のときの DB の値の印を比べる
 *   ・現行は KyotuTouroku・SyosaiDispTouroku の中の書き込みをそれぞれ別のトランザクションで確定し、SyosaiDispTouroku が途中で止まっても
 *     「登録が完了しました。」を出していた。Web版は全部を1つのトランザクションで行い、止めたら何も書かない
 *   ・顧客の次回予約日は、現行は顧客の全部の列と違反（f_ihan）を読んだ値のまま書き戻していた。Web版は変わる nexymd だけを書く
 *   ・料金計算の共有変数（ModuleSiyouryoCalc）は、1回の登録で1つの SiyouryoCalc を使う
 * 区切り4c：予約取消（btnYoyakuTorikesi_Click → KyotuTorikesiSyori）。
 *   台帳メモの確認 → 作業用の詳細があれば止める → 優先理由 → 担当者 →「予約を取り消してもよろしいですか？」→ 入金済額の還付の確認
 *   → 全部の詳細を取消（SyosaiTorikesiSyori）→ 他部屋規制の印をはずす（Torikesi_Kiseikaijyo）→ 予約共通を取消（処理番号 53・段階 7）
 *   ・現行は詳細1件ごと・予約共通をそれぞれ別に確定していた。Web版は全部を1つのトランザクションで行い、止めたら何も書かない
 *   ・予約共通には画面の値も入れる（現行 KyotuBFToAF → GetInputData）
 * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」「区切り4c（予約取消）」
 *
 * No.16 見積のみ登録の「登録/更新」（現行 FormMitumoriSakusei の btnMitumoriTouroku_Click）：mitumoriTouroku。$mitu = true のときの No.8 との違い（現行の写し）：
 *   ・予約詳細が1件以上 → 市負担と減免率の確認 → 減免率の変更の確認 → 略称は15文字まで → InputCheck（使用目的・催物名は段階 0・1・2・6・7 でなければ必須）
 *     →「このまま登録してもよろしいですか？」→ KyotuTouroku("見積")（新しい予約は段階 M）→ SyosaiDispTouroku("見積") →「登録が完了しました。」
 *   ・ほかの人が変えていないか（UpdateMaeCheck）・優先解除・音注意・予約状況の重なり・異動情報・顧客備考は見ない・書かない
 *   ・予約共通に書く画面の値は No.16 の欄だけ（GetInputData：打合・広告・日付・申込書などは読み込んだときの値のまま。備考②・見積メモは biko3・memo）
 *   ・予約詳細：音注意・予約状況・延長の印は書かない。計算し直したとき休日区分は書き直さない。予約共通の調整額 4 つは書かない
 * コピー（現行 btnYoyCopy_Click → ReadYoyaku(1) → YoyakuSaiban・YoyakuDataCopy → KyotuTouroku("見積")）：mitumoriCopy
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class ShisetuTourokuService
{
    public const TITLE = '施設予約';

    /** 現行 UpdateMaeCheck で比べる予約共通の列（この値が読み込んだときと違えば「ほかの人が変えた」） */
    private const MAE_CHECK = ['ynendo', 'yrenbn', 'maxeda', 'staymd', 'endymd', 'ninzu', 'sisecd1', 'sisecd2', 'sisecd3', 'sisecd4', 'sisecd5',
        'saiji', 'dankai', 'moyonm', 'mokucd', 'koukai', 'telkbn', 'kokcd', 'kokkj', 'kokkn', 'kokpst', 'addr1', 'addr2', 'addr3', 'addr4',
        'daikj', 'daikn', 'daiyak', 'daitel', 'daifax', 'renkj', 'renkn', 'rensyo', 'rentel', 'renfax', 'renkei', 'mail1', 'mail2', 'kyosai',
        'genmcd', 'genmri', 'kounou', 'tantcd1', 'tantcd2', 'seichg', 'seibun', 'seiinf', 'seieda', 'nyukin', 'skijyr', 'schokr', 'syosir',
        'bihinr', 'reir', 'denkir', 'suidor', 'telr', 'penar', 'zatur', 'cyusyar', 'reihosei', 'kihonr', 'seisum', 'azukar', 'yoyakb', 'jigyob',
        'sinseb', 'kyokab', 'chgsib', 'chgkyb', 'karitb', 'torib', 'mitub', 'kyokno', 'sireiy', 'sirein', 'torflg', 'jisflg', 'jisymd', 'sinkbn',
        'penkbn', 'wsid', 'knukir', 'akijun', 'pkijun', 'nkijun', 'akihon', 'pkihon', 'nkihon', 'atanka', 'ptanka', 'ntanka', 'kaikin', 'jiyokn',
        'rewymd', 'entymd', 'kenkn1', 'kenkn2', 'biko1', 'biko2', 'kakflg', 'kakymd', 'evesu', 'rieflg', 'kypymd', 'kysymd', 'wariflg', 'warikin',
        'wentymd', 'wenthms', 'uchiflg', 'usenflg', 'sftnflg', 'tekiflg', 'kftng', 'sftng', 'dankai2', 'usenkbn', 'moyorya', 'otoflg', 'ryukbn',
        'jkcflg', 'jksflg', 'ymcflg', 'ymsflg', 'sseencho', 'syoencho', 'zatusyu', 'ssryo', 'mchosgk', 'kchosgk', 'cancflg', 'sazukar', 'sgokeir',
        'stesryo', 'biko3', 'memo'];

    private SyosaiForm $f;

    /** No.16 見積のみ登録（現行 FormMitumoriSakusei） */
    private bool $mitu = false;

    private string $title = self::TITLE;

    /** @var array<string, mixed> 読み込んだときの予約共通（現行 mdtYoyakuKyotuBF。token で DB と同じことを確かめてから使う） */
    private array $BF = [];

    /** @var array<string, mixed> 登録する予約共通（現行 mdtYoyakuKyotuAF） */
    private array $AF = [];

    /** @var list<array<string, mixed>> 画面の予約詳細の一覧（現行 mdtSyosai。区切り4a は DB の詳細だけ） */
    private array $grid = [];

    /** @var array<string, bool> */
    private array $answers = [];

    /** @var list<array{title:string,message:string}> */
    private array $warnings = [];

    private SiyouryoCalc $calc;

    private int $yn = 0;
    private int $yr = 0;
    private int $opecd = 0;
    private int $today;

    /** この画面の印（現行 strsdhms。作業用の詳細を読むときに使う） */
    private string $sdhms = '';

    /** 予約共通がまだ無い（採番した新しい予約番号） */
    private bool $isNew = false;

    /** 止めたあと（ロールバックのあと）に消す作業用の詳細の枝番（現行 SyosaiWORKLIST_DELETE。重なりがあったとき） */
    private ?int $workDeleteFrom = null;

    /** 作業用の詳細を消したので、画面は一覧を読み直す */
    public bool $reloadGrid = false;

    public function __construct(
        private readonly No008ShisetuTourokuRepository $repo,
        private readonly No008ShisetuYoyakuRepository $repo8,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
        private readonly RyokinMasterRepository $master,
        private readonly YoyakuSyosaiKoshinService $koshin,
        private readonly YoyakuJyokyoSyosaiService $jyokyo,
        private readonly ShisetuShinkiService $shinki,
    ) {
        $this->calc = new SiyouryoCalc();
        $this->today = (int) date('Ymd');
    }

    /**
     * 読み込んだときの印（現行 UpdateMaeCheck で比べる列の値から作る）
     *
     * @param array<string, mixed> $row f_yoyakukyotu の1行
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
     * @param string               $mode    登録・点検・弾込
     * @param string               $sdhms   この画面の印（作業用の詳細）
     * @param bool                 $saibanZumi この予約番号はこの人が採番した（予約共通が無いとき、新しい予約として登録してよい）
     * @param array<string, bool>  $answers
     * @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>}
     */
    public function touroku(int $opecd, int $yn, int $yr, string $mode, string $token, SyosaiForm $f, array $answers, string $sdhms = '', bool $saibanZumi = false): array
    {
        $this->workDeleteFrom = null;
        $this->reloadGrid = false;
        $this->mitu = false;
        $this->title = self::TITLE;
        try {
            return $this->tourokuTx($opecd, $yn, $yr, $mode, $token, $f, $answers, $sdhms, $saibanZumi);
        } catch (SyosaiStopException $e) {
            if ($this->workDeleteFrom !== null) {
                // 現行 SyosaiWORKLIST_DELETE：重なった作業用の詳細とそれより後の枝番を消す（登録はしないが、消すのは確定する）
                $from = $this->workDeleteFrom;
                $this->repo->tx(fn () => $this->repo->workDeleteFrom($sdhms, $opecd, $yn, $yr, $from));
                $this->reloadGrid = true;
            }
            throw $e;
        }
    }

    /** @param array<string, bool> $answers @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>} */
    private function tourokuTx(int $opecd, int $yn, int $yr, string $mode, string $token, SyosaiForm $f, array $answers, string $sdhms, bool $saibanZumi): array
    {
        return $this->repo->tx(function () use ($opecd, $yn, $yr, $mode, $token, $f, $answers, $sdhms, $saibanZumi) {
            $this->opecd = $opecd;
            $this->yn = $yn;
            $this->yr = $yr;
            $this->f = $f;
            $this->answers = $answers;
            $this->warnings = [];
            $this->sdhms = $sdhms;
            $bf = $this->koshinRepo->kyotu($yn, $yr);
            $this->isNew = $bf === null;
            if ($bf === null) {
                if (! $saibanZumi) {
                    $this->stop('予約情報が見つかりませんでした。');
                }
                // 新しい予約（現行 New YoyakuKyotuData・dankai "0"）
                $bf = $this->repo->blankKyotu();
                $bf['ynendo'] = $yn;
                $bf['yrenbn'] = $yr;
                $bf['dankai'] = '0';
            }
            if ($this->mitu) {
                // No.16 見積のみ登録：現行 ReadYoyaku は読んだ予約の kakflg を 0 にする（収入確定の止めは無い）
                $bf['kakflg'] = 0;
            }
            $this->BF = $bf;
            $this->grid = $this->shinki->grid($yn, $yr, $sdhms, $opecd);
            // 現行は収入確定済のときボタンを押せない。Web版は送られてきても書かない（念のため）
            $kyokab = (int) $bf['kyokab'];
            if (! $this->mitu && ((int) $bf['kakflg'] === 2 || ($kyokab !== 0 && $kyokab <= 20190930))) {
                $this->stop('収入確定が終わっているため、データの変更はできません。');
            }

            if ($mode === '見積') {
                $this->btnMitumoriTouroku();
            } elseif ($mode === '登録') {
                $this->btnTouroku($token);
            } else {
                $this->btnTenkenHikikomi($mode);
            }

            return ['message' => '登録が完了しました。', 'warnings' => $this->warnings, 'form' => $this->f->toArray()];
        });
    }

    // ================================================================ ボタン

    /** 現行 btnTouroku_Click → TourokuShori("登録") */
    private function btnTouroku(string $token): void
    {
        // 顧客略称が空なら顧客名の先頭15文字
        if (mb_strlen($this->f->t('txtKokRya')) <= 0) {
            $kj = $this->f->t('txtKokkj');
            $this->f->set('txtKokRya', mb_strlen($kj) < 15 ? $kj : mb_substr($kj, 0, 15));
        }

        if ($this->grid === []) {
            $this->stop('予約詳細データを1件以上持っていない場合は登録できません。');
        }
        // 新しい予約は比べない（現行 UpdateMaeCheck：予約共通が読めなければそのまま進む）
        if (! $this->isNew && ! hash_equals(self::token($this->BF), $token)) {
            $this->stop('処理中の予約情報が他の方に変更されたため、再度取得しなおしてください。');
        }
        // 優先予約の解除（ChkUsenM は読み込んだときの優先）
        if ((int) $this->BF['usenflg'] === 1 && ! $this->f->c('ChkUsen')) {
            $this->askOrStop('usen', '優先予約登録が解除されますがよろしいですか？');
        }
        $genmri = $this->numGenmenRate();
        if ($genmri !== 0 && $this->f->c('TekiF')) {
            $this->askOrStop('teki', '市負担適用有で減免率が設定されますが、よろしいですか？', true);
        }
        if ((int) $this->BF['genmri'] !== $genmri) {
            $this->askOrStop('genm', "減免率が設定または変更されています。\n登録/更新すると入力された減免率により施設使用料が計算されます。\n諸室使用料は諸室入力画面で修正して下さい。");
        }
        $moku = $this->f->s('cmbMokutekicd');
        if ($moku !== '' && (int) $moku >= 1 && (int) $moku <= 39 && $this->f->s('cmbNaiyo') === '') {
            $this->stop('使用目的が01～39の時は内容選択が必須となります。');
        }
        if (mb_strlen($this->f->t('txtSaijiRya')) > 15) {
            $this->stop('催事略称は15文字以内で設定してください。');
        }
        if (mb_strlen($this->f->t('txtKokRya')) > 15) {
            $this->stop('顧客略称は15文字以内で設定してください。');
        }
        $this->inputCheck('登録');

        // 音注意のお知らせ（催事規模が入っている予約だけ。出して先へ進む）
        if ((int) $this->BF['saiji'] !== 0) {
            if ($this->f->c('chkOto')) {
                if ((int) $this->BF['otoflg'] !== 1) {
                    $this->warn("登録済の枝番には音注意情報は作成されません。\n必要な場合は予約詳細で音注意を登録してください。");
                }
            } elseif ((int) $this->BF['otoflg'] !== 0) {
                $this->warn("登録済の枝番の音注意情報は削除されません。\n必要な場合は予約詳細で音注意を削除してください。");
            }
        }
        $this->askOrStop('kakunin', 'このまま予約登録してもよろしいですか？');

        // 作業用の詳細の時間帯に、ほかの予約が入っていないか（現行 TourokuShori）
        $this->workJyufuku();

        // 利用終了日が変わったら異動情報（現行：請求の一覧の先頭の1件）
        [, $opEnd] = $this->staEndDisp();
        [, $end] = $this->staEndGrid();
        if ($opEnd !== $end) {
            $this->idoJyoho();
        }

        $this->kyotuTouroku('登録');
        $this->syosaiDispTouroku('登録');
        $kokcd = $this->f->t('txtKokcd');
        if (trim($kokcd) !== '') {
            $this->repo->kokyakuBiko($kokcd, $this->f->t('txtBiko2'));
        }
    }

    /**
     * No.16 見積のみ登録の「登録/更新」（現行 FormMitumoriSakusei の btnMitumoriTouroku_Click）
     *
     * @param array<string, bool> $answers
     * @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>}
     */
    public function mitumoriTouroku(int $opecd, int $yn, int $yr, SyosaiForm $f, array $answers, string $sdhms, bool $saibanZumi): array
    {
        $this->workDeleteFrom = null;
        $this->reloadGrid = false;
        $this->mitu = true;
        $this->title = '見積作成';

        return $this->tourokuTx($opecd, $yn, $yr, '見積', '', $f, $answers, $sdhms, $saibanZumi);
    }

    /**
     * No.16 のコピー（現行 btnYoyCopy_Click）：コピー元の予約を読んだ画面の値で、新しい予約番号に予約詳細・備品・諸室・サポートを写し、
     * 予約共通を「見積のみ」（段階 M）で追加する。予約詳細の使用料は計算し直さない（現行どおり。登録/更新で計算する）
     *   現行は写す行を値をつないだ INSERT で 1 行ずつ書き、「'」がある・数値が空の行は書けずに飛ばしていた。Web版はそのまま写す
     *
     * @param string $newYoyano 採番した予約番号
     * @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>}
     */
    public function mitumoriCopy(int $opecd, int $srcYn, int $srcYr, int $yn, int $yr, SyosaiForm $f): array
    {
        $this->mitu = true;
        $this->title = '見積作成';

        return $this->repo->tx(function () use ($opecd, $srcYn, $srcYr, $yn, $yr, $f) {
            $bf = $this->koshinRepo->kyotu($srcYn, $srcYr);
            if ($bf === null) {
                $this->f = $f;
                $this->stop('予約情報が見つかりませんでした。');
            }
            $this->opecd = $opecd;
            $this->f = $f;
            $this->answers = [];
            $this->warnings = [];
            $this->sdhms = '';
            // 現行 ReadYoyaku(1)：段階は M、予約番号は新しい番号（YoyakuDataCopy のあと画面の一覧は写した詳細）
            $bf['kakflg'] = 0;
            $bf['dankai'] = 'M';
            $this->repo->copyRows($srcYn, $srcYr, $yn, $yr);
            $this->yn = $yn;
            $this->yr = $yr;
            $bf['ynendo'] = $yn;
            $bf['yrenbn'] = $yr;
            $this->BF = $bf;
            $this->isNew = true;
            $this->grid = $this->shinki->grid($yn, $yr, '', $opecd);
            $this->kyotuTouroku('見積');

            return ['message' => '', 'warnings' => $this->warnings, 'form' => $this->f->toArray()];
        });
    }

    /** 現行 FormMitumoriSakusei の btnMitumoriTouroku_Click */
    private function btnMitumoriTouroku(): void
    {
        if ($this->grid === []) {
            $this->stop('見積詳細データを1件以上持っていない場合は登録できません。');
        }
        $genmri = $this->numGenmenRate();
        if ($genmri !== 0 && $this->f->c('TekiF')) {
            $this->askOrStop('teki', '市負担適用有で減免率が設定されますが、よろしいですか？', true);
        }
        if ((int) $this->BF['genmri'] !== $genmri) {
            $this->askOrStop('genm', "減免率が設定または変更されています。\n登録/更新すると入力された減免率により施設使用料が計算されます。\n諸室使用料は諸室入力画面で修正して下さい。");
        }
        if (mb_strlen($this->f->t('txtSaijiRya')) > 15) {
            $this->stop('催事略称は15文字以内で設定してください。');
        }
        if (mb_strlen($this->f->t('txtKokRya')) > 15) {
            $this->stop('顧客略称は15文字以内で設定してください。');
        }
        $this->inputCheck('見積');
        $this->askOrStop('kakunin', 'このまま登録してもよろしいですか？');
        $this->kyotuTouroku('見積');
        $this->syosaiDispTouroku('見積');
    }

    /** 現行 btnTenkenTouroku_Click・btnHikikomi_Click */
    private function btnTenkenHikikomi(string $mode): void
    {
        if ($this->grid === []) {
            $this->stop('予約詳細データを1件以上持っていない場合は登録できません。');
        }
        $this->inputCheck($mode);
        $this->askOrStop('kakunin', 'このまま登録してもよろしいですか？');
        $this->kyotuTouroku($mode);
        $this->syosaiDispTouroku($mode);
    }

    // ================================================================ チェック

    /** 現行 InputCheck */
    private function inputCheck(string $mode): void
    {
        $d = trim((string) $this->BF['dankai']);
        if ((int) $this->BF['torflg'] === 2) {
            $this->stop('取り消されている予約のため、登録できません。');
        }
        if ($this->f->c('ChkUsen') && $this->f->s('cmbYusen') === '') {
            $this->stop('優先理由を選択してください。');
        }
        if ($this->f->s('cmbTanto1') === '') {
            $this->stop('担当者を選択してください。');
        }
        // 現行の条件式のまま（段階が 3 で申込書決裁中に印があるときだけ成り立つ）
        // No.16：段階が 0・1・2・6・7 でなければ（現行 FormMitumoriSakusei の InputCheck）
        $mou = $this->mitu ? ! in_array($d, ['0', '1', '2', '6', '7'], true) : ($d === '3' && $this->f->c('ChkMou1'));
        if ($mou && $this->f->s('cmbMokutekicd') === '') {
            $this->stop('使用目的を選択してください。');
        }
        if ($d === '9' || $mode === '点検') {
            if ($this->comboText('MOKUCD', 'cmbMokutekicd') !== '98 : 点検') {
                $this->stop('使用目的を正しく入力してください。');
            }
            if ($this->comboText('SAIJI', 'cmbSaiji') !== '5 : その他イベント') {
                $this->stop('催事規模を正しく入力してください。');
            }
        }
        if ($d === 'H' || $mode === '弾込') {
            if ($this->comboText('MOKUCD', 'cmbMokutekicd') !== '97 : 弾込') {
                $this->stop('使用目的を正しく入力してください。');
            }
            if ($this->comboText('SAIJI', 'cmbSaiji') !== '5 : その他イベント') {
                $this->stop('催事規模を正しく入力してください。');
            }
        }
        if ($this->f->s('cmbSaiji') === '') {
            $this->stop('催事規模を選択してください。');
        }
        if ($mou && $this->f->t('txtSaijiName') === '') {
            $this->stop('催物名を入力してください。');
        }
        if ($this->f->t('txtEventCnt') !== '' && SyosaiForm::cint($this->f->t('txtEventCnt')) < 0) {
            $this->stop('イベント数を正しく入力してください。');
        }
        if ($this->f->s('cmbGenmencd') !== '' && $this->numGenmenRate() === 0) {
            $this->stop('減免率を入力してください。');
        }
        $web = $this->f->t('txtWebNum');
        if ($web !== '') {
            if (! $this->f->c('chkWebReg')) {
                $this->stop('Web申込にチェックを入れてください。');
            }
            $parts = explode('-', $web);
            if (count($parts) !== 2) {
                $this->stop('Web予約番号フォーマットエラー(YYYYMMDD-HHMMSS)ハイフンなし');
            }
            if (mb_strlen($parts[0]) !== 8) {
                $this->stop('Web予約番号フォーマットエラー(YYYYMMDD-HHMMSS)年月日文字数');
            } elseif (! is_numeric($parts[0])) {
                $this->stop('Web予約番号フォーマットエラー(YYYYMMDD-HHMMSS)年月日文字混在');
            }
            if (mb_strlen($parts[1]) !== 6) {
                $this->stop('Web予約番号フォーマットエラー(YYYYMMDD-HHMMSS)時分秒文字数');
            } elseif (! is_numeric($parts[1])) {
                $this->stop('Web予約番号フォーマットエラー(YYYYMMDD-HHMMSS)時分秒文字混在');
            }
        } elseif ($this->f->c('chkWebReg')) {
            $this->stop('Web予約番号を入力してください。');
        }
    }

    /** 作業用の詳細の重なり（現行 TourokuShori の ReadYoyakuSyosaiWorkList の後） */
    private function workJyufuku(): void
    {
        foreach ($this->grid as $g) {
            if (! ($g['work'] ?? false) || (int) $g['torflg'] === 2) {
                continue;
            }
            $sise = trim((string) $g['sisecd']);
            $hey = trim((string) $g['heyacd']);
            $ymd = (int) $g['siyoub'];
            $h1 = trim((string) $g['siyouh1']);
            $h2 = trim((string) $g['siyouh2']);
            // 現行：時間帯2 が Z のときは見ていない（時間帯1 の Z だけ全部の時間帯）
            $a = $h1 === 'A' || $h2 === 'A' || $h1 === 'Z';
            $p = $h1 === 'P' || $h2 === 'P' || $h1 === 'Z';
            $n = $h1 === 'N' || $h2 === 'N' || $h1 === 'Z';
            $heya = $this->koshinRepo->heya($sise, $hey);
            if ($heya === null) {
                $this->stop('部屋データの読み込みに失敗しました。');
            }
            $rooms = [$hey];
            if ((int) ($heya['bunkbn'] ?? 0) !== 0) {
                $bun = $this->koshinRepo->bunkatuheya($sise, $hey);
                if ($bun === null) {
                    $this->stop('部屋分割データの読み込みに失敗しました。');
                }
                $rooms = [];
                for ($i = 1; $i <= 30; $i++) {
                    $b = YoyakuJyokyoSyosaiService::buncd($bun, $i);
                    if ($b === '') {
                        break;
                    }
                    if ($this->koshinRepo->heya($sise, $b) === null) {
                        $this->stop('部屋データの読み込みに失敗しました。');
                    }
                    $rooms[] = $b;
                }
            }
            foreach ($rooms as $r) {
                $j = $this->repo->jyokyoYoyaku($ymd, $sise, $r, $a, $p, $n);
                if ($j !== null) {
                    $this->workDeleteFrom = (int) $g['yoyeda'];
                    $d = sprintf('%08d', $ymd);
                    throw new SyosaiStopException([
                        ['title' => self::TITLE, 'message' => substr($d, 0, 4) . '/' . substr($d, 4, 2) . '/' . substr($d, 6, 2) . ' 「' . (string) ($j['heyanm'] ?? '') . "」\nの予約が重複しました。"],
                        ['title' => self::TITLE, 'message' => '登録に失敗しました。'],
                    ], null, $this->f->toArray(), $this->warnings);
                }
            }
        }
    }

    // ================================================================ 書くところ

    /** 現行 TourokuShori の異動情報（f_idojyohounk「利用終了日変更」） */
    private function idoJyoho(): void
    {
        foreach ($this->repo8->seikyuList($this->yn, $this->yr) as $s) {
            $now = new \DateTimeImmutable();
            $this->repo->idojyohounk((int) $now->format('Ymd'), (int) $now->format('His'), '利用終了日変更',
                (int) ($s['入金確定日'] ?? 0), (string) $s['請求番号'] . (string) $s['枝番'], 0);
            break;
        }
    }

    /** 現行 KyotuTouroku */
    private function kyotuTouroku(string $mode): void
    {
        // KyotuBFToAF → GetInputData
        $this->AF = $this->BF;
        $this->getInputData();
        if (! $this->isNew) {
            $torik = $mode === '登録' ? '51' : '0';
            $this->koshin->kyotuAndRireki($this->opecd, $torik, $this->AF);
        } else {
            // 新しい予約（現行 KyotuTouroku の readflg = 1）
            if ($mode === '登録') {
                if ((int) $this->AF['saiji'] >= 1) {
                    $this->AF['dankai'] = '1';
                }
            } elseif ($mode === '点検') {
                $this->AF['dankai'] = '9';
            } elseif ($mode === '弾込') {
                $this->AF['dankai'] = 'H';
            } elseif ($mode === '見積') {
                $this->AF['dankai'] = 'M';
            }
            $this->AF['yoyakb'] = $this->today;
            $this->AF['entymd'] = $this->today;
            $this->repo->kyotuInsert($this->AF);
            // 変更履歴（現行 InsertYoyakuHenkoRirekiKyotuTrn に予約番号を 0 にした写しを渡すので、「予約番号」の1件だけになる）
            $this->koshinRepo->henkoRirekiInsert([
                'ynendo' => $this->yn, 'yrenbn' => $this->yr, 'yoyeda' => 0, 'chgymd' => $this->today, 'chgcd' => $this->opecd, 'chgnm' => '予約番号',
                'chgkbn' => 'X', 'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => sprintf('%02d%05d', $this->yn, $this->yr),
                'wsid' => '', 'rewymd' => 0, 'entymd' => $this->today,
            ]);
        }
        // 入金額は登録の前に読んだ値に戻す（現行どおり。新しい予約は 0）
        $this->repo->kyotuNyukin($this->yn, $this->yr, (int) $this->BF['nyukin']);

        $kokcd = $this->f->t('txtKokcd');
        if ($this->repo->kokyaku($kokcd) !== null) {
            $next = $this->repo->nextYoyaku($kokcd, $this->today);
            $this->repo->kokyakuNexymd($kokcd, $next ?? (int) $this->AF['staymd']);
        }
    }

    /** 現行 GetInputData（画面の値 → 予約共通） */
    private function getInputData(): void
    {
        if ($this->mitu) {
            $this->getInputDataMitu();

            return;
        }
        $f = $this->f;
        $i = static fn (string $v): int => $v === '' ? 0 : SyosaiForm::cint($v);
        $ymd = static fn (string $v): int => $v === '' ? 0 : SyosaiForm::cint(str_replace('/', '', $v));
        $a = &$this->AF;
        $a['ynendo'] = $this->yn;
        $a['yrenbn'] = $this->yr;
        $a['maxeda'] = count($this->grid);
        [$sta, $end] = $this->staEndGrid();
        $a['staymd'] = $sta;
        $a['endymd'] = $end;
        $a['evesu'] = $i($f->t('txtEventCnt'));
        $a['rieflg'] = $f->c('chkRieki') ? 1 : 0;
        $a['uchiflg'] = $f->c('ChkUchi') ? 1 : ($f->c('ChkUchiNo') ? 2 : 0);
        if ($f->c('ChkUsen')) {
            $a['usenflg'] = 1;
            $a['usenkbn'] = $f->s('cmbYusen');
        } else {
            $a['usenflg'] = 0;
            $a['usenkbn'] = '';
        }
        // 現行：「市負担可」（SftnF）は 2022-05-09 から表示しないので、登録すると 0（確認事項）
        $a['sftnflg'] = 0;
        $a['tekiflg'] = $f->c('TekiF') ? 1 : 0;
        $a['saiji'] = $i($f->s('cmbSaiji'));
        $a['moyonm'] = $f->t('txtSaijiName');
        $a['mokucd'] = $i($f->s('cmbMokutekicd'));
        $a['koukai'] = 0;
        $a['telkbn'] = 0;
        foreach (['kokcd' => 'txtKokcd', 'kokkj' => 'txtKokkj', 'kokkn' => 'txtKokkn', 'kokpst' => 'txtZipNum', 'addr1' => 'txtAddr1',
            'addr2' => 'txtAddr2', 'addr3' => 'txtAddr3', 'addr4' => 'txtAddr4', 'daikj' => 'txtDaikj', 'daikn' => 'txtDaikn',
            'daiyak' => 'txtDaiyak', 'renkj' => 'cmbRenkj', 'renkn' => 'txtRenkn', 'rensyo' => 'txtRensyo', 'rentel' => 'txtTelNum',
            'renfax' => 'txtFaxNum', 'renkei' => 'txtKeiNum', 'mail1' => 'txtMail1'] as $col => $n) {
            $a[$col] = $f->t($n);
        }
        $a['mail2'] = '';
        $a['kyosai'] = '';
        $a['genmcd'] = $i($f->s('cmbGenmencd'));
        $a['genmri'] = $this->numGenmenRate();
        $a['kounou'] = $f->c('chkKounou') ? 1 : 0;
        if ($f->s('cmbTanto1') !== '') {
            $a['tantcd1'] = $i($f->s('cmbTanto1'));
        }
        $a['tantcd2'] = $i($f->s('cmbTanto2'));
        $a['seichg'] = 0;
        $a['seibun'] = 0;
        foreach (['yoyakb' => 'txtTourokuDate', 'jigyob' => 'txtKeikakuDate', 'sinseb' => 'txtShinseiDate', 'kyokab' => 'txtKyokaDate',
            'chgsib' => 'txtUtiawaseDate', 'chgkyb' => 'txtChangeDate', 'karitb' => 'txtEventDate', 'torib' => 'txtTorikesiDate',
            'kypymd' => 'txtKKyokaDate', 'kysymd' => 'txtShimeDate'] as $col => $n) {
            $a[$col] = $ymd($f->t($n));
        }
        // 応対履歴の欄（現行は表示している文字をそのまま入れる。改行は CRLF）
        $a['biko1'] = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $f->t('txtBiko1')));
        $a['biko2'] = $f->t('txtBiko2');
        $a['sinkbn'] = 0;
        if ($f->c('chkWebReg')) {
            $p = explode('-', $f->t('txtWebNum'));
            $a['wentymd'] = $i($p[0] ?? '');
            $a['wenthms'] = $i($p[1] ?? '');
        } else {
            $a['wentymd'] = 0;
            $a['wenthms'] = 0;
        }
        $a['jankbn'] = $f->s('cmbNaiyo');
        $a['ryukbn'] = $f->s('cmbRyuui');
        $a['moyorya'] = $f->t('txtSaijiRya');
        $a['kokrya'] = $f->t('txtKokRya');
        $a['seikyubiko'] = $f->t('txtbiko3');
        $a['otoflg'] = $f->c('chkOto') ? 1 : 0;
        $a['jkcflg'] = $f->c('ChkKei1') ? 1 : 0;
        $a['jksflg'] = $f->c('ChkKei2') ? 1 : 0;
        $a['ymcflg'] = $f->c('ChkMou1') ? 1 : 0;
        $a['ymsflg'] = $f->c('ChkMou2') ? 1 : 0;
        $a['biko3'] = $f->t('txtbiko4');
        $a['memo'] = $f->t('txtmemo');
        // 特記事項（現行 wkTokkiCD）。特記事項の子画面で選んだ値（tx.wkTokkiCD）。選んでいなければ読み込んだときの値
        // 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）特記事項」：形（2 桁の番号をカンマで 5 つまで）が違うときは読み込んだときの値のまま
        $wk = $this->f->tx['wkTokkiCD'] ?? null;
        $a['tokkijk'] = $wk !== null && preg_match('/^(\d{2}(,\d{2}){0,4})?$/', $wk) === 1 ? $wk : $this->BF['tokkijk'];
        $a['seijno'] = $f->t('txtSeiJno');
        unset($a);
    }

    /**
     * No.16 の GetInputData（現行 FormMitumoriSakusei）。No.8 と違い、画面に無い欄は読み込んだときの値のまま。
     * 催事規模が選ばれていなければ 4 番目（コード 5）を選んだことにする。使用目的・担当者2・内容・留意は選ばれていなければ読み込んだときの値のまま
     */
    private function getInputDataMitu(): void
    {
        $f = $this->f;
        $i = static fn (string $v): int => $v === '' ? 0 : SyosaiForm::cint($v);
        $a = &$this->AF;
        $a['ynendo'] = $this->yn;
        $a['yrenbn'] = $this->yr;
        $a['maxeda'] = count($this->grid);
        [$sta, $end] = $this->staEndGrid();
        $a['staymd'] = $sta;
        $a['endymd'] = $end;
        $a['evesu'] = $i($f->t('txtEventCnt'));
        $a['rieflg'] = $f->c('chkRieki') ? 1 : 0;
        if ($f->c('ChkUsen')) {
            $a['usenflg'] = 1;
            $a['usenkbn'] = $f->s('cmbYusen');
        } else {
            $a['usenflg'] = 0;
            $a['usenkbn'] = '';
        }
        $a['sftnflg'] = 0;
        $a['tekiflg'] = $f->c('TekiF') ? 1 : 0;
        $saiji = $f->s('cmbSaiji');
        if ($saiji === '') {
            // 現行：cmbSaiji.SelectedIndex = 4（コンボの 5 番目）
            $cs = array_values(array_filter($this->repo8->codes('SAIJI', false), static fn ($c) => trim((string) $c['cd']) !== ''));
            $saiji = isset($cs[4]) ? trim((string) $cs[4]['cd']) : '';
        }
        $a['saiji'] = $i($saiji);
        $a['moyonm'] = $f->t('txtSaijiName');
        if ($f->s('cmbMokutekicd') !== '') {
            $a['mokucd'] = $i($f->s('cmbMokutekicd'));
        }
        $a['koukai'] = 0;
        $a['telkbn'] = 0;
        foreach (['kokcd' => 'txtKokcd', 'kokkj' => 'txtKokkj', 'kokkn' => 'txtKokkn', 'kokpst' => 'txtZipNum', 'addr1' => 'txtAddr1',
            'addr2' => 'txtAddr2', 'addr3' => 'txtAddr3', 'addr4' => 'txtAddr4', 'daikj' => 'txtDaikj', 'daikn' => 'txtDaikn',
            'daiyak' => 'txtDaiyak', 'renkj' => 'cmbRenkj', 'renkn' => 'txtRenkn', 'rensyo' => 'txtRensyo', 'rentel' => 'txtTelNum',
            'renfax' => 'txtFaxNum', 'renkei' => 'txtKeiNum', 'mail1' => 'txtMail1'] as $col => $n) {
            $a[$col] = $f->t($n);
        }
        $a['mail2'] = '';
        $a['kyosai'] = '';
        $a['genmcd'] = $i($f->s('cmbGenmencd'));
        $a['genmri'] = $this->numGenmenRate();
        if ($f->s('cmbTanto1') !== '') {
            $a['tantcd1'] = $i($f->s('cmbTanto1'));
        }
        if ($f->s('cmbTanto2') !== '') {
            $a['tantcd2'] = $i($f->s('cmbTanto2'));
        }
        $a['seichg'] = 0;
        $a['seibun'] = 0;
        $t = $f->t('txtTourokuDate');
        $a['yoyakb'] = $t === '' ? 0 : SyosaiForm::cint(str_replace('/', '', $t));
        $a['biko1'] = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $f->t('txtBiko1')));
        $a['biko2'] = $f->t('txtBiko2');
        $a['sinkbn'] = 0;
        if ($f->c('chkWebReg')) {
            $p = explode('-', $f->t('txtWebNum'));
            $a['wentymd'] = $i($p[0] ?? '');
            $a['wenthms'] = $i($p[1] ?? '');
        } else {
            $a['wentymd'] = 0;
            $a['wenthms'] = 0;
        }
        if ($f->s('cmbNaiyo') !== '') {
            $a['jankbn'] = $f->s('cmbNaiyo');
        }
        if ($f->s('cmbRyuui') !== '') {
            $a['ryukbn'] = $f->s('cmbRyuui');
        }
        $a['moyorya'] = $f->t('txtSaijiRya');
        $a['kokrya'] = $f->t('txtKokRya');
        $a['otoflg'] = $f->c('chkOto') ? 1 : 0;
        $a['biko3'] = $f->t('txtMituBiko2');
        $a['memo'] = $f->t('txtMituMemo');
        unset($a);
    }

    /** 現行 SyosaiDispTouroku */
    private function syosaiDispTouroku(string $mode): void
    {
        $yn = $this->yn;
        $yr = $this->yr;
        $flgGenm = (int) $this->BF['genmri'] !== (int) $this->AF['genmri'];
        // 現行 DaiOto_F：読み込んだとき催事規模のコンボが選べなかった（台帳から新規登録で来た）予約は、最初の詳細で予約状況を作り直す
        // 新しい予約（読み込んでいない）は True のまま
        $daiOto = $this->isNew || $this->saijiSelectable((int) $this->BF['saiji']);
        $oto = $this->f->c('chkOto') ? 1 : 0;

        foreach ($this->grid as $g) {
            $ye = (int) $g['yoyeda'];
            $row = $this->koshinRepo->syosai($yn, $yr, $ye);
            if ($this->mitu) {
                // No.16 見積のみ登録：ある詳細は減免だけ直し、ない詳細は作業用から書く。音注意・予約状況・延長の印は触らない（現行どおり）
                if ($row !== null) {
                    if ($flgGenm) {
                        $row['genmcd'] = $this->AF['genmcd'];
                        $row['genmri'] = $this->AF['genmri'];
                        $this->koshinRepo->syosaiUpdate($row);
                    }
                } else {
                    $w = $this->repo->workRead($this->sdhms, $this->opecd, $ye);
                    if ($w === null) {
                        $this->stop('予約詳細データの登録に失敗しました。');
                    }
                    $this->workToSyosai($w, $ye, $flgGenm, 0);
                }

                continue;
            }
            $wSise = '';
            $wHeya = '';
            $wCount = 0;
            if ($row !== null && $daiOto) {
                if ($flgGenm) {
                    $row['genmcd'] = $this->AF['genmcd'];
                    $row['genmri'] = $this->AF['genmri'];
                    $this->koshinRepo->syosaiUpdate($row);
                }
                if ((int) $this->BF['saiji'] === 0 && $this->repo->kiseiExists((string) $row['sisecd'], (string) $row['heyacd'])) {
                    $this->repo->syosaiOto($yn, $yr, $ye, $oto, $this->today);
                }
            } elseif ($row === null) {
                // 作業用の詳細を予約詳細に書く
                $w = $this->repo->workRead($this->sdhms, $this->opecd, $ye);
                if ($w === null) {
                    $this->stop('予約詳細データの登録に失敗しました。');
                }
                $wCount = 1;
                $this->workToSyosai($w, $ye, $flgGenm, $oto);
                $wSise = trim((string) $w['sisecd']);
                $wHeya = trim((string) $w['heyacd']);
            } else {
                if ((int) $this->BF['saiji'] === 0 && $this->repo->kiseiExists((string) $row['sisecd'], (string) $row['heyacd'])) {
                    $this->repo->syosaiOto($yn, $yr, $ye, $oto, $this->today);
                }
                $wSise = (string) $g['sisecd'];
                $wHeya = (string) $g['heyacd'];
            }

            if ($wCount > 0 || ! $daiOto) {
                $daiOto = true;
                $heya = $this->koshinRepo->heya($wSise, $wHeya);
                if ($heya === null) {
                    $this->stop('');
                }
                if ($mode !== '見積') {
                    $sise = (string) $g['sisecd'];
                    $hey = (string) $g['heyacd'];
                    if ((int) $heya['bunkbn'] === 0) {
                        if ((int) $sise !== 99 && (int) $hey !== 9999) {
                            $this->jyokyo->checkTrn((int) $g['siyoub'], $sise, $hey, $yn, $yr, $ye, false, false, $hey, 0);
                        }
                    } else {
                        $bun = $this->koshinRepo->bunkatuheya($wSise, $wHeya);
                        if ($bun === null) {
                            $this->stop('');
                        }
                        for ($n = 1; $n <= 30; $n++) {
                            $buncd = YoyakuJyokyoSyosaiService::buncd($bun, $n);
                            if ($buncd === '') {
                                break;
                            }
                            if ((int) $sise !== 99 && (int) $hey !== 9999) {
                                // 現行どおり、分割部屋でも「分割でない」として呼ぶ
                                $this->jyokyo->checkTrn((int) $g['siyoub'], $sise, $buncd, $yn, $yr, $ye, false, false, $wHeya, 0);
                            }
                        }
                    }
                }
            }

            if ((int) $g['torflg'] !== 2) {
                $ymd = (int) $g['siyoub'];
                $sise = (string) $g['sisecd'];
                $hey = (string) $g['heyacd'];
                if ($sise !== '99' && $hey !== '9999') {
                    $this->jyokyo->check($ymd, $sise, $hey, $yn, $yr, $ye, false, false, 0);
                }
                // 延長の印を、延長部屋（m_eheya）の予約状況から移す（分割部屋は分割した部屋ごと）
                $bun2 = $this->koshinRepo->bunkatuheya($sise, $hey);
                if ($bun2 !== null) {
                    for ($n = 1; $n <= 30; $n++) {
                        $buncd2 = YoyakuJyokyoSyosaiService::buncd($bun2, $n);
                        if ($buncd2 === '') {
                            break;
                        }
                        $this->enchoMove($ymd, $sise, $buncd2);
                    }
                } else {
                    $this->enchoMove($ymd, $sise, $hey);
                }
            }
        }

        if ($mode === '点検' || $mode === '弾込') {
            $this->repo->kyotuTenken($yn, $yr);
        } else {
            $this->recalcAll();
        }

        [$sta, $end] = $this->koshinRepo->staEnd($yn, $yr);
        $this->repo->kyotuStaEnd($yn, $yr, $sta, $end);
    }

    /**
     * 作業用の詳細を予約詳細に書いて、作業用テーブルから消す（現行 SyosaiDispTouroku の tmpTable.Rows.Count = 0 のところ）
     *
     * @param array<string, mixed> $w w_yoyakusyosai の1行
     */
    private function workToSyosai(array $w, int $ye, bool $flgGenm, int $oto): void
    {
        if ($flgGenm) {
            $w['genmcd'] = $this->AF['genmcd'];
            $w['genmri'] = $this->AF['genmri'];
        }
        // 点検・弾込は料金を 0
        if (in_array((string) $this->AF['dankai'], ['9', 'H'], true)) {
            foreach (['skijyr', 'kihonr', 'gokeir', 'akihon', 'akijun', 'atanka', 'pkihon', 'pkijun', 'ptanka', 'nkihon', 'nkijun', 'ntanka'] as $c) {
                $w[$c] = 0;
            }
        }
        $zei = ShisetuShinkiService::zeiritu($this->master->unyojyoken() ?? [], $this->today);
        $sise = trim((string) $w['sisecd']);
        $hey = trim((string) $w['heyacd']);
        // 音注意：規制マスタにある部屋で、画面の音注意に印があれば 1（No.16 は書かない＝列の既定値 0）
        $otoflg = ! $this->mitu && $this->repo->kiseiExists($sise, $hey) && $oto === 1 ? 1 : 0;
        $ymd = (int) $w['siyoub'];
        $syu = HanteiService::syukubi($this->master->calendar($sise, intdiv($ymd, 100)), $sise, $ymd);
        if ($syu['RET'] === 9) {
            $this->stop('カレンダーマスタに登録されていない日付が指定されたため、休日区分の判定ができません。');
        } elseif ($syu['RET'] !== 0) {
            $this->stop('休日区分の判定に失敗しました。');
        }
        $kyukbn = $this->kyukbnGrid((int) $syu['TEKIKBN'], $ymd, $ye);
        $r = ['ynendo' => $this->yn, 'yrenbn' => $this->yr, 'yoyeda' => $ye, 'entymd' => $this->today, 'kyukbn' => $kyukbn,
            'zei1' => $zei, 'zei2' => $zei, 'otoflg' => $otoflg];
        foreach (['siyoub', 'youbcd', 'siyouh1', 'siyouh2', 'statim', 'endtim', 'sisecd', 'heyacd', 'ryoh1', 'ryoh2', 'ryoh3', 'enchoa', 'enchob',
            'kihonr', 'akihon', 'pkihon', 'nkihon', 'skijyr', 'akijun', 'pkijun', 'nkijun', 'schokr', 'atanka', 'ptanka', 'ntanka', 'junbih',
            'rihah1', 'rihah2', 'honh1', 'honh2', 'tekyoh', 'sueokih', 'kyurit', 'gokeir', 'genmcd', 'genmri'] as $c) {
            $r[$c] = $w[$c];
        }
        $this->repo->syosaiInsert($r);
        $this->repo->workDelete($this->sdhms, $this->opecd, $ye);
    }

    /** 延長の印を移す（現行：m_eheya の部屋の予約状況に延長の印があれば、その部屋の予約状況に付ける） */
    private function enchoMove(int $ymd, string $sise, string $eheyacd): void
    {
        foreach ($this->repo->eheyaJyokyo($ymd, $sise, $eheyacd) as $r) {
            foreach (['men1', 'aen1', 'men2', 'aen2', 'men3', 'aen3'] as $c) {
                if ((string) $r[$c] === '1') {
                    $this->repo->jyokyoEncho($ymd, $sise, (string) $r['heyacd'], $c);
                }
            }
        }
    }

    /** 現行 SyosaiDispTouroku の後半：全詳細の使用料を計算し直して、予約共通に合計を書く */
    private function recalcAll(): void
    {
        $yn = $this->yn;
        $yr = $this->yr;
        $t = array_fill_keys(['kihonr', 'skijyr', 'schokr', 'syosir', 'reir', 'bihinr', 'denkir', 'suidor', 'telr', 'zatur', 'cyusyar', 'penar',
            'gokeir', 'sftng', 'kftng', 'sschosgk', 'syochosgk', 'bichosgk', 'zachosgk'], 0);
        $list = $this->koshinRepo->syosaiList($yn, $yr);
        $unyo = $this->master->unyojyoken();
        $hukugo1 = (int) ($unyo['hukugo1'] ?? 0);
        foreach ($list as $d) {
            $i = static fn (string $k): int => (int) $d[$k];
            if ($i('torflg') === 2) {
                // 取消はペナルティなどだけ足す（No.16 はペナルティと合計だけ）
                $t['penar'] += $i('penar');
                $t['gokeir'] += $i('gokeir');
                if ($this->mitu) {
                    continue;
                }
                $t['kftng'] += $i('kftng');
                $t['sschosgk'] += $i('sschosgk');
                $t['syochosgk'] += $i('syochosgk');
                $t['bichosgk'] += $i('bichosgk');
                $t['zachosgk'] += $i('zachosgk');

                continue;
            }
            $ye = $i('yoyeda');
            $ymd = $i('siyoub');
            $sise = (string) $d['sisecd'];
            $hey = (string) $d['heyacd'];
            $huk = HanteiService::hukugo($list, $ye, $ymd, $sise, $hukugo1);
            $hukkbn = $huk['RET'] === 0 ? $huk['OUTHKBN'] : 0;
            $syu = HanteiService::syukubi($this->master->calendar($sise, intdiv($ymd, 100)), $sise, $ymd);
            if ($syu['RET'] === 9) {
                $this->stop('カレンダーマスタに登録されていない日付が指定されたため、休日区分の判定ができません。');
            } elseif ($syu['RET'] !== 0) {
                $this->stop('休日区分の判定に失敗しました。');
            }
            $kyukbn = $this->kyukbnGrid($syu['TEKIKBN'], $ymd, $ye);
            $heya = $this->koshinRepo->heya($sise, $hey) ?? [];
            $tmp = $this->koshinRepo->syosai($yn, $yr, $ye);
            if ($tmp === null) {
                $this->stop('');
            }
            $hsta1 = $i('kaijou1') !== 0 ? $i('kaijou1') : $i('h_sta1');
            $hsta2 = $i('kaijou2') !== 0 ? $i('kaijou2') : $i('h_sta2');
            $n1 = $i('nyujou1');
            $n2 = $i('nyujou2');
            $n3 = $i('nyujou3');
            $nyujoMax = $n1 > $n2 ? ($n1 > $n3 ? $n1 : $n3) : ($n2 > $n3 ? $n2 : $n3);
            $ixa = RyokinService::jikanKubun($heya, $ymd);
            $in = static fn (int $genmri, int $rend2, int $hend2): array => [
                'indankai' => '1', 'insisecd' => $sise, 'inheyacd' => $hey, 'insiyoymd' => $ymd, 'insyukbn' => 0,
                'injtai1' => (string) $d['siyouh1'], 'injtai2' => (string) $d['siyouh2'], 'instat' => $i('statim'), 'inendt' => $i('endtim'),
                'injstat' => $i('j_sta'), 'injendt' => $i('j_end'), 'inrstat1' => $i('r_sta1'), 'inrendt1' => $i('r_end1'),
                'inrstat2' => $i('r_sta2'), 'inrendt2' => $rend2, 'inhstat1' => $hsta1, 'inhendt1' => $i('h_end1'),
                'inhstat2' => $hsta2, 'inhendt2' => $hend2, 'intstat' => $i('t_sta'), 'intendt' => $i('t_end'),
                'insstat' => $i('s_sta'), 'insendt' => $i('s_end'), 'innyujou' => $nyujoMax, 'ingenmri' => $genmri, 'ineiri' => $i('eiri'),
                'inhukugo' => $hukkbn, 'insyukud' => $kyukbn, 'inkeitai' => $ixa, 'intandok' => $i('rihatan'),
            ];
            $hs = $this->master->heyashiyoryo($sise, $hey);
            $ast = str_starts_with((string) ($heya['heyanm'] ?? ''), '＊');

            $wkSftng = 0;
            if ($i('tekiflg') === 1) {
                // 市負担額（現行 MAIN_SEC_SFTN。＊部屋の判定はせず、前の計算の値のまま）
                $o = $this->calc->mainSftn($in($i('genmri'), $i('r_end2'), $i('h_end2')) + ['insftnri' => $i('kgritu')], $hs, $unyo, null);
                $wkSftng = VbMath::cint($o['OUTSFTN']);
            }
            // 減免の前の施設使用料
            $o = $this->calc->main($in(0, $i('r_end2'), $i('h_end2')), $hs, $unyo, $ast);
            if ((int) $o['RET'] === 0) {
                $tmp['skijyr'] = VbMath::cint($o['OUTSKJRYO']);
                $tmp['schokr'] = VbMath::cint($o['OUTSCHORYO']);
                $tmp['mgokeir'] = (int) $tmp['skijyr'] + (int) $tmp['schokr'];
            }
            // リハ2・本番2の終了は3回目があればそれ。現行は本番3の終了があるとき、リハ2の終了を 0 のまま渡している（現行どおり）
            $rend2 = 0;
            if ($i('h_end3') !== 0) {
                $hend2 = $i('h_end3');
            } else {
                $hend2 = $i('h_end2');
                $rend2 = $i('r_end3') !== 0 ? $i('r_end3') : $i('r_end2');
            }
            $o = $this->calc->main($in($i('genmri'), $rend2, $hend2), $hs, $unyo, $ast);
            if ((int) $o['RET'] === 0) {
                foreach (['ryoh1' => 'OUTKJTAI1', 'ryoh2' => 'OUTKJTAI2', 'ryoh3' => 'OUTKJTAI3', 'enchob' => 'OUTENCHOB', 'enchoa' => 'OUTENCHOA',
                    'junbih' => 'OUTJJTAI', 'rihah1' => 'OUTRJTAI1', 'rihah2' => 'OUTRJTAI2', 'honh1' => 'OUTHJTAI1', 'honh2' => 'OUTHJTAI2',
                    'tekyoh' => 'OUTTJTAI', 'sueokih' => 'OUTSJTAI', 'kyurit' => 'OUTKRITU'] as $c => $k) {
                    $tmp[$c] = $o[$k];
                }
                foreach (['kihonr' => 'OUTSKHRYO', 'akihon' => 'OUTAKHRYO', 'pkihon' => 'OUTPKHRYO', 'nkihon' => 'OUTNKHRYO',
                    'skijyr' => 'OUTSKJRYO', 'akijun' => 'OUTAKJRYO', 'pkijun' => 'OUTPKJRYO', 'nkijun' => 'OUTNKJRYO', 'schokr' => 'OUTSCHORYO'] as $c => $k) {
                    $tmp[$c] = VbMath::cint($o[$k]);
                }
                if ($o['OUTKJTAI1'] === 'Z') {
                    $tmp['atanka'] = VbMath::cint($o['OUTZTANKA']);
                    $tmp['ptanka'] = 0;
                    $tmp['ntanka'] = 0;
                } else {
                    $tmp['atanka'] = VbMath::cint($o['OUTATANKA']);
                    $tmp['ptanka'] = VbMath::cint($o['OUTPTANKA']);
                    $tmp['ntanka'] = VbMath::cint($o['OUTNTANKA']);
                }
                if (! $this->mitu) {
                    // No.16 は休日区分を書き直さない（現行どおり）
                    $tmp['kyukbn'] = $kyukbn;
                }
                $tmp['gokeir'] = self::gokei($tmp);
                if ((int) $tmp['enchob'] !== 0 || (int) $tmp['enchoa'] !== 0) {
                    $o = $this->calc->main($in($i('genmri'), $i('r_end2'), $i('h_end2')), $hs, $unyo, $ast);
                    if ((int) $o['RET'] === 0) {
                        $tmp['schokr'] = VbMath::cint($o['OUTSCHORYO']);
                        $tmp['gokeir'] = self::gokei($tmp);
                    } elseif ((int) $o['RET'] === 2) {
                        $this->warnings[] = ['title' => $this->mitu ? '見積詳細' : '予約詳細', 'message' => '使用時間が正しくありません。'];
                    } else {
                        $this->warnings[] = ['title' => $this->mitu ? '見積詳細' : '予約詳細', 'message' => '使用料計算が失敗しました。'];
                    }
                }
                $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));
                $tmp['youbcd'] = ($dt === false ? 0 : (int) $dt->format('w')) + 1;
                foreach (['yoyeda', 'siyoub', 'siyouh1', 'siyouh2', 'statim', 'endtim', 'sisecd', 'heyacd'] as $c) {
                    $tmp[$c] = $d[$c];
                }
                $tmp['entymd'] = $this->today;
                $t['kihonr'] += (int) $tmp['kihonr'];
                $t['skijyr'] += (int) $tmp['skijyr'];
                $t['schokr'] += (int) $tmp['schokr'];
                $t['syosir'] += (int) $tmp['sskijyg']; // 現行どおり（諸室使用料の合計は sskijyg を足す）
                $t['reir'] += (int) $tmp['reir'];
                $t['bihinr'] += (int) $tmp['bihinr'];
                $t['denkir'] += (int) $tmp['denkir'];
                $t['suidor'] += (int) $tmp['suidor'];
                $t['cyusyar'] += (int) $tmp['cyusyar'];
                $t['zatur'] += (int) $tmp['zatur'];
                $t['telr'] += (int) $tmp['telr'];
                $t['penar'] += (int) $tmp['penar'];
                $t['gokeir'] += (int) $tmp['gokeir'];
                $tmp['kftng'] = $d['kftng'];
                $tmp['sftng'] = $d['sftng'];
                if ($i('tekiflg') === 1) {
                    $tmp['sftng'] = $wkSftng;
                }
                $tmp['kftng'] = VbMath::cint((int) $tmp['gokeir'] - (int) $tmp['sftng']);
                $t['sftng'] += (int) $tmp['sftng'];
                $t['kftng'] += (int) $tmp['kftng'];
                $t['sschosgk'] += (int) $tmp['sschosgk'];
                $t['syochosgk'] += (int) $tmp['syochosgk'];
                $t['bichosgk'] += (int) $tmp['bichosgk'];
                $t['zachosgk'] += (int) $tmp['zachosgk'];
            } elseif ((int) $o['RET'] === 2) {
                $this->stop('使用時間が正しくありません。');
            } else {
                $this->stop('使用料計算が失敗しました。');
            }
            $tmp['hukkbn'] = $hukkbn;
            $tmp['hukrit'] = VbMath::cint($o['OUTHRITU']);
            $this->koshinRepo->syosaiUpdate($tmp);
        }
        $t['gokeir'] += (int) $this->AF['ssryo'];
        if ($this->mitu) {
            // No.16 は調整額の合計 4 つを予約共通に書かない（現行どおり）
            $this->repo->kyotuGokeiMitu($yn, $yr, array_diff_key($t, array_flip(['sschosgk', 'syochosgk', 'bichosgk', 'zachosgk'])));
        } else {
            $this->repo->kyotuGokei($yn, $yr, $t);
        }
    }

    /** 合計使用料（現行 SyosaiDispTouroku の式：施設＋…＋ペナルティ－直前割引＋調整額4つ） @param array<string, mixed> $d */
    private static function gokei(array $d): int
    {
        $i = static fn (string $k): int => (int) $d[$k];

        return $i('skijyr') + $i('schokr') + $i('syosir') + $i('bihinr') + $i('reir') + $i('denkir') + $i('suidor') + $i('telr')
            + $i('reihosei') + $i('cyusyar') + $i('zatur') + $i('penar') - $i('warikin')
            + $i('sschosgk') + $i('syochosgk') + $i('bichosgk') + $i('zachosgk');
    }

    /**
     * 休日区分（2029/10/01 より前は、画面の一覧の展示イベントホールの詳細（取消でない・自分以外）が別の日にあれば 0）
     * 現行は画面の一覧（mdtSyosai）を見るので、キャンセル待ちも数える（HanteiService::kyukbn とはここが違う）
     */
    private function kyukbnGrid(int $kyukbn, int $ymd, int $ye): int
    {
        if ($ymd >= HanteiService::FUKUSUBI_KIRIKAE || $kyukbn !== 1) {
            return $kyukbn;
        }
        $kyu = 0;
        foreach ($this->grid as $g) {
            if ((string) $g['sisecd'] !== HanteiService::TENJ || (int) $g['torflg'] === 2 || (int) $g['yoyeda'] === $ye) {
                continue;
            }
            if ($kyu === 0) {
                $kyu = (int) $g['siyoub'];
            }
            if ((int) $g['siyoub'] !== $kyu) {
                return 0;
            }
        }
        if ($kyu !== 0 && $ymd !== $kyu) {
            return 0;
        }

        return $kyukbn;
    }

    // ================================================================ 小さなもの

    /** 画面の使用開始日・終了日（現行 txtStartDate・txtEndDate：取消でない詳細の使用日の最小・最大。無ければ予約共通） @return array{0:int,1:int} */
    private function staEndGrid(): array
    {
        $sta = 0;
        $end = 0;
        foreach ($this->grid as $g) {
            if ((int) $g['torflg'] === 2) {
                continue;
            }
            $d = (int) $g['siyoub'];
            $sta = $sta === 0 || $d < $sta ? $d : $sta;
            $end = $d > $end ? $d : $end;
        }

        return $sta === 0 ? $this->staEndDisp() : [$sta, $end];
    }

    /** 読み込んだときの使用開始日・終了日（現行 ReadYoyaku の txtStartDate・txtEndDate、OPendYMD） @return array{0:int,1:int} */
    private function staEndDisp(): array
    {
        [$sta, $end] = $this->repo8->staEnd($this->yn, $this->yr);

        return [$sta !== 0 ? $sta : (int) $this->BF['staymd'], $end !== 0 ? $end : (int) $this->BF['endymd']];
    }

    /** 減免率（現行 CInt(numGenmenRate.Value)） */
    private function numGenmenRate(): int
    {
        return SyosaiForm::tryParse($this->f->s('numGenmenRate'));
    }

    /** コンボの表示（「コード : 名前」。選んでいなければ空） */
    private function comboText(string $cdsyu, string $name): string
    {
        $v = $this->f->s($name);
        if ($v === '') {
            return '';
        }
        foreach ($this->repo8->codes($cdsyu, false) as $c) {
            if (trim((string) $c['cd']) === $v) {
                return $v . ' : ' . (string) ($c['nihong'] ?? '');
            }
        }

        return '';
    }

    /** 催事規模のコンボにその値があるか（現行 ReadYoyaku の cmbSaiji.SelectedIndex <> -1） */
    private function saijiSelectable(int $saiji): bool
    {
        foreach ($this->repo8->codes('SAIJI', false) as $c) {
            if ((int) trim((string) $c['cd']) === $saiji && trim((string) $c['cd']) !== '') {
                return true;
            }
        }

        return false;
    }

    // ================================================================ 予約取消（btnYoyakuTorikesi_Click）区切り4c 2026-12-03

    /** 台帳メモの確認（現行 FormMemochk。No.11 の取消と同じ画面） */
    private const MEMO_MSG = "台帳メモが登録されている時間帯があります。\n取消する予約に関連したメモ情報は、メモ画面でクリアしてください";

    /**
     * @param array<string, bool> $answers
     * @return array{message:string, warnings:list<array{title:string,message:string}>, form:array<string,mixed>}
     */
    public function torikesi(int $opecd, int $yn, int $yr, SyosaiForm $f, array $answers, string $sdhms): array
    {
        $this->workDeleteFrom = null;
        $this->reloadGrid = false;

        return $this->repo->tx(function () use ($opecd, $yn, $yr, $f, $answers, $sdhms) {
            $this->opecd = $opecd;
            $this->yn = $yn;
            $this->yr = $yr;
            $this->f = $f;
            $this->answers = $answers;
            $this->warnings = [];
            $this->sdhms = $sdhms;
            $this->isNew = false;
            $bf = $this->koshinRepo->kyotu($yn, $yr);
            if ($bf === null) {
                $this->stop('予約情報が見つかりませんでした。');
            }
            $this->BF = $bf;
            $this->grid = $this->shinki->grid($yn, $yr, $sdhms, $opecd);
            // 現行は取消済・収入確定済のとき「予約取消」を押せない。画面を通さずに送られたときのため
            $kyokab = (int) $bf['kyokab'];
            if ((int) $bf['kakflg'] === 2 || ($kyokab !== 0 && $kyokab <= 20190930)) {
                $this->stop('収入確定が終わっているため、データの変更はできません。');
            }
            if ((int) $bf['torflg'] === 2 || trim((string) $bf['dankai']) === '7') {
                $this->stop('取消できません。');
            }

            // 台帳メモ（一覧の「メモ」に印がある詳細があれば。現行 chk_Memo）
            foreach ($this->grid as $g) {
                if (! empty($g['work'])) {
                    continue;
                }
                $m = $this->repo8->memoCount(trim((string) $g['sisecd']), trim((string) $g['heyacd']), (int) $g['siyoub']);
                if ($m['a'] + $m['p'] + $m['n'] > 0) {
                    $this->askOrStop('memo', self::MEMO_MSG, false, [
                        'title' => '台帳メモ確認', 'okText' => "メモ情報は確認済み\nそのまま予約を取消する", 'cancelText' => 'メモ情報を確認してから取消します',
                    ]);
                    break;
                }
            }
            foreach ($this->grid as $g) {
                if (! empty($g['work'])) {
                    $this->stop('未登録の予約詳細があるため取り消しできません。');
                }
            }
            if ($f->c('ChkUsen') && $f->s('cmbYusen') === '') {
                $this->stop('優先理由を登録してから取消してください。');
            }
            if ($f->s('cmbTanto1') === '' && $f->s('cmbTanto2') === '') {
                $this->stop('担当者名を登録してから取消してください。');
            }
            $this->askOrStop('torikesi', '予約を取り消してもよろしいですか？');
            $seisum = (int) $bf['seisum'];
            if ($seisum > 0 && (int) $bf['penar'] === 0 && $seisum === (int) $bf['nyukin']) {
                if (! $this->ask('kanpu', '入金済額を還付しますか？', true)) {
                    $this->stop('請求書を削除するか、ペナルティを登録してから取消してください。');
                }
            }

            try {
                $this->kyotuTorikesiSyori();
            } catch (KikanMessageException $e) {
                $this->warnings = [...$this->warnings, ...$this->koshin->warnings];
                throw new SyosaiStopException([['title' => $e->title, 'message' => $e->getMessage()], ['title' => self::TITLE, 'message' => '取消に失敗しました。']],
                    null, $this->f->toArray(), $this->warnings);
            }
            $this->warnings = [...$this->warnings, ...$this->koshin->warnings];

            return ['message' => '取消が完了しました。', 'warnings' => $this->warnings, 'form' => $this->f->toArray()];
        });
    }

    /** 現行 KyotuTorikesiSyori */
    private function kyotuTorikesiSyori(): void
    {
        $this->AF = $this->BF;
        $this->getInputData();
        $max = (int) $this->AF['maxeda'];
        for ($i = 1; $i <= $max; $i++) {
            $this->syosaiTorikesiSyori($i);
        }
        for ($i = 1; $i <= $max; $i++) {
            $this->torikesiKiseikaijyo($i);
        }
        // 現行 ReadYoyakuSyosaiSumTrn（詳細の合計を予約共通へ）は kyotuAndRireki の中で行う
        $this->AF['torflg'] = 2;
        $this->AF['tekiflg'] = 0;
        $this->AF['kftng'] = 0;
        $this->AF['sftng'] = 0;
        $this->koshin->kyotuAndRireki($this->opecd, '53', $this->AF);
    }

    /** 現行 SyosaiTorikesiSyori（詳細1件の取消） */
    private function syosaiTorikesiSyori(int $ye): void
    {
        $d = $this->koshinRepo->syosai($this->yn, $this->yr, $ye);
        if ($d === null) {
            throw new KikanMessageException(self::TITLE, '予約詳細の読込に失敗しました。');
        }
        if ((int) $d['torflg'] === 2) {
            return;
        }
        // 現行は、取消済でない詳細1件ごとに、一覧の全部の詳細のキャンセル待ちの印を 0 にし、予約状況のキャンセル待ちも 0 にする（現行どおり）
        foreach ($this->grid as $g) {
            $this->repo->syosaiCanUpdate($this->yn, $this->yr, (int) $g['yoyeda'], 0, 0, 0, $this->today);
            $set = [];
            $h = [trim((string) $g['siyouh1']), trim((string) $g['siyouh2'])];
            foreach ([1 => 'A', 2 => 'P', 3 => 'N'] as $n => $t) {
                if (in_array($t, $h, true) || in_array('Z', $h, true)) {
                    $set["canc{$n}"] = 0;
                }
            }
            if ($set === []) {
                continue; // 現行は時間帯が無いと SQL が誤りになり、ここから後をしない（時間帯の無い詳細は無い）
            }
            $ymd = (int) $g['siyoub'];
            $sise = trim((string) $g['sisecd']);
            $hey = trim((string) $g['heyacd']);
            $this->koshinRepo->kiseiSetByHeya($ymd, $sise, $hey, $set);
            $bun = $this->koshinRepo->bunkatuheya($sise, $hey);
            if ($bun !== null) {
                for ($n = 1; $n <= 30; $n++) {
                    $b = YoyakuJyokyoSyosaiService::buncd($bun, $n);
                    if ($b !== '') {
                        $this->koshinRepo->kiseiSetByHeya($ymd, $sise, $b, $set);
                    }
                }
            }
        }
        foreach (['skijyr', 'schokr', 'syosir', 'bihinr', 'reir', 'denkis', 'denkir', 'suidos', 'suidor', 'telr', 'reihosei', 'cyusyar', 'zatur',
            'syoflg', 'bihflg', 'kihonr', 'akijun', 'pkijun', 'nkijun', 'akihon', 'pkihon', 'nkihon', 'atanka', 'ptanka', 'ntanka',
            'wariflg', 'warikin', 'canflg1', 'canflg2', 'canflg3', 'sskijyg', 'sschokg', 'tekiflg', 'kftng', 'sftng', 'kgritu'] as $c) {
            $d[$c] = 0;
        }
        $g = (int) $d['penar'];
        $g += (int) $d['kgflg1'] === 0 ? (int) $d['cyosgk1'] : -(int) $d['cyosgk1'];
        $g += (int) $d['kgflg2'] === 0 ? (int) $d['cyosgk2'] : -(int) $d['cyosgk2'];
        $d['gokeir'] = $g;
        $d['mgokeir'] = 0;
        $d['torflg'] = 2;
        $this->koshin->main($this->opecd, $d);
    }

    /** 現行 Torikesi_Kiseikaijyo（この詳細を規制元にしている予約状況の印をはずす。現行 jyokyo_torikesi） */
    private function torikesiKiseikaijyo(int $ye): void
    {
        $d = $this->koshinRepo->syosai($this->yn, $this->yr, $ye);
        if ($d === null) {
            throw new KikanMessageException(self::TITLE, '予約詳細の読込に失敗しました。');
        }
        $ymd = (int) $d['siyoub'];
        $no = $this->yn * 100000 + $this->yr;
        foreach ([1, 2, 3] as $n) {
            $this->koshinRepo->kiseiSetByYoyaku($ymd, '', $n, $no, $ye, ["kisei{$n}" => '', "kbiko{$n}" => '', "jkisei{$n}" => 0, "canc{$n}" => 0]);
        }
        foreach ([1, 2, 3] as $n) {
            $this->koshinRepo->kiseiSetByYoyaku($ymd, 'o_', $n, $no, $ye, ["o_kisei{$n}" => '', "o_kbiko{$n}" => '', "o_jkisei{$n}" => 0]);
        }
        foreach ([1, 2, 3] as $n) {
            $this->koshinRepo->kiseiSetByYoyaku($ymd, '', $n, $no, $ye, ["c_yoyano{$n}" => 0, "c_yoyeda{$n}" => 0]);
        }
        foreach ([1, 2, 3] as $n) {
            $this->koshinRepo->kiseiSetByYoyaku($ymd, 'o_', $n, $no, $ye, ["o_c_yoyano{$n}" => 0, "o_c_yoyeda{$n}" => 0]);
        }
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

    /** 確認（答えがまだなら画面に聞く。答えてあればその答え。現行はどれも2つ目のボタン（キャンセル・いいえ）が初めの選択） */
    /** @param array{title?:string, okText?:string, cancelText?:string} $opt */
    private function ask(string $id, string $message, bool $yesNo = false, array $opt = []): bool
    {
        if (array_key_exists($id, $this->answers)) {
            return (bool) $this->answers[$id];
        }
        throw new SyosaiStopException([], [
            'id' => $id, 'title' => $opt['title'] ?? self::TITLE, 'message' => $message, 'yesNo' => $yesNo,
            'okText' => $opt['okText'] ?? null, 'cancelText' => $opt['cancelText'] ?? null, 'defaultCancel' => true, 'proceedOnCancel' => false,
        ], $this->f->toArray(), $this->warnings);
    }

    /** @param array{title?:string, okText?:string, cancelText?:string} $opt */
    private function askOrStop(string $id, string $message, bool $yesNo = false, array $opt = []): void
    {
        if (! $this->ask($id, $message, $yesNo, $opt)) {
            $this->stop('');
        }
    }
}
