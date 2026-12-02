<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\SeikyuMeisaiSourceRepository;
use App\Services\Common\Seikyu\SeikyuMeisaiBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 請求明細の照合（読むだけ）
 *
 *   php artisan seikyu:verify-meisai --from=20240101 [--limit=0]
 *
 * seikyu:verify と同じ請求（その予約の最後の請求で、請求のあとに予約共通・予約詳細が変わっていないもの）について、
 * 請求明細を SeikyuMeisaiBuilder で組み立て直し、保存されている f_seikyumeisai と1行ずつ比べる（登録年月日は比べない）。
 * 確定の処理が作るダミー予約の請求は除く。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
 */
class SeikyuVerifyMeisai extends Command
{
    protected $signature = 'seikyu:verify-meisai {--from=20240101} {--to=20991231} {--limit=0}';

    protected $description = '請求明細を保存済みの明細と照合する（読むだけ）';

    private const DUMMY = ['サポートサービス確定', 'サポートサービス支払', '別紙のとおり', '月極駐車場', '預り金'];

    private const COLS = ['recno', 'siyoym', 'mei1', 'mei2', 'suryo', 'tani', 'tanka', 'siryo', 'biko', 'sisecd', 'heyacd', 'bisykb', 'hsiscd', 'hheycd', 'penkbn', 'suryoa', 'suryop', 'suryon', 'suryoe'];

    public function handle(SeikyuMeisaiSourceRepository $src): int
    {
        $rows = DB::select((string) file_get_contents(resource_path('sql/Common/Seikyu/verify_List.sql')), ['from' => (int) $this->option('from'), 'to' => (int) $this->option('to')]);
        $b = new SeikyuMeisaiBuilder($src->sources());
        $stat = [];
        $byCol = [];
        $samples = [];
        $n = 0;
        foreach ($rows as $r) {
            if (in_array(trim((string) $r->moyonm), self::DUMMY, true)) {
                continue;
            }
            if ((int) $this->option('limit') > 0 && $n >= (int) $this->option('limit')) {
                break;
            }
            $n++;
            $kyotu = (array) DB::selectOne('select * from f_yoyakukyotu where ynendo = ? and yrenbn = ?', [$r->snendo, $r->srenbn]);
            $built = $b->build(trim((string) $r->seisyu), $kyotu, $src->syosaiList((int) $r->snendo, (int) $r->srenbn), 0);
            $stored = $src->stored((int) $r->snendo, (int) $r->srenbn, (int) $r->seieda);
            $key = trim((string) $r->seisyu);
            $stat[$key] ??= ['n' => 0, 'ok' => 0, 'cnt' => 0, 'val' => 0];
            $stat[$key]['n']++;
            if (count($built) !== count($stored)) {
                $stat[$key]['cnt']++;
                $samples[] = "{$r->snendo}-{$r->srenbn}-{$r->seieda} {$key} 行数 保存" . count($stored) . ' 組立' . count($built);
                continue;
            }
            $diff = [];
            foreach ($stored as $i => $s) {
                foreach (self::COLS as $c) {
                    $x = self::norm($s[$c] ?? null);
                    $y = self::norm($built[$i][$c] ?? null);
                    if ($x !== $y) {
                        $diff[] = "#{$i} {$c}: 保存[{$x}] 組立[{$y}]";
                        $byCol[$c] = ($byCol[$c] ?? 0) + 1;
                    }
                }
            }
            if ($diff === []) {
                $stat[$key]['ok']++;
            } else {
                $stat[$key]['val']++;
                $samples[] = "{$r->snendo}-{$r->srenbn}-{$r->seieda} {$key} " . implode(' / ', array_slice($diff, 0, 4));
            }
        }
        $this->line("対象 {$n} 件");
        ksort($stat);
        foreach ($stat as $k => $v) {
            $this->line(sprintf('  %s：%d 件　一致 %d、行数違い %d、値違い %d', $k, $v['n'], $v['ok'], $v['cnt'], $v['val']));
        }
        arsort($byCol);
        foreach ($byCol as $c => $v) {
            $this->line("  列 {$c}: {$v}");
        }
        foreach (array_slice($samples, 0, 40) as $s) {
            $this->line('  ' . $s);
        }

        return self::SUCCESS;
    }

    private static function norm(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_float($v) || (is_string($v) && is_numeric($v) && str_contains($v, '.'))) {
            $f = (float) $v;

            return $f == floor($f) ? (string) (int) $f : (string) $f;
        }

        return rtrim((string) $v);
    }
}
