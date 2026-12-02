<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\RyokinMasterRepository;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use App\Services\Common\Ryokin\VbMath;
use Illuminate\Console\Command;

/**
 * 諸室の使用料の照合（読むだけ）
 *
 *   php artisan ryokin:verify-syositu --from=20260826 --to=20991231
 *
 * 現行 FormSubSyoshitu：諸室ごとに MAIN_SEC（主室区分 1・時間帯なし・入場料は予約詳細の1と2の大きい方・減免は予約詳細の tgenmri・
 * 時間区分は諸室の部屋の timkbn を使用日で選んだもの）を呼び、OUTSKHRYO を siyour に入れる。
 * 2026-12-02 古屋さん依頼「料金計算：現行と同じ結果になるかの検証」
 */
class RyokinVerifySyositu extends Command
{
    protected $signature = 'ryokin:verify-syositu {--from=20260826} {--to=20991231}';

    protected $description = '諸室の使用料を保存済みの諸室予約と照合する（読むだけ）';

    public function handle(RyokinMasterRepository $master): int
    {
        $rows = $master->verifySyosituRows((int) $this->option('from'), (int) $this->option('to'));
        $calc = new SiyouryoCalc();
        $ok = 0;
        $ng = 0;
        $ret = 0;
        $samples = [];
        foreach ($rows as $r) {
            $sise = (string) $r['syosis'];
            $heya = (string) $r['syohey'];
            $heyaRow = $master->heya($sise, $heya) ?? [];
            $ymd = (int) $r['siyoub'];
            $in = [
                'indankai' => '', 'insisecd' => $sise, 'inheyacd' => $heya, 'insiyoymd' => $ymd, 'insyukbn' => 1, 'injtai1' => '', 'injtai2' => '',
                'instat' => (int) $r['statim'], 'inendt' => (int) $r['endtim'],
                'innyujou' => max((int) $r['nyujou1'], (int) $r['nyujou2']), 'ingenmri' => (int) $r['tgenmri'],
                'ineiri' => 0, 'inhukugo' => 0, 'insyukud' => 0, 'inkeitai' => RyokinService::jikanKubun($heyaRow, $ymd), 'intandok' => 0,
            ];
            $out = $calc->main($in, $master->heyashiyoryo($sise, $heya), $master->unyojyoken(), str_starts_with((string) ($heyaRow['heyanm'] ?? ''), '＊'));
            if ((int) $out['RET'] !== 0) {
                $ret++;
                continue;
            }
            $v = VbMath::cint($out['OUTSKHRYO']);
            if ($v === (int) $r['siyour']) {
                $ok++;
            } else {
                $ng++;
                $samples[] = "{$r['ynendo']}-{$r['yrenbn']}-{$r['yoyeda']}-{$r['redno']} {$ymd} {$sise}/{$heya} {$r['statim']}-{$r['endtim']} 減免{$r['tgenmri']} 保存{$r['siyour']} 計算{$v}";
            }
        }
        $this->line(sprintf('対象 %d 行：一致 %d、不一致 %d、計算エラー %d', count($rows), $ok, $ng, $ret));
        foreach (array_slice($samples, 0, 30) as $s) {
            $this->line('  ' . $s);
        }

        return self::SUCCESS;
    }
}
