<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Seikyu\No023SeikyuJohoController;
use App\Repositories\Yoyaku\No008ShisetuTourokuRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Repositories\Yoyaku\No016MitumoriSakuseiRepository;
use App\Services\Common\ReportService;
use App\Services\Common\Yoyaku\MitumoriSakusei;
use App\Services\Common\Yoyaku\MitumoriSakuseiService;
use App\Services\Yoyaku\No008\ShisetuShinkiService;
use App\Services\Yoyaku\No008\ShisetuTourokuService;
use App\Services\Yoyaku\No011\SyosaiForm;
use App\Services\Yoyaku\No011\SyosaiStopException;
use App\Services\Common\Yoyaku\YoyakuPrint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.16 見積のみ登録（現行 Act.Yoyaku.MitumoriSakusei の FormMitumoriSakusei）
 *
 * No.8 施設予約の一部（予約段階・請求・応対・特記・帳票・ロックなどが無い）に、予約のコピー・見積履歴を足した画面。
 * 登録・新規作成・見積作成は No.8 のサービスを「見積のみ」の分かれ道付きで使う（現行のコードも No.8 の写しを直したもの）。
 *   GET  /api/yoyaku/no016/combos                         コンボの候補（InitComboBox。応対・担当者（*付き）は無い）
 *   GET  /api/yoyaku/no016/yoyaku?yoyano=&sdhms=&copy=     予約の読込（ReadYoyaku(0)。copy=1 は ReadYoyaku(1)：段階を見ない）
 *   GET  /api/yoyaku/no016/kokyaku?kokcd=                  顧客の読込（ReadKokyaku）
 *   GET  /api/yoyaku/no016/rireki?yoyano=                  見積履歴（ReadMitumori）
 *   POST /api/yoyaku/no016/saiban                          予約番号の採番（btnSaiban_Click）
 *   GET  /api/yoyaku/no016/heya・POST shinki・GET grid・DELETE work   新規作成と作業用の詳細（No.8 と同じ。新規作成は見積の分かれ道）
 *   POST /api/yoyaku/no016/touroku                         登録/更新（btnMitumoriTouroku_Click）
 *   POST /api/yoyaku/no016/copy                            予約コピー（btnYoyCopy_Click → ReadYoyaku(1)：採番・行の写し・予約共通の追加）
 *   POST /api/yoyaku/no016/mitumori                        見積作成（btnPrtMitumori_Click。No.16 の組み立て）
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class No016MitumoriSakuseiController extends Controller
{
    private const TITLE = '見積作成';

    /** 採番した予約番号を覚えるセッションのキー（No.8 とは別に覚える） */
    private const SAIBAN_KEY = 'no016_saiban';

    public function __construct(
        private readonly No008ShisetuYoyakuRepository $repo,
        private readonly No016MitumoriSakuseiRepository $repo16,
        private readonly ShisetuTourokuService $touroku,
        private readonly ShisetuShinkiService $shinki,
        private readonly No008ShisetuTourokuRepository $trepo,
    ) {
    }

    public function combos(): JsonResponse
    {
        $c = fn (string $cdsyu, bool $noStar) => array_map(fn ($r) => ['cd' => trim((string) $r['cd']), 'nm' => (string) ($r['nihong'] ?? ''), 'suuji' => (int) ($r['suuji'] ?? 0)], $this->repo->codes($cdsyu, $noStar));

        return response()->json([
            'genmen' => $c('GENMCD', false),
            'saiji' => $c('SAIJI', false),
            'tanto' => $c('OPECD', true),
            'mokuteki' => $c('MOKUCD', false),
            'yusen' => $c('YUSEN', true),
            'naiyo' => $c('MNAIYO', true),
            'ryuui' => $c('RYUCD', true),
            'shisetu' => array_map(fn ($r) => ['cd' => trim((string) $r['sisecd']), 'nm' => (string) $r['sisenm']], $this->repo->shisetu()),
        ]);
    }

    /** 予約の読込（現行 ReadYoyaku(OPR)） */
    public function yoyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'], 'copy' => ['nullable', 'boolean']]);
        [$yn, $yr] = $this->no($v['yoyano']);
        $copy = (bool) ($v['copy'] ?? false);
        $sdhms = (string) ($v['sdhms'] ?? '');
        $k = $this->repo->kyotu($yn, $yr);
        $isNew = false;
        if ($k === null) {
            if ($copy || ! $this->saibanZumi($request, $yn, $yr)) {
                throw new KikanMessageException(self::TITLE, '予約情報が見つかりませんでした。', 404);
            }
            // 採番した新しい予約番号（予約共通はまだ無い。現行 btnSaiban のあとの画面）
            $isNew = true;
            $k = $this->trepo->blankKyotu();
            $k['ynendo'] = $yn;
            $k['yrenbn'] = $yr;
            $k['dankai'] = '';
        }
        $dankai = trim((string) $k['dankai']);
        if (! $isNew && ! $copy && $dankai !== 'M') {
            throw new KikanMessageException(self::TITLE, '入力された予約番号は見積のみ登録ではありません。施設予約画面で処理してください。', 422);
        }
        $i = fn (string $c) => (int) ($k[$c] ?? 0);
        $s = fn (string $c) => (string) ($k[$c] ?? '');
        $ymd = fn (int $d) => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100);
        [$sta, $end] = $this->repo->staEnd($yn, $yr);
        [$syosai, $hasWork] = $copy ? [$this->syosaiDisp($yn, $yr, '', 0)[0], false] : $this->syosaiDisp($yn, $yr, $sdhms, $this->opecd($request));
        [$staDisp, $endDisp] = $this->staEndDisp($syosai, $hasWork, $sta !== 0 ? $sta : $i('staymd'), $end !== 0 ? $end : $i('endymd'));
        $messages = [];
        if ($i('torflg') !== 0) {
            $messages[] = ['title' => self::TITLE, 'message' => '既に取り消されている予約です。'];
        }
        $tor = $i('torflg') !== 0;
        $sup = $this->repo->supports($yn, $yr);

        return response()->json([
            'yoyano' => sprintf('%02d%05d', $yn, $yr),
            'isNew' => $isNew,
            'hasWork' => $hasWork,
            'k' => [
                // 現行：コピーのときは段階を出さない（コピーした予約は「見積のみ」になる）
                'dankai' => $copy ? 'M' : $dankai, 'dankaiNm' => $copy || $isNew ? '' : $this->repo->codeName('DANKAI', $dankai),
                'jyoutai' => $this->repo->codeName('SEISYU', $s('seiinf')),
                'startDate' => $ymd($staDisp), 'endDate' => $ymd($endDisp),
                'evesu' => $i('evesu'), 'ninzu' => $i('ninzu'), 'moyonm' => $s('moyonm'), 'moyorya' => $s('moyorya'),
                'kokcd' => trim($s('kokcd')), 'kokkj' => $s('kokkj'), 'kokkn' => $s('kokkn'), 'kokrya' => $s('kokrya'), 'kokpst' => $s('kokpst'),
                'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'),
                'daikj' => $s('daikj'), 'daikn' => $s('daikn'), 'daiyak' => $s('daiyak'),
                'renkj' => $s('renkj'), 'renkn' => $s('renkn'), 'rensyo' => $s('rensyo'), 'rentel' => $s('rentel'), 'renfax' => $s('renfax'),
                'renkei' => $s('renkei'), 'mail1' => $s('mail1'),
                'genmcd' => $i('genmcd'), 'genmri' => $i('genmri'), 'saiji' => $i('saiji'), 'mokucd' => $i('mokucd'),
                'tantcd1' => $i('tantcd1'), 'tantcd2' => $i('tantcd2'), 'usenkbn' => trim($s('usenkbn')), 'jankbn' => trim($s('jankbn')), 'ryukbn' => trim($s('ryukbn')),
                'rieflg' => $i('rieflg'), 'usenflg' => $i('usenflg'), 'sftnflg' => $i('sftnflg'), 'tekiflg' => $i('tekiflg'), 'otoflg' => $i('otoflg'),
                'biko1' => $s('biko1'), 'biko2' => $s('biko2'), 'biko3' => $s('biko3'), 'memo' => $s('memo'),
                'yoyakb' => $ymd($i('yoyakb')),
                'shisetuR' => $i('skijyr'), 'syoshituR' => $i('syosir'), 'reidanR' => $i('reir') + $i('reihosei'), 'enchoR' => $i('schokr'),
                'syoEnchoR' => $i('syoencho'), 'zatuR' => $i('telr') + $i('zatur'), 'supsR' => $i('ssryo'), 'chosei1R' => $i('mchosgk'),
                'chosei2R' => $i('kchosgk'), 'bihinR' => $i('denkir') + $i('suidor') + $i('bihinr'), 'sonotaR' => $i('cyusyar'),
                'penaltyR' => $i('penar'), 'warikinR' => $i('warikin'), 'totalR' => $i('gokeir'),
                'koFTG' => $i('kftng') + $i('ssryo'), 'shFTG' => $i('sftng'),
                'webNum' => $i('wentymd') !== 0 ? sprintf('%08d-%06d', $i('wentymd'), $i('wenthms')) : '',
            ],
            'alert' => $this->repo->ihanLatest(trim($s('kokcd'))),
            'syosai' => $syosai,
            'rireki' => $copy ? [] : $this->rirekiList($yn, $yr),
            'supports' => $sup,
            'btn' => [
                // 現行：見積のみの予約を読んだときは変えるまで押せない。採番・コピーのあとは押せる
                'btnMitumoriTouroku' => $isNew || $copy || $dankai !== 'M',
                'btnNew' => ! $tor, 'btnKokyakuSyokai' => ! $tor, 'btnPrtMitumori' => ! $tor,
                'btnKokRead' => $i('tekiflg') !== 1, 'chkRieki' => $i('tekiflg') !== 1,
            ],
            'messages' => $messages,
        ]);
    }

    /** 顧客の読込（現行 ReadKokyaku。連絡者は消した人も出す） */
    public function kokyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:10']]);
        $kokcd = $v['kokcd'];
        $k = $this->repo->kokyaku($kokcd);
        if ($k === null) {
            throw new KikanMessageException(self::TITLE, '顧客情報が見つかりませんでした。', 404);
        }
        $tanto = array_map(fn ($r) => [
            'no' => (int) $r['no'], 'renkj' => (string) ($r['renkj'] ?? ''), 'renkn' => (string) ($r['renkn'] ?? ''), 'rensyo' => (string) ($r['rensyo'] ?? ''),
            'rentel' => (string) ($r['rentel'] ?? ''), 'renfax' => (string) ($r['renfax'] ?? ''), 'renkei' => (string) ($r['renkei'] ?? ''),
            'mail1' => (string) ($r['mail1'] ?? ''),
        ], $this->repo16->tantoList($kokcd));

        return response()->json([
            'kokkj' => (string) ($k['kokkj'] ?? ''), 'kokkn' => (string) ($k['kokkn'] ?? ''), 'kokpst' => (string) ($k['kokpst'] ?? ''),
            'addr1' => (string) ($k['addr1'] ?? ''), 'addr2' => (string) ($k['addr2'] ?? ''), 'addr3' => (string) ($k['addr3'] ?? ''), 'addr4' => (string) ($k['addr4'] ?? ''),
            'daikj' => (string) ($k['daikj'] ?? ''), 'daikn' => (string) ($k['daikn'] ?? ''), 'daiyak' => (string) ($k['daiyak'] ?? ''), 'kokrya' => (string) ($k['kokrya'] ?? ''),
            'biko2' => (string) ($k['biko'] ?? '') . (string) ($k['biko2'] ?? ''),
            'otoflg' => (int) ($k['otoflg'] ?? 0), 'ryucd' => trim((string) ($k['ryucd'] ?? '')), 'sftnflg' => (int) ($k['sftnflg'] ?? 0),
            'gyocd' => (int) ($k['gyocd'] ?? 0), 'genmcd' => trim((string) ($k['genmcd'] ?? '')), 'genmri' => (int) ($k['genmri'] ?? 0),
            'tantcd' => (int) ($k['tantcd'] ?? 0), 'syuflg' => (int) ($k['syuflg'] ?? 0),
            'tanto' => $tanto,
            'alert' => $this->repo->ihanLatest($kokcd),
        ]);
    }

    /** 見積履歴（現行 ReadMitumori） */
    public function rireki(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10']]);
        [$yn, $yr] = $this->no($v['yoyano']);

        return response()->json(['rireki' => $this->rirekiList($yn, $yr)]);
    }

    /** 予約番号の採番（現行 btnSaiban_Click → YoyakuSaiban） */
    public function saiban(Request $request): JsonResponse
    {
        $no = $this->shinki->saiban((int) date('Ymd'));
        $this->remember($request, $no);

        return response()->json(['yoyano' => $no]);
    }

    /** 部屋のコンボ（No.8 と同じ） */
    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'siyoub' => ['required', 'integer'], 'heyacd' => ['nullable', 'string', 'max:4']]);
        if (($v['heyacd'] ?? '') !== '') {
            return response()->json(['heya' => $this->trepo->heyaComboChk($v['sisecd'], (string) $v['heyacd'], (int) $v['siyoub'])]);
        }

        return response()->json(['list' => $this->trepo->heyaCombo($v['sisecd'], (int) $v['siyoub'])]);
    }

    /** 新規作成（現行 btnNew_Click。No.8 との違いは ShisetuShinkiService の見積の分かれ道） */
    public function shinki(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['nullable', 'string', 'max:10'], 'sdhms' => ['required', 'string', 'regex:/^\d{12}$/'],
            'sisecd' => ['nullable', 'string', 'max:2'], 'heyacd' => ['nullable', 'string', 'max:4'], 'siyoub' => ['required', 'integer', 'between:19000101,29991231'],
            'am' => ['required', 'boolean'], 'pm' => ['required', 'boolean'], 'nt' => ['required', 'boolean'],
            'genmcd' => ['nullable', 'string', 'max:10'], 'genmri' => ['nullable', 'integer'],
        ]);
        $no = preg_replace('/\D/', '', (string) ($v['yoyano'] ?? '')) ?? '';
        if (strlen($no) >= 7) {
            $yn = (int) substr($no, 0, 2);
            $yr = (int) substr($no, 2, 5);
            $k = $this->repo->kyotu($yn, $yr);
            // 現行は、取消の予約では新規作成のボタンが押せない（念のためサーバーでも見る）
            if ($k === null ? ! $this->saibanZumi($request, $yn, $yr) : (int) $k['torflg'] !== 0) {
                throw new KikanMessageException(self::TITLE, '見積詳細を追加できない予約です。', 422);
            }
        }
        $warnings = $this->shinki->shinki($this->opecd($request), $v['sdhms'], $no, [
            'sisecd' => trim((string) ($v['sisecd'] ?? '')), 'heyacd' => trim((string) ($v['heyacd'] ?? '')), 'siyoub' => (int) $v['siyoub'],
            'am' => (bool) $v['am'], 'pm' => (bool) $v['pm'], 'nt' => (bool) $v['nt'],
            'genmcd' => trim((string) ($v['genmcd'] ?? '')), 'genmri' => (int) ($v['genmri'] ?? 0),
        ], (int) date('Ymd'), true);

        return response()->json(['warnings' => $warnings]);
    }

    /** 見積詳細の一覧だけ（新規作成のあと） */
    public function grid(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/']]);
        [$yn, $yr] = $this->no($v['yoyano']);
        [$syosai, $hasWork] = $this->syosaiDisp($yn, $yr, (string) ($v['sdhms'] ?? ''), $this->opecd($request));
        [$sta, $end] = $this->repo->staEnd($yn, $yr);
        $k = $this->repo->kyotu($yn, $yr);
        [$s, $e] = $this->staEndDisp($syosai, $hasWork, $sta !== 0 ? $sta : (int) ($k['staymd'] ?? 0), $end !== 0 ? $end : (int) ($k['endymd'] ?? 0));
        $ymd = fn (int $d) => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100);

        return response()->json(['syosai' => $syosai, 'hasWork' => $hasWork, 'startDate' => $ymd($s), 'endDate' => $ymd($e)]);
    }

    /**
     * 見積詳細枝番情報一覧（現行 btnIchiranP_Click）。印刷・PDF は html、Excel は xlsx。読むだけ
     *   一覧の行はサーバーで作り直す（画面の一覧と同じ。作業用の詳細も入る）。担当者・利用開始日・終了日・顧客名・催事名は画面の値
     * 2026-12-04 古屋さん依頼「取りこぼし一覧」（No.8 の予約詳細枝番情報一覧と同じ形）
     */
    public function ichiranPrint(Request $request, YoyakuPrint $print, ReportService $report): Response
    {
        $v = $request->validate([
            'yoyano' => ['nullable', 'string', 'max:10'], 'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
            'format' => ['required', 'in:xlsx,html'], 'tanto' => ['nullable', 'string', 'max:100'],
            'startDate' => ['nullable', 'string', 'max:10'], 'endDate' => ['nullable', 'string', 'max:10'],
            'kokkj' => ['nullable', 'string', 'max:200'], 'saiji' => ['nullable', 'string', 'max:200'], 'tDisp' => ['boolean'],
        ]);
        // 2026-12-04 古屋さん依頼「現行は押せるけど WEB は押せない…」：現行は予約を読む前も押せて、行の無い一覧を出す
        $empty = trim((string) ($v['yoyano'] ?? '')) === '';
        [$yn, $yr] = $empty ? [0, 0] : $this->no((string) $v['yoyano']);
        [$syosai] = $empty ? [[]] : $this->syosaiDisp($yn, $yr, (string) ($v['sdhms'] ?? ''), $this->opecd($request));
        $book = $print->mitumoriIchiran($syosai, [
            'yoyano' => $empty ? '' : sprintf('%02d%05d', $yn, $yr), 'tanto' => (string) ($v['tanto'] ?? ''), 'startDate' => (string) ($v['startDate'] ?? ''),
            'endDate' => (string) ($v['endDate'] ?? ''), 'kokkj' => (string) ($v['kokkj'] ?? ''), 'saiji' => (string) ($v['saiji'] ?? ''),
            'tDisp' => (bool) ($v['tDisp'] ?? false),
        ]);

        return $v['format'] === 'html' ? $report->htmlResponse($book, true) : $report->xlsxResponse($book, '見積詳細枝番情報一覧');
    }

    /** 作業用の詳細を消す（現行 DeleteWorkData） */
    public function workDelete(Request $request): JsonResponse
    {
        $v = $request->validate(['sdhms' => ['required', 'string', 'regex:/^\d{12}$/']]);
        $this->trepo->tx(fn () => $this->trepo->workDeleteAll($v['sdhms'], $this->opecd($request)));

        return response()->json(['ok' => true]);
    }

    /** 登録/更新（現行 btnMitumoriTouroku_Click）。確認・止めるときの形は No.8 と同じ */
    public function touroku(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'tx' => ['required', 'array'], 'sel' => ['required', 'array'], 'chk' => ['required', 'array'],
            'answers' => ['nullable', 'array'],
            'sdhms' => ['nullable', 'string', 'regex:/^\d{12}$/'],
        ]);
        [$yn, $yr] = $this->no($v['yoyano']);
        $form = SyosaiForm::fromRequest($v);
        $answers = array_map(static fn ($a) => (bool) $a, is_array($v['answers'] ?? null) ? $v['answers'] : []);
        try {
            $r = $this->touroku->mitumoriTouroku($this->opecd($request), $yn, $yr, $form, $answers, (string) ($v['sdhms'] ?? ''), $this->saibanZumi($request, $yn, $yr));
        } catch (SyosaiStopException $e) {
            return response()->json(['ok' => false, 'messages' => $e->messages, 'confirm' => $e->confirm, 'form' => $e->form, 'warnings' => $e->warnings, 'reloadGrid' => false]);
        }

        return response()->json(['ok' => true] + $r);
    }

    /**
     * 予約コピー（現行 btnYoyCopy_Click → ReadYoyaku(1)）
     *   画面はコピー元を copy=1 で読み、その画面の値（tx・sel・chk）を送る。ここで予約番号を採番し、
     *   予約詳細・備品・諸室・サポートを写して、予約共通を「見積のみ」で追加する（現行 KyotuTouroku("見積")）。
     *   採番は現行どおり先に確定する（写しで止まっても番号は戻らない）。
     */
    public function copy(Request $request): JsonResponse
    {
        $v = $request->validate([
            'src' => ['required', 'string', 'max:10'],
            'tx' => ['required', 'array'], 'sel' => ['required', 'array'], 'chk' => ['required', 'array'],
        ]);
        $src = preg_replace('/\D/', '', $v['src']) ?? '';
        if ($src === '') {
            throw new KikanMessageException(self::TITLE, '予約番号を入力してください。', 422);
        }
        if (strlen($src) < 7) {
            throw new KikanMessageException(self::TITLE, '予約番号を正しく入力してください。', 422);
        }
        if ($this->repo->kyotu((int) substr($src, 0, 2), (int) substr($src, 2, 5)) === null) {
            throw new KikanMessageException(self::TITLE, '予約情報が見つかりませんでした。', 404);
        }
        $no = $this->shinki->saiban((int) date('Ymd'));
        $this->remember($request, $no);
        $form = SyosaiForm::fromRequest($v);
        // 現行：コピーのあと登録日は今日（txtTourokuDate）。予約番号は新しい番号
        $form->set('txtYoybn', $no);
        $form->set('txtTourokuDate', date('Y/m/d'));
        try {
            $r = $this->touroku->mitumoriCopy($this->opecd($request), (int) substr($src, 0, 2), (int) substr($src, 2, 5), (int) substr($no, 0, 2), (int) substr($no, 2, 5), $form);
        } catch (SyosaiStopException $e) {
            return response()->json(['ok' => false, 'yoyano' => $no, 'messages' => $e->messages, 'confirm' => null, 'form' => $e->form, 'warnings' => $e->warnings]);
        }

        return response()->json(['ok' => true, 'yoyano' => $no, 'warnings' => $r['warnings']]);
    }

    /** 見積作成（現行 btnPrtMitumori_Click の SetMitumoriTable・No.16 の組み立て）。確認は画面で行う */
    public function mitumori(Request $request, MitumoriSakuseiService $svc): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:7']]);

        return response()->json($svc->sakusei((string) $v['yoyano'], MitumoriSakusei::NO16, (int) date('Ymd')));
    }

    // ================================================================

    /** @return array{0:int,1:int} */
    private function no(string $yoyano): array
    {
        $no = preg_replace('/\D/', '', $yoyano) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException(self::TITLE, '予約番号を正しく入力してください。', 422);
        }

        return [(int) substr($no, 0, 2), (int) substr($no, 2, 5)];
    }

    /** @return list<array{mituno:string, kin:string, ast:string}> */
    private function rirekiList(int $yn, int $yr): array
    {
        return array_map(static fn ($r) => ['mituno' => (string) $r['mituno'], 'kin' => (string) $r['gokeir'], 'ast' => (string) $r['ast']], $this->repo16->mitumoriList($yn, $yr));
    }

    /**
     * 画面の見積詳細の一覧（現行 ReadYoyaku の一覧＋btnNew_Click で足す行。メモは予約詳細の印のまま＝台帳メモで上書きしない）
     *
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function syosaiDisp(int $yn, int $yr, string $sdhms, int $opecd): array
    {
        $syosai = [];
        foreach ($this->repo16->syosaiList($yn, $yr) as $r) {
            $syosai[] = [
                'eda' => (string) $r['枝番'], 'yoyeda' => (int) $r['処理枝番'],
                'sisecd' => trim((string) $r['施設コード']), 'sisenm' => (string) ($r['使用施設'] ?? ''),
                'heyacd' => trim((string) $r['部屋コード']), 'heyanm' => (string) ($r['使用部屋'] ?? ''),
                'siyou' => (string) $r['使用日'], 'siyoub' => (int) $r['処理日付'], 'youbi' => (string) ($r['曜日'] ?? ''),
                'h1' => trim((string) ($r['時間帯1'] ?? '')), 'h2' => trim((string) ($r['時間帯2'] ?? '')),
                'sta' => (string) ($r['開始時刻'] ?? ''), 'end' => (string) ($r['終了時刻'] ?? ''),
                'torflg' => (int) $r['取消'], 'torDisp' => (string) $r['表示取消'], 'biko' => (string) ($r['備考'] ?? ''),
                'uchi' => (string) $r['打合'], 'syo' => (string) $r['諸室'], 'bih' => (string) $r['備品'], 'zatu' => (string) $r['雑収'],
                'ryo' => trim((string) ($r['使用料'] ?? '')), 'memo' => (string) ($r['メモ'] ?? ''), 'can' => (string) $r['キャン中'], 'work' => false,
            ];
        }
        $hasWork = false;
        $have = array_column($syosai, 'yoyeda');
        $youbi = ['日', '月', '火', '水', '木', '金', '土'];
        foreach ($sdhms === '' ? [] : $this->trepo->workList($sdhms, $opecd) as $w) {
            if ((int) $w['ynendo'] !== $yn || (int) $w['yrenbn'] !== $yr || in_array((int) $w['yoyeda'], $have, true)) {
                continue;
            }
            $d = (int) $w['siyoub'];
            $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $d));
            $hasWork = true;
            $syosai[] = [
                'eda' => sprintf('%03d', (int) $w['yoyeda']), 'yoyeda' => (int) $w['yoyeda'],
                'sisecd' => trim((string) $w['sisecd']), 'sisenm' => (string) ($w['sisenm'] ?? ''),
                'heyacd' => trim((string) $w['heyacd']), 'heyanm' => (string) ($w['heyanm'] ?? ''),
                'siyou' => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100), 'siyoub' => $d,
                'youbi' => $dt === false ? '' : $youbi[(int) $dt->format('w')],
                'h1' => trim((string) $w['siyouh1']), 'h2' => trim((string) $w['siyouh2']),
                'sta' => (string) $w['statim'], 'end' => (string) $w['endtim'],
                'torflg' => (int) $w['torflg'], 'torDisp' => '', 'biko' => '',
                'uchi' => '', 'syo' => '', 'bih' => '', 'zatu' => '', 'ryo' => '0', 'memo' => '', 'can' => '', 'work' => true,
            ];
        }
        usort($syosai, static fn ($a, $b) => $a['yoyeda'] <=> $b['yoyeda']);

        return [$syosai, $hasWork];
    }

    /**
     * @param list<array<string, mixed>> $syosai
     * @return array{0:int,1:int}
     */
    private function staEndDisp(array $syosai, bool $hasWork, int $sta, int $end): array
    {
        if (! $hasWork) {
            return [$sta, $end];
        }
        $s = 0;
        $e = 0;
        foreach ($syosai as $r) {
            if ((int) $r['torflg'] === 2) {
                continue;
            }
            $d = (int) $r['siyoub'];
            $s = $s === 0 || $d < $s ? $d : $s;
            $e = $d > $e ? $d : $e;
        }

        return $s === 0 ? [$sta, $end] : [$s, $e];
    }

    private function opecd(Request $request): int
    {
        return No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
    }

    private function remember(Request $request, string $no): void
    {
        $list = (array) $request->session()->get(self::SAIBAN_KEY, []);
        $list[] = $no;
        $request->session()->put(self::SAIBAN_KEY, array_values(array_unique(array_slice($list, -50))));
    }

    private function saibanZumi(Request $request, int $yn, int $yr): bool
    {
        return in_array(sprintf('%02d%05d', $yn, $yr), (array) $request->session()->get(self::SAIBAN_KEY, []), true);
    }
}
