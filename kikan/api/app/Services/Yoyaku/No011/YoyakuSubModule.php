<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

/**
 * 現行 Act.Yoyaku.SubModule のうち、DB を読まない小さなもの（予約詳細の登録で使う）
 *
 *   checkTime        … ModuleCheckTime（時刻の入力チェック）
 *   jikantaiHenkan   … ModuleJikantaiHenkan（使用時間帯 → 開始・終了時刻。部屋・運用条件は呼ぶ側で読んで渡す）
 * 予約状況チェック（ModuleYoyakuJyokyoCheck）は DB を読むので、No011SyosaiTourokuService の中に置いた。
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
final class YoyakuSubModule
{
    /**
     * 現行 ModuleCheckTime.MAIN_SEC（空は OK。3〜4桁の数で、時 3〜27・分 0〜59・2700 以下）
     *
     * @return int RET（0：正しい 1：誤り）
     */
    public static function checkTime(string $t): int
    {
        if ($t === '') {
            return 0;
        }
        // 現行 IsNumeric（前後の空白・桁区切りのカンマも数として読む）
        if (! is_numeric(str_replace(',', '', trim($t)))) {
            return 1;
        }
        $len = mb_strlen($t);
        if ($len < 3) {
            return 1;
        }
        $hs = $len === 3 ? mb_substr($t, 0, 1) : mb_substr($t, 0, 2);
        $ms = $len === 3 ? mb_substr($t, 1, 2) : mb_substr($t, 2, 2);
        // 現行 CInt（変換できなければ例外 → RET 1）
        if (! is_numeric(trim($hs)) || ! is_numeric(trim($ms))) {
            return 1;
        }
        $hour = (int) round((float) $hs);
        $minute = (int) round((float) $ms);
        if ($hour < 3 || 27 < $hour) {
            return 1;
        }
        if (59 < $minute) {
            return 1;
        }
        if (2700 < (float) str_replace(',', '', trim($t))) {
            return 1;
        }

        return 0;
    }

    /**
     * 現行 ModuleJikantaiHenkan.MAIN_SEC（使用時間帯から開始・終了時刻を運用条件で出す）
     *
     * 時間区分（timkbn）は時間帯基準日で選ぶ（2026-01-26 現行）。時間区分が 1〜3 でなければ、時刻は空のまま RET 0（現行どおり）。
     *
     * @param array<string, mixed>|null $heya m_heya（無ければ RET 1）
     * @param array<string, mixed>|null $unyo m_unyojyoken recno 1（無ければ RET 1）
     * @return array{RET:int, sta:string, end:string}
     */
    public static function jikantaiHenkan(?array $heya, ?array $unyo, string $j1, string $j2, int $ymd): array
    {
        $ng = ['RET' => 1, 'sta' => '', 'end' => ''];
        $ok = in_array([$j1, $j2], [['A', ''], ['P', ''], ['N', ''], ['Z', ''], ['', 'A'], ['', 'P'], ['', 'N'], ['', 'Z'], ['A', 'P'], ['P', 'N']], true);
        if (! $ok || $heya === null || $unyo === null) {
            return $ng;
        }
        $h = static fn (string $c): int => (int) ($heya[$c] ?? 0);
        if ($ymd >= $h('btekib2')) {
            $ixa = $ymd >= $h('btekib3') ? ($ymd >= $h('btekib4') ? $h('timkbn4') : $h('timkbn3')) : $h('timkbn2');
        } else {
            $ixa = $h('timkbn');
        }
        if (! in_array($ixa, [1, 2, 3], true)) {
            return ['RET' => 0, 'sta' => '', 'end' => ''];
        }
        $u = static fn (string $c): string => (string) (int) ($unyo[$c . $ixa] ?? 0);
        $key = $j1 . '|' . $j2;
        [$sta, $end] = match ($key) {
            'A|', '|A' => ['asta', 'aend'],
            'P|', '|P' => ['psta', 'pend'],
            'N|', '|N' => ['nsta', 'nend'],
            'Z|', '|Z', 'A|P' => $key === 'A|P' ? ['asta', 'pend'] : ['asta', 'nend'],
            'P|N' => ['psta', 'nend'],
        };

        return ['RET' => 0, 'sta' => $u($sta), 'end' => $u($end)];
    }
}
