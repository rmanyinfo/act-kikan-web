<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Common\Nyukin\NyukinFuriwake;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 入金の振り分けの照合（読むだけ）
 *
 *   php artisan nyukin:verify --from=20240101
 *
 * 入金処理日が期間内の入金がある請求について、その請求の入金を番号の順にたどり、
 * 1件ごとに「その前までの入金済額」で NyukinFuriwake を計算して、保存されている内訳（施設・諸室・備品・冷暖房・その他・サポート）と比べる。
 * 入金残高（zandak）・うち消費税（syozei）も比べる。次の入金へは保存されている値で進む（1件の違いが後ろに広がらないように）。
 * ダミー予約（確定の処理が作る請求）と、預り金・還付の入金区分は除く。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
 */
class NyukinVerify extends Command
{
    protected $signature = 'nyukin:verify {--from=20240101} {--to=20991231}';

    protected $description = '入金の振り分けを保存済みの入金と照合する（読むだけ）';

    private const DUMMY = ['サポートサービス確定', 'サポートサービス支払', '別紙のとおり', '月極駐車場', '預り金'];

    private const K = ['siskin', 'syokin', 'bihkin', 'reikin', 'takin', 'sazukin'];

    private const N2S = ['siskin' => 'sisetn', 'syokin' => 'syosin', 'bihkin' => 'bihinn', 'reikin' => 'rein', 'takin' => 'sonotn', 'sazukin' => 'ssrn'];

    public function handle(): int
    {
        $keys = DB::select(
            'SELECT DISTINCT n.snendo, n.srenbn, n.seieda FROM f_nyukin n
             INNER JOIN f_yoyakukyotu k ON k.ynendo = n.snendo AND k.yrenbn = n.srenbn
             WHERE n.syorib BETWEEN ? AND ? AND trim(k.moyonm) NOT IN (?, ?, ?, ?, ?)
             ORDER BY 1, 2, 3',
            [(int) $this->option('from'), (int) $this->option('to'), ...self::DUMMY]
        );
        $stat = [];
        $byCol = [];
        $samples = [];
        foreach ($keys as $key) {
            $s = (array) DB::selectOne('SELECT * FROM f_seikyu WHERE snendo = ? AND srenbn = ? AND seieda = ?', [$key->snendo, $key->srenbn, $key->seieda]);
            if ($s === []) {
                continue;
            }
            $chos = ['ae' => 0, 'bf' => 0, 'cg' => 0, 'dh' => 0];
            foreach (['ae' => ['A', 'E'], 'bf' => ['B', 'F'], 'cg' => ['C', 'G'], 'dh' => ['D', 'H']] as $c => [$a, $b]) {
                $chos[$c] = (int) (DB::selectOne(
                    'SELECT sum(siryo) AS siryo FROM f_seikyumeisai WHERE snendo = ? AND srenbn = ? AND seieda = ? AND (bisykb = ? OR bisykb = ?)',
                    [$key->snendo, $key->srenbn, $key->seieda, $a, $b]
                )->siryo ?? 0);
            }
            $list = DB::select('SELECT * FROM f_nyukin WHERE snendo = ? AND srenbn = ? AND seieda = ? ORDER BY nnendo, nrenbn', [$key->snendo, $key->srenbn, $key->seieda]);
            // 入金の前の状態から始める
            $cur = $s;
            foreach (self::N2S as $sk) {
                $cur[$sk] = 0;
            }
            $cur['gokein'] = 0;
            foreach ($list as $nObj) {
                $n = (array) $nObj;
                $from = (int) $this->option('from');
                $to = (int) $this->option('to');
                $target = (int) $n['nyukbn'] === 0 && (int) ($n['azukin'] ?? 0) === 0 && (int) $n['syorib'] >= $from && (int) $n['syorib'] <= $to;
                if ($target) {
                    $gokkin = (int) $n['gokkin'];
                    $torkbn = (int) ($n['torkbn'] ?? 0);
                    $orig = null;
                    $kind = $gokkin >= 0 ? '入金' : ($torkbn !== 0 ? '取消(理由あり)' : 'マイナス(理由なし)');
                    if ($gokkin < 0 && $torkbn !== 0) {
                        $sp = explode('-', trim((string) $n['biko']));
                        if (count($sp) >= 2 && ctype_digit($sp[0]) && ctype_digit($sp[1])) {
                            $r = DB::selectOne('SELECT * FROM f_nyukin WHERE nnendo = ? AND nrenbn = ?', [(int) $sp[0], (int) $sp[1]]);
                            $orig = $r === null ? null : (array) $r;
                        }
                    }
                    $sf = (int) $n['syorib'] >= NyukinFuriwake::SUPPORT_FIRST_FROM;
                    $o = NyukinFuriwake::calc($cur, $chos, $gokkin, $torkbn, $orig, $sf);
                    $diff = [];
                    foreach (self::K as $k) {
                        if ($o[$k] !== (int) $n[$k]) {
                            $diff[] = "{$k} 保存{$n[$k]} 計算{$o[$k]}";
                            $byCol[$k] = ($byCol[$k] ?? 0) + 1;
                        }
                    }
                    $zandak = ((int) $s['gokeis'] - (int) $cur['gokein']) - $gokkin;
                    if ($zandak !== (int) $n['zandak']) {
                        $diff[] = "zandak 保存{$n['zandak']} 計算{$zandak}";
                        $byCol['zandak'] = ($byCol['zandak'] ?? 0) + 1;
                    }
                    if (NyukinFuriwake::syozei($gokkin) !== (int) $n['syozei'] && (int) $n['syorib'] >= 20230619) {
                        $diff[] = "syozei 保存{$n['syozei']}";
                        $byCol['syozei'] = ($byCol['syozei'] ?? 0) + 1;
                    }
                    $stat[$kind] ??= ['n' => 0, 'ok' => 0];
                    $stat[$kind]['n']++;
                    if ($diff === []) {
                        $stat[$kind]['ok']++;
                    } else {
                        $samples[] = sprintf('%02d-%06d（請求 %02d%05d-%02d）%s %s', $n['nnendo'], $n['nrenbn'], $key->snendo, $key->srenbn, $key->seieda, $kind, implode(', ', array_slice($diff, 0, 4)));
                    }
                }
                // 保存されている値で次へ
                foreach (self::N2S as $nk => $sk) {
                    $cur[$sk] = (int) $cur[$sk] + (int) $n[$nk];
                }
                $cur['gokein'] = (int) $cur['gokein'] + (int) $n['gokkin'];
            }
        }
        foreach ($stat as $k => $v) {
            $this->line(sprintf('  %-16s %6d 件　一致 %d', $k, $v['n'], $v['ok']));
        }
        arsort($byCol);
        foreach ($byCol as $c => $v) {
            $this->line("  列 {$c}: {$v}");
        }
        foreach (array_slice($samples, 0, 25) as $x) {
            $this->line('  ' . $x);
        }

        return self::SUCCESS;
    }
}
