<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Master\No084ZaSSRepository;
use App\Repositories\Common\WriteDisabledException;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * No.84 サポートサービス・雑収入 メンテナンス（現行 マスターメンテナンス/ZaSS の frmZaSS・frmZaSSAdd）
 *
 *   GET    /api/master/no084/combos?mode=ss|za     大分類・提供単位・提携企業（FAX番号は TKIGYO の pass。確認事項 9）
 *   GET    /api/master/no084/chubun?daibun=         中分類
 *   GET    /api/master/no084/list?daichu=&filter=all|ok|ng   一覧（名称）
 *   GET    /api/master/no084/bihin?cd=              備品共通（なければ null）
 *   POST   /api/master/no084/bihin                  新規登録（cd が6桁でなければ、中分類と MAX(小分類)＋1 で採る）
 *   PUT    /api/master/no084/bihin                  更新
 *   DELETE /api/master/no084/bihin                  削除
 *   PUT    /api/master/no084/name                   名称・名称カナの更新（m_code BIHSYB）
 *   GET    /api/master/no084/add-init?daibun=&daichu=  分類/名称新規登録の初期値
 *   POST   /api/master/no084/add                    分類/名称新規登録
 *   POST   /api/master/no084/excel                  一覧表Excel（テンプレート サポート雑収入一覧表.xlsx）
 *
 * 現行は DB の書き込みに失敗してもメッセージを出さない（エラーログだけ）。Web版も同じく、失敗のときは何も出さない（ログには残る）。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No084ZaSSController extends Controller
{
    public function __construct(
        private readonly No084ZaSSRepository $repo,
        private readonly ReportService $report,
    ) {
    }

    public function combos(Request $request): JsonResponse
    {
        $ss = $request->query('mode', 'ss') !== 'za';

        return response()->json([
            // 現行 read_Daibun：サポートサービスは 89～90、雑収入は 88
            'daibun' => $this->codes('DAIBUN', $ss ? '89' : '88', $ss ? '90' : '88'),
            'tani' => array_map(static fn ($r) => ['cd' => (string) $r['cd'], 'nm' => (string) ($r['nihong'] ?? '')], $this->repo->tani()),
            'tkigyo' => array_map(static fn ($r) => ['cd' => (string) $r['cd'], 'nm' => (string) ($r['nihong'] ?? ''), 'fax' => (string) ($r['fax'] ?? '')], $this->repo->tkigyo()),
        ]);
    }

    public function chubun(Request $request): JsonResponse
    {
        $v = $request->validate(['daibun' => ['required', 'string', 'size:2']]);

        return response()->json(['rows' => $this->codes('DAICHU', $v['daibun'] . '00', $v['daibun'] . '99')]);
    }

    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['daichu' => ['required', 'string', 'size:4'], 'filter' => ['nullable', 'in:all,ok,ng']]);
        $kaskbn = match ($v['filter'] ?? 'ok') {
            'all' => null,
            'ng' => 1,
            default => 0,
        };

        return response()->json(['rows' => $this->codesOf($this->repo->list($v['daichu'], $kaskbn))]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['cd' => ['required', 'string', 'size:6']]);

        return response()->json(['row' => $this->repo->read(substr($v['cd'], 0, 2), substr($v['cd'], 2, 2), substr($v['cd'], 4, 2))]);
    }

    public function store(Request $request): JsonResponse
    {
        [$row, $codes] = $this->input($request);
        // 現行：確認のあとで、大・中・小分類が空なら止める
        if (in_array('', $codes, true)) {
            throw new KikanMessageException('登録エラー', "登録に失敗しました。\n大分類、中分類、小部類コードが入力されているか確認してください。");
        }
        $row += $codes + ['syosyb' => $request->input('mode') === 'za' ? 1 : 3];

        if (! $this->silent(fn () => $this->repo->insert($row))) {
            return response()->json(['messages' => [], 'cd' => null]);
        }

        return response()->json(['messages' => [['title' => '登録', 'message' => '登録が完了しました。']], 'cd' => implode('', $codes)]);
    }

    public function update(Request $request): JsonResponse
    {
        [$row, $codes] = $this->input($request);
        // 現行は更新の件数を見ない（0件でも「更新が完了しました。」）
        if (! $this->silent(fn () => $this->repo->update($row + $codes))) {
            return response()->json(['messages' => [], 'cd' => null]);
        }

        return response()->json(['messages' => [['title' => '更新', 'message' => '更新が完了しました。']], 'cd' => implode('', $codes)]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['cd' => ['required', 'string', 'size:6']]);
        $n = 0;
        $ok = $this->silent(function () use ($v, &$n) {
            $n = $this->repo->delete(substr($v['cd'], 0, 2), substr($v['cd'], 2, 2), substr($v['cd'], 4, 2));
        });
        // 現行 deleteData：0件は失敗（メッセージは出さない）
        if (! $ok || $n === 0) {
            return response()->json(['messages' => [], 'ok' => false]);
        }

        return response()->json(['messages' => [['title' => '削除', 'message' => '削除が完了しました。']], 'ok' => true]);
    }

    public function updateName(Request $request): JsonResponse
    {
        $v = $request->validate(['cd' => ['required', 'string', 'size:6'], 'nihong' => ['nullable', 'string', 'max:24'], 'eisukn' => ['nullable', 'string', 'max:20']]);
        // 現行 update_Mcode：結果のメッセージは出さない
        $this->silent(fn () => $this->repo->updateName($v['cd'], (string) ($v['nihong'] ?? ''), (string) ($v['eisukn'] ?? '')));

        return response()->json(['messages' => []]);
    }

    public function addInit(Request $request): JsonResponse
    {
        $v = $request->validate(['daibun' => ['nullable', 'string'], 'daichu' => ['nullable', 'string']]);
        $daibun = substr((string) ($v['daibun'] ?? ''), 0, 2);
        $daichu = (string) ($v['daichu'] ?? '');

        // 現行 read_Syobun：その中分類の最大＋1（なければ 00 → 01）
        $next = '';
        if (strlen($daichu) >= 4) {
            $max = $this->repo->maxBihsyb(substr($daichu, 0, 4)) ?? '';
            $n = strlen($max) >= 6 ? (int) substr($max, 4, 2) + 1 : 0;
            $next = sprintf('%02d', $n);
            if ($next === '00') {
                $next = '01';
            }
        }

        return response()->json([
            // 現行 read_Daibun：大分類が 89 より前なら 88、そうでなければ 89～90
            'daibun' => $this->codes('DAIBUN', $daibun < '89' ? '88' : '89', $daibun < '89' ? '88' : '90'),
            'daichu' => $this->codes('DAICHU', '8800', '9099'),
            'bihsyb' => $this->codes('BIHSYB', '880000', '909999'),
            'next' => $next,
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $v = $request->validate([
            'daibun' => ['nullable', 'string', 'max:2'], 'chubun' => ['nullable', 'string', 'max:2'], 'syobun' => ['nullable', 'string', 'max:2'],
            'newChubun' => ['boolean'], 'chunm' => ['nullable', 'string', 'max:40'], 'syunm' => ['nullable', 'string', 'max:24'], 'syukn' => ['nullable', 'string', 'max:20'],
        ]);
        foreach ([['daibun', '大分類を選択してください。'], ['chubun', '中分類コードを入力してください。'], ['syobun', '小部類コードを入力してください。']] as [$k, $m]) {
            if ((string) ($v[$k] ?? '') === '') {
                throw new KikanMessageException('登録エラー', $m);
            }
        }
        $daichu = $v['daibun'] . $v['chubun'];
        $ok = $this->silent(fn () => $this->repo->addCodes(
            ($v['newChubun'] ?? false) ? ['cdsyu' => 'DAICHU', 'cd' => $daichu, 'cdsynm' => '備品種別（大中分類）', 'nihong' => (string) ($v['chunm'] ?? ''), 'eisukn' => ''] : null,
            ['cdsyu' => 'BIHSYB', 'cd' => $daichu . $v['syobun'], 'cdsynm' => '備品種別', 'nihong' => (string) ($v['syunm'] ?? ''), 'eisukn' => (string) ($v['syukn'] ?? '')],
            (int) date('Ymd'),
        ));
        if (! $ok) {
            return response()->json(['messages' => [], 'ok' => false]);
        }

        return response()->json(['messages' => [['title' => '登録', 'message' => '登録が完了しました。']], 'ok' => true]);
    }

    public function excel(Request $request): StreamedResponse
    {
        $v = $request->validate(['mode' => ['required', 'in:ss,za'], 'daibun' => ['nullable', 'string'], 'chubun' => ['nullable', 'string']]);
        $ss = $v['mode'] === 'ss';
        $dai = substr((string) ($v['daibun'] ?? ''), 0, 2);
        // 現行：大分類を選んでいればその大分類、選んでいなければ サポートサービス 89・90／雑収入 88
        [$from, $to] = $dai !== '' ? [$dai, $dai] : ($ss ? ['89', '90'] : ['88', '88']);
        $chubun = strlen((string) ($v['chubun'] ?? '')) >= 4 ? substr((string) $v['chubun'], 2, 2) : '';

        $rows = $this->repo->excel($ss, $from, $to, $chubun);
        if ($rows === []) {
            throw new KikanMessageException('サポート雑収入一覧表', '該当データがありません');
        }
        $now = new \DateTimeImmutable('now');
        $rows = array_map(static fn ($r) => $r + ['作成日' => $now], $rows);

        $book = $this->report->fill(resource_path('templates/Master/サポート雑収入一覧表.xlsx'), $rows);

        return $this->report->xlsxResponse($book, 'サポート雑収入一覧表');
    }

    /** @return list<array{cd: string, nm: string, kn: string}> */
    private function codes(string $cdsyu, string $from, string $to): array
    {
        return $this->codesOf($this->repo->codes($cdsyu, $from, $to));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array{cd: string, nm: string, kn: string}>
     */
    private function codesOf(array $rows): array
    {
        return array_map(static fn ($r) => ['cd' => (string) $r['cd'], 'nm' => (string) ($r['nihong'] ?? ''), 'kn' => (string) ($r['eisukn'] ?? '')], $rows);
    }

    /**
     * 画面の値を書く値にする（現行 btnToroku_Click・addup_Bihinkyotu）
     *
     * @return array{0: array<string, int|string>, 1: array{daibun: string, chubun: string, syobun: string}}
     */
    private function input(Request $request): array
    {
        $v = $request->validate(['cd' => ['nullable', 'string'], 'daichu' => ['nullable', 'string'], 'mode' => ['nullable', 'in:ss,za'], 'values' => ['required', 'array']]);
        $in = (array) $v['values'];
        $s = static fn (string $k): string => (string) ($in[$k] ?? '');
        $i = static fn (string $k): int => No080HeyaController::stoI($s($k));

        $row = [
            // 現行：コンボの先頭の文字（単位は2文字、提供可否・備品区分は1文字）
            'tanicd' => $i('tanicd'), 'bihkbn' => $i('bihkbn'), 'kaskbn' => $i('kaskbn'),
            'bihfki' => $s('bihfki'), 'huzoku' => mb_substr($s('huzoku'), 0, 78), 'tkigyo' => substr($s('tkigyo'), 0, 4), 'tkifax' => $s('tkifax'),
            'mousim' => $i('mousim'), 'mousimo' => $i('mousimo'), 'oline' => $i('oline'), 'hensim' => $i('hensim'), 'hensimo' => $i('hensimo'),
            'entymd' => $i('entymd'),
            'rewymd' => (int) date('Ymd'), // 現行：最終更新日は今日（入力欄の値は使わない）
        ];
        foreach ([1, 2, 3, 4] as $n) {
            foreach (['siyou', 'tekib', 'tsiyou', 'ttekib'] as $f) {
                $row["{$f}{$n}"] = $i("{$f}{$n}");
            }
        }

        // 大分類・中分類・小分類（現行：選んだ行のコードが6桁ならそれ、そうでなければ中分類と MAX(小分類)＋1）
        $cd = (string) ($v['cd'] ?? '');
        if (strlen($cd) === 6) {
            $codes = ['daibun' => substr($cd, 0, 2), 'chubun' => substr($cd, 2, 2), 'syobun' => substr($cd, 4, 2)];
        } else {
            $daichu = (string) ($v['daichu'] ?? '');
            $daibun = substr($daichu, 0, 2);
            $chubun = substr($daichu, 2, 2);
            $codes = ['daibun' => $daibun, 'chubun' => $chubun, 'syobun' => $daibun === '' ? '' : $this->repo->nextSyobun($daibun, $chubun)];
        }

        return [$row, $codes];
    }

    /** 書き込みを実行し、DB のエラーは現行と同じくメッセージを出さずに false を返す */
    private function silent(callable $fn): bool
    {
        try {
            $fn();

            return true;
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return false;
        }
    }
}
