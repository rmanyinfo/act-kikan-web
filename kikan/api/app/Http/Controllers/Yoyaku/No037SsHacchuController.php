<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\Yoyaku\MitumoriSakuseiRepository;
use App\Repositories\Yoyaku\No037SsHacchuRepository;
use App\Services\Common\KanriService;
use App\Services\Yoyaku\No037SsHacchuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
    /** @var array<string, string> 確認書の種類 → テンプレート（現行 PrintDataForm） */
    private const KAKUNIN = ['kakunin' => '確認書', 'henko' => '変更確認書', 'torikesi' => '取消確認書'];

    public function __construct(
        private readonly No037SsHacchuRepository $repo,
        private readonly MitumoriSakuseiRepository $mitu,
        private readonly KanriService $kanri,
        private readonly No037SsHacchuService $svc,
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
        $n = No037SsHacchuService::val($text);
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
            'tanto' => sprintf('%05d', (int) No037SsHacchuService::val((string) ($k['tantcd1'] ?? ''))),
            'rows' => [], 'hactubn' => 0, 'goukei' => null, 'messages' => [],
        ];
        if ((string) ($k['dankai'] ?? '') === 'M') {
            $out['messages'][] = ['title' => '', 'message' => '見積のみ予約番号は発注できません'];

            return response()->json($out);
        }
        [$rows, $hactubn] = $this->svc->rowsOf($yn, $yr);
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
        $rows = $this->svc->selected($yn, $yr, $v['suppnos']);
        $tubn = (int) $v['hactubn'] + 1;
        $book = $this->svc->hacchuReport($rows, $yn, $yr, $tubn, (string) ($v['tanto'] ?? ''));
        $today = (int) date('Ymd');
        $no = (int) ($yn . sprintf('%05d', $yr) . sprintf('%03d', $tubn));
        $this->svc->write(function () use ($rows, $no, $today, $v) {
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
        $rows = $this->svc->selected((int) $v['ynendo'], (int) $v['yrenbn'], $v['suppnos']);
        $book = $this->svc->kakuninReport($rows, self::KAKUNIN[$kind]);
        if ($kind !== 'torikesi') {
            $today = (int) date('Ymd');
            $this->svc->write(function () use ($rows, $kind, $today) {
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
        $rows = $this->svc->selected((int) $v['ynendo'], (int) $v['yrenbn'], $v['suppnos']);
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
        $rows = $this->svc->selected($yn, $yr, $v['suppnos']);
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
}
