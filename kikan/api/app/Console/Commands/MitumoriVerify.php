<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\Yoyaku\MitumoriSakuseiRepository;
use App\Services\Common\Yoyaku\MitumoriSakusei;
use App\Services\Common\Yoyaku\MitumoriSakuseiStop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 見積データの照合（読むだけ）
 *
 *   php artisan mitumori:verify --from=20250101 [--limit=0]
 *
 * 見積（f_mitumori）のうち、見積を作った日のあとに予約共通・予約詳細が変わっていないものについて、
 * MitumoriSakusei で組み立て直し、保存されている見積・見積明細・見積書と 1 行ずつ比べる。
 * 見積を作った日・更新日、見積照会で直せる列（備考②・見積メモ・ご利用日＊・備考①）は比べない。備考は見積照会で直していない行だけ比べる。
 * 種類 1（見積のみ）は No.16 見積のみ登録、ほかは No.8 施設予約の写しで組み立てる。
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class MitumoriVerify extends Command
{
    protected $signature = 'mitumori:verify {--from=20250101} {--to=20991231} {--limit=0} {--samples=20} {--consistent} {--ignore=}';

    protected $description = '見積データの組み立てを保存済みの見積と照合する（読むだけ）';

    private const MITU = ['ynendo', 'yrenbn', 'moyonm', 'kokcd', 'kokkj', 'kokkn', 'kokpst', 'addr1', 'addr2', 'addr3', 'daikj', 'daikn', 'daiyak', 'daiyra', 'daikin',
        'daitel', 'daifax', 'renkj', 'renkn', 'rensyo', 'rentel', 'renfax', 'renkei', 'mail1', 'mail2', 'staymd', 'endtmd', 'genmri', 'siser', 'syosir', 'bihinr',
        'reir', 'zatur', 'cyusyar', 'sonotr', 'gokeir', 'supkin', 'syurui'];

    private const MEI = ['mitued', 'yoyeda', 'siyoub', 'sisecd', 'heyacd', 'jikant1', 'jikant2', 'nyuran', 'eiri', 'bihkbn', 'ptnsis', 'ptnhey', 'ptnmok', 'ptnno',
        'syokbn', 'syorit', 'reista1', 'reiend1', 'reista2', 'reiend2', 'siser', 'syosir', 'bihinr', 'reir', 'zatur', 'cyusyar', 'sonotr', 'gokeir', 'reista3', 'reiend3'];

    private const SYO = ['recno', 'siyoub', 'meikbn', 'heyam', 'suryo', 'tani', 'tanka', 'mitgak', 'mitued', 'sisecd', 'heyacd', 'bisykb', 'suryoa', 'suryop', 'suryon', 'suryoe', 'tesugk'];

    public function handle(MitumoriSakuseiRepository $repo): int
    {
        $rows = DB::select(
            'SELECT m.* FROM f_mitumori m INNER JOIN f_yoyakukyotu k ON k.ynendo = m.ynendo AND k.yrenbn = m.yrenbn
              WHERE m.entymd BETWEEN :from AND :to AND k.rewymd <= m.entymd
                AND NOT EXISTS (SELECT 1 FROM f_yoyakusyosai y WHERE y.ynendo = m.ynendo AND y.yrenbn = m.yrenbn AND y.rewymd > m.entymd)
                AND NOT EXISTS (SELECT 1 FROM f_supports y WHERE y.ynendo = m.ynendo AND y.yrenbn = m.yrenbn AND (y.rewymd > m.entymd OR y.entymd > m.entymd))
                AND NOT EXISTS (SELECT 1 FROM f_bihinyoyaku y WHERE y.ynendo = m.ynendo AND y.yrenbn = m.yrenbn AND (y.rewymd > m.entymd OR y.entymd > m.entymd))
                AND NOT EXISTS (SELECT 1 FROM f_syoshituyoyaku y WHERE y.ynendo = m.ynendo AND y.yrenbn = m.yrenbn AND (y.rewymd > m.entymd OR y.entymd > m.entymd))
              ORDER BY m.mituno',
            ['from' => (int) $this->option('from'), 'to' => (int) $this->option('to')]
        );
        $limit = (int) $this->option('limit');
        $stat = ['n' => 0, 'ok' => 0, 'stop' => 0, 'mitu' => 0, 'mei' => 0, 'syoCnt' => 0, 'syo' => 0];
        $byCol = [];
        $samples = [];
        $capCnt = [];
        foreach ($rows as $r) {
            if ($limit > 0 && $stat['n'] >= $limit) {
                break;
            }
            $stat['n']++;
            $y = (int) $r->ynendo;
            $n = (int) $r->yrenbn;
            $kyotu = $repo->kyotu($y, $n);
            $variant = (int) $r->syurui === 1 ? MitumoriSakusei::NO16 : MitumoriSakusei::NO8;
            $b = new MitumoriSakusei($repo->sources($y, $n), $variant);
            try {
                $built = $b->build((int) $r->mituno, $kyotu ?? [], $repo->syosaiList($y, $n), $repo->ssOnly($y, $n), (int) $r->entymd);
            } catch (MitumoriSakuseiStop $e) {
                $stat['stop']++;
                $samples[] = "{$r->mituno} 止まった " . json_encode($e->messages, JSON_UNESCAPED_UNICODE);
                continue;
            }
            $bad = false;
            foreach (self::MITU as $c) {
                if (self::norm($built['mitu'][$c] ?? null) !== self::norm($r->{$c} ?? null)) {
                    $byCol["mitu.$c"] = ($byCol["mitu.$c"] ?? 0) + 1;
                    if (self::cap($capCnt, "mitu.$c", (int) $this->option('samples'))) {
                        $samples[] = "{$r->mituno} 見積.$c 保存[" . self::norm($r->{$c}) . '] 組立[' . self::norm($built['mitu'][$c] ?? null) . ']';
                    }
                    $bad = true;
                }
            }
            if ($bad) {
                $stat['mitu']++;
            }
            $mei = array_map(static fn ($x) => (array) $x, DB::select('SELECT * FROM f_mitumorimeisai WHERE mituno = ? ORDER BY mitued', [$r->mituno]));
            $badMei = count($mei) !== count($built['mei']);
            foreach ($mei as $i => $s) {
                foreach (self::MEI as $c) {
                    if (self::norm($s[$c] ?? null) !== self::norm($built['mei'][$i][$c] ?? null)) {
                        $byCol["mei.$c"] = ($byCol["mei.$c"] ?? 0) + 1;
                        if (self::cap($capCnt, "mei.$c", (int) $this->option('samples'))) {
                            $samples[] = "{$r->mituno} 明細#{$i}.$c 保存[" . self::norm($s[$c]) . '] 組立[' . self::norm($built['mei'][$i][$c] ?? null) . ']';
                        }
                        $badMei = true;
                    }
                }
            }
            if ($badMei) {
                $stat['mei']++;
            }
            if ($this->option('consistent') && ($bad || $badMei)) {
                // 見積・見積明細が合わないもの（見積のあとに予約が変わったと見られるもの）は見積書を比べない
                continue;
            }
            $syo = array_map(static fn ($x) => (array) $x, DB::select('SELECT * FROM f_mitumorisyo WHERE mituno = ? ORDER BY recno', [$r->mituno]));
            // 書けない行（現行は失敗して飛ばした）は除く
            $bs = array_values(array_filter($built['syo'], static fn ($x) => self::writable($x)));
            if (count($syo) !== count($bs)) {
                $stat['syoCnt']++;
                if (self::cap($capCnt, 'syoCnt', (int) $this->option('samples'))) {
                    $samples[] = "{$r->mituno} 見積書の行数 保存" . count($syo) . ' 組立' . count($bs) . ' ' . self::names($syo) . ' | ' . self::names($bs);
                }
                continue;
            }
            $badSyo = false;
            foreach ($syo as $i => $s) {
                $cols = self::SYO;
                if ((int) $s['rewymd'] === (int) $s['entymd']) {
                    $cols[] = 'biko';
                }
                foreach (array_diff($cols, explode(',', (string) $this->option('ignore'))) as $c) {
                    if (self::norm($s[$c] ?? null) !== self::norm($bs[$i][$c] ?? null)) {
                        $byCol["syo.$c"] = ($byCol["syo.$c"] ?? 0) + 1;
                        if (self::cap($capCnt, "syo.$c", (int) $this->option('samples'))) {
                            $samples[] = "{$r->mituno} 見積書#{$i}.$c 保存[" . self::norm($s[$c]) . '] 組立[' . self::norm($bs[$i][$c] ?? null) . '] ' . self::norm($s['heyam']);
                        }
                        $badSyo = true;
                    }
                }
            }
            if ($badSyo) {
                $stat['syo']++;
            }
            if (! $bad && ! $badMei && ! $badSyo) {
                $stat['ok']++;
                $stat["ok_{$variant}"] = ($stat["ok_{$variant}"] ?? 0) + 1;
            }
        }
        $this->line(json_encode($stat, JSON_UNESCAPED_UNICODE));
        arsort($byCol);
        $this->line(json_encode($byCol, JSON_UNESCAPED_UNICODE));
        foreach ($samples as $s) {
            $this->line($s);
        }

        return 0;
    }

    private static function cap(array &$cnt, string $k, int $max): bool
    {
        $cnt[$k] = ($cnt[$k] ?? 0) + 1;

        return $cnt[$k] <= $max;
    }

    private static function writable(array $r): bool
    {
        foreach (['tanka', 'mitgak', 'suryo'] as $c) {
            $v = $r[$c] ?? null;
            if ($v === null || (is_float($v) && floor($v) !== $v)) {
                return false;
            }
        }

        return mb_strlen(rtrim((string) $r['heyam'], ' ')) <= 40;
    }

    private static function names(array $rows): string
    {
        return implode(',', array_map(static fn ($x) => mb_substr(rtrim((string) $x['heyam']), 0, 8) . '/' . $x['mitgak'], array_slice($rows, 0, 40)));
    }

    private static function norm(mixed $v): string
    {
        if (is_string($v) && preg_match('/^[+-]?\d+$/', $v) === 1) {
            $v = (int) $v; // 現行は文字で INSERT していたので「03」は 3 になる
        }
        if ($v === null) {
            return '';
        }
        if (is_float($v) && floor($v) === $v) {
            $v = (int) $v;
        }

        return rtrim(str_replace("\r\n", "\n", (string) $v), " \n");
    }
}
