<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\RyokinMasterRepository;
use App\Services\Common\Seikyu\SeikyuSakusei;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 請求書作成で保存する請求の行の照合（読むだけ）
 *
 *   php artisan seikyu:verify-row --from=20240101
 *
 * seikyu:verify と同じ請求について、作ったときの状態（前の請求まで・請求状態＝前の請求の種類・請求済額＝前の請求の合計）で
 * SeikyuSakusei の calc → row を作り直し、保存されている f_seikyu の金額の列と比べる。
 * 入金で変わる列（入金状態・入金済額など）と、請求のあとで変わる納入済額は比べない。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
 */
class SeikyuVerifyRow extends Command
{
    protected $signature = 'seikyu:verify-row {--from=20240101} {--to=20991231}';

    protected $description = '請求書作成の請求の行を保存済みの請求と照合する（読むだけ）';

    private const DUMMY = ['サポートサービス確定', 'サポートサービス支払', '別紙のとおり', '月極駐車場', '預り金'];

    private const COLS = ['sisetr', 'syosir', 'bihinr', 'reir', 'sonotr', 'gokeir', 'seigaku', 'kabusk', 'kongos', 'azuzan', 'kijuns', 'chokas', 'syosis',
        'bihins', 'reis', 'sonots', 'gokeis', 'syoencho', 'cyusyar', 'ssryo', 'ssryor', 'mchosgk', 'kchosgk', 'syozei'];

    public function handle(RyokinMasterRepository $master): int
    {
        $rows = DB::select((string) file_get_contents(resource_path('sql/Common/Seikyu/verify_List.sql')), ['from' => (int) $this->option('from'), 'to' => (int) $this->option('to')]);
        $svc = new SeikyuSakusei();
        $hs = fn (string $s, string $h) => $master->heyashiyoryo($s, $h);
        $stat = [];
        $byCol = [];
        $samples = [];
        foreach ($rows as $r) {
            if (in_array(trim((string) $r->moyonm), self::DUMMY, true)) {
                continue;
            }
            $kyotu = (array) DB::selectOne('select * from f_yoyakukyotu where ynendo = ? and yrenbn = ?', [$r->snendo, $r->srenbn]);
            $syosai = array_map(static fn ($x) => (array) $x, DB::select('select * from f_yoyakusyosai where ynendo = ? and yrenbn = ?', [$r->snendo, $r->srenbn]));
            $prior = array_map(static fn ($x) => (array) $x, DB::select('select * from f_seikyu where snendo = ? and srenbn = ? and seieda < ? order by seieda', [$r->snendo, $r->srenbn, $r->seieda]));
            $stored = (array) DB::selectOne('select * from f_seikyu where snendo = ? and srenbn = ? and seieda = ?', [$r->snendo, $r->srenbn, $r->seieda]);
            // 作ったときの予約共通：請求状態＝前の請求の種類、請求済額＝前の請求の合計
            $kyotu['seiinf'] = (string) ($r->prev_seisyu ?? '');
            $kyotu['seisum'] = array_sum(array_map(static fn ($s) => (int) $s['gokeis'], $prior));
            $sftn = array_sum(array_map(static fn ($s) => trim((string) $s['seisyu']) === 'C' ? (int) $s['gokeir'] : 0, $prior));
            $seisyu = trim((string) $r->seisyu);
            $calc = $svc->calc($seisyu, (int) $stored['seikbn'], $kyotu, $syosai, $prior, $sftn, $hs);
            $built = $svc->row($seisyu, (int) $stored['seikbn'], $calc, $kyotu, 0, 0, 0)['row'];
            $key = $seisyu . ($r->prev_seisyu ? "(前{$r->prev_seisyu})" : '(初回)');
            $stat[$key] ??= ['n' => 0, 'ok' => 0];
            $stat[$key]['n']++;
            $diff = [];
            foreach (self::COLS as $c) {
                if ((int) $stored[$c] !== (int) $built[$c]) {
                    $diff[] = "{$c} 保存{$stored[$c]} 組立{$built[$c]}";
                    $byCol[$c] = ($byCol[$c] ?? 0) + 1;
                }
            }
            if ($diff === []) {
                $stat[$key]['ok']++;
            } else {
                $samples[] = "{$r->snendo}-{$r->srenbn}-{$r->seieda} {$key} " . implode(', ', array_slice($diff, 0, 6));
            }
        }
        ksort($stat);
        foreach ($stat as $k => $v) {
            $this->line(sprintf('  %-10s %5d 件　一致 %d', $k, $v['n'], $v['ok']));
        }
        arsort($byCol);
        foreach ($byCol as $c => $v) {
            $this->line("  列 {$c}: {$v}");
        }
        foreach (array_slice($samples, 0, 30) as $s) {
            $this->line('  ' . $s);
        }

        return self::SUCCESS;
    }
}
