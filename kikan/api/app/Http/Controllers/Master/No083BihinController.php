<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No083BihinRepository;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * No.83 備品マスタ メンテナンス（現行 マスターメンテナンス/bihinKtMst の frmMain・frmBunrui・frmUchiwake）
 *
 *   GET  /api/master/no083/combos            所有種別・大分類・中分類・備品種別・備品区分・貸出単位・施設（pass は返さない）
 *   GET  /api/master/no083/heya?sisecd=       部屋
 *   POST /api/master/no083/search            検索（使用場所・備品区分・備品名称・現行単価・コード・貸出／管理／全部）
 *   PUT  /api/master/no083/name              備品名称・カナの更新（m_code BIHSYB）
 *   POST /api/master/no083/bunrui            備品分類/名称新規登録（DAIBUN・DAICHU・BIHSYB）
 *   POST /api/master/no083/write             登録/更新（追加・更新した管理情報をまとめて）
 *   POST /api/master/no083/delete            削除（備品共通とセット内訳）
 *   GET  /api/master/no083/uchiwake          セット内訳
 *   POST /api/master/no083/uchiwake          セット内訳の登録/更新・内訳全削除
 *   POST /api/master/no083/excel             一覧表Excel（テンプレート 備品マスタ一覧表.xlsx）
 *
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No083BihinController extends Controller
{
    /** 現行 _DT2～_DT4（追加で適用開始日が 0 のときに入れる日） */
    private const DT = [2 => 21991229, 3 => 21991230, 4 => 21991231];

    public function __construct(
        private readonly No083BihinRepository $repo,
        private readonly ReportService $report,
    ) {
    }

    public function combos(): JsonResponse
    {
        $codes = fn (string $k) => array_map(static fn ($r) => ['cd' => (string) $r['cd'], 'nm' => (string) ($r['nihong'] ?? ''), 'kn' => (string) ($r['eisukn'] ?? '')], $this->repo->codes($k));

        return response()->json([
            'syosyb' => $codes('SYOSYB'), 'daibun' => $codes('DAIBUN'), 'daichu' => $codes('DAICHU'), 'bihsyb' => $codes('BIHSYB'),
            'bihkbn' => $codes('BIHKBN'), 'tani' => $codes('TANI'),
            'shisetu' => array_map(static fn ($r) => ['cd' => (string) $r['sisecd'], 'nm' => (string) ($r['sisenm'] ?? '')], $this->repo->shisetu()),
        ]);
    }

    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2']]);

        return response()->json(['rows' => array_map(static fn ($r) => ['cd' => (string) $r['heyacd'], 'nm' => (string) ($r['heyanm'] ?? '')], $this->repo->heya($v['sisecd']))]);
    }

    public function search(Request $request): JsonResponse
    {
        $f = $this->filter($request);
        $kaskbn = match ($request->input('kaskbn', 'ok')) {
            'all' => -1,
            'ng' => 1,
            default => 0,
        };
        $rows = $this->repo->search($f, $kaskbn);

        // 現行 bihinKyotuTankaCheck：現行単価を入れたら、今日の使用料（適用開始日が今日以前で 2100年より前の最後のもの）が同じ行だけ
        $tanka = trim((string) $request->input('tanka', ''));
        if ($tanka !== '') {
            $ymd = (int) date('Ymd');
            $t = No080HeyaController::stoI($tanka);
            $rows = array_values(array_filter($rows, static function ($r) use ($ymd, $t) {
                $siyou = -1;
                foreach ([1, 2, 3, 4] as $n) {
                    $tk = (int) $r["tekib{$n}"];
                    if ($tk <= $ymd && $tk < 21000000) {
                        $siyou = (int) $r["siyou{$n}"];
                    }
                }

                return $siyou >= 0 && $siyou === $t;
            }));
        }

        return response()->json(['rows' => $rows]);
    }

    public function updateName(Request $request): JsonResponse
    {
        $v = $request->validate(['cd' => ['required', 'string', 'size:6'], 'nihong' => ['nullable', 'string', 'max:40'], 'eisukn' => ['nullable', 'string', 'max:20']]);
        try {
            // 現行 updateData：件数は見ない
            $this->repo->updateName($v['cd'], trim((string) ($v['nihong'] ?? '')), trim((string) ($v['eisukn'] ?? '')), (int) date('Ymd'));
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return response()->json(['messages' => [['title' => '更新', 'message' => '備品名称および備品名カナを更新できませんでした。']], 'ok' => false]);
        }

        return response()->json(['messages' => [['title' => '更新', 'message' => '備品名称および備品名カナを更新しました。']], 'ok' => true]);
    }

    /** 現行 frmBunrui.m_codeAddnew：新しい大分類・中分類・名称を順に追加する（1つずつ。失敗したらそこで止める） */
    public function bunrui(Request $request): JsonResponse
    {
        $v = $request->validate([
            'daibun' => ['nullable', 'string', 'max:2'], 'chubun' => ['nullable', 'string', 'max:2'], 'syobun' => ['nullable', 'string', 'max:2'],
            'newDaibun' => ['boolean'], 'newChubun' => ['boolean'], 'newSyobun' => ['boolean'],
            'dainm' => ['nullable', 'string'], 'daikn' => ['nullable', 'string'], 'chunm' => ['nullable', 'string'], 'chukn' => ['nullable', 'string'],
            'syonm' => ['nullable', 'string'], 'syokn' => ['nullable', 'string'],
        ]);
        $s = static fn (string $k): string => trim((string) ($v[$k] ?? ''));
        $ymd = (int) date('Ymd');
        $plan = [
            ['newDaibun', 'daibun', ['cdsyu' => 'DAIBUN', 'cd' => $s('daibun'), 'cdsynm' => '備品種別（大分類）', 'nihong' => $s('dainm'), 'eisukn' => $s('daikn')]],
            ['newChubun', 'daichu', ['cdsyu' => 'DAICHU', 'cd' => $s('daibun') . $s('chubun'), 'cdsynm' => '備品種別（大中分類）', 'nihong' => $s('chunm'), 'eisukn' => $s('chukn')]],
            ['newSyobun', 'bihsyb', ['cdsyu' => 'BIHSYB', 'cd' => $s('daibun') . $s('chubun') . $s('syobun'), 'cdsynm' => '備品種別', 'nihong' => $s('syonm'), 'eisukn' => $s('syokn')]],
        ];
        $added = [];
        $ok = true;
        foreach ($plan as [$flag, $name, $row]) {
            if (! ($v[$flag] ?? false)) {
                continue;
            }
            try {
                $this->repo->insertCode($row, $ymd);
                $added[$name] = ['cd' => $row['cd'], 'nm' => $row['nihong'], 'kn' => $row['eisukn']];
            } catch (WriteDisabledException $e) {
                throw $e;
            } catch (DbException) {
                $ok = false;
                break;
            }
        }

        return response()->json([
            'messages' => [['title' => '登録', 'message' => $ok ? '正常に登録しました。' : 'エラーにより登録できませんでした。']],
            'ok' => $ok,
            'added' => (object) $added,
        ]);
    }

    /**
     * 登録/更新（現行 bihinWrite）
     *
     * 現行は書き込みに失敗してロールバックしても「備品情報の登録/更新を行いました。」と出ていた。
     * Web版は失敗したら、現行にある「…エラーにより行えませんでした。」を出す（確認事項 12）。
     * 更新の適用開始日は、現行は画面に出ている日付を全部の行に書いていた。Web版は行ごとの値を書く（確認事項 14）。
     */
    public function write(Request $request): JsonResponse
    {
        $v = $request->validate(['recs' => ['present', 'array']]);
        $ymd = (int) date('Ymd');
        $recs = [];
        foreach ((array) $v['recs'] as $r) {
            $status = (int) ($r['status'] ?? 0);
            if ($status !== 1 && $status !== 2) {
                continue;
            }
            $row = $this->key((array) $r);
            foreach (No083BihinRepository::VALUES as $c) {
                $row[$c] = in_array($c, ['kikanm', 'ssicd1', 'huzoku', 'bihfki'], true) ? (string) ($r[$c] ?? '') : (int) ($r[$c] ?? 0);
            }
            if ($status === 1) {
                // 現行：適用開始日が 0 なら 今日・2199/12/29・2199/12/30・2199/12/31
                $row['tekib1'] = $row['tekib1'] === 0 ? $ymd : $row['tekib1'];
                foreach (self::DT as $n => $d) {
                    $row["tekib{$n}"] = $row["tekib{$n}"] === 0 ? $d : $row["tekib{$n}"];
                }
            } else {
                $row['rewymd'] = $ymd; // 現行：更新は最終更新日を今日にする
            }
            $recs[] = ['status' => $status, 'row' => $row];
        }

        try {
            $this->repo->write($recs);
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return response()->json(['messages' => [['title' => '登録/更新', 'message' => '備品情報の登録/更新がエラーにより行えませんでした。']], 'ok' => false]);
        }

        return response()->json(['messages' => [['title' => '登録/更新', 'message' => '備品情報の登録/更新を行いました。']], 'ok' => true, 'rewymd' => $ymd]);
    }

    /** 削除（現行 bihinDelete。結果のメッセージは出さない） */
    public function delete(Request $request): JsonResponse
    {
        $key = $this->key((array) $request->input('key', []));
        try {
            $this->repo->delete($key);
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return response()->json(['messages' => [], 'ok' => false]);
        }

        return response()->json(['messages' => [], 'ok' => true]);
    }

    public function uchiwake(Request $request): JsonResponse
    {
        return response()->json(['rows' => $this->repo->uchiwake($this->setKey($request))]);
    }

    /**
     * セット内訳の登録/更新・内訳全削除（現行 frmUchiwake.bihinUchiwakeMstWrite）
     *
     * 行の状態（0 そのまま・1 追加・2 変更）と削除の印から、現行と同じく 追加・更新・削除を決める。
     * ただし「追加した行を行削除した」ときは追加しない（現行は追加していた。確認事項 13）。
     * 画面の表示（「01 名称」など）から現行と同じ位置の文字を取り出して書く。取り出せないときは失敗にする（現行は例外でロールバック）。
     */
    public function writeUchiwake(Request $request): JsonResponse
    {
        $set = $this->setKey($request);
        $all = $request->input('mode') === 'deleteAll';
        $title = $all ? '削除' : '登録/更新';
        $rows = [];
        try {
            foreach ((array) $request->input('rows', []) as $r) {
                $status = (int) ($r['status'] ?? 0);
                $del = (int) ($r['del'] ?? 0);
                $flag = match (true) {
                    $status === 1 => $del === 0 ? 'add' : 'none',
                    $status === 2 => $del === 0 ? 'update' : 'delete',
                    default => $del === 1 ? 'delete' : 'none',
                };
                if ($flag === 'none') {
                    continue;
                }
                $rows[] = ['flag' => $flag, 'row' => $flag === 'delete' ? ['redno' => (string) ($r['redno'] ?? '')] : $this->uchiwakeRow((array) $r)];
            }
            $this->repo->writeUchiwake($set, $rows);
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException|RuntimeException) {
            return response()->json(['messages' => [['title' => $title, 'message' => $all ? 'セット備品の削除がエラーにより行えませんでした。' : 'セット備品の登録/更新がエラーにより行えませんでした。']], 'ok' => false]);
        }

        return response()->json(['messages' => [['title' => $title, 'message' => $all ? 'セット備品の削除を行いました。' : 'セット備品の登録/更新を行いました。']], 'ok' => true]);
    }

    public function excel(Request $request): StreamedResponse
    {
        // 全件で 100 ページ（シート）ほどになり、既定のメモリ（512MB）に近いため、この出力だけ広げる
        ini_set('memory_limit', '1024M');
        $rows = $this->repo->excel($this->filter($request));
        if ($rows === []) {
            throw new KikanMessageException('備品マスタ一覧', '該当データがありません');
        }
        $now = new \DateTimeImmutable('now');
        $rows = array_map(static fn ($r) => $r + ['作成日' => $now], $rows);

        return $this->report->xlsxResponse($this->report->fill(resource_path('templates/Master/備品マスタ一覧表.xlsx'), $rows), '備品マスタ一覧表');
    }

    /**
     * 検索の条件（現行 bihinKyotuMstRead）
     *
     * @return array{ssicd1: string, bihkbn: int, nihong: string, code: string}
     */
    private function filter(Request $request): array
    {
        $code = trim((string) $request->input('code', ''));

        return [
            'ssicd1' => (string) $request->input('ssicd1', ''),          // 「** 全使用場所」・未選択は ''
            'bihkbn' => (int) $request->input('bihkbn', -1),            // 「* 全て」・未選択は -1
            'nihong' => trim((string) $request->input('nihong', '')),
            // 現行：OtoI(コード).ToString("D6") の先頭6文字
            'code' => $code === '' ? '' : substr(sprintf('%06d', No080HeyaController::stoI($code)), 0, 6),
        ];
    }

    /** @return array<string, int|string> */
    private function key(array $r): array
    {
        return [
            'syosyb' => (int) ($r['syosyb'] ?? 0), 'daibun' => (string) ($r['daibun'] ?? ''), 'chubun' => (string) ($r['chubun'] ?? ''),
            'syobun' => (string) ($r['syobun'] ?? ''), 'kikacd' => (int) ($r['kikacd'] ?? 0), 'hsiscd' => (string) ($r['hsiscd'] ?? ''), 'hheycd' => (string) ($r['hheycd'] ?? ''),
        ];
    }

    /** @return array<string, int|string> */
    private function setKey(Request $request): array
    {
        $k = (array) $request->input('set', $request->query());

        return [
            'setsyu' => (int) ($k['setsyu'] ?? 0), 'setdai' => (string) ($k['setdai'] ?? ''), 'setchu' => (string) ($k['setchu'] ?? ''), 'setsyo' => (string) ($k['setsyo'] ?? ''),
            'setkik' => (int) ($k['setkik'] ?? 0), 'setsis' => (string) ($k['setsis'] ?? ''), 'sethey' => (string) ($k['sethey'] ?? ''),
        ];
    }

    /** セット内訳の1行（画面の表示から、現行と同じ位置の文字を取り出す） */
    private function uchiwakeRow(array $r): array
    {
        $part = static function (string $s, int $from, int $len): string {
            if (mb_strlen($s) < $from + $len) {
                throw new RuntimeException('セット内訳の値が足りない'); // 現行：Substring の例外でロールバック
            }

            return mb_substr($s, $from, $len);
        };
        // 現行 HtoI：2199/12/31 は 0 にする
        $ymd = static function (string $d): int {
            $n = (int) str_replace('/', '', $d);

            return $n === 21991231 ? 0 : $n;
        };

        return [
            'syosyb' => $part((string) ($r['syosyb'] ?? ''), 0, 1),
            'daibun' => $part((string) ($r['daibun'] ?? ''), 0, 2),
            'chubun' => $part((string) ($r['chubun'] ?? ''), 2, 2),
            'syobun' => $part((string) ($r['syobun'] ?? ''), 4, 2),
            'kikacd' => (string) ($r['kikacd'] ?? ''),
            'hsiscd' => $part((string) ($r['hsiscd'] ?? ''), 0, 2),
            'hheycd' => $part((string) ($r['hheycd'] ?? ''), 0, 4),
            'kosu' => (string) ($r['kosu'] ?? ''),
            'redno' => (string) ($r['redno'] ?? ''),
            'entymd' => $ymd((string) ($r['entymd'] ?? '')),
            'rewymd' => $ymd((string) ($r['rewymd'] ?? '')),
        ];
    }
}
