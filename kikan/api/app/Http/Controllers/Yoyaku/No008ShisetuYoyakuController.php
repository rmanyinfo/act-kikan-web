<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Seikyu\No023SeikyuJohoController;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Services\Yoyaku\No008\ShisetuTourokuService;
use App\Services\Yoyaku\No011\SyosaiForm;
use App\Services\Yoyaku\No011\SyosaiStopException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.8 施設予約（現行 Act.Yoyaku.ShisetuYoyaku の FormShisetuYoyaku）
 *
 * 区切り1（表示）で現行のまま再現したもの：
 *   GET /api/yoyaku/no008/combos            コンボの候補（InitComboBox）
 *   GET /api/yoyaku/no008/yoyaku?yoyano=    予約の読込（ReadYoyaku・btnYoyRead_Click のネット/工事・Can_chk・CheckCancelMati・SShac_chk・chkAzuzan）
 *   GET /api/yoyaku/no008/kokyaku?kokcd=    顧客の読込（ReadKokyaku・chkAzuzan）
 *   GET /api/yoyaku/no008/biko?yoyano=&outai=&desc=   応対履歴（biko1Set）
 * 区切り4（登録）：
 *   POST /api/yoyaku/no008/touroku          登録・点検登録・弾込登録（btnTouroku_Click・btnTenkenTouroku_Click・btnHikikomi_Click）
 *     確認・止めるときは No.11 と同じ形（ok:false・messages・confirm・form・warnings）で返し、画面は答え（answers）を付けて送り直す。
 *     予約の読込で返す token（予約共通の値の印）で、ほかの人が変えていないかを確かめる（現行 UpdateMaeCheck）。
 *     2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
 * 「編集中」の印は No.23 と同じ（/api/seikyu/no023/lock）。
 * ボタンの押せる・押せないは、現行 ReadYoyaku の順のとおりに組み立てて返す（btn）。
 * 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
 */
class No008ShisetuYoyakuController extends Controller
{
    public function __construct(
        private readonly No008ShisetuYoyakuRepository $repo,
        private readonly ShisetuTourokuService $touroku,
    ) {
    }

    public function combos(): JsonResponse
    {
        $c = fn (string $cdsyu, bool $noStar) => array_map(fn ($r) => ['cd' => trim((string) $r['cd']), 'nm' => (string) ($r['nihong'] ?? ''), 'suuji' => (int) ($r['suuji'] ?? 0)], $this->repo->codes($cdsyu, $noStar));

        return response()->json([
            'genmen' => $c('GENMCD', false),
            'saiji' => $c('SAIJI', false),
            'tanto' => $c('OPECD', true),
            'tantoOld' => $c('OPECD', false),  // 現行：イベント済・取消済のときは「*」の付いた担当者も出す
            'mokuteki' => $c('MOKUCD', false),
            'yusen' => $c('YUSEN', true),
            'naiyo' => $c('MNAIYO', true),
            'ryuui' => $c('RYUCD', true),
            'outai' => $c('OUTAI', false),
            'shisetu' => array_map(fn ($r) => ['cd' => trim((string) $r['sisecd']), 'nm' => (string) $r['sisenm']], $this->repo->shisetu()),
        ]);
    }

    /** 予約の読込（現行 ReadYoyaku） */
    public function yoyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10']]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        $k = $this->repo->kyotu($yn, $yr);
        if ($k === null) {
            throw new KikanMessageException('施設予約', '予約情報が見つかりませんでした。', 404);
        }
        $dankai = trim((string) $k['dankai']);
        if ($dankai === 'M') {
            throw new KikanMessageException('施設予約', '入力された予約番号は見積のみ登録です。見積のみ登録画面で処理してください。', 422);
        }
        $yoyano = sprintf('%02d%05d', $yn, $yr);
        $i = fn (string $c) => (int) ($k[$c] ?? 0);
        $s = fn (string $c) => (string) ($k[$c] ?? '');
        $ymd = fn (int $d) => sprintf('%04d/%02d/%02d', intdiv($d, 10000), intdiv($d, 100) % 100, $d % 100);

        [$sta, $end] = $this->repo->staEnd($yn, $yr);
        $henko = $this->repo->henkoHTMout($yn, $yr);

        // 特記事項（カンマ区切りのコード → 名前を全角空白でつなぐ）
        $tokki = '';
        foreach (array_filter(explode(',', $s('tokkijk')), fn ($x) => $x !== '') as $cd) {
            $n = $this->repo->tokkiName((string) (int) $cd);
            if ($n !== null) {
                $tokki .= $n . '　';
            }
        }

        // 予約段階（コードマスタの名前を、段階と日付・決裁で読み替える）
        $kypymd = $i('kypymd');
        $label = $this->repo->codeName('DANKAI', $dankai);
        if ($dankai === '1' && $kypymd !== 0) {
            $label = '仮予約';
        }
        if ($dankai === '2' && $i('jigyob') !== 0 && $i('jkcflg') !== 1 && $i('jksflg') !== 1) {
            $label = '計画書到着待';
        }
        if ($dankai === '2' && $i('jigyob') !== 0 && $i('jkcflg') === 1 && $i('jksflg') !== 1) {
            $label = '計画書決裁中';
        }
        if ($dankai === '2' && $i('jigyob') !== 0 && $i('jksflg') === 1) {
            $label = '計画書決裁済';
        }
        if ($dankai === '3' && $i('sinseb') !== 0 && $i('ymcflg') === 1 && $i('ymsflg') !== 1) {
            $label = '申込書決裁中';
        }

        // 予約詳細の一覧（取消（torflg=2）は灰色。メモは台帳メモの有無で上書き＝現行どおり）
        $syosai = [];
        foreach ($this->repo->syosaiList($yn, $yr) as $r) {
            $m = $this->repo->memoCount((string) $r['施設コード'], (string) $r['部屋コード'], (int) $r['処理日付']);
            $memo = ($m['a'] ? 'A' : '') . ($m['p'] ? 'P' : '') . ($m['n'] ? 'N' : '');
            $syosai[] = [
                'eda' => (string) $r['枝番'], 'yoyeda' => (int) $r['処理枝番'],
                'sisecd' => trim((string) $r['施設コード']), 'sisenm' => (string) ($r['使用施設'] ?? ''),
                'heyacd' => trim((string) $r['部屋コード']), 'heyanm' => (string) ($r['使用部屋'] ?? ''),
                'siyou' => (string) $r['使用日'], 'siyoub' => (int) $r['処理日付'], 'youbi' => (string) ($r['曜日'] ?? ''),
                'h1' => trim((string) ($r['時間帯1'] ?? '')), 'h2' => trim((string) ($r['時間帯2'] ?? '')),
                'sta' => (string) ($r['開始時刻'] ?? ''), 'end' => (string) ($r['終了時刻'] ?? ''),
                'torflg' => (int) $r['取消'], 'torDisp' => (string) $r['表示取消'], 'biko' => (string) ($r['備考'] ?? ''),
                'uchi' => (string) $r['打合'], 'syo' => (string) $r['諸室'], 'bih' => (string) $r['備品'], 'zatu' => (string) $r['雑収'],
                'ryo' => trim((string) ($r['使用料'] ?? '')), 'memo' => $memo === 'APN' ? 'Z' : $memo, 'can' => (string) $r['キャン中'],
            ];
        }

        // 請求の一覧（未納は入金日を出さない）と入金状態の表示
        $seikyu = array_map(fn ($r) => [
            'eda' => (string) $r['枝番'], 'syurui' => (string) $r['種類'], 'kin' => trim((string) $r['金額']),
            'seikyb' => (string) $r['請求日'], 'nouki' => (string) $r['納期日'],
            'nyuymd' => (string) $r['状態'] === '未納' ? '' : (string) ($r['入金日'] ?? ''), 'jotai' => (string) $r['状態'],
        ], $this->repo->seikyuList($yn, $yr));
        $ns = $this->repo->seikyuNyusta($yn, $yr);
        $alertS = implode('、', array_filter([$ns['mino'] ? '未納' : '', $ns['ichibu'] ? '一部' : '', $ns['kano'] ? '過納' : '']));

        // 現行 CheckCancelMati・SShac_chk・Can_chk・ネット/工事・預り金
        $cancelmati = $this->cancelmati($syosai);
        $sup = $this->repo->supports($yn, $yr);
        $can = $this->canCount($yn, $yr);
        $net = '';
        foreach ($this->repo->syosaiNet($yn, $yr) as $r) {
            if ((string) $r['net'] === '0') {
                continue;
            }
            if ((string) $r['kkg'] === '0' && $net === '') {
                $net = 'ネット/工事無';
            } elseif ((string) $r['kkg'] === '1') {
                $net = 'ネット/工事有';
            }
        }
        $mitu = $this->repo->mitumori($yn, $yr);

        $kyokab = $i('kyokab');
        $messages = [];
        if ($i('torflg') !== 0) {
            $messages[] = ['title' => '施設予約', 'message' => '既に取り消されている予約です。'];
        }
        $kakutei = $i('kakflg') === 2 || ($kyokab !== 0 && $kyokab <= 20190930);
        if ($kakutei) {
            if ($kyokab !== 0 && $kyokab <= 20190930) {
                $messages[] = ['title' => '施設予約', 'message' => '予約確認書発行日が2019/09/30以前の場合は、データの変更はできません。'];
            }
            $messages[] = ['title' => '施設予約', 'message' => '収入確定が終わっているため、データの変更はできません。'];
        }

        return response()->json([
            'yoyano' => $yoyano,
            'token' => ShisetuTourokuService::token($k),
            'k' => [
                'dankai' => $dankai, 'dankaiNm' => $label, 'jyoutai' => $this->repo->codeName('SEISYU', $s('seiinf')),
                'startDate' => $ymd($sta !== 0 ? $sta : $i('staymd')), 'endDate' => $ymd($end !== 0 ? $end : $i('endymd')),
                'evesu' => $i('evesu'), 'ninzu' => $i('ninzu'), 'moyonm' => $s('moyonm'), 'moyorya' => $s('moyorya'),
                'kokcd' => trim($s('kokcd')), 'kokkj' => $s('kokkj'), 'kokkn' => $s('kokkn'), 'kokrya' => $s('kokrya'), 'kokpst' => $s('kokpst'),
                'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'),
                'daikj' => $s('daikj'), 'daikn' => $s('daikn'), 'daiyak' => $s('daiyak'),
                'renkj' => $s('renkj'), 'renkn' => $s('renkn'), 'rensyo' => $s('rensyo'), 'rentel' => $s('rentel'), 'renfax' => $s('renfax'),
                'renkei' => $s('renkei'), 'mail1' => $s('mail1'), 'seijno' => $s('seijno'),
                'genmcd' => $i('genmcd'), 'genmri' => $i('genmri'), 'saiji' => $i('saiji'), 'mokucd' => $i('mokucd'),
                'tantcd1' => $i('tantcd1'), 'tantcd2' => $i('tantcd2'), 'usenkbn' => trim($s('usenkbn')), 'jankbn' => trim($s('jankbn')), 'ryukbn' => trim($s('ryukbn')),
                'kounou' => $i('kounou'), 'rieflg' => $i('rieflg'), 'uchiflg' => $i('uchiflg'), 'usenflg' => $i('usenflg'),
                'sftnflg' => $i('sftnflg'), 'tekiflg' => $i('tekiflg'), 'otoflg' => $i('otoflg'),
                'jkcflg' => $i('jkcflg'), 'jksflg' => $i('jksflg'), 'ymcflg' => $i('ymcflg'), 'ymsflg' => $i('ymsflg'),
                'biko2' => $s('biko2'), 'biko3' => $s('biko3'), 'memo' => $s('memo'), 'seikyubiko' => $s('seikyubiko'),
                'tokki' => $tokki, 'tokkijk' => $s('tokkijk'),
                // 日付（0 は 0000/00/00 で出す＝現行どおり）
                'yoyakb' => $ymd($i('yoyakb')), 'torib' => $ymd($i('torib')), 'jigyob' => $ymd($i('jigyob')), 'sinseb' => $ymd($i('sinseb')),
                'kyokab' => $ymd($kyokab), 'chgsib' => $ymd($i('chgsib')), 'chgkyb' => $ymd($i('chgkyb')), 'karitb' => $ymd($i('karitb')),
                'kypymd' => $ymd($kypymd), 'kysymd' => $ymd($i('kysymd')),
                'htmout' => $henko === '0' ? '0000/00/00' : $ymd((int) substr($henko, 0, 8)),
                // 金額（現行の合算のしかたのとおり）
                'shisetuR' => $i('skijyr'), 'syoshituR' => $i('syosir'), 'reidanR' => $i('reir') + $i('reihosei'), 'enchoR' => $i('schokr'),
                'syoEnchoR' => $i('syoencho'), 'zatuR' => $i('telr') + $i('zatur'), 'supsR' => $i('ssryo'), 'chosei1R' => $i('mchosgk'),
                'chosei2R' => $i('kchosgk'), 'bihinR' => $i('denkir') + $i('suidor') + $i('bihinr'), 'sonotaR' => $i('cyusyar'),
                'penaltyR' => $i('penar'), 'warikinR' => $i('warikin'), 'totalR' => $i('gokeir'), 'nyukin' => $i('nyukin'),
                'koFTG' => $i('kftng') + $i('ssryo'), 'shFTG' => $i('sftng'),
                'webNum' => $i('wentymd') !== 0 ? sprintf('%08d-%06d', $i('wentymd'), $i('wenthms')) : '',
            ],
            'seikyuZG' => $this->repo->seikyuSum($yn, $yr),
            'alert' => $this->repo->ihanLatest(trim($s('kokcd'))),
            'mituno' => $mitu === [] ? '' : (string) $mitu[0]['mituno'],
            'syosai' => $syosai,
            'seikyu' => $seikyu,
            'alertS' => $alertS,
            'alertS2' => $this->seikyuPattern($this->repo->seikyuChk($yn, $yr)),
            'cancelmati' => $cancelmati,
            'supports' => $sup,
            'can' => $can,
            'net' => $net,
            'azukin' => $this->repo->azukinAri(trim($s('kokcd'))),
            // 現行：応対履歴のコンボの先頭（コード順）で読む
            'biko1' => $this->biko1($yoyano, (int) ($this->repo->codes('OUTAI', false)[0]['cd'] ?? 0), false),
            'kakutei' => $kakutei,
            // 予約詳細（No.11）に渡す「収入確定済」（現行 kakflg = 2 だけ。2026-12-03 区切り2）
            'kakflg2' => $i('kakflg') === 2,
            'btn' => $this->buttons($k, $label, $syosai !== [], $kakutei, $sup),
            'messages' => $messages,
        ]);
    }

    /** 顧客の読込（現行 ReadKokyaku・chkAzuzan） */
    public function kokyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:10']]);
        $kokcd = $v['kokcd'];
        $k = $this->repo->kokyaku($kokcd);
        if ($k === null) {
            throw new KikanMessageException('施設予約', '顧客情報が見つかりませんでした。', 404);
        }
        $tanto = array_map(fn ($r) => [
            'no' => (int) $r['no'], 'renkj' => (string) ($r['renkj'] ?? ''), 'renkn' => (string) ($r['renkn'] ?? ''), 'rensyo' => (string) ($r['rensyo'] ?? ''),
            'rentel' => (string) ($r['rentel'] ?? ''), 'renfax' => (string) ($r['renfax'] ?? ''), 'renkei' => (string) ($r['renkei'] ?? ''),
            'mail1' => (string) ($r['mail1'] ?? ''), 'seijno' => (string) ($r['seikyujno'] ?? ''),
        ], $this->repo->tantoList($kokcd));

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
            'azukin' => $this->repo->azukinAri($kokcd),
        ]);
    }

    /** 応対履歴（現行 biko1Set） */
    public function biko(Request $request): JsonResponse
    {
        $v = $request->validate(['yoyano' => ['required', 'string', 'max:10'], 'outai' => ['nullable', 'integer'], 'desc' => ['nullable', 'boolean']]);

        return response()->json(['biko1' => $this->biko1($v['yoyano'], (int) ($v['outai'] ?? 0), (bool) ($v['desc'] ?? false))]);
    }

    private function biko1(string $yoyano, int $outai, bool $desc): string
    {
        $t = '';
        foreach ($this->repo->biko($yoyano, $outai, $desc) as $b) {
            // 現行 20230920：LF だけの改行も CRLF にそろえて、1件ごとに改行
            $t .= str_replace("\r\n", "\n", $b) . "\n";
        }

        return $t;
    }

    /** 現行 Can_chk：コマ数（A・P・N は 1、Z は 3）とキャンセル中の数 */
    private function canCount(int $yn, int $yr): string
    {
        $all = 0;
        $can = 0;
        foreach ($this->repo->syosaiCan($yn, $yr) as $r) {
            foreach (['siyouh1', 'siyouh2'] as $c) {
                $h = trim((string) $r[$c]);
                $all += in_array($h, ['A', 'P', 'N'], true) ? 1 : ($h === 'Z' ? 3 : 0);
            }
            foreach (['canflg1', 'canflg2', 'canflg3'] as $c) {
                $can += (string) $r[$c] === '1' ? 1 : 0;
            }
        }

        return $can === 0 ? 'なし' : ($all === $can ? '全部' : '一部');
    }

    /**
     * 現行 CheckCancelMati：予約詳細のどれかの「日・時間帯・施設・部屋（分割した部屋・その部屋を含む部屋も）」に
     * キャンセル待ちがあれば true
     *
     * @param  list<array<string, mixed>>  $syosai
     */
    private function cancelmati(array $syosai): bool
    {
        foreach ($syosai as $r) {
            if ($this->repo->hasCancelmati((int) $r['siyoub'], $r['sisecd'], $r['heyacd'], $r['h1'], $r['h2'])) {
                return true;
            }
        }

        return false;
    }

    /** 現行 ReadYoyaku の請求の種類の並びのチェック（同じ種類の続きは1つにまとめ、決まった並び以外は「エラー」） */
    private function seikyuPattern(string $s): string
    {
        $s = str_replace('|', '', $s);
        foreach ([['SS', 'S'], ['ZZ', 'Z'], ['33', '3'], ['77', '7']] as [$from, $to]) {
            while (str_contains($s, $from)) {
                $s = str_replace($from, $to, $s);
            }
        }
        $ok = ['', '3', '3C', '3S', '3CS', '37', '37S', '37C', '37CS', 'Z', 'ZC', 'ZCS', 'ZS', 'C', 'CS', 'S',
            '3S3', '37S3', '37S37', '373', '3737', '373S', '373S7', '37S7', '37S73'];

        return in_array($s, $ok, true) ? '' : 'エラー';
    }

    /**
     * ボタンの押せる・押せない（現行 ReadYoyaku の最初の設定 → 段階ごと → 取消 → 収入確定 の順）
     *
     * @param  array<string, mixed>  $k
     * @param  array{n:int,mihac:int}  $sup
     * @return array<string, bool>
     */
    private function buttons(array $k, string $label, bool $hasSyosai, bool $kakutei, array $sup): array
    {
        $d = trim((string) $k['dankai']);
        $b = [
            'btnTouroku' => true, 'btnYoyakuTorikesi' => false, 'btnTenkenTouroku' => true, 'btnHikikomi' => true, 'btnSSinp' => true,
            'btnPrtKeikaku' => false, 'btnPrtMoushikomi' => false, 'btnPrtKakunin' => false, 'btnPrtKKakunin' => false, 'btnPrtHenkou' => false,
            'btnChkEvent' => false, 'btnCancelMati' => true, 'btnNew' => true, 'btnPrtMitumori' => false, 'btnKokyakuSyokai' => true,
            'ChkKei1' => false, 'ChkKei2' => false, 'ChkMou1' => false, 'ChkMou2' => false, 'ChkUchi' => true, 'ChkUchiNo' => true,
            'numGenmenRate' => true, 'btnCanCyu' => true, 'btnHenkoRireki' => true, 'btnKokRead' => true, 'chkRieki' => true, 'btnBIKO' => false,
        ];
        // 段階の表示を決めるときに押せるようにしたもの（現行：表示の読み替えの中で Enabled = True）
        if ($label === '計画書到着待') {
            $b['ChkKei1'] = true;
        }
        if ($label === '計画書決裁中') {
            $b['ChkKei2'] = true;
        }
        if ($d === '3' && (int) $k['sinseb'] !== 0) {
            $b['ChkMou1'] = true;
        }
        $past = (int) $k['endymd'] <= (int) now()->format('Ymd');
        switch ($d) {
            case '1':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true, 'btnPrtKKakunin' => true]);
                if ($hasSyosai) {
                    $b['btnPrtKeikaku'] = true;
                    $b['btnPrtMoushikomi'] = true;
                }
                break;
            case '2':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true, 'btnPrtKKakunin' => true]);
                if ($hasSyosai) {
                    $b['btnPrtKeikaku'] = true;
                    if ((int) $k['jigyob'] !== 0) {
                        $b['ChkKei1'] = true;
                        $b['ChkKei2'] = true;
                        if ((int) $k['jksflg'] === 1) {
                            $b['btnPrtMoushikomi'] = true;
                        }
                    }
                }
                break;
            case '3':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true, 'btnPrtKKakunin' => true]);
                if ($hasSyosai) {
                    $b = array_merge($b, ['btnPrtKeikaku' => true, 'ChkKei1' => true, 'ChkKei2' => true]);
                }
                $b['btnPrtMoushikomi'] = true;
                if ((int) $k['sinseb'] !== 0) {
                    $b['ChkMou1'] = true;
                    if ((int) $k['ymcflg'] === 1) {
                        $b['btnPrtKakunin'] = true;
                    }
                }
                break;
            case '4':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => true,
                    'btnPrtKKakunin' => true, 'btnPrtHenkou' => true, 'btnChkEvent' => $past]);
                if ($hasSyosai) {
                    $b = array_merge($b, ['btnPrtKeikaku' => true, 'ChkKei1' => true, 'ChkKei2' => true]);
                }
                $b = array_merge($b, ['btnPrtMoushikomi' => true, 'ChkMou1' => true, 'ChkMou2' => true, 'btnPrtKakunin' => true]);
                break;
            case '5':
                $b = array_merge($b, ['btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtKKakunin' => true, 'btnPrtHenkou' => true,
                    'btnChkEvent' => $past, 'btnPrtMitumori' => true]);
                break;
            case '7':
                $b = array_merge($b, ['btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtMitumori' => false]);
                break;
            case '8':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false, 'btnPrtKKakunin' => true]);
                break;
            case '9':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnHikikomi' => false, 'btnTouroku' => false]);
                break;
            case 'A':
                $b = array_merge($b, ['btnYoyakuTorikesi' => true, 'btnTenkenTouroku' => false, 'btnHikikomi' => false]);
                break;
            case 'H':
                $b = array_merge($b, ['btnTenkenTouroku' => false, 'btnYoyakuTorikesi' => true, 'btnTouroku' => false]);
                break;
        }
        // 打合の済み・不要（現行 uchiflg）
        if ((int) $k['uchiflg'] === 1) {
            $b['ChkUchiNo'] = false;
        } elseif ((int) $k['uchiflg'] === 2) {
            $b['ChkUchi'] = false;
        }
        // 市負担適用ありは顧客の読込・公益を押せない
        if ((int) $k['tekiflg'] === 1) {
            $b['btnKokRead'] = false;
            $b['chkRieki'] = false;
        }
        if ((int) $k['torflg'] !== 0) {
            $b['btnNew'] = false;
            $b['btnKokyakuSyokai'] = false;
            $b['btnBIKO'] = true;
        }
        if ($kakutei) {
            foreach (['btnTouroku', 'btnYoyakuTorikesi', 'btnTenkenTouroku', 'btnHikikomi', 'btnPrtKeikaku', 'btnPrtMoushikomi', 'btnPrtKakunin',
                'btnPrtKKakunin', 'ChkUchi', 'ChkUchiNo', 'btnPrtHenkou', 'btnKokyakuSyokai', 'btnNew', 'numGenmenRate', 'ChkKei1', 'ChkKei2', 'ChkMou1', 'ChkMou2'] as $n) {
                $b[$n] = false;
            }
            $b['btnChkEvent'] = true; // 現行 20140709：収入確定済でもイベント済みは押せる
            $b['btnBIKO'] = true;
        }
        // サポートサービス（現行 SShac_chk）
        $b['btnSShac'] = $sup['n'] > 0;
        if ($sup['n'] === 0 && $label === '取消済') {
            $b['btnSSinp'] = false;
        }
        // 事業計画変更・取消、ご利用変更・取消（出力済みなら押せる）
        $b['btnPrtKeikakuHT'] = (int) $k['jigyob'] !== 0;
        $b['btnHTMout'] = (int) $k['sinseb'] !== 0;

        return $b;
    }

    /** 登録・点検登録・弾込登録（現行 btnTouroku_Click・btnTenkenTouroku_Click・btnHikikomi_Click） */
    public function touroku(Request $request): JsonResponse
    {
        $v = $request->validate([
            'yoyano' => ['required', 'string', 'max:10'],
            'mode' => ['required', 'string', 'in:登録,点検,弾込'],
            'token' => ['nullable', 'string', 'max:100'],
            'tx' => ['required', 'array'],
            'sel' => ['required', 'array'],
            'chk' => ['required', 'array'],
            'answers' => ['nullable', 'array'],
        ]);
        $no = preg_replace('/\D/', '', $v['yoyano']) ?? '';
        if (strlen($no) < 7) {
            throw new KikanMessageException('施設予約', '予約番号を正しく入力してください。', 422);
        }
        $yn = (int) substr($no, 0, 2);
        $yr = (int) substr($no, 2, 5);
        $opecd = No023SeikyuJohoController::valInt((string) $request->session()->get('login_id', '0'));
        $form = SyosaiForm::fromRequest($v);
        $answers = array_map(static fn ($a) => (bool) $a, is_array($v['answers'] ?? null) ? $v['answers'] : []);
        try {
            $r = $this->touroku->touroku($opecd, $yn, $yr, $v['mode'], (string) ($v['token'] ?? ''), $form, $answers);
        } catch (SyosaiStopException $e) {
            return response()->json(['ok' => false, 'messages' => $e->messages, 'confirm' => $e->confirm, 'form' => $e->form, 'warnings' => $e->warnings]);
        }

        return response()->json(['ok' => true] + $r);
    }
}
