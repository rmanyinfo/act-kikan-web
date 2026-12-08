<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Kensaku;

use App\Repositories\WebYoyaku\KensakuRepository;
use App\Repositories\WebYoyaku\YoyakuJyokyoRepository;
use App\Services\WebYoyaku\Common\HolydayCalendar;
use App\Services\WebYoyaku\Common\WebSettings as WS;
use Illuminate\Support\Carbon;

/**
 * 空き室・検索（ログイン不要の画面）
 *   No.96  TP0001 空き室情報（トップ）          現行 shared/modules/actions/TP0001/default.php
 *   No.129 SE0001 施設名から検索（条件）        現行 SE0001/default.php
 *   No.130 SE0002 施設名から検索（予約状況）    現行 SE0002/default.php・SE0002.tpl
 *   No.131 CA0001 カレンダーから検索            現行 CA0001/default.php・CA0001.tpl
 *   No.132 FA0001 施設名から空き状況検索        現行 FA0001/default.php・FA0001.tpl
 *
 * 日付の計算は、現行と同じ strtotime の書き方（"7 month + 1 day" など）をそのまま使う（月末の繰り上がりも現行と同じになる）。
 * 予約状況（f_yoyakujyokyo）は基幹 DB を読むだけ。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class KensakuService
{
    public function __construct(
        private readonly KensakuRepository $web,
        private readonly YoyakuJyokyoRepository $jyokyo,
        private readonly HolydayCalendar $cal,
    ) {
    }

    /** 今の時刻（テストでは Carbon::setTestNow で変えられる） */
    private function now(): int
    {
        return Carbon::now()->getTimestamp();
    }

    /** 現行の「今」の表示（SE0002・CA0001 の p.date）に使う */
    public function nowInfo(): array
    {
        $t = $this->now();

        return ['y' => (int) date('Y', $t), 'm' => (int) date('n', $t), 'd' => (int) date('j', $t),
            'h' => date('H', $t), 'i' => date('i', $t), 'w' => (int) date('w', $t)];
    }

    /** PHP の「真」と同じ（現行の if($row['kisei1']) など。"" と "0" と null は偽） */
    private static function truthy(mixed $v): bool
    {
        return (bool) $v;
    }

    // ───────────────────────── No.96 TP0001 ─────────────────────────

    /**
     * 空き室情報（直前割引の部屋の空き数）。先頭 8 日ぶん。
     * 当日は全部 ×、翌日は 21 時を過ぎたら全部 ×、それ以外は空き数（0 は ×）。
     *
     * @return list<array<string, mixed>>
     */
    public function tp0001(): array
    {
        $now = $this->now();
        $today = date('Ymd', $now);
        $tomorrow = date('Ymd', $now + 24 * 60 * 60);
        $late = (int) date('H', $now) >= 21;
        $holy = array_flip($this->cal->holydays());

        $out = [];
        foreach ($this->web->akisuuList() as $i => $row) {
            if ($i >= 8) {
                break;
            }
            $ymd = (string) $row['taiymd'];
            $t = strtotime($ymd);
            $closed = $ymd === $today || ($ymd === $tomorrow && $late);
            $cnt = static fn ($v) => (! $closed && (int) $v > 0) ? (int) $v : null;
            $out[] = [
                'y' => (int) date('Y', $t), 'm' => (int) date('n', $t), 'd' => (int) date('j', $t), 'w' => (int) date('w', $t),
                'holyday' => isset($holy[$ymd]),
                'cells' => [$cnt($row['acnt'] ?? 0), $cnt($row['pcnt'] ?? 0), $cnt($row['ncnt'] ?? 0)],
            ];
        }

        return $out;
    }

    // ───────────────────────── No.129 SE0001 ─────────────────────────

    /** 年・月の選択肢と、施設による上限の年月 */
    public function se0001Init(): array
    {
        $now = $this->now();
        $nowDate = date('Ym', $now) . '01';
        $nowDateFC = date('Ymd', $now);

        // 3時間前には締め切る（今月の分は 3 時間後の年月）
        $dispymd = [];
        $t3 = strtotime('3 hours', $now);
        $dispymd[(int) date('Y', $t3)][(int) date('n', $t3)] = (int) date('n', $t3);
        for ($i = 1; $i <= 19; $i++) {
            $t = strtotime(sprintf('%d month', $i), strtotime($nowDate));
            $dispymd[(int) date('Y', $t)][(int) date('n', $t)] = (int) date('n', $t);
        }

        $years = [];
        foreach ($dispymd as $y => $months) {
            $years[] = ['year' => $y, 'months' => array_values($months)];
        }

        return [
            'years' => $years,
            'endSideYmForCenter'    => (int) date('Ym', strtotime('7 month', strtotime($nowDateFC))),
            'endSideYmForMusicHole' => (int) date('Ym', strtotime('13 month', strtotime($nowDateFC))),
        ];
    }

    // ───────────────────────── No.130 SE0002 ─────────────────────────

    /**
     * 選択施設の予約状況カレンダー
     *
     * @param list<string> $instchk
     * @param string|null  $clientcd ログイン中の利用者（現行 $_SESSION['AD']['uid']）。続けての予約の制限に使う
     */
    public function se0002(int $year, int $month, array $instchk, ?string $clientcd): array
    {
        $now = $this->now();
        $sysYear = sprintf('%04d', $year);
        $sysMon = sprintf('%02d', $month);
        $first = mktime(0, 0, 0, $month, 1, $year);
        $sysWeek = (int) date('w', $first);
        $days = (int) date('d', mktime(0, 0, 0, $month + 1, 0, $year));

        // 3時間前には締め切る※前日の9:00PMには次の日の予約が閉じられる
        $nowDate = date('Ymd', strtotime('3 hours', $now));
        $endDate = [
            'cong'       => date('Ymd', strtotime('7 month + 1 day', strtotime($nowDate))),
            'center'     => date('Ymd', strtotime('7 month + 1 day', strtotime($nowDate))),
            'music_hole' => date('Ymd', strtotime('13 month + 1 day', strtotime($nowDate))),
            'hole'       => date('Ymd', strtotime('19 month + 1 day', strtotime($nowDate))),
        ];

        // 選択施設（まとまりごとの名前）
        $groups = ['cong' => [], 'comm' => [], 'hole' => [], 'block' => []];
        foreach ($instchk as $cd) {
            $name = WS::INST[$cd] ?? '';
            if (in_array($cd, WS::CONG_NO, true)) {
                $groups['cong'][] = $name;
            }
            if (in_array($cd, WS::COMM_NO, true)) {
                $groups['comm'][] = $name;
            }
            if (in_array($cd, WS::HOLE_NO, true)) {
                $groups['hole'][] = $name;
            }
            if (in_array($cd, WS::BLOCK_NO_D, true)) {
                $groups['block'][] = $name;
            }
        }
        $groups = array_map(static fn ($l) => implode('、', $l), $groups);

        // 予約状況データ（音楽工房ホールと、選んだ部屋をばらしたもの）
        $cds = [WS::MUSIC_HOLE_CODE];
        foreach ($instchk as $cd) {
            foreach (explode('/', $cd) as $one) {
                $cds[] = $one;
            }
        }
        $results = $this->jyokyo->range((int) ($sysYear . $sysMon . '00') + 1, (int) ($sysYear . $sysMon . '31'), array_values(array_unique($cds)));

        $rows = [];
        foreach ($results as $row) {
            $cd = $row['sisecd'] . '-' . $row['heyacd'];
            $ymd = (string) $row['taiymd'];
            $rows[$ymd][$cd] ??= [];
            $r = &$rows[$ymd][$cd];
            // 現行は予約共通（f_yoyakukyotu）との結合をやめたあとも kokcd・dankai・ynendo・yrenbn を見ていた（値は無い）。
            // そのため「連続部屋制限」は、ログイン中で、予約番号が 0（規制だけで埋まっている）ときに働く。現行どおりにする。
            $limit = in_array($cd, WS::PROHIB_NO, true) && $clientcd !== null && $clientcd !== '';
            if ((int) $row['yoyano1'] !== 0 || self::truthy($row['kisei1'])) {
                $r['yoyflg1'] = '*';
                if ($limit && (int) $row['yoyano1'] === 0) {
                    $r['yoyflg2'] = '*';
                }
            }
            if ((int) $row['yoyano2'] !== 0 || self::truthy($row['kisei2'])) {
                $r['yoyflg2'] = '*';
                if ($limit && (int) $row['yoyano2'] === 0) {
                    $r['yoyflg1'] = '*';
                    $r['yoyflg3'] = '*';
                }
            }
            if ((int) $row['yoyano3'] !== 0 || self::truthy($row['kisei3'])) {
                $r['yoyflg3'] = '*';
                if ($limit && (int) $row['yoyano3'] === 0) {
                    $r['yoyflg2'] = '*';
                }
            }
            unset($r);
        }

        // 続き部屋は、どれか 1 つが埋まっていれば埋まり
        foreach ($instchk as $chkcd) {
            $parts = explode('/', $chkcd);
            if (count($parts) <= 1) {
                continue;
            }
            foreach ($rows as $ymd => $row) {
                foreach ($parts as $cd) {
                    foreach (['yoyflg1', 'yoyflg2', 'yoyflg3'] as $f) {
                        if (($row[$cd][$f] ?? '') === '*') {
                            $rows[$ymd][$chkcd][$f] = '*';
                        }
                    }
                }
            }
        }

        // 音楽工房ホールが埋まっていれば、23〜27音楽セミナー室も埋まり
        foreach ($rows as $ymd => $row) {
            foreach (['yoyflg1', 'yoyflg2', 'yoyflg3'] as $f) {
                if (($rows[$ymd][WS::MUSIC_HOLE_CODE][$f] ?? '') === '*') {
                    foreach (WS::MUSIC_ROOM as $mcd) {
                        $rows[$ymd][$mcd][$f] = '*';
                    }
                }
            }
        }

        $holy = [];
        foreach ($this->cal->holydays() as $v) {
            $t = strtotime($v);
            $holy[date('Y', $t)][date('m', $t)][(int) date('j', $t)] = true;
        }

        $endSideDispYmForCenter = (int) date('Ym', strtotime($nowDate . '-1 day +6 month'));
        $sysYm = (int) ($sysYear . $sysMon);

        $cals = [];
        foreach ($instchk as $dispcd) {
            $endDateFor = $endDate['cong'];
            if ($dispcd === WS::MUSIC_HOLE_CODE) {
                $endDateFor = $endDate['music_hole'];
            } elseif (in_array($dispcd, WS::COMM_NO, true)) {
                $endDateFor = $endDate['center'];
            } elseif (in_array($dispcd, WS::BLOCK_NO_D, true) || in_array($dispcd, WS::HOLE_NO, true)) {
                $endDateFor = $endDate['hole'];
            }

            // 現行テンプレートの週の組み立て（最大 6 週。1 日の曜日から始め、月末で終わる）
            $weeks = [];
            $dispDayDef = 0;
            $firstFlgDef = true;
            for ($j = 0; $j <= 5; $j++) {
                $dispDay = $dispDayDef;
                $firstFlg = $firstFlgDef;
                $cells = [];
                for ($k = 0; $k <= 6; $k++) {
                    if ($firstFlg && $k === $sysWeek) {
                        $firstFlg = false;
                    }
                    // 現行は「この枠に入る日（dispDay+1）」が祝日かで赤くしていた（空きの枠も同じ見方）
                    $ishly = ! empty($holy[$sysYear][$sysMon][$dispDay + 1]);
                    $cls = ($k === 0 || $ishly) ? 'sun' : ($k === 6 ? 'sat' : '');
                    if (! $firstFlg && $dispDay < $days) {
                        $dispDay++;
                        $dispDate = $sysYear . $sysMon . sprintf('%02d', $dispDay);
                        if ($dispDate < $nowDate || $dispDate >= $endDateFor) {
                            $marks = ['-', '-', '-'];
                        } else {
                            $st = $rows[$dispDate][$dispcd] ?? [];
                            $marks = array_map(static fn ($f) => ($st[$f] ?? '') === '*' ? '×' : '○', ['yoyflg1', 'yoyflg2', 'yoyflg3']);
                        }
                        $cells[] = ['label' => $dispDay . '(' . WS::WEEK_JP[$k] . ')', 'cls' => $cls, 'marks' => $marks];
                    } else {
                        $cells[] = ['label' => '-', 'cls' => $cls, 'marks' => ['-', '-', '-']];
                    }
                }
                $weeks[] = $cells;
                $dispDayDef = $dispDay;
                $firstFlgDef = $firstFlg;
                if ($dispDayDef >= $days) {
                    break;
                }
            }

            $cals[] = [
                'cd'     => $dispcd,
                'name'   => WS::INST[$dispcd] ?? '',
                'url'    => WS::INST_URL[$dispcd] ?? '',
                'weeks'  => $weeks,
                // 研修交流センターの部屋は、Web予約できる月ならバナー（../admin/?from=search）を出す
                'banner' => in_array($dispcd, WS::COMM_NO, true) && $endSideDispYmForCenter >= $sysYm,
            ];
        }

        return [
            'sysYear' => (int) $sysYear,
            'sysMon'  => (int) $sysMon,
            'groups'  => $groups,
            'cals'    => $cals,
            'now'     => $this->nowInfo(),
        ];
    }

    // ───────────────────────── No.131 CA0001 ─────────────────────────

    /** 年・月・日の選択肢とカレンダー（19 か月先まで。祝日・休館日の印つき） */
    public function ca0001Init(): array
    {
        $now = $this->now();
        $nowDate = date('Ym', $now) . '01';
        $nowDateFC = date('Ymd', $now);
        $day = (int) date('j', strtotime('3 hours', $now));
        $endDate = (int) date('Ymd', strtotime('19 month + 1 day', strtotime($nowDateFC)));

        $months = [];
        for ($i = 0; $i <= 19; $i++) {
            $base = strtotime(sprintf('%d month', $i), strtotime($nowDate));
            $tmpYm = date('Ym', $base);
            $year = (int) date('Y', $base);
            $mon = (int) date('n', $base);
            $incDay = (int) date('t', $base);
            $startDay = $i === 0 ? $day : 1;
            $days = [];
            for ($j = 1; $j <= $incDay; $j++) {
                if ((int) ($tmpYm . sprintf('%02d', $j)) >= $endDate) {
                    continue;
                }
                $days[$j] = ['d' => $j, 'w' => (int) date('w', strtotime("{$year}-{$mon}-{$j}")), 'hide' => $j < $startDay, 'holiday' => false, 'closing' => false];
            }
            $months["{$year}-{$mon}"] = ['year' => $year, 'mon' => $mon, 'days' => $days];
        }
        foreach ([['holiday', $this->cal->holydays()], ['closing', $this->cal->closingDays()]] as [$key, $list]) {
            foreach ($list as $v) {
                $t = strtotime($v);
                $k = (int) date('Y', $t) . '-' . (int) date('n', $t);
                $d = (int) date('j', $t);
                if (isset($months[$k]['days'][$d])) {
                    $months[$k]['days'][$d][$key] = true;
                }
            }
        }

        return [
            'months' => array_values(array_map(static fn ($m) => [...$m, 'days' => array_values($m['days'])], $months)),
            'now'    => $this->nowInfo(),
        ];
    }

    /** 指定の日・区分で使える施設 */
    public function ca0001Search(int $fromYear, int $fromMonth, int $fromDay, string $apn): array
    {
        $now = $this->now();
        $nowDateFC = date('Ymd', $now);

        $instCd = [];
        foreach ($this->web->instList() as $row) {
            $code = implode('/', array_map(static fn ($h) => $row['sisecd'] . '-' . $h, explode('/', (string) $row['heyacd'])));
            $instCd[$code] = $row;
        }

        $inst = WS::INST;
        unset($inst['0-0'], $inst[WS::CONG_ALL], $inst[WS::COMM_ALL]); // 全館は含めない

        $booked = [];
        foreach ($inst as $cd => $name) {
            $sise = explode('-', $cd)[0];
            $booked[$cd] = array_merge(
                ['inst' => WS::INST_PART[$sise] ?? '', 'name' => $name, 'yoyflg1' => '-', 'yoyflg2' => '-', 'yoyflg3' => '-'],
                $instCd[$cd] ?? [],
            );
        }

        $fromYmd = (int) date('Ymd', strtotime("{$fromYear}-{$fromMonth}-{$fromDay}"));
        foreach ($this->jyokyo->day($fromYmd) as $row) {
            $cd = $row['sisecd'] . '-' . $row['heyacd'];
            if (! isset($booked[$cd])) {
                continue; // そもそも施設データ（$TBL_INST）が存在しないなら含めない
            }
            foreach ([1, 2, 3] as $n) {
                if (($row["yoyflg{$n}"] ?? '') === '*' || self::truthy($row["kisei{$n}"] ?? '')) {
                    $booked[$cd]["yoyflg{$n}"] = '*';
                }
            }
        }

        // 表示期限外の施設は外す（今日から 7・13・19 か月）
        $endCong = (int) date('Ymd', strtotime('7 month', strtotime($nowDateFC)));
        $endCenter = $endCong;
        $endMusic = (int) date('Ymd', strtotime('13 month', strtotime($nowDateFC)));
        $endHole = (int) date('Ymd', strtotime('19 month', strtotime($nowDateFC)));
        foreach ($booked as $cd => $val) {
            $s = $val['sisecd'] ?? null;
            if ($cd === WS::MUSIC_HOLE_CODE && $endMusic < $fromYmd) {
                unset($booked[$cd]);
            } elseif ($s === '03' && $endCong < $fromYmd) {
                unset($booked[$cd]);
            } elseif ($s === '21' && $endCenter < $fromYmd && $cd !== WS::MUSIC_HOLE_CODE) {
                unset($booked[$cd]);
            } elseif (($s === '01' || $s === '02' || $s === '11') && $endHole < $fromYmd) {
                unset($booked[$cd]);
            }
        }

        $hit = static function (?array $b) use ($apn): bool {
            $f1 = ($b['yoyflg1'] ?? '') === '*';
            $f2 = ($b['yoyflg2'] ?? '') === '*';
            $f3 = ($b['yoyflg3'] ?? '') === '*';

            return ($apn === 'A' && $f1) || ($apn === 'P' && $f2) || ($apn === 'N' && $f3)
                || ($apn === 'AP' && ($f1 || $f2)) || ($apn === 'PN' && ($f2 || $f3)) || ($apn === 'Z' && ($f1 || $f2 || $f3));
        };

        // 続き部屋：どれか 1 つが埋まっていれば外す
        $snapshot = $booked;
        foreach ($snapshot as $cd => $val) {
            $parts = explode('/', $cd);
            if (count($parts) <= 1) {
                continue;
            }
            foreach ($parts as $one) {
                if ($hit($booked[$one] ?? null)) {
                    unset($booked[$cd]);
                }
            }
        }
        // 1 部屋：埋まっていれば外す
        foreach ($booked as $cd => $val) {
            if ($hit($val)) {
                unset($booked[$cd]);
            }
        }

        // Web予約できる部屋があるか（予約限度日：６ヶ月先の当日の前日まで）
        $hasCommNo = false;
        $endBook = (int) date('Ymd', strtotime('6 month -1 day', strtotime($nowDateFC)));
        if ($endBook >= $fromYmd) {
            foreach (array_keys($booked) as $cd) {
                if (in_array($cd, WS::COMM_NO, true)) {
                    $hasCommNo = true;
                    break;
                }
            }
        }

        $list = [];
        foreach ($booked as $cd => $b) {
            $list[] = [
                'cd' => $cd, 'inst' => $b['inst'], 'name' => $b['name'], 'sisecd' => $b['sisecd'] ?? '',
                't1' => (int) ($b['t1'] ?? 0), 't2' => (int) ($b['t2'] ?? 0), 't3' => (int) ($b['t3'] ?? 0), 'm1' => (int) ($b['m1'] ?? 0),
                'a' => (int) ($b['a'] ?? 0), 'p' => (int) ($b['p'] ?? 0), 'n' => (int) ($b['n'] ?? 0), 'z' => (int) ($b['z'] ?? 0),
            ];
        }

        return ['bookedCd' => $list, 'hasCommNo' => $hasCommNo, 'apnName' => WS::APN_MANAGE[$apn] ?? '', 'now' => $this->nowInfo()];
    }

    // ───────────────────────── No.132 FA0001 ─────────────────────────

    /** 期間の年・月・日の選択肢（日ごとに「センターの期限外」「音楽工房ホールの期限外」「休館日」の印） */
    public function fa0001Init(): array
    {
        $now = $this->now();
        $nowDate = date('Ym', $now) . '01';
        $nowDateFC = date('Ymd', $now);
        $day = (int) date('j', strtotime('3 hours', $now));

        $endSideDate = (int) date('Ymd', strtotime('19 month', strtotime($nowDateFC)));
        $endCenter = date('Ymd', strtotime('7 month', strtotime($nowDateFC)));
        $endMusic = date('Ymd', strtotime('13 month', strtotime($nowDateFC)));
        $endYmCenter = (int) date('Ym', strtotime('7 month', strtotime($nowDateFC)));
        $endYmMusic = (int) date('Ym', strtotime('13 month', strtotime($nowDateFC)));
        $endYCenter = (int) date('Y', strtotime('7 month', strtotime($nowDateFC)));
        $endYMusic = (int) date('Y', strtotime('13 month', strtotime($nowDateFC)));
        $closing = array_flip($this->cal->closingDays());

        $years = [];
        $months = [];
        $days = [];
        for ($i = 0; $i <= 19; $i++) {
            $base = strtotime(sprintf('%d month', $i), strtotime($nowDate));
            $tmpYm = date('Ym', $base);
            $year = (int) date('Y', $base);
            $mon = (int) date('n', $base);
            $incDay = (int) date('t', $base);
            $list = [];
            for ($j = $i === 0 ? $day : 1; $j <= $incDay; $j++) {
                $ymd = $tmpYm . sprintf('%02d', $j);
                if ((int) $ymd > $endSideDate) {
                    continue;
                }
                $cls = [];
                if ((int) $ymd > (int) $endCenter) {
                    $cls[] = 'outDateForCenter';
                }
                if ((int) $ymd > (int) $endMusic) {
                    $cls[] = 'outDateForMusicHole';
                }
                if (isset($closing[$ymd])) {
                    $cls[] = 'closingDay';
                }
                $list[] = ['day' => $j, 'cls' => $cls];
            }
            if (! isset($years[$year])) {
                $yc = [];
                if ($year > $endYCenter) {
                    $yc[] = 'outDateForCenter';
                }
                if ($year > $endYMusic) {
                    $yc[] = 'outDateForMusicHole';
                }
                $years[$year] = ['year' => $year, 'cls' => $yc];
            }
            $ym = 100 * $year + $mon;
            $mc = [];
            if ($ym > $endYmCenter) {
                $mc[] = 'outDateForCenter';
            }
            if ($ym > $endYmMusic) {
                $mc[] = 'outDateForMusicHole';
            }
            $months[$year][] = ['mon' => $mon, 'cls' => $mc];
            $days["{$year}_{$mon}"] = $list;
        }

        return [
            'years'  => array_values($years),
            'months' => $months,
            'days'   => $days,
            'endSideDateForCenter'    => $endCenter,
            'endSideDateForMusicHole' => $endMusic,
        ];
    }

    /**
     * 1 施設の空いている日・区分
     *
     * @param array{from:?array{int,int,int}, to:?array{int,int,int}} $term 期間（指定なしは null）
     * @param list<string>|null $week 曜日（"0"〜"6"・"h"＝土日祝日。指定なしは null）
     * @param list<string>|null $time 区分（A・P・N・AP・PN・Z。指定なしは null。複数はすべて満たす日）
     */
    public function fa0001Search(string $instchk, ?array $from, ?array $to, ?array $week, ?array $time): array
    {
        $now = $this->now();
        $nowDateFC = date('Ymd', $now);
        $endCenter = date('Ymd', strtotime('7 month', strtotime($nowDateFC)));
        $endMusic = date('Ymd', strtotime('13 month', strtotime($nowDateFC)));

        if ($to === null) {
            if ($instchk === WS::MUSIC_HOLE_CODE) {
                $e = $endMusic;
            } elseif (in_array(explode('-', $instchk)[0], ['03', '21'], true)) {
                $e = $endCenter;
            } else {
                $e = date('Ymd', strtotime('19 month', strtotime($nowDateFC)));
            }
            $to = [(int) substr($e, 0, 4), (int) substr($e, 4, 2), (int) substr($e, 6, 2)];
        }
        if ($from === null) {
            $from = [(int) date('Y', $now), (int) date('n', $now), (int) date('j', $now)];
        }
        $startTs = strtotime(sprintf('%d-%d-%d', ...$from));
        $endTs = strtotime(sprintf('%d-%d-%d', ...$to));

        $cds = explode('/', $instchk);
        $booked = [];
        foreach ($this->jyokyo->range((int) date('Ymd', $startTs), (int) date('Ymd', $endTs), $cds) as $row) {
            $ymd = (string) $row['taiymd'];
            $booked[$ymd] ??= ['yoyflg1' => '-', 'yoyflg2' => '-', 'yoyflg3' => '-'];
            foreach ([1, 2, 3] as $n) {
                if (($row["yoyflg{$n}"] ?? '') === '*' || self::truthy($row["kisei{$n}"] ?? '')) {
                    $booked[$ymd]["yoyflg{$n}"] = '*';
                }
            }
        }

        // 指定の範囲の全日付
        $holy = array_flip($this->cal->holydays());
        $vacant = [];
        $start = date('Y-m-d', $startTs);
        $diff = (strtotime(date('Y-m-d', $endTs)) - strtotime($start)) / (60 * 60 * 24);
        for ($i = 0; $i <= $diff; $i++) {
            $t = strtotime($start . '+' . $i . 'days');
            $ymd = date('Ymd', $t);
            $vacant[$ymd] = ($booked[$ymd] ?? ['yoyflg1' => '-', 'yoyflg2' => '-', 'yoyflg3' => '-'])
                + ['week' => (int) date('w', $t), 'holiday' => isset($holy[$ymd])];
        }

        // 曜日で外す（「土日祝日」は土・日・祝日）
        if ($week !== null && $week !== []) {
            $wk = $week;
            $searchHoliday = in_array('h', $week, true);
            if ($searchHoliday) {
                $wk[] = '0';
                $wk[] = '6';
            }
            foreach ($vacant as $ymd => $v) {
                if (! in_array((string) $v['week'], $wk, true) && ! ($searchHoliday && $v['holiday'])) {
                    unset($vacant[$ymd]);
                }
            }
        }

        // 埋まっている区分を消し、区分の指定に合わない日を外す
        foreach ($vacant as $ymd => $v) {
            $a = $v['yoyflg1'] !== '*';
            $p = $v['yoyflg2'] !== '*';
            $n = $v['yoyflg3'] !== '*';
            $ok = true;
            foreach ($time ?? [] as $tm) {
                $ok = $ok && match ($tm) {
                    'A' => $a, 'P' => $p, 'N' => $n, 'AP' => $a && $p, 'PN' => $p && $n, 'Z' => $a && $p && $n, default => true,
                };
            }
            if (! $ok) {
                unset($vacant[$ymd]);
                continue;
            }
            $vacant[$ymd] = ['date' => (string) $ymd, 'w' => $v['week'], 'holiday' => $v['holiday'], 'a' => $a, 'p' => $p, 'n' => $n];
        }
        ksort($vacant);

        // Web予約できる部屋か（予約限度日：６ヶ月先の当日の前日まで）
        $hasCommNo = false;
        if (in_array($instchk, WS::COMM_NO, true)) {
            $endBook = (int) date('Ymd', strtotime('6 month -1 day', strtotime($nowDateFC)));
            foreach (array_keys($vacant) as $ymd) {
                if ($endBook >= (int) $ymd) {
                    $hasCommNo = true;
                    break;
                }
            }
        }

        return [
            'instName'  => WS::INST[$instchk] ?? '',
            'vacant'    => array_values($vacant),
            'hasCommNo' => $hasCommNo,
            'from'      => $from,
            'to'        => $to,
        ];
    }
}
