<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No009SSInputRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.9 サポートサービス入力（現行 Act.SS.Input の FormSSInput。施設予約・見積のみ登録の「サポートサービス入力」から開く）
 *
 *   GET  /api/yoyaku/no009/init      予約・サポートの一覧・コンボ（現行 frmMain_Load：read_Master・InitComboBox・ReadYoyaku）
 *   GET  /api/yoyaku/no009/heya      提供場所（施設）
 *   GET  /api/yoyaku/no009/syubetu   種別（メニュー＝大分類）
 *   GET  /api/yoyaku/no009/service   サービス名（大分類・中分類）
 *   GET  /api/yoyaku/no009/bihin     サービスを選んだとき（単価・手数料率・提携企業・締切日数。提供日で単価を決める）
 *   GET  /api/yoyaku/no009/kokyaku   顧客の読込
 *   GET  /api/yoyaku/no009/post      郵便番号
 *   POST /api/yoyaku/no009/touroku   登録/更新（追加・直した・取り消した行と、予約共通のサポート料・合計）
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
 */
class No009SSInputController extends Controller
{
    private const TITLE = '登録・更新';

    /** f_supports の文字の列の長さ（現行は長いと DB のエラーで止まる。Web版は先に止める） */
    private const LEN = [
        'kokcd' => ['顧客コード', 6], 'kokkj' => ['団体名', 60], 'kokkn' => ['団体名カナ', 80], 'kokpst' => ['郵便番号', 10],
        'addr1' => ['県', 8], 'addr2' => ['市区', 10], 'addr3' => ['町村番地', 42], 'addr4' => ['方書', 40],
        'renkj' => ['担当者名', 20], 'renkn' => ['担当者名カナ', 20], 'rentel' => ['TEL', 13], 'renfax' => ['FAX', 13],
        'renkei' => ['携帯', 13], 'mail1' => ['メールアドレス', 60], 'rhsiscd' => ['利用エリア', 2], 'cdsvn' => ['サービス', 6],
        'tkigyo' => ['提携企業', 60], 'hsiscd' => ['提供施設', 2], 'hheycd' => ['提供場所', 4],
    ];

    public function __construct(private readonly No009SSInputRepository $repo)
    {
    }

    /** 予約番号（7 桁）を年度・連番に（現行 ReadYoyaku：4 桁より短いと読まない） */
    private static function key(string $yoyano): ?array
    {
        $v = trim($yoyano);
        if (strlen($v) < 4 || ! ctype_digit($v)) {
            return null;
        }
        $n = (int) $v;

        return [intdiv($n, 100000), $n % 100000];
    }

    /** 提供日の単価・手数料率（現行 cmbService_TextChanged・Read_Oguti の入れ子の If。空は 0） */
    private static function byDate(array $b, int $teikyo, string $val, string $day): int
    {
        $d = fn (int $i) => (int) ($b[$day . $i] ?? 0);
        $v = fn (int $i) => (int) ($b[$val . $i] ?? 0);
        if ($teikyo >= $d(1)) {
            if ($teikyo >= $d(2)) {
                if ($teikyo >= $d(3)) {
                    return $teikyo >= $d(4) ? $v(4) : $v(3);
                }

                return $v(2);
            }

            return $v(1);
        }

        return $v(1);
    }

    /** @return array<string, int> 締切日数・大口・手数料率（現行 Read_Oguti） */
    private function oguti(string $cdsvn, int $teikyo): array
    {
        $b = $this->repo->bihin($cdsvn);
        if ($b === null) {
            return ['mousim' => 0, 'hensim' => 0, 'mousimo' => 0, 'hensimo' => 0, 'oline' => 0, 'tesuritu' => 0];
        }

        return [
            'mousim' => (int) ($b['mousim'] ?? 0), 'hensim' => (int) ($b['hensim'] ?? 0), 'mousimo' => (int) ($b['mousimo'] ?? 0),
            'hensimo' => (int) ($b['hensimo'] ?? 0), 'oline' => (int) ($b['oline'] ?? 0), 'tesuritu' => self::byDate($b, $teikyo, 'tsiyou', 'ttekib'),
        ];
    }

    /** @param list<array<string, mixed>> $list */
    private static function items(array $list, string $cd, string $name): array
    {
        return array_map(fn ($r) => ['cd' => (string) $r[$cd], 'name' => (string) ($r[$name] ?? '')], $list);
    }

    public function init(Request $request): JsonResponse
    {
        $tkigyo = self::items($this->repo->codes('TKIGYO'), 'cd', 'nihong');
        $combos = [
            'shisetu' => self::items($this->repo->shisetuCombo(), 'sisecd', 'sisenm'),
            // 現行 MenuCmbInit：先頭の 2 行
            'menu'    => array_slice(self::items($this->repo->menuCombo(), 'cd', 'nihong'), 0, 2),
            'hbiko'   => array_map(fn ($r) => (string) $r['nihong'], $this->repo->codes('SHBIKO')),
            'kbiko'   => array_map(fn ($r) => (string) $r['nihong'], $this->repo->codes('SKBIKO')),
            'tkigyo'  => $tkigyo,
            'kaskbn'  => $this->repo->kaskbn(),
        ];
        $key = self::key((string) $request->query('yoyano', ''));
        $k = $key === null ? null : $this->repo->yoyaku($key[0], $key[1]);
        if ($k === null) {
            // 現行：予約が見つからなければ何も出さない
            return response()->json(['found' => false, 'combos' => $combos]);
        }
        $staymd = (int) $k['staymd'];
        $tkName = function (string $cd) use ($tkigyo): string {
            $n = '';
            foreach ($tkigyo as $t) {
                if ($t['cd'] === $cd) {
                    $n = $t['name'];
                }
            }

            return $n;
        };
        $rows = [];
        foreach ($this->repo->supports($key[0], $key[1]) as $r) {
            $s = fn (string $c) => (string) ($r[$c] ?? '');
            $i = fn (string $c) => (int) ($r[$c] ?? 0);
            $cdsvn = $s('cdsvn');
            // 現行 Read_Oguti：手数料率は画面の提供日（開いたときは利用開始日）で決める
            $rows[] = [
                'flag' => 0, 'suppno' => $i('suppno'), 'kokcd' => $s('kokcd'), 'kokkj' => $s('kokkj'), 'kokkn' => $s('kokkn'), 'kokpst' => $s('kokpst'),
                'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'),
                'renkj' => $s('renkj'), 'renkn' => $s('renkn'), 'rentel' => $s('rentel'), 'renfax' => $s('renfax'), 'renkei' => $s('renkei'),
                'mail1' => $s('mail1'), 'rhsiscd' => $s('rhsiscd'), 'tsymd' => $i('tsymd'), 'tstime' => $i('tstime'),
                'kstime' => $i('kstime'), 'ketime' => $i('ketime'), 'moymd' => $i('moymd'), 'heymd' => $i('heymd'),
                'cdsvn' => $cdsvn, 'svnm' => $this->repo->codeName($cdsvn), 'tanka' => $i('tanka'), 'suryo' => $i('suryo'),
                'servgk' => $i('servgk'), 'tesugk' => $i('tesugk'), 'tkigyo' => $s('tkigyo'), 'tkigyonm' => $tkName($s('tkigyo')),
                'hsiscd' => $s('hsiscd'), 'sisenm' => $this->repo->shisetuName($s('hsiscd')), 'hheycd' => $s('hheycd'),
                'heyanm' => $this->repo->heyaName($s('hsiscd'), $s('hheycd')), 'biko' => $s('biko'), 'kakbiko' => $s('kakbiko'),
                'torflg' => $i('torflg'), 'hacyuno' => $s('hacyuno'),
            ] + $this->oguti($cdsvn, $staymd);
        }
        $ks = fn (string $c) => (string) ($k[$c] ?? '');

        return response()->json([
            'found'  => true,
            'combos' => $combos,
            'yoyaku' => [
                'yoyano' => sprintf('%07d', $key[0] * 100000 + $key[1]), 'kokkj' => $ks('kokkj'), 'moyonm' => $ks('moyonm'),
                'staymd' => $staymd, 'endymd' => (int) $k['endymd'], 'kokcd' => $ks('kokcd'), 'kokkn' => $ks('kokkn'),
                'renkj' => $ks('renkj'), 'renkn' => $ks('renkn'), 'rentel' => $ks('rentel'), 'renkei' => $ks('renkei'), 'renfax' => $ks('renfax'),
                'mail1' => $ks('mail1'), 'kokpst' => $ks('kokpst'), 'addr1' => $ks('addr1'), 'addr2' => $ks('addr2'), 'addr3' => $ks('addr3'),
                'addr4' => $ks('addr4'), 'gyocd' => (int) ($k['gyocd'] ?? 0), 'mitu' => $ks('dankai') === 'M', 'ssryo' => (int) ($k['ssryo'] ?? 0),
            ],
            'rows' => $rows,
        ]);
    }

    public function heya(Request $request): JsonResponse
    {
        return response()->json(['list' => self::items($this->repo->heyaCombo((string) $request->query('sisecd', '')), 'heyacd', 'heyanm')]);
    }

    /** 種別（現行 cmbSyuInit2：貸出できる品が無い中分類と、名前が「*」で始まるものは出さない。同じ中分類は 1 つ） */
    public function syubetu(Request $request): JsonResponse
    {
        $dai = substr((string) $request->query('dai', ''), 0, 2);
        $list = [];
        $old = '';
        foreach ($this->repo->syubetuCombo($dai) as $r) {
            $chu = substr((string) $r['cd'], 2, 2);
            $nm = (string) $r['nihong'];
            if ($r['ok'] && $old !== $chu && ! str_starts_with($nm, '*')) {
                $list[] = ['cd' => $chu, 'name' => $nm];
                $old = $chu;
            }
        }

        return response()->json(['list' => $list]);
    }

    public function service(Request $request): JsonResponse
    {
        $dai = substr((string) $request->query('dai', ''), 0, 2);
        $chu = substr((string) $request->query('chu', ''), 0, 2);

        return response()->json(['list' => self::items($this->repo->serviceCombo($dai, $chu), 'cd', 'nihong')]);
    }

    /**
     * サービスを選んだとき・コードを打ったとき（現行 cmbService_TextChanged）
     *   提供不可（kaskbn = 1）は kaskbn。大分類 89・90 で品があれば、提供日の単価・手数料率・提携企業・締切日数
     */
    public function bihin(Request $request): JsonResponse
    {
        $cd = (string) $request->query('cd', '');
        $teikyo = (int) $request->query('teikyo', 0);
        if (in_array($cd, $this->repo->kaskbn(), true)) {
            return response()->json(['kaskbn' => true]);
        }
        $b = in_array(substr($cd, 0, 2), ['89', '90'], true) ? $this->repo->bihin($cd) : null;
        if ($b === null) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true, 'cd' => substr($cd, 0, 6), 'kikanm' => (string) ($b['kikanm'] ?? ''), 'tkigyo' => (string) ($b['tkigyo'] ?? ''),
            'tanka' => self::byDate($b, $teikyo, 'siyou', 'tekib'),
        ] + $this->oguti(substr($cd, 0, 6), $teikyo));
    }

    /** 顧客の読込（現行 ReadKokyaku：見つからなければ何もしない） */
    public function kokyaku(Request $request): JsonResponse
    {
        $k = $this->repo->kokyaku((string) $request->query('kokcd', ''));
        if ($k === null) {
            return response()->json(['found' => false]);
        }
        $s = fn (string $c) => (string) ($k[$c] ?? '');

        return response()->json([
            'found' => true, 'kokkj' => $s('kokkj'), 'kokkn' => $s('kokkn'), 'renkj' => $s('daikj'), 'renkn' => $s('daikn'), 'kokpst' => $s('kokpst'),
            'addr1' => $s('addr1'), 'addr2' => $s('addr2'), 'addr3' => $s('addr3'), 'addr4' => $s('addr4'), 'rentel' => $s('rentel_1'),
            'renfax' => $s('renfax_1'), 'renkei' => $s('renkei_1'), 'mail1' => $s('mail1_1'), 'gyocd' => trim($s('gyocd')),
        ]);
    }

    /** 郵便番号（現行 txtZipNum_TextChanged：7 文字以上でハイフンを取って引く。無ければ何もしない） */
    public function post(Request $request): JsonResponse
    {
        $p = $this->repo->post(str_replace('-', '', (string) $request->query('zip', '')));

        return response()->json($p === null ? ['found' => false] : ['found' => true, 'addr1' => (string) $p['adrkj1'], 'addr2' => (string) $p['adrkj2'], 'addr3' => (string) $p['adrkj3']]);
    }

    /** 登録/更新（現行 btnToroku_Click） */
    public function touroku(Request $request): JsonResponse
    {
        $key = self::key((string) $request->input('yoyano', ''));
        $k = $key === null ? null : $this->repo->yoyaku($key[0], $key[1]);
        if ($k === null) {
            throw new KikanMessageException(self::TITLE, '予約情報が見つかりませんでした。');
        }
        $rows = [];
        foreach ((array) $request->input('rows', []) as $r) {
            if (! is_array($r) || ! in_array((int) ($r['flag'] ?? 0), [1, 2], true)) {
                continue;
            }
            $row = ['flag' => (int) $r['flag'], 'suppno' => (int) ($r['suppno'] ?? 0)];
            foreach (array_merge(array_keys(self::LEN), ['biko', 'kakbiko']) as $c) {
                // 現行 ClipCHG：備考の改行は CRLF にそろえる
                $v = (string) ($r[$c] ?? '');
                $row[$c] = in_array($c, ['biko', 'kakbiko'], true) ? str_replace("\n", "\r\n", str_replace("\r\n", "\n", $v)) : $v;
            }
            foreach (self::LEN as $c => [$label, $max]) {
                if (mb_strlen($row[$c]) > $max) {
                    throw new KikanMessageException(self::TITLE, "{$label}は{$max}文字以内で入力してください。");
                }
            }
            foreach (['tsymd', 'tstime', 'kstime', 'ketime', 'moymd', 'heymd', 'tanka', 'suryo', 'servgk', 'tesugk', 'torflg'] as $c) {
                $row[$c] = (int) str_replace(',', '', (string) ($r[$c] ?? '0'));
            }
            $rows[] = $row;
        }
        $res = $this->repo->touroku($key[0], $key[1], $rows, ((string) $k['dankai']) === 'M' ? 1 : 0, (int) ($k['gyocd'] ?? 0) === 12, (int) date('Ymd'));

        return response()->json(['message' => '登録しました。'] + $res);
    }
}
