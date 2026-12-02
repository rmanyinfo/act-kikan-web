<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No080HeyaRepository;
use App\Repositories\Master\No082SiyoryoRepository;
use App\Repositories\Master\No079ShisetuRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * No.82 使用料金マスタ メンテナンス（現行 マスターメンテナンス/syRknMs の frmMain）
 *
 *   GET    /api/master/no082/rooms?sisecd=          施設の部屋（一覧）
 *   GET    /api/master/no082/siyoryo?sisecd=&heyacd= 使用料金（なければ null）
 *   POST   /api/master/no082/siyoryo                新規登録
 *   PUT    /api/master/no082/siyoryo                更新
 *   DELETE /api/master/no082/siyoryo                削除
 *   POST   /api/master/no082/excel（list=1|2|3, sisecd, heyacd）   一覧表Excel（1 表示中部屋のみ／2 表示中施設全部／3 全施設）
 *
 * 値は現行の StoSI（clsCommon.OtoI：先頭の数字だけ。数でなければ 0）と同じに数にする。日付は入力欄の値（yyyyMMdd）。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No082SiyoryoController extends Controller
{
    private const TITLE = '使用料金マスタ メンテナンス';

    public function __construct(
        private readonly No082SiyoryoRepository $repo,
        private readonly No080HeyaRepository $heya,
        private readonly No079ShisetuRepository $shisetu,
    ) {
    }

    public function rooms(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2']]);

        return response()->json(['rows' => array_map(static fn ($r) => ['heyacd' => (string) $r['heyacd'], 'heyanm' => (string) ($r['heyanm'] ?? '')], $this->heya->list($v['sisecd']))]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['required', 'string', 'max:4']]);

        return response()->json(['row' => $this->repo->read($v['sisecd'], $v['heyacd'])]);
    }

    public function store(Request $request): JsonResponse
    {
        [$row, $nm] = $this->input($request);

        return $this->write(fn () => $this->repo->insert($row), "{$nm}　を新規登録しました。", "{$nm}　の新規登録失敗しました。");
    }

    public function update(Request $request): JsonResponse
    {
        [$row, $nm] = $this->input($request);

        return $this->write(fn () => $this->repo->update($row), "{$nm}　を更新しました。", "{$nm}　の更新失敗しました。");
    }

    public function destroy(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['required', 'string', 'max:4'], 'name' => ['nullable', 'string']]);
        $nm = (string) ($v['name'] ?? '');

        return $this->write(fn () => $this->repo->delete($v['sisecd'], $v['heyacd']), "{$nm}　を削除しました。", "{$nm}　の削除失敗しました。", true);
    }

    /** 一覧表Excel（現行 excelOutput。VBReport で作っていた表を PhpSpreadsheet で同じ並びに作る） */
    public function excel(Request $request): StreamedResponse|JsonResponse
    {
        $v = $request->validate(['list' => ['required', 'in:1,2,3'], 'sisecd' => ['nullable', 'string', 'max:2'], 'heyacd' => ['nullable', 'string', 'max:4']]);
        $list = (int) $v['list'];
        $rows = match ($list) {
            1 => array_values(array_filter([$this->repo->read((string) ($v['sisecd'] ?? ''), (string) ($v['heyacd'] ?? ''))])),
            2 => $this->repo->listFor((string) ($v['sisecd'] ?? '')),
            default => $this->repo->listFor(null),
        };

        $sisenm = [];
        foreach ($this->shisetu->list() as $s) {
            $sisenm[(string) $s['sisecd']] = (string) ($s['sisenm'] ?? '');
        }
        $heyanm = [];

        $book = new Spreadsheet();
        $ws = $book->getActiveSheet();
        $ws->setTitle('一覧表');
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4);
        $widths = ['A' => 0, 'B' => 17.5, 'C' => 12.13, 'D' => 6.88, 'E' => 6.88, 'F' => 6.88, 'G' => 6.88, 'H' => 6.88, 'I' => 4.63, 'J' => 4.63,
            'K' => 4.63, 'L' => 4.63, 'M' => 6.5, 'N' => 4.63, 'O' => 6.5, 'P' => 4.63, 'Q' => 6.5, 'R' => 10.38];
        foreach ($widths as $col => $w) {
            $ws->getColumnDimension($col)->setWidth($w);
            if ($w === 0) {
                $ws->getColumnDimension($col)->setVisible(false);
            }
        }
        $ws->getStyle('D:R')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $today = now()->format('Y年m月d日');
        $r = 1;
        foreach ($rows as $d) {
            // titleSet
            $ws->setCellValue("F{$r}", '使用料金マスタ一覧');
            $ws->setCellValue("L{$r}", "発行日 {$today}");
            $r += 2;
            $ws->setCellValue("B{$r}", '施設名称');
            $ws->setCellValue("C{$r}", '【入場料別使用単価】');
            $ws->setCellValue("J{$r}", '【各種料金率】');
            $r++;
            foreach (['B' => '部屋名称', 'C' => '入場料範囲', 'D' => 'A', 'E' => 'P', 'F' => 'N', 'G' => 'Z', 'H' => '延長', 'I' => '準備', 'J' => 'リハ', 'K' => '撤去',
                'L' => '据置', 'M' => '祝祭日', 'N' => '営利', 'O' => 'リハ単', 'P' => '平軽', 'Q' => '土日軽', 'R' => '適用開始日'] as $col => $text) {
                $ws->setCellValue("{$col}{$r}", $text);
            }
            $r += 2;
            // dataSet（料金表ごとに 入場料の段5行＋直前割引＋空行）
            $sc = (string) $d['sisecd'];
            $hc = (string) $d['heyacd'];
            if (! isset($heyanm[$sc])) {
                $heyanm[$sc] = [];
                foreach ($this->heya->list($sc) as $h) {
                    $heyanm[$sc][(string) $h['heyacd']] = (string) ($h['heyanm'] ?? '');
                }
            }
            for ($t = 1; $t <= 4; $t++) {
                for ($b = 1; $b <= 5; $b++) {
                    $no = "{$t}{$b}";
                    if ($b === 1) {
                        $ws->setCellValue("B{$r}", $sisenm[$sc] ?? '');
                    } elseif ($b === 2) {
                        $ws->setCellValue("B{$r}", $heyanm[$sc][$hc] ?? '');
                    }
                    $ws->setCellValueExplicit("C{$r}", $d["nyus{$no}"] . '-' . $d["nyue{$no}"], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    foreach (['D' => 'aryo', 'E' => 'pryo', 'F' => 'nryo', 'G' => 'zryo', 'H' => 'enryo'] as $col => $f) {
                        $ws->setCellValueExplicit("{$col}{$r}", number_format((int) $d["{$f}{$no}"]), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                    if ($b === 1) {
                        foreach (['I' => 'junbi', 'J' => 'riha', 'K' => 'tekyo', 'L' => 'sueo', 'M' => 'kritu', 'N' => 'eritu', 'O' => 'rihat', 'P' => 'hkrit', 'Q' => 'dkrit', 'R' => 'tekib'] as $col => $f) {
                            $ws->setCellValueExplicit("{$col}{$r}", (string) $d["{$f}{$t}"], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        }
                    }
                    $r++;
                }
                $ws->setCellValue("C{$r}", '直前割引▲');
                foreach (['D' => 'a', 'E' => 'p', 'F' => 'n', 'G' => 'z'] as $col => $x) {
                    $ws->setCellValueExplicit("{$col}{$r}", (string) $d["wkingk{$t}{$x}"], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $r += 2;
            }
            $r += 6; // 現行は1部屋ごとに タイトル5行＋データ34行
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, '使用料金マスタ一覧.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** @return array{0: array<string, int|string>, 1: string} */
    private function input(Request $request): array
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'heyacd' => ['required', 'string', 'max:4'], 'name' => ['nullable', 'string'], 'values' => ['required', 'array']]);
        $in = (array) $v['values'];
        $row = ['sisecd' => $v['sisecd'], 'heyacd' => $v['heyacd']];
        foreach (No082SiyoryoRepository::columns() as $c) {
            $row[$c] = No080HeyaController::stoI((string) ($in[$c] ?? ''));
        }

        return [$row, (string) ($v['name'] ?? '')];
    }

    private function write(callable $fn, string $ok, string $ng, bool $zeroIsNg = false): JsonResponse
    {
        try {
            $n = $fn();
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ng]], 'focus' => null], 500);
        }
        if ($zeroIsNg && $n === 0) {
            return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ng]], 'focus' => null], 500);
        }

        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $ok]]]);
    }
}