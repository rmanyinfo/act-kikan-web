<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Common\RyokinMasterRepository;
use App\Services\Common\Seikyu\SeikyuKingakuCalc;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 請求金額の照合（読むだけ）
 *
 *   php artisan seikyu:verify --from=20240101 --to=20991231
 *
 * 請求（f_seikyu）のうち、その予約の最後の請求で、請求のあとに予約共通・予約詳細が変わっていないものについて、
 * 今の予約の状態から請求入力の版の計算（SeikyuKingakuCalc）をし直し、保存されている値と比べる。
 *   ・使用料合計 gokeir ＝ CInt(OUTSIYOR)（種類 3・7・Z・S）
 *   ・施設使用料 sisetr ＝ CInt(OUTSISE)（請求状態に左右されない「全額・初めての請求」だけ）
 * 請求状態（計算に渡す seiinf）は、その前の請求の種類（無ければ空）とする。
 * 請求済額（seisum）などは請求のときに書き換わるため、それを使う値は比べない。
 *
 * 2026-12-02 古屋さん依頼「請求：予約が変わっていない f_seikyu の行で照合（読むだけ）」
 */
class SeikyuVerify extends Command
{
    protected $signature = 'seikyu:verify {--from=20240101} {--to=20991231}';

    protected $description = '請求金額を保存済みの請求と照合する（読むだけ）';

    /** 確定の処理が作るダミー予約の催物名（docs/解析/入金・確定.md 3 章） */
    private const DUMMY_MOYONM = ['サポートサービス確定', 'サポートサービス支払', '別紙のとおり', '月極駐車場', '預り金'];

    public function handle(RyokinMasterRepository $master): int
    {
        $rows = DB::select((string) file_get_contents(resource_path('sql/Common/Seikyu/verify_List.sql')), ['from' => (int) $this->option('from'), 'to' => (int) $this->option('to')]);
        $calc = new SeikyuKingakuCalc();
        $hs = fn (string $s, string $h) => $master->heyashiyoryo($s, $h);
        $stat = [];
        $samples = [];
        foreach ($rows as $r) {
            // 確定の処理が作るダミー予約の請求は、請求入力の計算で作られないので別に数える
            // （サポートサービス確定・支払＝手数料・支払額のマイナス、その他使用料・月極駐車場＝その他確定の画面）
            // 2026-12-02 古屋さん依頼「入金・確定の処理の解析」で作られる場所を確かめたため、金額での推定から催物名での判定に変更
            if (in_array(trim((string) $r->moyonm), self::DUMMY_MOYONM, true)) {
                $key = "{$r->seisyu}(" . trim((string) $r->moyonm) . ')';
                $stat[$key] ??= ['n' => 0, 'ng_f' => 0, 'gokeir' => 0, 'sisetr' => 0, 'sisetr_n' => 0];
                $stat[$key]['n']++;
                $stat[$key]['betsu'] = ($stat[$key]['betsu'] ?? 0) + 1;
                continue;
            }
            $kyotu = (array) DB::selectOne((string) file_get_contents(resource_path('sql/Common/Seikyu/kyotu_Read.sql')), ['ynendo' => $r->snendo, 'yrenbn' => $r->srenbn]);
            $syosai = array_map(static fn ($x) => (array) $x, DB::select((string) file_get_contents(resource_path('sql/Common/Seikyu/syosai_List.sql')), ['ynendo' => $r->snendo, 'yrenbn' => $r->srenbn]));
            $seijyo = (string) ($r->prev_seisyu ?? '');
            $res = $calc->main(0, (string) $r->seisyu, $seijyo, 0, $kyotu, $syosai, $hs);
            $key = "{$r->seisyu}" . ($seijyo === '' ? '(初回)' : "(前{$seijyo})");
            $stat[$key] ??= ['n' => 0, 'ng_f' => 0, 'gokeir' => 0, 'sisetr' => 0, 'sisetr_n' => 0];
            $stat[$key]['n']++;
            if (! $res['ok']) {
                $stat[$key]['ng_f']++;
                continue;
            }
            $g = SeikyuKingakuCalc::cint($res['out']['OUTSIYOR']);
            if ($g !== (int) $r->gokeir) {
                $stat[$key]['gokeir']++;
                $samples[] = "{$r->snendo}-{$r->srenbn}-{$r->seieda} {$key} gokeir 保存{$r->gokeir} 計算{$g}";
            }
            if ($r->seisyu === 'Z' && $seijyo === '') {
                $stat[$key]['sisetr_n']++;
                $s = SeikyuKingakuCalc::cint($res['out']['OUTSISE']);
                if ($s !== (int) $r->sisetr) {
                    $stat[$key]['sisetr']++;
                    $samples[] = "{$r->snendo}-{$r->srenbn}-{$r->seieda} {$key} sisetr 保存{$r->sisetr} 計算{$s}";
                }
            }
        }
        $this->line('対象 ' . count($rows) . ' 件（その予約の最後の請求で、請求のあとに予約が変わっていないもの）');
        ksort($stat);
        foreach ($stat as $k => $v) {
            $this->line(sprintf('  %-8s %5d 件：使用料合計の不一致 %d、施設使用料の不一致 %d／%d、計算できない %d、別の経路 %d', $k, $v['n'], $v['gokeir'], $v['sisetr'], $v['sisetr_n'], $v['ng_f'], $v['betsu'] ?? 0));
        }
        foreach (array_slice($samples, 0, 25) as $s) {
            $this->line('  ' . $s);
        }

        return self::SUCCESS;
    }
}
