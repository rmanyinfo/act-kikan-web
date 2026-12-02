<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\RyokinMasterRepository;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use Illuminate\Console\Command;

/**
 * 使用料計算の照合（読むだけ。DB には書かない）
 *
 *   php artisan ryokin:verify --from=20260826 --to=20991231 [--sticky] [--csv=storage/app/ryokin_verify.csv]
 *
 * 保存済みの予約詳細（f_yoyakusyosai）の入力から使用料を計算し直し、保存されている結果と比べる。
 * 現行の計算は 2026-08-25 に端数の処理が変わったため、それ以後に保存された行（rewymd）から比べる。
 * マスタは今の値を使うので、マスタがあとで変わった行は一致しないことがある（CSV で分けて見る）。
 *
 * 2026-12-02 古屋さん依頼「料金計算：現行と同じ結果になるかの検証」（docs/解析/料金計算.md 6-1）
 */
class RyokinVerify extends Command
{
    protected $signature = 'ryokin:verify {--from=20260826} {--to=20991231} {--sticky : 現行の WK1_WKEITAI(1)～(3) が 1 のまま残っている状態で計算する} {--csv=}';

    protected $description = '使用料計算を保存済みの予約詳細と照合する（読むだけ）';

    /** 比べる項目：保存の列 => 計算の出力 */
    private const MAP = [
        'ryoh1' => 'OUTKJTAI1', 'ryoh2' => 'OUTKJTAI2', 'ryoh3' => 'OUTKJTAI3',
        'enchob' => 'OUTENCHOB', 'enchoa' => 'OUTENCHOA',
        'kihonr' => 'OUTSKHRYO', 'akihon' => 'OUTAKHRYO', 'pkihon' => 'OUTPKHRYO', 'nkihon' => 'OUTNKHRYO',
        'skijyr' => 'OUTSKJRYO', 'akijun' => 'OUTAKJRYO', 'pkijun' => 'OUTPKJRYO', 'nkijun' => 'OUTNKJRYO',
        'schokr' => 'OUTSCHORYO',
        'junbih' => 'OUTJJTAI', 'rihah1' => 'OUTRJTAI1', 'rihah2' => 'OUTRJTAI2', 'honh1' => 'OUTHJTAI1', 'honh2' => 'OUTHJTAI2', 'tekyoh' => 'OUTTJTAI', 'sueokih' => 'OUTSJTAI',
        'kyurit' => 'OUTKRITU', 'zei1' => 'OUTZRITU',
    ];

    public function handle(RyokinMasterRepository $master, RyokinService $service): int
    {
        $rows = $master->verifyRows((int) $this->option('from'), (int) $this->option('to'));
        $calc = new SiyouryoCalc((bool) $this->option('sticky'));
        $stat = ['rows' => 0, 'skip' => 0, 'ret' => 0, 'ok' => 0, 'ng' => 0];
        $byField = [];
        $csv = [];

        foreach ($rows as $s) {
            // 現行 SiyouCalcShori：計算しない（0 にする）催事
            $saiji = (int) $s['saiji'];
            $dankai = trim((string) $s['dankai']);
            $mokucd = (int) $s['mokucd'];
            if ($saiji === 5 && (($dankai === 'H' && $mokucd === 97) || ($dankai === '9' && $mokucd === 98) || ($dankai === 'A' && $mokucd === 99))) {
                $stat['skip']++;
                continue;
            }
            $stat['rows']++;
            ['in' => $in, 'out' => $out] = $service->calcSyosai($s, $dankai, $calc);
            if ((int) $out['RET'] !== 0) {
                $stat['ret']++;
                $csv[] = [$s['ynendo'], $s['yrenbn'], $s['yoyeda'], $s['siyoub'], $s['rewymd'], 'RET=' . $out['RET'], '', ''];
                continue;
            }
            // 保存のときの単価（全日のときは atanka に全日単価）
            $exp = $out;
            if ($out['OUTKJTAI1'] === 'Z') {
                [$exp['atanka'], $exp['ptanka'], $exp['ntanka']] = [$out['OUTZTANKA'], 0, 0];
            } else {
                [$exp['atanka'], $exp['ptanka'], $exp['ntanka']] = [$out['OUTATANKA'], $out['OUTPTANKA'], $out['OUTNTANKA']];
            }
            $diff = [];
            foreach (self::MAP + ['atanka' => 'atanka', 'ptanka' => 'ptanka', 'ntanka' => 'ntanka'] as $col => $key) {
                $a = is_string($exp[$key]) ? trim($exp[$key]) : (string) (int) round((float) $exp[$key]);
                $b = trim((string) ($s[$col] ?? ''));
                if ($a !== $b) {
                    $diff[] = "{$col}:{$b}->{$a}";
                    $byField[$col] = ($byField[$col] ?? 0) + 1;
                }
            }
            // 市負担額（市負担の適用があるときだけ）
            if ((int) $s['tekiflg'] === 1) {
                $sf = $service->sftnSyosai($s, $in, $calc);
                if ($sf !== (int) $s['sftng']) {
                    $diff[] = "sftng:{$s['sftng']}->{$sf}";
                    $byField['sftng'] = ($byField['sftng'] ?? 0) + 1;
                }
                $byField['(市負担の行)'] = ($byField['(市負担の行)'] ?? 0) + 1;
            }
            if ($diff === []) {
                $stat['ok']++;
            } else {
                $stat['ng']++;
                $csv[] = [$s['ynendo'], $s['yrenbn'], $s['yoyeda'], $s['siyoub'], $s['rewymd'], implode(' ', $diff), $in['injtai1'] . $in['injtai2'], $in['ingenmri']];
            }
        }

        $this->line(sprintf('対象 %d 行（計算しない催事 %d）：一致 %d、不一致 %d、計算エラー %d', $stat['rows'], $stat['skip'], $stat['ok'], $stat['ng'], $stat['ret']));
        arsort($byField);
        foreach ($byField as $k => $n) {
            $this->line("  {$k}: {$n}");
        }
        if ($path = $this->option('csv')) {
            $fh = fopen(preg_match('#^([A-Za-z]:|/)#', (string) $path) === 1 ? (string) $path : base_path((string) $path), 'wb');
            fwrite($fh, "ynendo,yrenbn,yoyeda,siyoub,rewymd,diff(保存->計算),jtai,genmri\n");
            foreach ($csv as $r) {
                fputcsv($fh, $r);
            }
            fclose($fh);
            $this->line('CSV: ' . $path);
        }

        return self::SUCCESS;
    }
}
