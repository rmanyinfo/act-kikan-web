<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\RyokinMasterRepository;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use Illuminate\Console\Command;

/**
 * 現行の計算 DLL との比較（docs/解析/料金計算.md 6-2）
 *
 *   1) php artisan ryokin:dll-cases --out=C:\…\cases.csv [--rows=300]
 *        保存済みの予約詳細の入力をもとに、境目の値（終了 +30分／+31分、開始 −30分、減免 0・30・50・100）を加えた計算の入力を作る
 *   2) ふるやさんが tools/ryokin/dll_compare.ps1 で現行の DLL（Act.Yoyaku.SubModule.dll）を呼び、結果の CSV を作る（接続文字列は環境変数）
 *   3) php artisan ryokin:dll-cases --compare=C:\…\dll_out.csv --out=C:\…\cases.csv
 *        同じ入力を Web 版で計算し、DLL の結果と全項目を比べる
 *
 * DB は読むだけ。DLL も Web 版も同じマスタ（同じ DB の内容）で計算すること。
 * 2026-12-02 古屋さん依頼「料金計算：現行と同じ結果になるかの検証」
 */
class RyokinDllCases extends Command
{
    protected $signature = 'ryokin:dll-cases {--out= : 入力の CSV} {--rows=300} {--compare= : DLL の結果の CSV（指定すると比べる）}';

    protected $description = '現行の計算 DLL と比べるための入力を作る／結果を比べる（読むだけ）';

    /** 入力の列（DLL の MAIN_SEC の引数の順） */
    public const IN = ['indankai', 'insisecd', 'inheyacd', 'insiyoymd', 'insyukbn', 'injtai1', 'injtai2', 'instat', 'inendt', 'injstat', 'injendt',
        'inrstat1', 'inrendt1', 'inrstat2', 'inrendt2', 'inhstat1', 'inhendt1', 'inhstat2', 'inhendt2', 'intstat', 'intendt', 'insstat', 'insendt',
        'innyujou', 'ingenmri', 'ineiri', 'inhukugo', 'insyukud', 'inkeitai', 'intandok'];

    /** 比べる出力 */
    public const OUT = ['RET', 'OUTKJTAI1', 'OUTKJTAI2', 'OUTKJTAI3', 'OUTENCHOB', 'OUTENCHOA', 'OUTSKHRYO', 'OUTAKHRYO', 'OUTPKHRYO', 'OUTNKHRYO',
        'OUTSKJRYO', 'OUTAKJRYO', 'OUTPKJRYO', 'OUTNKJRYO', 'OUTSCHORYO', 'OUTGOKEI', 'OUTATANKA', 'OUTPTANKA', 'OUTNTANKA', 'OUTZTANKA',
        'OUTJJTAI', 'OUTRJTAI1', 'OUTRJTAI2', 'OUTHJTAI1', 'OUTHJTAI2', 'OUTTJTAI', 'OUTSJTAI', 'OUTKRITU', 'OUTZRITU', 'OUTHRITU', 'OUTRIHATRIT', 'OUTENRYO'];

    public function handle(RyokinMasterRepository $master, RyokinService $service): int
    {
        $out = (string) $this->option('out');
        if ($out === '') {
            $this->error('--out を指定してください');

            return self::FAILURE;
        }
        if ($cmp = $this->option('compare')) {
            return $this->compare($master, $out, (string) $cmp);
        }

        $rows = array_slice(array_reverse($master->verifyRows(20260826, 20991231)), 0, (int) $this->option('rows'));
        $fh = fopen($out, 'wb');
        fputcsv($fh, array_merge(['case'], self::IN));
        $n = 0;
        foreach ($rows as $s) {
            $heya = $master->heya((string) $s['sisecd'], (string) $s['heyacd']) ?? [];
            $base = $service->inputFromSyosai($s, trim((string) $s['dankai']), RyokinService::jikanKubun($heya, (int) $s['siyoub']), (int) $s['kyukbn']);
            $variants = [
                'base' => [],
                'end+30' => ['inendt' => self::addMin((int) $base['inendt'], 30)],
                'end+31' => ['inendt' => self::addMin((int) $base['inendt'], 31)],
                'sta-30' => ['instat' => self::addMin((int) $base['instat'], -30)],
                'gen30' => ['ingenmri' => 30],
                'gen50' => ['ingenmri' => 50],
                'gen100' => ['ingenmri' => 100],
            ];
            foreach ($variants as $name => $v) {
                $in = $v + $base;
                $row = ["{$s['ynendo']}-{$s['yrenbn']}-{$s['yoyeda']}:{$name}"];
                foreach (self::IN as $k) {
                    $row[] = $in[$k];
                }
                fputcsv($fh, $row);
                $n++;
            }
        }
        fclose($fh);
        $this->line("入力 {$n} 件：{$out}");

        return self::SUCCESS;
    }

    private static function addMin(int $hhmm, int $min): int
    {
        $t = intdiv($hhmm, 100) * 60 + $hhmm % 100 + $min;
        $t = max(0, min($t, 23 * 60 + 59));

        return intdiv($t, 60) * 100 + $t % 60;
    }

    private function compare(RyokinMasterRepository $master, string $casesPath, string $dllPath): int
    {
        $read = static function (string $p): array {
            $fh = fopen($p, 'rb');
            $head = fgetcsv($fh);
            $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
            $rows = [];
            while (($r = fgetcsv($fh)) !== false) {
                if (count($r) === count($head)) {
                    $rows[$r[0]] = array_combine($head, $r);
                }
            }
            fclose($fh);

            return $rows;
        };
        $cases = $read($casesPath);
        $dll = $read($dllPath);
        $ok = 0;
        $ng = 0;
        $missing = 0;
        $byField = [];
        $samples = [];
        foreach ($cases as $key => $c) {
            if (! isset($dll[$key])) {
                $missing++;
                continue;
            }
            $calc = new SiyouryoCalc(); // 1件ずつ新しく（DLL 側も1件ずつ別のプロセスでないので、WKEITAI の残りは比べたあとで見る）
            $heya = $master->heya((string) $c['insisecd'], (string) $c['inheyacd']) ?? [];
            $r = $calc->main($c, $master->heyashiyoryo((string) $c['insisecd'], (string) $c['inheyacd']), $master->unyojyoken(), str_starts_with((string) ($heya['heyanm'] ?? ''), '＊'));
            $diff = [];
            foreach (self::OUT as $f) {
                $a = is_string($r[$f]) ? trim($r[$f]) : (string) $r[$f];
                $b = trim((string) ($dll[$key][$f] ?? ''));
                if (is_numeric($a) && is_numeric($b) ? (float) $a !== (float) $b : $a !== $b) {
                    $diff[] = "{$f}: DLL {$b} / Web {$a}";
                    $byField[$f] = ($byField[$f] ?? 0) + 1;
                }
            }
            if ($diff === []) {
                $ok++;
            } else {
                $ng++;
                $samples[] = $key . '  ' . implode(', ', $diff);
            }
        }
        $this->line(sprintf('比べた %d 件：一致 %d、不一致 %d（DLL の結果なし %d）', $ok + $ng, $ok, $ng, $missing));
        foreach ($byField as $f => $n) {
            $this->line("  {$f}: {$n}");
        }
        foreach (array_slice($samples, 0, 30) as $s) {
            $this->line('  ' . $s);
        }

        return self::SUCCESS;
    }
}
