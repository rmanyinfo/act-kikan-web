<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No006_007MemoRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Yoyaku\No006DaicyoMemoService;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.6 台帳メモ作成（現行 Act.Yoyaku.YoyakuDaicyoMemo の FormYoyakuDaicyoMemo）
 *
 *   POST /api/yoyaku/no006/init     開いたとき（見出し・メモ①〜③・コンボ）
 *   POST /api/yoyaku/no006/touroku  登録/更新
 *
 * 呼ばれ方：No.7 台帳メモ照会の「修正」（1 件。同じ更新日時・更新担当の行を選んでいれば一括）、
 *           No.11 施設予約詳細の「メモ」午前・午後・夜間（その部屋＋分けた部屋）。
 * 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
 */
class No006DaicyoMemoController extends Controller
{
    public function __construct(
        private readonly No006_007MemoRepository $repo,
        private readonly YoyakuSyosaiKoshinRepository $koshin,
        private readonly No006DaicyoMemoService $svc,
    ) {
    }

    public function init(Request $request): JsonResponse
    {
        $now = new DateTimeImmutable();
        $loginId = (string) $request->session()->get('login_id', '');
        $loginName = (string) $request->session()->get('login_name', '');

        if ($request->has('syosai')) {
            // No.11 subMemoAdd：その部屋＋m_bunkatuheya の分けた部屋。最新更新日時は今、最新更新者は「名前:ID」（現行の渡し方のまま）
            $v = $request->validate(['syosai.taiymd' => ['required', 'integer'], 'syosai.tkbn' => ['required', 'in:A,P,N'],
                'syosai.sisecd' => ['required', 'string', 'max:2'], 'syosai.heyacd' => ['required', 'string', 'max:4']])['syosai'];
            $f = ['taiymd' => (int) $v['taiymd'], 'tkbn' => $v['tkbn'], 'sisecd' => $v['sisecd'], 'heyacd' => $v['heyacd']];
            $list = [$f];
            $bun = $this->repo->bunkatu($f['sisecd'], $f['heyacd']);
            foreach ($bun ?? [] as $cd) {
                if ($cd !== '') {
                    $list[] = ['heyacd' => $cd] + $f;
                }
            }
            $mupd = ['updtim' => (int) $now->format('YmdHis'), 'updcd' => $loginName, 'updnm' => $loginId];
        } else {
            $list = $this->list($request);
            $mupd = ['updtim' => (int) $request->input('mupd.updtim', 0), 'updcd' => (string) $request->input('mupd.updcd', ''), 'updnm' => (string) $request->input('mupd.updnm', '')];
        }

        $syubetsu = $this->repo->codeList('MEMO', '2');
        $tanto = $this->repo->codeList('OPECD', '2');
        $tantoMA = $this->repo->codeList('OPECD', '3');
        $name = function (array $l, string $cd): ?string {
            foreach ($l as $x) {
                if ($x['cd'] === $cd) {
                    return $x['cd'] . ':' . $x['nihong'];
                }
            }

            return null;
        };
        $code = fn (array $l, string $cd) => $name($l, $cd) === null ? '' : $cd;

        // 初回画面設定（FuncSyokaiDispSet）
        $info = $list[0];
        $j = $this->koshin->jyokyo($info['taiymd'], $info['sisecd'], $info['heyacd']);
        $col = ['A' => 'yoyano1', 'P' => 'yoyano2', 'N' => 'yoyano3'][$info['tkbn']] ?? 'yoyano1';
        $yoyano = $j === null ? 0 : (int) ($j[$col] ?? 0);
        $h = $this->repo->header($info['sisecd'], $info['heyacd']);
        $t = sprintf('%014d', $mupd['updtim']);

        // メモ情報の設定（FuncMemoInfoSet・FuncMemoContentsSet）
        $memo = $this->repo->read($info['taiymd'], $info['tkbn'], $info['sisecd'], $info['heyacd']);
        $slots = [];
        $inptim = 0;
        foreach ([1, 2, 3] as $i) {
            $inp = $memo === null ? '' : (string) ($memo["inpcd$i"] ?? '');
            if (trim($inp) !== '') {
                // 登録者：メモ①は「＊」の人も含めた一覧、②③は含めない一覧で名前を引く（現行どおり）
                $slots[] = [
                    'inp' => $name($i === 1 ? $tantoMA : $tanto, $inp) ?? '',
                    'syu' => $code($syubetsu, (string) ($memo["memosyu$i"] ?? '')),
                    'tant' => $code($tanto, (string) ($memo["tantcd$i"] ?? '')),
                    'memo' => (string) ($memo["memo$i"] ?? ''),
                ];
                $inptim = (int) $memo['inptim'];
            } else {
                $slots[] = ['inp' => '', 'syu' => '', 'tant' => '', 'memo' => ''];
            }
        }
        $it = sprintf('%014d', $inptim);

        return response()->json([
            'list' => $list,
            'mupd' => $mupd,
            'memoYmd' => sprintf('%04d/%02d/%02d', intdiv($info['taiymd'], 10000), intdiv($info['taiymd'], 100) % 100, $info['taiymd'] % 100),
            'tkbn' => $info['tkbn'],
            'shnm' => $h['sisenm'],
            'hynm' => $h['heyanm'],
            'yoyano' => $yoyano > 0 ? sprintf('%07d', $yoyano) : '',
            'moyonm' => $this->repo->moyonm(intdiv($yoyano, 100000), $yoyano % 100000),
            'inptim' => $inptim > 0 ? self::fmt($it) : $now->format('Y/m/d H:i:s'),
            'lastTime0' => self::fmt($t),
            'lastName0' => $mupd['updcd'] . ':' . $mupd['updnm'],
            'loginInp' => $name($tantoMA, $loginId) ?? '',
            'loginName' => $loginName,
            'slots' => $slots,
            'syubetsu' => array_map(fn ($x) => ['value' => $x['cd'], 'label' => $x['cd'] . ':' . $x['nihong']], $syubetsu),
            'tanto' => array_map(fn ($x) => ['value' => $x['cd'], 'label' => $x['cd'] . ':' . $x['nihong']], $tanto),
        ]);
    }

    public function touroku(Request $request): JsonResponse
    {
        $request->validate([
            'renzoku.on' => ['boolean'], 'renzoku.ed' => ['nullable', 'integer'], 'renzoku.cmbed' => ['nullable', 'in:A,P,N'],
            'bulk' => ['boolean'], 'mupd.updtim' => ['nullable', 'integer'], 'mupd.updcd' => ['nullable', 'string'],
            'slots' => ['required', 'array', 'size:3'], 'slots.*.inp' => ['nullable', 'string'], 'slots.*.syu' => ['nullable', 'string', 'max:5'],
            'slots.*.tant' => ['nullable', 'string', 'max:5'], 'slots.*.memo' => ['nullable', 'string'], 'inptim' => ['required', 'string'],
        ]);
        $s = fn (string $k) => (string) $request->input($k, '');
        $b = fn (string $k) => (bool) $request->input($k, false);
        $list = $this->list($request);
        $slots = [];
        foreach ([0, 1, 2] as $i) {
            $slots[] = ['inp' => $s("slots.$i.inp"), 'syu' => $s("slots.$i.syu"), 'tant' => $s("slots.$i.tant"), 'memo' => $s("slots.$i.memo")];
        }
        $now = new DateTimeImmutable();
        $loginId = (string) $request->session()->get('login_id', '');
        $loginName = (string) $request->session()->get('login_name', '');
        $r = $this->svc->write(
            $list,
            ['on' => $b('renzoku.on') && count($list) === 1, 'ed' => (int) $request->input('renzoku.ed', 0), 'cmbed' => $s('renzoku.cmbed')],
            ['bulk' => $b('bulk'), 'updtim' => (int) $request->input('mupd.updtim', 0), 'updcd' => $s('mupd.updcd')],
            ['chkT' => $b('cond.chkT'), 'st' => $s('cond.st'), 'ed' => $s('cond.ed'), 'A' => $b('cond.A'), 'P' => $b('cond.P'), 'N' => $b('cond.N'),
                'sisecd' => $s('cond.sisecd'), 'heyacd' => $s('cond.heyacd')],
            $slots,
            $s('inptim'),
            $loginId,
            $now,
        );
        // 現行：書き込みが終われば（書けない行があっても）最新更新日時・最新更新者をこの書き込みにする
        $t = $now->format('YmdHis');

        return response()->json($r + ['mupd' => ['updtim' => (int) $t, 'updcd' => $loginId, 'updnm' => $loginName],
            'lastTime0' => self::fmt($t), 'lastName0' => $loginId . ':' . $loginName]);
    }

    /** @return list<array{taiymd:int,tkbn:string,sisecd:string,heyacd:string}> */
    private function list(Request $request): array
    {
        $v = $request->validate(['list' => ['required', 'array', 'min:1'], 'list.*.taiymd' => ['required', 'integer'], 'list.*.tkbn' => ['required', 'in:A,P,N'],
            'list.*.sisecd' => ['required', 'string', 'max:2'], 'list.*.heyacd' => ['required', 'string', 'max:4']]);

        return array_map(fn ($x) => ['taiymd' => (int) $x['taiymd'], 'tkbn' => (string) $x['tkbn'], 'sisecd' => (string) $x['sisecd'], 'heyacd' => (string) $x['heyacd']], array_values($v['list']));
    }

    /** yyyyMMddHHmmss → yyyy/MM/dd HH:mm:ss */
    private static function fmt(string $t): string
    {
        return substr($t, 0, 4) . '/' . substr($t, 4, 2) . '/' . substr($t, 6, 2) . ' ' . substr($t, 8, 2) . ':' . substr($t, 10, 2) . ':' . substr($t, 12, 2);
    }
}
