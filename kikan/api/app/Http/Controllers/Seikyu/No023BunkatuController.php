<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seikyu;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Seikyu\No023SeikyuJohoRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.23 請求情報の請求分割（現行 FormSeikyuBunkatu）
 *
 *   GET  /api/seikyu/no023/bunkatu-info?seino=2612345-01&yoyano=2612345&seisyu=S
 *        分割の画面を開くときの内容（FuncKinbunSet・FuncUtibunSet・FuncYoyaInfoDisp）
 *   GET  /api/seikyu/no023/bunkatu-kokyaku?kokcd=000123   分割先の顧客情報（KokyakuInfoDisp）
 *   POST /api/seikyu/no023/bunkatu   登録（btnRegist_Click → FuncBunkatuDataRegist → FuncBunkatuDataWrite）
 *
 * 画面の中の計算（金額指定・内訳指定・分割確定）は現行どおり画面側で行い、登録のときに「分割結果」の行を受け取って書く。
 * 現行と変えたところ（確認事項 25）：
 *   ・分割元の明細を更新するとき、現行は夜間と延長の数量を入れ違えて書いていた → 正しく書く
 *   ・分割先の請求者名カナに、現行は請求者名（漢字）を書いていた → カナを書く
 *   ・同じ明細を2回以上に分けたとき、現行は最後の分割の結果だけが残っていた → 前の分割を引いたあとの明細から引く
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
 */
class No023BunkatuController extends Controller
{
    /** 現行の請求種類の名前 → 記号（FuncBunkatuDataRegist） */
    private const SEISYU = ['３割' => '3', '７割' => '7', '市負担' => 'C', '還付' => 'K', '精算' => 'S', '全額' => 'Z'];

    /** 分割結果の金額の列（現行 udtBunkatuResultFields の順） */
    private const KIN = ['kijuns', 'chokas', 'syosis', 'syoencho', 'bihins', 'reis', 'cyusyar', 'sonots', 'ssryo', 'mchosgk', 'kchosgk', 'gokeis'];

    public function __construct(private readonly No023SeikyuJohoRepository $repo)
    {
    }

    public function info(Request $request): JsonResponse
    {
        $v = $request->validate([
            'seino' => ['required', 'string', 'regex:/^\d{7}-\d{1,2}$/'],
            'seisyu' => ['nullable', 'string', 'max:10'],
        ]);
        [$snendo, $srenbn, $seieda] = self::split($v['seino']);
        $s = $this->repo->seikyu($snendo, $srenbn, $seieda);
        if ($s === null) {
            throw new KikanMessageException('請求分割', '請求データがありません', 404);
        }
        $gokei = [];
        foreach (self::KIN as $k) {
            $gokei[$k] = (int) ($s[$k] ?? 0);
        }
        $gokei['mchosgk'] *= -1; // 現行：調整減算額は符号を変えて出す

        // 内訳指定分割の一覧（現行 FuncUnibunDataGridViewSet）
        $meisai = [];
        foreach ($this->repo->printMeisai($v['seino']) as $m) {
            $bisykb = trim((string) ($m['備品諸室区分'] ?? ''));
            $siyoym = (int) str_replace('/', '', (string) ($m['使用日'] ?? '0'));
            $mei1 = (string) ($m['名称１'] ?? '');
            $meisai[] = [
                'recno' => (int) $m['レコード番号'],
                'siyou' => (string) ($m['使用日'] ?? ''),
                'mei1' => $mei1,
                'mei2' => (string) ($m['名称２'] ?? ''),
                'sise' => \App\Services\Seikyu\No023SeikyuPrint::strMerge($mei1, (string) ($m['名称２'] ?? ''), 15),
                'suryo' => (int) ($m['数量'] ?? 0),
                'a' => (int) ($m['午前'] ?? 0),
                'p' => (int) ($m['午後'] ?? 0),
                'n' => (int) ($m['夜間'] ?? 0),
                'e' => (int) ($m['延長'] ?? 0),
                // 現行：ペナルティ区分 9 と「直前割引」は単価 0
                'tanka' => ((string) ($m['ペナルティ区分'] ?? '') === '9' || $mei1 === '直前割引') ? 0 : (int) ($m['単価'] ?? 0),
                'kin' => (int) ($m['金額'] ?? 0),
                'biko' => (string) ($m['備考'] ?? ''),
                'siyokbn' => self::siyokbn($bisykb),
                // 現行 No041：主室（備品諸室区分が空）の明細が別の請求にもあればピンク
                'dup' => $bisykb === '' && $this->repo->bunkatuMeisaiDup($snendo, $srenbn, $seieda, $siyoym, $mei1),
            ];
        }

        // 分割方法（現行 FuncYoyaInfoDisp）：3割・7割・市負担は選べない。前に分割していれば同じ方法に固定
        $seisyu = (string) ($v['seisyu'] ?? '');
        $fixed = null;
        if (in_array($seisyu, ['3', '7', 'C'], true)) {
            $fixed = 'none';
        } else {
            $chk = $this->repo->bunkatuSeikyuChk($snendo, $srenbn, $seisyu);
            if ($chk !== null) {
                $fixed = $this->repo->bunkatuMeisaiAny((int) $chk['snendo'], (int) $chk['srenbn'], (int) $chk['seieda']) ? 'uti' : 'kin';
            }
        }

        return response()->json(['gokei' => $gokei, 'meisai' => $meisai, 'fixed' => $fixed]);
    }

    /** 分割先の顧客情報（現行 KokyakuInfoDisp：見つからなければ空） */
    public function kokyaku(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:10']]);
        $k = $this->repo->bunkatuKokyaku($v['kokcd']);

        return response()->json($k === null ? ['found' => false] : [
            'found' => true,
            'kokpst' => (string) ($k['kokpst'] ?? ''), 'addr1' => (string) ($k['addr1'] ?? ''), 'addr2' => (string) ($k['addr2'] ?? ''),
            'addr3' => (string) ($k['addr3'] ?? ''), 'addr4' => (string) ($k['addr4'] ?? ''),
            'kokkj' => (string) ($k['kokkj'] ?? ''), 'kokkn' => (string) ($k['kokkn'] ?? ''), 'rentel' => (string) ($k['rentel_1'] ?? ''),
        ]);
    }

    /** 登録（現行 FuncBunkatuDataRegist・FuncBunkatuDataWrite） */
    public function store(Request $request): JsonResponse
    {
        $int = ['required', 'integer'];
        $str = ['nullable', 'string', 'max:200'];
        $rules = [
            'seino' => ['required', 'string', 'regex:/^\d{7}-\d{1,2}$/'],
            'seisyuNm' => ['nullable', 'string', 'max:10'],
            'results' => ['required', 'array', 'min:2'],
            'results.*.bunsyu' => ['required', 'in:G,O,K,U'],
            'results.*.bunsei' => $int,
            'results.*.seikyb' => $int,
            'results.*.nouki' => $int,
            'results.*.uti' => ['present', 'array'],
            'results.*.uti.*.recno' => $int,
            'results.*.uti.*.sitei' => ['required', 'in:0,1,2,9'],
            'results.*.uti.*.tanka' => $int,
            'results.*.uti.*.siryo' => $int,
            'results.*.uti.*.biko' => $str,
            'results.*.uti.*.mbiko' => $str,
        ];
        foreach (self::KIN as $k) {
            $rules["results.*.{$k}"] = $int;
        }
        foreach (['kokcd', 'kokpst', 'addr1', 'addr2', 'addr3', 'addr4', 'kokkj', 'kokkn', 'rentel'] as $k) {
            $rules["results.*.{$k}"] = $str;
        }
        foreach (['sryo', 'sryoa', 'sryop', 'sryon', 'sryoe'] as $k) {
            $rules["results.*.uti.*.{$k}"] = $int;
        }
        $v = $request->validate($rules);

        [$snendo, $srenbn, $seieda] = self::split($v['seino']);
        $ymd = (int) now()->format('Ymd');
        $seisyu = self::SEISYU[(string) ($v['seisyuNm'] ?? '')] ?? '';

        $moto = null;
        $kids = [];
        foreach ($v['results'] as $r) {
            if ($r['bunsyu'] === 'O') {
                $moto = $r;
            } elseif ($r['bunsyu'] === 'K' || $r['bunsyu'] === 'U') {
                $kids[] = $r;
            }
        }
        if ($moto === null || $kids === []) {
            throw new KikanMessageException('分割請求', '分割指定されておりません。', 422);
        }

        $this->repo->tx(DbException::UPDATE, function () use ($snendo, $srenbn, $seieda, $ymd, $seisyu, $moto, $kids) {
            $o = $this->repo->seikyuForUpdate($snendo, $srenbn, $seieda);
            if ($o === null) {
                throw new KikanMessageException('分割請求', '分割請求登録中にエラーが発生し登録できませんでした。', 409);
            }
            if ($this->repo->kyotu($snendo, $srenbn) === null) {
                throw new KikanMessageException('分割請求', '分割請求登録中にエラーが発生し登録できませんでした。', 409);
            }
            // 現行：請求と請求履歴の枝番の最大＋1 から順に付ける
            $eda = $this->repo->maxEda($snendo, $srenbn) + 1;

            // 分割先の請求（現行 InsertSeikyuTrn）
            $kidEda = [];
            foreach ($kids as $i => $r) {
                $kidEda[$i] = $eda;
                $kin = [];
                foreach (self::KIN as $k) {
                    $kin[$k] = (int) $r[$k];
                }
                $kin['mchosgk'] *= -1;
                $this->repo->seikyuInsert(No023AzukinController::seikyuRow($kin + [
                    'snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $eda, 'seisyu' => $seisyu,
                    'seikbn' => 0, 'bunkbn' => 1, 'bngrp' => 1, 'bunkok' => self::s($r['kokcd'] ?? null),
                    'seikj' => self::s($r['kokkj'] ?? null), 'seikn' => self::s($r['kokkn'] ?? null), 'seipst' => self::s($r['kokpst'] ?? null),
                    'addr1' => self::s($r['addr1'] ?? null), 'addr2' => self::s($r['addr2'] ?? null), 'addr3' => self::s($r['addr3'] ?? null),
                    'addr4' => self::s($r['addr4'] ?? null), 'seitel' => self::s($r['rentel'] ?? null),
                    'sisetr' => $kin['kijuns'] + $kin['chokas'], 'syosir' => $kin['syosis'] + $kin['syoencho'],
                    'bihinr' => $kin['bihins'], 'reir' => $kin['reis'], 'sonotr' => $kin['sonots'], 'gokeir' => $kin['gokeis'],
                    'seikyb' => (int) $r['seikyb'], 'nouki' => (int) $r['nouki'], 'entymd' => $ymd, 'rewymd' => $ymd,
                ]));
                $eda++;
            }

            // 予約共通（請求分割 = 1、請求最大枝番）
            $this->repo->bunkatuKyotuUpdate($snendo, $srenbn, $eda - 1, $ymd);

            // 分割元（分割1）の請求
            $p = ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'bunsei' => (int) $moto['bunsei'], 'rewymd' => $ymd];
            foreach (self::KIN as $k) {
                $p[$k] = (int) $moto[$k];
            }
            $p['mchosgk'] *= -1;
            $this->repo->bunkatuSeikyuUpdateMoto($p);

            // 請求明細（内訳指定分割の行）
            foreach ($kids as $i => $r) {
                if ($r['bunsyu'] !== 'U') {
                    continue;
                }
                foreach (array_values($r['uti']) as $j => $u) {
                    $this->meisai($snendo, $srenbn, $seieda, $kidEda[$i], $j + 1, $u, $ymd);
                }
            }
        });

        return response()->json(['messages' => [['title' => '分割請求', 'message' => '分割請求登録を正常に行いました。']]]);
    }

    /**
     * 内訳指定分割の1行：分割元の明細を減らす（または消す）、分割先の明細を足す
     *
     * @param  array<string, mixed>  $u
     */
    private function meisai(int $snendo, int $srenbn, int $seieda, int $saki, int $recno, array $u, int $ymd): void
    {
        $m = $this->repo->bunkatuMeisaiRead($snendo, $srenbn, $seieda, (int) $u['recno']);
        if ($m === null) {
            throw new KikanMessageException('分割請求', '分割請求登録中にエラーが発生し登録できませんでした。', 409);
        }
        $su = ['suryo' => (int) $u['sryo'], 'suryoa' => (int) $u['sryoa'], 'suryop' => (int) $u['sryop'], 'suryon' => (int) $u['sryon'], 'suryoe' => (int) $u['sryoe']];
        $key = ['snendo' => $snendo, 'srenbn' => $srenbn, 'seieda' => $seieda, 'recno' => (int) $u['recno']];
        $sakiRow = $m;
        $sakiRow['seieda'] = $saki;
        $sakiRow['recno'] = $recno;
        $sakiRow['siryo'] = (int) $u['siryo'];
        $sakiRow['entymd'] = $ymd;

        switch ((string) $u['sitei']) {
            case '1': // 数量変更
                $mo = ['suryo' => (int) $m['suryo'] - $su['suryo']];
                if ($su['suryoa'] === 0 && $su['suryop'] === 0 && $su['suryon'] === 0 && $su['suryoe'] === 0) {
                    $mo += ['suryoa' => 0, 'suryop' => 0, 'suryon' => 0, 'suryoe' => 0]; // 現行：全数を分けたときは時間帯を 0
                } else {
                    foreach (['suryoa', 'suryop', 'suryon', 'suryoe'] as $k) {
                        $mo[$k] = (int) $m[$k] - ($su[$k] > 0 ? $su[$k] : 0);
                    }
                }
                $mo += ['tanka' => (int) $m['tanka'], 'siryo' => $mo['suryo'] * (int) $u['tanka'], 'biko' => self::s($u['mbiko'] ?? null)];
                $this->repo->bunkatuMeisaiUpdate($mo + $key);
                $sakiRow = array_merge($sakiRow, $su, ['biko' => self::s($u['biko'] ?? null)]);
                break;
            case '2': // 金額変更
                $mo = ['suryo' => 0, 'suryoa' => 0, 'suryop' => 0, 'suryon' => 0, 'suryoe' => 0, 'tanka' => 0,
                    'siryo' => (int) $m['siryo'] - (int) $u['siryo'], 'biko' => self::s($u['mbiko'] ?? null)];
                $this->repo->bunkatuMeisaiUpdate($mo + $key);
                $sakiRow = array_merge($sakiRow, ['suryo' => 0, 'suryoa' => 0, 'suryop' => 0, 'suryon' => 0, 'suryoe' => 0, 'tanka' => 0,
                    'biko' => self::s($u['biko'] ?? null)]);
                break;
            case '9': // 削除（分割元の金額が 0）
                $this->repo->bunkatuMeisaiDeleteRec($snendo, $srenbn, $seieda, (int) $u['recno']);
                $sakiRow = array_merge($sakiRow, $su); // 備考は元のまま（現行どおり）
                break;
            default:
                return;
        }
        $cols = ['snendo', 'srenbn', 'seieda', 'recno', 'siyoym', 'mei1', 'mei2', 'suryo', 'tani', 'tanka', 'siryo', 'biko', 'sisecd', 'heyacd',
            'bisykb', 'hsiscd', 'hheycd', 'entymd', 'penkbn', 'suryoa', 'suryop', 'suryon', 'suryoe'];
        $this->repo->meisaiInsert(array_intersect_key($sakiRow, array_flip($cols)));
    }

    /** 現行 FuncSiyokbnGet：備品諸室区分 → 使用区分（列の位置） */
    private static function siyokbn(string $bisykb): int
    {
        return match ($bisykb) {
            '' => 0, '3' => 1, '9' => 2, '4' => 3, '1' => 4, '2' => 5, '7' => 6, '5' => 7, '6' => 8,
            'A', 'B', 'C', 'D' => 9, 'E', 'F', 'G', 'H' => 10, default => -1,
        };
    }

    /** @return array{0:int,1:int,2:int} 請求番号「2612345-01」→ 年度・連番・枝番 */
    private static function split(string $seino): array
    {
        [$no, $eda] = explode('-', $seino);

        return [(int) substr($no, 0, 2), (int) substr($no, 2), (int) $eda];
    }

    /** 現行 FuncOtoS：前後の空白を取る */
    private static function s(mixed $v): string
    {
        return trim((string) ($v ?? ''));
    }
}
