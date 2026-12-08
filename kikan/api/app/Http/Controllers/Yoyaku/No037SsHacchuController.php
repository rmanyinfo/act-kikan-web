<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Common\Yoyaku\MitumoriSakuseiRepository;
use App\Repositories\Yoyaku\No037SsHacchuRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.37 サポートサービス発注（現行 基幹システム/Act.SS.HacchuStart の FormSSHacchu・PrintDataForm）
 *
 *   GET  /api/yoyaku/no037/init      担当者のコンボ（CombTantoInit）
 *   GET  /api/yoyaku/no037/read      予約を読む（ReadYoyaku → Read_f_Suports）
 *   POST /api/yoyaku/no037/hacchu    発注書（OutputHacchu のあと suppUp）
 *   POST /api/yoyaku/no037/kakunin   確認書・変更確認書・取消確認書（OutputKakunin のあと suppKakuninUp・suppHenkoUp。取消確認書は書かない）
 *   POST /api/yoyaku/no037/clear     発注書№取消（suppHacyuClear）
 *   POST /api/yoyaku/no037/mitumori  見積作成（MitudataMaike：見積・見積明細・見積書を作る。このあと画面が No.38 を開く）
 *
 * 画面で選んだ行（現行の更新フラグ＝1 の行。現行は画面の一覧の値を使う）は、サポート通番で渡してもらい、ここで読み直して使う。
 * 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
 */
class No037SsHacchuController extends Controller
{
    /** 1 ページの行数（現行 intDefRowCount＝6） */
    private const ROWS = 6;

    /** @var array<string, string> 確認書の種類 → テンプレート（現行 PrintDataForm） */
    private const KAKUNIN = ['kakunin' => '確認書', 'henko' => '変更確認書', 'torikesi' => '取消確認書'];

    public function __construct(
        private readonly No037SsHacchuRepository $repo,
        private readonly MitumoriSakuseiRepository $mitu,
        private readonly KanriService $kanri,
    ) {
    }

    /** 現行 CombTantoInit（「コード : 名前」） */
    public function init(): JsonResponse
    {
        $tanto = array_map(static fn ($r) => [
            'value' => (string) $r['担当者コード'], 'label' => $r['担当者コード'] . ' : ' . ($r['担当者名'] ?? ''),
        ], $this->repo->tantoList());

        return response()->json(['tanto' => $tanto]);
    }

    /**
     * 現行 ReadYoyaku・Read_f_Suports
     *   ・「0」は何もしない（画面の予約番号を空にする）
     *   ・無い予約は「この予約番号は登録されていません」、見積のみ（段階 M）は「見積のみ予約番号は発注できません」で一覧を読まない
     *   ・サポートが無ければ「この予約番号にはサポートサービスは登録されていません」
     *   ・goukei が null のときは、画面の合計をそのままにする（現行は Read_f_Suports を通ったときだけ合計を書く）
     */
    public function read(Request $request): JsonResponse
    {
        $text = (string) $request->query('yoyano', '');
        if ($text === '0') {
            return response()->json(['zero' => true]);
        }
        $n = self::val($text);
        $yn = intdiv($n, 100000);
        $yr = $n % 100000;
        $k = $this->repo->kyotu($yn, $yr);
        if ($k === null) {
            return response()->json(['found' => false, 'messages' => [['title' => '予約情報読込', 'message' => 'この予約番号は登録されていません']]]);
        }
        $out = [
            'found' => true,
            'kyotu' => ['kokkj' => (string) ($k['kokkj'] ?? ''), 'moyonm' => (string) ($k['moyonm'] ?? ''), 'staymd' => (string) (int) $k['staymd'], 'endymd' => (string) (int) $k['endymd']],
            // 現行：予約の担当者 1 を 5 けたにして、コンボの頭から探す
            'tanto' => sprintf('%05d', (int) self::val((string) ($k['tantcd1'] ?? ''))),
            'rows' => [], 'hactubn' => 0, 'goukei' => null, 'messages' => [],
        ];
        if ((string) ($k['dankai'] ?? '') === 'M') {
            $out['messages'][] = ['title' => '', 'message' => '見積のみ予約番号は発注できません'];

            return response()->json($out);
        }
        [$rows, $hactubn] = $this->rowsOf($yn, $yr);
        if ($rows === []) {
            $out['messages'][] = ['title' => 'サポートサービス', 'message' => 'この予約番号にはサポートサービスは登録されていません'];
        }
        // 現行 Goukei：取消でない行のサービス料・手数料
        $s = $t = 0;
        foreach ($rows as $r) {
            if ($r['取消フラグ'] === 0) {
                $s += $r['_servgk'];
                $t += $r['_tesugk'];
            }
        }
        $out['rows'] = $rows;
        $out['hactubn'] = $hactubn;
        $out['goukei'] = ['serv' => $s, 'tesu' => $t];

        return response()->json($out);
    }

    /**
     * 現行 btnHacsyutu_Click：発注書を出し（OutputHacchu）、選んだ行に発注番号を書く（suppUp）
     *   ・発注番号は「予約番号＋（今の発注通番＋1）」。発注済の行を出し直したときも新しい番号になり、発注日は変えない（現行どおり）
     *   ・format=none は出力様式の画面を閉じた（書かない）
     */
    public function hacchu(Request $request): Response
    {
        $v = $request->validate([
            'ynendo' => ['required', 'integer'], 'yrenbn' => ['required', 'integer'], 'suppnos' => ['required', 'array'], 'suppnos.*' => ['integer'],
            'hactubn' => ['required', 'integer', 'min:0'], 'sai' => ['required', 'boolean'], 'tanto' => ['present', 'nullable', 'string'],
            'format' => ['required', 'in:html,xlsx'],
        ]);
        [$yn, $yr] = [(int) $v['ynendo'], (int) $v['yrenbn']];
        $rows = $this->selected($yn, $yr, $v['suppnos']);
        $tubn = (int) $v['hactubn'] + 1;
        $book = $this->hacchuReport($rows, $yn, $yr, $tubn, (string) ($v['tanto'] ?? ''));
        $today = (int) date('Ymd');
        $no = (int) ($yn . sprintf('%05d', $yr) . sprintf('%03d', $tubn));
        $this->write(function () use ($rows, $no, $today, $v) {
            foreach ($rows as $r) {
                $this->repo->hacyu($r['予約年度'], $r['予約連番'], $r['サポート通番'], $no, $today, (bool) $v['sai']);
            }
        });

        return $this->kanri->output($book, $v['format'], '発注書.xlsx');
    }

    /**
     * 現行 btnKakunin_Click・btnHenkokaku_Click・btnTorikaunin_Click
     *   ・確認書：確認日の無い行に確認日を書く。変更確認書：確認日のある行に変更日を書く。取消確認書：書かない
     */
    public function kakunin(Request $request): Response
    {
        $v = $request->validate([
            'ynendo' => ['required', 'integer'], 'yrenbn' => ['required', 'integer'], 'suppnos' => ['required', 'array'], 'suppnos.*' => ['integer'],
            'kind' => ['required', 'in:kakunin,henko,torikesi'], 'format' => ['required', 'in:html,xlsx'],
        ]);
        $kind = (string) $v['kind'];
        $rows = $this->selected((int) $v['ynendo'], (int) $v['yrenbn'], $v['suppnos']);
        $book = $this->kakuninReport($rows, self::KAKUNIN[$kind]);
        if ($kind !== 'torikesi') {
            $today = (int) date('Ymd');
            $this->write(function () use ($rows, $kind, $today) {
                foreach ($rows as $r) {
                    if (($kind === 'kakunin') === ($r['_hakymd'] === 0)) {
                        $this->repo->kakunin($kind, $r['予約年度'], $r['予約連番'], $r['サポート通番'], $today);
                    }
                }
            });
        }

        return $this->kanri->output($book, $v['format'], self::KAKUNIN[$kind] . '.xlsx');
    }

    /** 現行 btnTorikeshi_Click → suppHacyuClear */
    public function clear(Request $request): JsonResponse
    {
        $v = $request->validate(['ynendo' => ['required', 'integer'], 'yrenbn' => ['required', 'integer'], 'suppnos' => ['required', 'array'], 'suppnos.*' => ['integer']]);
        $rows = $this->selected((int) $v['ynendo'], (int) $v['yrenbn'], $v['suppnos']);
        $today = (int) date('Ymd');
        $this->repo->tx(DbException::UPDATE, function () use ($rows, $today) {
            foreach ($rows as $r) {
                $this->repo->clear($r['予約年度'], $r['予約連番'], $r['サポート通番'], $today);
            }
        });

        return response()->json(['messages' => [['title' => '発注No取消', 'message' => '発注Noと発注日をクリアしました。']]]);
    }

    /**
     * 現行 btnMitumori_Click → MitudataMaike（見積番号の採番 → 見積・見積明細・見積書。見積書は選んだ行ごとに 1 行）
     *   現行は採番を別のトランザクションで確定し、見積・明細・見積書を 1 行ずつ別に書いていた。
     *   Web版は No.8・No.16 の見積作成と同じく 1 つのトランザクションにした。見積が書けなければ何も残さない
     */
    public function mitumori(Request $request): JsonResponse
    {
        $v = $request->validate(['ynendo' => ['required', 'integer'], 'yrenbn' => ['required', 'integer'], 'suppnos' => ['required', 'array'], 'suppnos.*' => ['integer']]);
        [$yn, $yr] = [(int) $v['ynendo'], (int) $v['yrenbn']];
        $rows = $this->selected($yn, $yr, $v['suppnos']);
        $today = (int) date('Ymd');
        $title = '見積出力';

        return response()->json($this->mitu->tx(function () use ($yn, $yr, $rows, $today, $title) {
            $s = $this->mitu->saibanLock();
            if ($s === null) {
                throw new KikanMessageException('採番エラー', '採番情報が見つかりません。');
            }
            $mitubn = $s['newno'] + 1;
            if ($s['maxno'] < $mitubn) {
                throw new KikanMessageException('採番エラー', "採番が最大値を超えました。\n管理者へ連絡してください。");
            }
            $this->mitu->saibanUpdate($mitubn, $today);
            $k = $this->repo->kyotu($yn, $yr);
            if ($k === null) {
                throw new KikanMessageException($title, '見積番号の採番に失敗しました。');
            }
            $serv = $tesu = 0;
            foreach ($rows as $r) {
                $serv += $r['_servgk'];
                $tesu += $r['_tesugk'];
            }
            // 現行：見積・見積明細は値の「'」を「’」にして書く
            $q = static fn ($x) => $x === null ? null : str_replace("'", '’', (string) $x);
            $head = ['mituno' => $mitubn, 'ynendo' => $yn, 'yrenbn' => $yr];
            foreach (['moyonm', 'kokcd', 'kokkj', 'kokkn', 'kokpst', 'addr1', 'addr2', 'addr3', 'daikj', 'daikn', 'daiyak', 'daitel', 'daifax',
                'renkj', 'renkn', 'rensyo', 'rentel', 'renfax', 'renkei', 'mail1', 'mail2'] as $c) {
                $head[$c] = $q($k[$c] ?? null);
            }
            $head += [
                'daiyra' => 0, 'daikin' => '', 'staymd' => (int) $k['staymd'],
                // 現行の dataMitu は endymd。表の列の順で書くので、表の endtmd に入る
                'endtmd' => (int) $k['endymd'],
                'genmri' => 0, 'siser' => 0, 'syosir' => 0, 'bihinr' => 0, 'reir' => 0, 'zatur' => 0, 'cyusyar' => 0, 'sonotr' => 0,
                'gokeir' => $serv + $tesu, 'entymd' => $today, 'biko2' => null, 'memo' => null, 'supkin' => $serv + $tesu, 'rewymd' => 0, 'dayvis' => 0, 'syurui' => 2,
            ];
            $insErr = ['title' => '追加エラー', 'message' => 'データの追加に失敗しました'];
            if (! $this->mitu->insertRow('f_mitumori', $head)) {
                throw new KikanMessageException($insErr['title'], $insErr['message']);
            }
            $messages = [];
            $mei = [
                'mituno' => $mitubn, 'mitued' => 1, 'yoyeda' => 1, 'siyoub' => (int) $k['staymd'], 'sisecd' => '99', 'heyacd' => '9999', 'jikant1' => 'Z', 'jikant2' => '',
                'nyuran' => 1, 'eiri' => 0, 'bihkbn' => 99, 'ptnsis' => '99', 'ptnhey' => '9999', 'ptnmok' => 0, 'ptnno' => 0, 'syokbn' => 0, 'syorit' => 0,
                'reista1' => 0, 'reiend1' => 0, 'reista2' => 0, 'reiend2' => 0, 'siser' => 0, 'syosir' => 0, 'bihinr' => 0, 'reir' => 0, 'zatur' => 0,
                'cyusyar' => 0, 'sonotr' => 0, 'gokeir' => $serv, 'entymd' => (string) $today,
            ];
            if (! $this->mitu->insertRow('f_mitumorimeisai', $mei)) {
                $messages[] = $insErr;
            }
            $recno = 0;
            foreach ($rows as $r) {
                $recno++;
                $syo = [
                    'mituno' => $mitubn, 'recno' => $recno, 'siyoub' => $r['提供日'], 'meikbn' => '9', 'heyam' => '　' . $r['サービス名'],
                    'suryo' => $r['_suryo'], 'tani' => '', 'tanka' => $r['_tanka'], 'mitgak' => $r['_servgk'], 'biko' => $r['確認書備考'], 'entymd' => $today,
                    'mitued' => 1, 'sisecd' => '', 'heyacd' => '', 'bisykb' => '', 'biko1' => '', 'suryoa' => 0, 'suryop' => 0, 'suryon' => 0, 'suryoe' => 0,
                    'rewymd' => $today, 'tesugk' => $r['_tesugk'],
                ];
                if (! $this->mitu->insertRow('f_mitumorisyo', $syo)) {
                    $messages[] = $insErr;
                }
            }

            return ['mitubn' => $mitubn, 'messages' => $messages];
        }));
    }

    // ---------- 中で使うもの ----------

    /** 書けない環境（閲覧用）では書かずに帳票だけ出す */
    private function write(callable $fn): void
    {
        try {
            $this->repo->tx(DbException::UPDATE, $fn);
        } catch (WriteDisabledException) {
            // 閲覧用
        }
    }

    /**
     * 予約のサポートを読み、画面の一覧の行にする（現行 Read_f_Suports）
     *   ・発注No は「発注番号の 10 けたの頭 7 けた − 予約番号のあとの通番 3 けた」
     *   ・今の発注通番（_intHactubn）は、発注番号のいちばん大きい行の、予約番号のあとの数
     *   ・提携企業名は、見つからないときは前の行の名前のまま（現行どおり）
     *
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function rowsOf(int $yn, int $yr): array
    {
        $src = $this->repo->supports($yn, $yr);
        if ($src === []) {
            return [[], 0];
        }
        $yoyaku = $yn . sprintf('%05d', $yr);
        $max = '0';
        foreach ($src as $s) {
            if ((int) $s['hacyuno'] > (int) $max) {
                $max = (string) $s['hacyuno'];
            }
        }
        $len = 0;
        $tubn = 0;
        if ((int) $max > 0) {
            $len = strlen($yoyaku);
            $tubn = (int) substr($max, $len);
        }
        $tkigyo = [];
        foreach ($this->repo->tkigyoList() as $t) {
            $tkigyo[(string) $t['cd']] ??= (string) ($t['nihong'] ?? '');
        }
        $memo = [];
        $m = function (string $key, callable $f) use (&$memo) {
            return array_key_exists($key, $memo) ? $memo[$key] : ($memo[$key] = $f());
        };
        $rows = [];
        $tkiName = '';
        foreach ($src as $s) {
            $hacyuno = (int) $s['hacyuno'];
            $no = '';
            if ($hacyuno !== 0) {
                $hs = (string) $hacyuno;
                $no = substr(sprintf('%010d', $hacyuno), 0, 7) . '-' . sprintf('%03d', (int) substr($hs, $len));
            }
            $tcd = (string) ($s['tkigyo'] ?? '');
            if (array_key_exists($tcd, $tkigyo)) {
                $tkiName = $tkigyo[$tcd];
            }
            $cd = (string) self::val((string) ($s['cdsvn'] ?? ''));
            $sv = $m("sv|$cd", fn () => $this->repo->serviceName($cd)) ?? '';
            $hs = (string) ($s['hsiscd'] ?? '');
            $hh = (string) ($s['hheycd'] ?? '');
            $d = static fn ($x) => (int) $x === 0 ? '' : (string) (int) $x;
            $rows[] = [
                '予約年度' => $yn, '予約連番' => $yr, 'サポート通番' => (int) $s['suppno'],
                '発注No' => $no, '更新日' => $d($s['rewymd']), '提携企業cd' => $tcd, '提携企業名' => $tkiName,
                '提供日' => (string) ($s['tsymd'] ?? ''), '時刻' => (int) $s['tstime'], '回収日' => (int) $s['kstime'], '回収時刻' => (int) $s['ketime'],
                '変更締切日' => (int) $s['heymd'], '団体名' => (string) ($s['kokkj'] ?? ''), '担当者名' => (string) ($s['renkj'] ?? ''),
                '都道府県' => (string) ($s['addr1'] ?? ''), '市町村郡' => (string) ($s['addr2'] ?? ''), '市町村以下' => (string) ($s['addr3'] ?? ''),
                '方書き' => (string) ($s['addr4'] ?? ''), '電話番号' => (string) ($s['rentel'] ?? ''), 'FAX' => (string) ($s['renfax'] ?? ''),
                'サービス名' => $sv, '単価' => (string) (int) $s['tanka'], '数量' => number_format((int) $s['suryo']),
                'サービス料' => number_format((int) $s['servgk']), '手数料' => number_format((int) $s['tesugk']),
                '提供施設' => $m("si|$hs", fn () => $this->repo->shisetuName($hs)), '提供場所' => $m("he|$hs|$hh", fn () => $this->repo->heyaName($hs, $hh)),
                '発注書備考' => (string) ($s['biko'] ?? ''), '確認書備考' => (string) ($s['kakbiko'] ?? ''),
                '発注日' => $d($s['hacymd']), '確認日' => $d($s['hakymd']), '変更日' => $d($s['hahymd']), '取消フラグ' => (int) $s['torflg'],
                '_tanka' => (int) $s['tanka'], '_suryo' => (int) $s['suryo'], '_servgk' => (int) $s['servgk'], '_tesugk' => (int) $s['tesugk'],
                '_hakymd' => (int) $s['hakymd'],
            ];
        }

        return [$rows, $tubn];
    }

    /**
     * 画面で選んだ行（サポート通番。並びは一覧の順）
     *
     * @param array<int, mixed> $suppnos
     * @return list<array<string, mixed>>
     */
    private function selected(int $yn, int $yr, array $suppnos): array
    {
        $want = array_flip(array_map('intval', $suppnos));
        $rows = array_values(array_filter($this->rowsOf($yn, $yr)[0], static fn ($r) => isset($want[$r['サポート通番']])));
        if ($rows === []) {
            throw new KikanMessageException('サポートサービス', 'この予約番号にはサポートサービスは登録されていません');
        }

        return $rows;
    }

    /**
     * 現行のページの分け方（行数が 6 でなければ「行数 ÷ 6 ＋ 1」ページ。6 の倍数は最後のページが空。ちょうど 6 行なら 1 ページ）
     *
     * @return list<array{0:int,1:int}> ページごとの [始め, 終わり)
     */
    private static function pages(int $n): array
    {
        $d = self::ROWS;
        $pages = $n !== $d ? intdiv($n, $d) + 1 : 1;
        $r = [];
        for ($i = 0; $i < $pages; $i++) {
            if ($i === 0 && $i === $pages - 1) {
                $r[] = [0, $n !== $d ? $n % $d : $n];
            } elseif ($i === 0) {
                $r[] = [0, $d];
            } elseif ($i < $pages - 1) {
                $r[] = [$i * $d, $i * $d + $d];
            } else {
                $r[] = [$i * $d, $i * $d + $n % $d];
            }
        }

        return $r;
    }

    /**
     * 現行 OutputHacchu（発注書.xlsx。1 ページ 6 行）
     *   ・上の欄（提携企業・FAX・団体名・提供日など）は「ページ番号の行」の値（現行どおり。1 ページ目は 1 行目、2 ページ目は 2 行目）
     *   ・アクト担当者はコンボの「:」のあと。回収時間は選んだ行のいちばん遅いもの（maxKestime）
     *   ・合計金額・合計数量は最後のページ
     *
     * @param list<array<string, mixed>> $rows
     */
    private function hacchuReport(array $rows, int $yn, int $yr, int $tubn, string $tanto): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Yoyaku/発注書.xlsx'));
        $fax = [];
        foreach ($this->repo->bihinFax() as $b) {
            $fax[(string) ($b['tkigyo'] ?? '')] = (int) self::val((string) ($b['tkifax'] ?? ''));
        }
        [$ks, $ke] = self::maxKestime($rows);
        $kstr = match ($ks) {
            0 => ['不要', ''],
            1 => ['翌日　可', ''],
            2 => ['催事終了後', ''],
            default => [self::nenGappi($ks), self::hhmm($ke, ':')],
        };
        $pages = self::pages(count($rows));
        $tantonm = '';
        $intFax = 0;
        $serv = $sury = 0;
        foreach ($pages as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart('発注書');
            $y = 0;
            // 現行：コンボの文字が 2 文字以上なら「:」のあと（「:」の後ろの空白も残る）
            if (mb_strlen($tanto) > 1) {
                $p = mb_strpos($tanto, ':');
                $tantonm = mb_substr($tanto, $p === false ? 0 : $p + 1);
            }
            $h = $rows[$i];
            if (array_key_exists($h['提携企業cd'], $fax)) {
                $intFax = $fax[$h['提携企業cd']];
            }
            $x->cell('**枚数', count($pages));
            $x->text('**発注番号', $yn . sprintf('%05d', $yr) . '-' . sprintf('%03d', $tubn));
            $this->put($x, '**アクト担当者', $tantonm);
            $this->put($x, '**担当者名', $h['担当者名']);
            $this->put($x, '**提携企業名', $h['提携企業名'] . '　御中');
            $this->put($x, '**FAX', $intFax === 0 ? '' : self::fax($intFax));
            $this->put($x, '**団体名', $h['団体名']);
            $this->put($x, '**提供日', self::nenGappiStr($h['提供日']));
            $this->put($x, '**提供時間', self::hhmm($h['時刻'], '：'));
            $this->put($x, '**回収時間', $kstr[0] . "\n" . $kstr[1]);
            $x->text('**頁', ($i + 1) . '/' . count($pages));
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $this->put($x, '**サービス名', $r['サービス名'], $y);
                $this->put($x, '**単価', number_format($r['_tanka']), $y);
                $this->put($x, '**数量', $r['数量'], $y);
                $this->put($x, '**金額', number_format($r['_servgk']), $y);
                $this->put($x, '**施設', $r['提供施設'] . "\n" . $r['提供場所'], $y);
                $this->put($x, '**備考', $r['発注書備考'], $y);
                $serv += $r['_servgk'];
                $sury += $r['_suryo'];
                $y++;
            }
        }
        $x->text('**合計金額', number_format($serv));
        $x->text('**合計数量', number_format($sury));
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 OutputKakunin（確認書・変更確認書・取消確認書。1 ページ 6 行）
     *   ・上の欄は「ページ番号の行」の値（現行どおり）。変更締切日は選んだ行のいちばん早い日（各ページ）
     *   ・回収時間は maxKestimekak（「翌日　可」は数えない）
     *   ・手数料・合計金額（サービス料＋手数料）・合計数量は最後のページ
     *
     * @param list<array<string, mixed>> $rows
     */
    private function kakuninReport(array $rows, string $sheet): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Yoyaku/' . $sheet . '.xlsx'));
        $hey = $rows[0]['変更締切日'];
        foreach ($rows as $r) {
            $hey = min($hey, $r['変更締切日']);
        }
        [$ks, $ke] = self::maxKestimekak($rows);
        $kstr = match ($ks) {
            0 => ['', ''],
            2 => ['催事終了後', ''],
            default => [self::nenGappi($ks), self::hhmm($ke, ':')],
        };
        $pages = self::pages(count($rows));
        $serv = $sury = $tesu = 0;
        foreach ($pages as $i => [$s, $e]) {
            if ($i >= 1) {
                $x->pageEnd();
            }
            $x->pageStart($sheet);
            $y = 0;
            $h = $rows[$i];
            $this->put($x, '**発注番号', $h['発注No']);
            $this->put($x, '**客先名', $h['団体名'] . '　' . $h['担当者名'] . '　様');
            $this->put($x, '**客先FAX', $h['FAX']);
            $this->put($x, '**担当者名', $h['担当者名']);
            $this->put($x, '**電話', $h['電話番号']);
            $this->put($x, '**FAX', $h['FAX']);
            $this->put($x, '**住所', $h['都道府県'] . $h['市町村郡'] . $h['市町村以下'] . "\n" . $h['方書き']);
            $this->put($x, '**団体名', $h['団体名']);
            $this->put($x, '**提供日', self::nenGappiStr($h['提供日']));
            $this->put($x, '**提供時間', self::hhmm($h['時刻'], '：'));
            $this->put($x, '**回収時間', $kstr[0] . "\n" . $kstr[1]);
            $x->text('**頁数', ($i + 1) . '/' . count($pages));
            for ($j = $s; $j < $e; $j++) {
                $r = $rows[$j];
                $this->put($x, '**サービス名', $r['サービス名'], $y);
                $this->put($x, '**単価', number_format($r['_tanka']), $y);
                $this->put($x, '**数量', $r['数量'], $y);
                $this->put($x, '**金額', number_format($r['_servgk']), $y);
                $this->put($x, '**場所', $r['提供施設'] . "\n" . $r['提供場所'], $y);
                $this->put($x, '**備考', $r['確認書備考'], $y);
                $serv += $r['_servgk'];
                $sury += $r['_suryo'];
                $tesu += $r['_tesugk'];
                $y++;
            }
            // 現行：Integer の ToString("0000/00/00")（0 は「0000/00/00」）
            $hs = sprintf('%08d', $hey);
            $hs = substr($hs, 0, -4) . '/' . substr($hs, -4, 2) . '/' . substr($hs, -2);
            if ($hey === 0 || \DateTimeImmutable::createFromFormat('!Y/m/d', $hs)?->format('Y/m/d') !== $hs) {
                $x->text('**変更締切日', $hs);
            } else {
                KanriService::put($x, '**変更締切日', $hs);
            }
        }
        $x->text('**手数料', number_format($tesu));
        $x->text('**合計金額', number_format($serv + $tesu));
        $x->text('**合計数量', number_format($sury));
        $x->pageEnd();

        return $x->finish();
    }

    /** 文字を書く（空は書かない。現行の VBReport と同じく、無い名前には何もしない） */
    private function put(CellReport $x, string $name, string $v, int $dy = 0): void
    {
        if ($v !== '') {
            $x->text($name, $v, 0, $dy);
        }
    }

    /**
     * 現行 maxKestime（回収日：0 不要・1 翌日可・2 催事終了後・それ以外は日付。翌日可は 2 と日付のあいだとして比べる）
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0:int,1:int}
     */
    private static function maxKestime(array $rows): array
    {
        $k1 = $e1 = $ks = $ke = 0;
        foreach ($rows as $r) {
            $k2 = $r['回収日'] === 1 ? 3 : $r['回収日'];
            $e2 = $r['回収時刻'];
            if ($k1 < $k2 || ($k1 === $k2 && $e1 < $e2)) {
                [$k1, $e1, $ks, $ke] = [$k2, $e2, $k2, $e2];
            }
        }

        return [$ks === 3 ? 1 : $ks, $ke];
    }

    /**
     * 現行 maxKestimekak（翌日可の行は、それより大きいときに選ばない）
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0:int,1:int}
     */
    private static function maxKestimekak(array $rows): array
    {
        $k1 = $e1 = $ks = $ke = 0;
        foreach ($rows as $r) {
            $k2 = $r['回収日'];
            $e2 = $r['回収時刻'];
            if (($k1 < $k2 && $k2 !== 1) || ($k1 === $k2 && $e1 < $e2)) {
                [$k1, $e1, $ks, $ke] = [$k2, $e2, $k2, $e2];
            }
        }

        return [$ks, $ke];
    }

    /** yyyymmdd（数）→「yyyy年M月d日」（日付でなければ空） */
    private static function nenGappi(int $ymd): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));

        return $d !== false && $d->format('Ymd') === sprintf('%08d', $ymd) ? $d->format('Y年n月j日') : '';
    }

    /** 提供日（文字）→「yyyy年M月d日」（現行は Substring と CInt） */
    private static function nenGappiStr(string $s): string
    {
        if (strlen($s) < 8) {
            return $s;
        }

        return substr($s, 0, 4) . '年' . (int) substr($s, 4, 2) . '月' . (int) substr($s, 6, 2) . '日';
    }

    /** 時刻（数）→ 4 けたにして「HH」＋区切り＋「MM」 */
    private static function hhmm(int $t, string $sep): string
    {
        $s = sprintf('%04d', $t);

        return substr($s, 0, 2) . $sep . substr($s, 2, 2);
    }

    /** 現行の Integer.ToString("0##-###-####")（頭の「0」から右は全部のけたを出すので、10 けたに 0 を足して 3・3・4 に分ける。多いけたは頭の欄に入る） */
    private static function fax(int $n): string
    {
        $d = sprintf('%010d', abs($n));

        return substr($d, 0, -7) . '-' . substr($d, -7, 3) . '-' . substr($d, -4);
    }

    /** VB の Val（空白を除いて、頭の数字だけ） */
    private static function val(string $s): int
    {
        $s = preg_replace('/\s+/u', '', $s) ?? '';
        if (preg_match('/^[+-]?\d+/', $s, $m) !== 1) {
            return 0;
        }

        return (int) $m[0];
    }
}
