<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No005YoyakuDaicyoRepository;
use App\Services\Yoyaku\No005\YoyakuAddNewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.5 予約台帳（現行 Act.Yoyaku.YoyakuDaicyo の frmMain「システム台帳」）
 *
 *   GET /api/yoyaku/no005/daicyo?date=yyyy-mm-dd&tab=0〜  タブ（台帳分類）・7 日の見出し・そのタブの部屋 × 7 日の中身
 *   POST /api/yoyaku/no005/touroku   新規予約の登録（現行 frmYoyakuAddNew の btnRegist_Click）
 *   POST /api/yoyaku/no005/bunkatu   新規予約の分割（YoyakuSplit の分割部屋）
 *   POST /api/yoyaku/no005/ketugo    新規予約の他部屋結合（YoyakuJoin の結合部屋）
 *
 * 現行の FuncM_DAICYOBUNRUI_Read・FuncOneWeekLabelControlDisp・FuncContentsDisp（FuncYoyanoPatternCheck・FuncDankaiCheck・
 * FuncSaijiToLabelSet・FuncRyuuiKubunLabelSet・FuncYoyakuLabelSet）を、画面に出す値まで作って返す。色は画面でそのまま使う CSS の色。
 * 2026-12-04 古屋さん依頼「台帳も作って」（区切り1：表示）
 */
class No005YoyakuDaicyoController extends Controller
{
    private const ONE_WEEK = 7;

    private const MIN_YOYANO = 100000;

    /** 規制だけの段階の色の番号（現行 _KISEI_GRAY） */
    private const KISEI_GRAY = 10;

    /** 時間帯（現行 _timeCode） */
    private const TIME_CODE = ['A', 'P', 'N'];

    // 現行の色（frmMain の _color_…）
    private const PINK = 'rgb(255,153,160)';

    private const BLUE = 'rgb(0,65,255)';

    private const GREEN = 'rgb(53,161,107)';

    private const ORANGE = 'rgb(255,153,0)';

    private const PURPLE = 'rgb(210,130,170)';

    private const LIGHT_GRAY = 'rgb(200,200,203)';

    private const BLUEGREEN = 'rgb(0,200,200)';

    /** 段階の色（現行 FuncYoyakuDankaiInfoSet の propaty。0 番は段階なし。1 番からは段階マスタの並び順） */
    private const PROPATY = [
        ['black', 'transparent'],
        ['transparent', self::PINK],
        ['transparent', self::PINK],
        ['transparent', self::BLUE],
        ['transparent', self::GREEN],
        ['transparent', self::ORANGE],
        ['black', 'transparent'],
        ['black', 'transparent'],
        ['black', 'transparent'],
        ['transparent', self::PURPLE],
        [self::LIGHT_GRAY, self::LIGHT_GRAY],
        ['transparent', self::BLUEGREEN],
        ['black', 'transparent'],
    ];

    public function __construct(
        private readonly No005YoyakuDaicyoRepository $repo,
        private readonly YoyakuAddNewService $addNew,
    ) {
    }

    public function daicyo(Request $r): JsonResponse
    {
        $date = $this->date((string) $r->query('date', ''));
        $tab = max(0, (int) $r->query('tab', 0));
        $ymd = (int) $date->format('Ymd');

        // タブ（台帳分類 → 施設グループ → 部屋）。現行は分類コード・グループコードが変わる所で分ける
        $tabs = [];
        $siseNm = [];
        $kc = null;
        $kg = null;
        foreach ($this->repo->bunrui($ymd) as $b) {
            $room = ['sisecd' => (string) $b['sisecd'], 'heyacd' => (string) $b['heyacd'], 'heyanm' => (string) ($b['heyanm'] ?? '')];
            $siseNm[$room['sisecd']] ??= (string) ($b['sisenm'] ?? '');
            if ($b['cyobuncd'] !== $kc) {
                $tabs[] = ['name' => (string) $b['cyobunnm'], 'groups' => [['name' => (string) ($b['sisegpnm'] ?? ''), 'rooms' => [$room]]]];
                $kc = $b['cyobuncd'];
                $kg = $b['sisegpcd'];
            } elseif ($b['sisegpcd'] !== $kg) {
                $tabs[count($tabs) - 1]['groups'][] = ['name' => (string) ($b['sisegpnm'] ?? ''), 'rooms' => [$room]];
                $kg = $b['sisegpcd'];
            } else {
                $t = count($tabs) - 1;
                $tabs[$t]['groups'][count($tabs[$t]['groups']) - 1]['rooms'][] = $room;
            }
        }
        $tab = min($tab, max(0, count($tabs) - 1));

        // コードマスタ（現行 frmMain の起動時に読む 4 つ）
        $dankaiM = $this->repo->codeList('DANKAI');
        // 留意区分（RYUCD）は現行も読むが、台帳には出さない（下の events を見る）
        $kiseiM = $this->index($this->repo->codeList('KISEI'));
        $memoM = $this->index($this->repo->codeList('MEMO'));
        $info = [['fore' => 'black', 'back' => 'transparent', 'value' => '']];
        foreach ($dankaiM as $i => $m) {
            $p = self::PROPATY[$i + 1] ?? ['black', 'transparent'];
            $info[] = ['fore' => $p[0], 'back' => $p[1], 'value' => $m['eisukn']];
        }

        // 中身（そのタブの部屋 × 7 日）
        $sym = $ymd;
        $eym = (int) $date->modify('+' . (self::ONE_WEEK - 1) . ' days')->format('Ymd');
        $cells = [];
        foreach ($tabs[$tab]['groups'] ?? [] as $g) {
            foreach ($g['rooms'] as $room) {
                $row = array_fill(0, self::ONE_WEEK, null);
                $memos = $this->repo->memos($room['sisecd'], $room['heyacd'], $sym, $eym);
                foreach ($this->repo->jyokyo($room['sisecd'], $room['heyacd'], $sym, $eym) as $j) {
                    $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', (int) $j['taiymd']));
                    if ($d === false) {
                        continue;
                    }
                    $week = (int) $date->diff($d)->format('%r%a');
                    if ($week < 0 || $week >= self::ONE_WEEK) {
                        continue;
                    }
                    $row[$week] = $this->cell($j, $memos, $info, $kiseiM, $memoM);
                }
                $cells[] = $row;
            }
        }

        return response()->json([
            'date' => $date->format('Y-m-d'),
            'tab' => $tab,
            'tabs' => $tabs,
            'sisenm' => $siseNm,
            'days' => $this->days($date),
            'dankaiInfo' => $info,
            'cells' => $cells,
        ]);
    }

    /** 1 部屋 1 日の中身（現行 FuncContentsDisp の 1 行分） */
    private function cell(array $j, array $memos, array $info, array $kiseiM, array $memoM): array
    {
        $jy = $this->jyokyoFields($j);
        // 予約共通・担当者名（現行 FuncYoyakuDataRead）
        $kyotu = [null, null, null];
        $tannm = ['', '', ''];
        for ($t = 0; $t < 3; $t++) {
            $no = (int) $jy['yoyano'][$t];
            if ($no !== 0) {
                $s = sprintf('%07d', $no);
                $k = $this->repo->kyotu((int) substr($s, 0, 2), (int) substr($s, 2, 5));
                if ($k !== null) {
                    $kyotu[$t] = $k;
                    $tannm[$t] = $this->repo->tannm(sprintf('%05d', (int) ($k['tantcd1'] ?? 0)));
                }
            }
        }
        // 規制の注意元（現行 FuncCyuiMotoYoyaGet）
        $cKisei = [];
        for ($t = 0; $t < 3; $t++) {
            $cKisei[$t] = ['kubunnm' => '', 'moyonm' => '', 'kokkj' => ''];
            if ($jy['c_yoyano'][$t] > 0) {
                $cKisei[$t]['kubunnm'] = $kiseiM[$jy['kisei'][$t]]['nihong'] ?? '';
                $c = $this->repo->kyotu(intdiv($jy['c_yoyano'][$t], self::MIN_YOYANO), $jy['c_yoyano'][$t] % self::MIN_YOYANO);
                $cKisei[$t]['moyonm'] = (string) ($c['moyonm'] ?? '');
                $cKisei[$t]['kokkj'] = (string) ($c['kokkj'] ?? '');
            }
        }

        return [
            'events' => $this->events($jy, $kyotu, $tannm, $cKisei, $kiseiM),
            'dankai' => $this->dankai($jy, $kyotu, $memos, $info, $memoM),
        ];
    }

    /** 予約状況の列を時間帯ごとにまとめる（現行 FuncF_YOYAKUJYOKYO_Read：自動の注意元があればそちらを使う） */
    private function jyokyoFields(array $j): array
    {
        $f = ['taiymd' => (int) $j['taiymd'], 'yoyano' => [], 'canc' => [], 'c_yoyano' => [], 'c_yoyeda' => [], 'kisei' => [], 'kbiko' => []];
        for ($t = 1; $t <= 3; $t++) {
            $f['yoyano'][] = (int) ($j["yoyano$t"] ?? 0);
            $f['canc'][] = (int) ($j["canc$t"] ?? 0);
            $o = (int) ($j["o_c_yoyano$t"] ?? 0) !== 0 ? 'o_' : '';
            $f['c_yoyano'][] = (int) ($j["{$o}c_yoyano$t"] ?? 0);
            $f['c_yoyeda'][] = (int) ($j["{$o}c_yoyeda$t"] ?? 0);
            $f['kisei'][] = (string) ($j["{$o}kisei$t"] ?? '');
            $f['kbiko'][] = (string) ($j["{$o}kbiko$t"] ?? '');
        }

        return $f;
    }

    /**
     * 催事（現行 FuncYoyanoPatternCheck → FuncSaijiToLabelSet・FuncKiseiToLabelTagSet・FuncRyuuiKubunLabelSet）
     * idx：0 午前・1 午後・2 夜間・3 午前＋午後・4 午後＋夜間・5 1日
     */
    private function events(array $jy, array $kyotu, array $tannm, array $cKisei, array $kiseiM): array
    {
        $no = [];
        for ($t = 0; $t < 3; $t++) {
            $k = $kyotu[$t];
            $n = $k === null ? 0 : (int) $k['ynendo'] * self::MIN_YOYANO + (int) $k['yrenbn'];
            $no[$t] = $n === 0 ? -($t + 1) : $n;
        }
        // [idx, 予約共通の時間帯（0〜2）か null（予約なし）, 規制の時間帯]
        $list = [];
        if ($no[0] > 0 || $no[1] > 0 || $no[2] > 0) {
            if ($no[0] === $no[1]) {
                if ($no[0] === $no[2]) {
                    $list[] = [5, 0, 0];
                } else {
                    // 現行：午前＝午後で夜間が違うときは「午前＋午後」と「夜間」（午後＝夜間の分かれは通らない）
                    $list[] = [3, 0, 0];
                    $list[] = [2, $no[2] > 0 ? 2 : null, 2];
                }
            } elseif ($no[1] === $no[2]) {
                $list[] = [0, $no[0] > 0 ? 0 : null, 0];
                $list[] = [4, 1, 1];
            } else {
                $list[] = [0, $no[0] > 0 ? 0 : null, 0];
                $list[] = [1, $no[1] > 0 ? 1 : null, 1];
                $list[] = [2, $no[2] > 0 ? 2 : null, 2];
            }
        } else {
            $list = [[0, null, 0], [1, null, 1], [2, null, 2]];
        }

        $out = [];
        foreach ($list as [$idx, $kt, $st]) {
            $k = $kt === null ? null : $kyotu[$kt];
            $kubun = $jy['kisei'][$st];
            // 規制の色（予約の無い午前・午後・夜間だけ。現行 kiseiFlag）
            $gray = false;
            if ($idx <= 2) {
                $gray = $kubun !== '' && (int) $kubun !== 0;
                $kk = $kyotu[$idx];
                if ($gray && trim((string) ($kk['moyonm'] ?? '')) !== '') {
                    $gray = false;
                }
                if ($gray && $jy['yoyano'][$idx] > 0) {
                    $gray = false;
                }
            }
            // 催事の窓に出すもの（現行 FuncEventLabelTagInfoSet・FuncKiseiToLabelTagSet）
            $tip = null;
            $yoyano = '';
            $kyotuForLabel = $idx === 3 || $idx === 5 ? $kyotu[0] : ($idx === 4 ? $kyotu[1] : $kyotu[$idx]);
            if ($kyotuForLabel !== null) {
                $yn = sprintf('%02d%05d', (int) $kyotuForLabel['ynendo'], (int) $kyotuForLabel['yrenbn']);
                if ((int) $yn > self::MIN_YOYANO) {
                    $web = '';
                    if ((int) $kyotuForLabel['wentymd'] > 0 && (int) $kyotuForLabel['wenthms'] > 0) {
                        $web = sprintf('%08d-%06d', (int) $kyotuForLabel['wentymd'], (int) $kyotuForLabel['wenthms']);
                    }
                    $tn = $idx === 3 || $idx === 5 ? $tannm[0] : ($idx === 4 ? $tannm[1] : $tannm[$idx]);
                    $tip = ['kind' => 'y', 'yoyano' => $yn, 'web' => $web, 'moyonm' => (string) ($kyotuForLabel['moyonm'] ?? ''),
                        'kokkj' => (string) ($kyotuForLabel['kokkj'] ?? ''), 'tannm' => $tn];
                    $yoyano = $yn;
                }
            }
            if ($tip === null && $gray && (int) $kubun > 0) {
                $tip = ['kind' => 'k', 'kubunnm' => $cKisei[$st]['kubunnm'],
                    'no' => $jy['c_yoyano'][$st] . '-' . sprintf('%03d', $jy['c_yoyeda'][$st]),
                    'moyonm' => $cKisei[$st]['moyonm'], 'kokkj' => $cKisei[$st]['kokkj'], 'kbiko' => $jy['kbiko'][$st]];
            }
            // 留意区分・前延長・後延長は現行で出さないようにしてある（ryuuiName＝""・men＝aen＝0）。規制の略称だけ左下に出す
            $out[] = [
                'idx' => $idx,
                'l1' => (string) ($kyotuForLabel['moyorya'] ?? ''),
                'l2' => (string) ($kyotuForLabel['kokrya'] ?? ''),
                'gray' => $gray,
                'mark' => trim($kiseiM[$kubun]['eisukn'] ?? ''),
                'tip' => $tip,
                'yoyano' => $yoyano,
            ];
        }

        return $out;
    }

    /** 段階（現行 FuncDankaiCheck → FuncYoyakuLabelSet） */
    private function dankai(array $jy, array $kyotu, array $memos, array $info, array $memoM): array
    {
        $out = [];
        for ($t = 0; $t < 3; $t++) {
            $dk = (string) ($kyotu[$t]['dankai'] ?? '');
            $kisei = $jy['kisei'][$t];
            $no = $this->dankaiNo($dk);
            if ($no <= 0 && trim($kisei) !== '') {
                $no = self::KISEI_GRAY;
            }
            $m = $memos[$jy['taiymd'] . '-' . self::TIME_CODE[$t]] ?? null;
            $memo = null;
            $marks = ['', '', ''];
            if ($m !== null && trim((string) ($m['updcd'] ?? '')) !== '') {
                $memo = ['updtim' => (int) $m['updtim'], 'tkbn' => (string) $m['tkbn'], 'updcd' => trim((string) $m['updcd']),
                    'syu1' => (string) ($m['memosyu1'] ?? ''), 'syu2' => (string) ($m['memosyu2'] ?? ''), 'syu3' => (string) ($m['memosyu3'] ?? '')];
                foreach (['syu1', 'syu2', 'syu3'] as $i => $s) {
                    $marks[$i] = isset($memoM[$memo[$s]]) ? $memoM[$memo[$s]]['eisukn'] : '';
                }
            }
            $out[] = [
                'dankai' => trim($dk),
                'kisei' => trim($kisei) !== '' ? trim($kisei) : '0',
                'info' => min($no, count($info) - 1),
                'canc' => $jy['canc'][$t] !== 0,
                'memo' => $memo,
                'marks' => $marks,
            ];
        }

        return $out;
    }

    /** 現行 FuncDankaiNoGet：「1」〜「9」はその番号、「H」は 11、ほかは 0 */
    private function dankaiNo(string $d): int
    {
        if (strlen($d) === 1 && $d >= '1' && $d <= '9') {
            return (int) $d;
        }

        return $d === 'H' ? 11 : 0;
    }

    /**
     * 7 日の見出し（現行 FuncOneWeekLabelControlDisp：カレンダーマスタの施設 99 を表示する日の月から 2 か月読む。
     * 無い月は曜日だけで色を決める）
     */
    private function days(\DateTimeImmutable $start): array
    {
        $week = ['日', '月', '火', '水', '木', '金', '土'];
        $first = $start->modify('first day of this month');
        $rows = [];
        foreach ($this->repo->calendar((int) $first->format('Ym'), (int) $first->modify('+1 month')->format('Ym')) as $c) {
            $rows[(int) $c['taiym']] = $c;
        }
        $list = [];
        for ($m = 0; $m < 2; $m++) {
            $ym = $first->modify("+$m month");
            $c = $rows[(int) $ym->format('Ym')] ?? null;
            $last = (int) $ym->format('t');
            for ($d = 1; $d <= 31; $d++) {
                if ($c !== null) {
                    $n = (int) ($c[sprintf('toubi%02d', $d)] ?? 0);
                    if ($n < 1 || $n > 7) {
                        continue;
                    }
                    $color = (string) ($c[sprintf('sitei%02d', $d)] ?? '') === '#' ? 'red' : ($n === 7 ? 'blue' : ($n === 1 ? 'red' : 'black'));
                    $list[$ym->format('Ym') . sprintf('%02d', $d)] = ['md' => $ym->format('m') . '/' . sprintf('%02d', $d), 'week' => $week[$n - 1], 'color' => $color];
                } elseif ($d <= $last) {
                    $dt = $ym->setDate((int) $ym->format('Y'), (int) $ym->format('m'), $d);
                    $w = (int) $dt->format('w');
                    $list[$dt->format('Ymd')] = ['md' => $dt->format('m/d'), 'week' => $week[$w], 'color' => $w === 6 ? 'blue' : ($w === 0 ? 'red' : 'black')];
                }
            }
        }
        $out = [];
        for ($i = 0; $i < self::ONE_WEEK; $i++) {
            $dt = $start->modify("+$i days");
            $w = (int) $dt->format('w');
            // 2 か月の外（月末から 7 日に足りないとき）は曜日だけで出す
            $out[] = $list[$dt->format('Ymd')] ?? ['md' => $dt->format('m/d'), 'week' => $week[$w], 'color' => $w === 6 ? 'blue' : ($w === 0 ? 'red' : 'black')];
        }

        return $out;
    }

    /** @param list<array{cd: string, nihong: string, eisukn: string}> $l */
    private function index(array $l): array
    {
        $o = [];
        foreach ($l as $r) {
            $o[$r['cd']] = $r;
        }

        return $o;
    }

    /**
     * 新規予約の登録（現行 frmYoyakuAddNew の btnRegist_Click）。担当者・変更履歴の担当者はログイン ID（現行 tancd・loginid）
     * 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約）
     */
    public function touroku(Request $r): JsonResponse
    {
        $v = $r->validate([
            'kind' => ['required', 'in:1,9,H'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.sisecd' => ['required', 'string', 'max:2'],
            'rows.*.heyacd' => ['required', 'string', 'max:4'],
            'rows.*.ymd' => ['required', 'date_format:Y-m-d'],
            'rows.*.time1' => ['present', 'nullable', 'in:A,P,N,Z'],
            'rows.*.time2' => ['present', 'nullable', 'in:A,P,N,Z'],
        ]);
        $login = (int) $r->session()->get('login_id', '0');
        $rows = array_map(fn ($x) => [
            'sisecd' => (string) $x['sisecd'], 'heyacd' => (string) $x['heyacd'], 'ymd' => (int) str_replace('-', '', (string) $x['ymd']),
            'time1' => (string) ($x['time1'] ?? ''), 'time2' => (string) ($x['time2'] ?? ''),
        ], array_values($v['rows']));
        $res = $this->addNew->touroku((string) $v['kind'], $rows, $login, $login, (int) date('Ymd'));
        $n = count($rows);
        // 現行のメッセージ（タイトルは画面の名前「新規予約」）
        if ($res['ok'] === $n) {
            $msg = '登録しました。';
        } elseif ($res['ok'] === 0) {
            $msg = '登録できませんでした。';
        } else {
            $msg = "登録できない部屋がありました。\n結果を確認して下さい。";
        }

        return response()->json([
            'yoyano' => $res['ok'] > 0 ? $res['yoyano'] : '',
            'results' => $res['results'],
            'result' => $res['ok'] === $n ? 'OK' : ($res['ok'] === 0 ? 'NG' : 'PART_OK'),
            'messages' => [['title' => YoyakuAddNewService::TITLE, 'message' => $msg]],
        ]);
    }

    /** 新規予約の分割：分割した部屋（現行 YoyakuSplit） */
    public function bunkatu(Request $r): JsonResponse
    {
        $v = $r->validate(['sisecd' => ['required', 'string'], 'heyacd' => ['required', 'string']]);

        return response()->json(['rooms' => $this->addNew->bunkatu((string) $v['sisecd'], (string) $v['heyacd'])]);
    }

    /** 新規予約の他部屋結合：結合した部屋（現行 YoyakuJoin） */
    public function ketugo(Request $r): JsonResponse
    {
        $v = $r->validate(['sisecd' => ['required', 'string'], 'heyacds' => ['required', 'array', 'max:30'], 'heyacds.*' => ['string']]);

        return response()->json(['room' => $this->addNew->ketugo((string) $v['sisecd'], array_values(array_map('strval', $v['heyacds'])))]);
    }

    private function date(string $s): \DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', str_replace('/', '-', $s));

        return $d === false ? new \DateTimeImmutable('today') : $d;
    }
}
