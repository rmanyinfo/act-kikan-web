<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\RyokinMasterRepository;
use App\Services\Common\Ryokin\HanteiService;
use Illuminate\Console\Command;

/**
 * 休日区分（kyukbn）・複合利用区分（hukkbn）の照合（読むだけ）
 *
 *   php artisan ryokin:verify-hantei --from=20260826 --to=20991231
 *
 * 保存済みの予約詳細について、カレンダと同じ予約の詳細から区分を出し直し、保存されている値と比べる。
 * 同じ予約のほかの詳細が保存のあとで変わった（取消・日付の変更など）行は一致しないことがある。
 * 2026-12-02 古屋さん依頼「料金計算：現行と同じ結果になるかの検証」
 */
class RyokinVerifyHantei extends Command
{
    protected $signature = 'ryokin:verify-hantei {--from=20260826} {--to=20991231}';

    protected $description = '休日区分・複合利用区分を保存済みの予約詳細と照合する（読むだけ）';

    public function handle(RyokinMasterRepository $master): int
    {
        $rows = $master->verifyRows((int) $this->option('from'), (int) $this->option('to'));
        $hukugo1 = (int) ($master->unyojyoken()['hukugo1'] ?? 0);
        $n = ['rows' => 0, 'kyu_ok' => 0, 'kyu_ng' => 0, 'huk_ok' => 0, 'huk_ng' => 0, 'cal9' => 0];
        $list = [];
        $samples = [];
        foreach ($rows as $s) {
            $n['rows']++;
            $key = "{$s['ynendo']}-{$s['yrenbn']}";
            $list[$key] ??= $master->syosaiList((int) $s['ynendo'], (int) $s['yrenbn']);
            $ymd = (int) $s['siyoub'];
            $sise = (string) $s['sisecd'];

            $syu = HanteiService::syukubi($master->calendar($sise, intdiv($ymd, 100)), $sise, $ymd);
            if ($syu['RET'] === 9) {
                $n['cal9']++;
            }
            $tenj = array_values(array_filter($list[$key], static fn ($r) => (string) $r['sisecd'] === HanteiService::TENJ));
            $kyu = HanteiService::kyukbn($syu['TEKIKBN'], $ymd, $tenj, (int) $s['yoyeda']);
            if ($kyu === (int) $s['kyukbn']) {
                $n['kyu_ok']++;
            } else {
                $n['kyu_ng']++;
                $samples[] = "{$key}-{$s['yoyeda']} {$ymd} 施設{$sise} kyukbn 保存{$s['kyukbn']} 計算{$kyu}（DAYKBN {$syu['DAYKBN']}）";
            }

            $huk = HanteiService::hukugo($list[$key], (int) $s['yoyeda'], $ymd, $sise, $hukugo1);
            if ($huk['OUTHKBN'] === (int) $s['hukkbn']) {
                $n['huk_ok']++;
            } else {
                $n['huk_ng']++;
                $samples[] = "{$key}-{$s['yoyeda']} {$ymd} 施設{$sise} hukkbn 保存{$s['hukkbn']} 計算{$huk['OUTHKBN']}";
            }
        }
        $this->line(sprintf('対象 %d 行：休日区分 一致 %d・不一致 %d、複合利用区分 一致 %d・不一致 %d（カレンダなし %d）',
            $n['rows'], $n['kyu_ok'], $n['kyu_ng'], $n['huk_ok'], $n['huk_ng'], $n['cal9']));
        foreach (array_slice($samples, 0, 30) as $line) {
            $this->line('  ' . $line);
        }

        return self::SUCCESS;
    }
}
