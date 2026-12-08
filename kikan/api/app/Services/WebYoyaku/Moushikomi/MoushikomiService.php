<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Moushikomi;

use App\Repositories\WebYoyaku\KikanKokyakuRepository;
use App\Repositories\WebYoyaku\KokyakuRepository;
use App\Repositories\WebYoyaku\MoushikomiRepository;
use App\Repositories\WebYoyaku\YoyakuJyokyoRepository;
use App\Services\WebYoyaku\Common\HolydayCalendar;
use App\Services\WebYoyaku\Common\WebMailer;
use App\Services\WebYoyaku\Common\WebMailText;
use App\Services\WebYoyaku\Common\WebSettings as WS;
use App\Services\WebYoyaku\Moushikomi\MoushikomiSettings as MS;
use Illuminate\Support\Carbon;

/**
 * 研修交流センターの申込（ログインが要る）
 *   No.110 RV0001 施設選択                     現行 shared/modules/actions/RV0001/default.php・RV0001.tpl
 *   No.111 RV0002 施設予約のお申込み（日・区分）  現行 RV0002/default.php・RV0002.tpl
 *   No.112 RV0003 ご利用内容詳細設定             現行 RV0003/default.php・RV0003.tpl
 *   No.114〜122 備品入力（部屋ごとに 9 種）        現行 RV0003/item.php・RV0003_item_*.tpl（画面だけで持つ）
 *   No.123 RV0004 申込み完了・No.124 RV0004_error 現行 RV0004/default.php・RV0004.tpl・RV0004_error.tpl
 *
 * 日付の計算は、現行と同じ strtotime の書き方をそのまま使う。
 * 予約状況（f_yoyakujyokyo）と顧客（m_kokyaku・f_tanto）は基幹 DB を読むだけ。書くのは Web予約 DB の web_siji・web_mousikomi だけ。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
 */
class MoushikomiService
{
    public function __construct(
        private readonly YoyakuJyokyoRepository $jyokyo,
        private readonly HolydayCalendar $cal,
        private readonly KokyakuRepository $kokyaku,
        private readonly KikanKokyakuRepository $kikan,
        private readonly MoushikomiRepository $repo,
        private readonly WebMailer $mailer,
    ) {
    }

    /** 今の時刻（テストでは Carbon::setTestNow で変えられる） */
    private function now(): int
    {
        return Carbon::now()->getTimestamp();
    }

    /** 現行の「今」の表示（RV0002 の p.date）に使う */
    public function nowInfo(): array
    {
        $t = $this->now();

        return ['y' => (int) date('Y', $t), 'm' => (int) date('n', $t), 'd' => (int) date('j', $t),
            'h' => date('H', $t), 'i' => date('i', $t), 'w' => (int) date('w', $t)];
    }

    // ───────────────────────── No.110 RV0001 ─────────────────────────

    /**
     * 年・月の選択肢。先頭は 1 日と 3 時間後の月、そこから今月の 1 日を起点に 6 か月先まで（今日が 1 日なら 5 か月先まで）。
     * 現行は予約できる最後の年月（$endYm）も計算していたが、ループの中の continue が何もしていなかったので、選択肢には効かない。
     *
     * @return array{years: list<array{year:int, months: list<int>}>}
     */
    public function rv0001Init(): array
    {
        $now = $this->now();
        $nowDate = date('Ym', $now) . '01';

        $dispymd = [];
        $t = strtotime('1 day 3 hours', $now);
        $dispymd[(int) date('Y', $t)][(int) date('n', $t)] = true;
        $monNum = date('j', $now) === '1' ? 5 : 6;
        for ($i = 1; $i <= $monNum; $i++) {
            $b = strtotime(sprintf('%d month', $i), strtotime($nowDate));
            $dispymd[(int) date('Y', $b)][(int) date('n', $b)] = true;
        }

        $years = [];
        foreach ($dispymd as $y => $ms) {
            $years[] = ['year' => $y, 'months' => array_keys($ms)];
        }

        return ['years' => $years];
    }

    // ───────────────────────── No.111 RV0002 ─────────────────────────

    /**
     * 選んだ部屋の、その月の午前・午後・夜間。申し込める枠はチェックボックス（'chk'）、埋まっていれば '×'、期間の外は '-'。
     *
     * @param list<string> $instchk 研修交流センターの部屋（「施設CD-部屋CD」）
     */
    public function rv0002(int $year, int $month, array $instchk): array
    {
        $now = $this->now();
        $sysYear = sprintf('%04d', $year);
        $sysMon = sprintf('%02d', $month);
        $sysWeek = (int) date('w', mktime(0, 0, 0, $month, 1, $year));
        $days = (int) date('d', mktime(0, 0, 0, $month + 1, 0, $year));

        // 申し込める最後の日（今日から 6 か月。1/4 は 6/28 まで、3/1 は前日から 6 か月＋1 日まで）
        $nowYear = date('Y', $now);
        $nowDate = date('Ymd', $now);
        $endDate = date('Ymd', strtotime('6 month', strtotime($nowDate)));
        if ($nowDate === $nowYear . '0104') {
            $endDate = date('Ymd', strtotime($nowYear . '0628'));
        } elseif ($nowDate === $nowYear . '0301') {
            $endDate = date('Ymd', strtotime('-1 day', strtotime($nowDate)));
            $endDate = date('Ymd', strtotime('6 month + 1 day', strtotime($endDate)));
        }
        $oneWeekLater = date('Ymd', strtotime('7 day', strtotime($nowDate)));
        // 3時間前には締め切る※前日の9:00PMには次の日の予約が閉じられる
        $nowDate = date('Ymd', strtotime('3 hours', $now));

        $comm = implode('、', array_map(static fn ($cd) => WS::INST[$cd] ?? '', array_values(array_filter($instchk, static fn ($cd) => in_array($cd, WS::COMM_NO, true)))));

        // 予約状況（音楽工房ホールと選んだ部屋）。現行は予約番号（yoyano1〜3）があれば埋まり。
        // 現行の「連続部屋制限」（$TBL_PROHIB_NO）は研修交流センターの部屋が入っていないので、ここでは働かない。
        $results = $this->jyokyo->range((int) ($sysYear . $sysMon . '00') + 1, (int) ($sysYear . $sysMon . '31'), array_values(array_unique([WS::MUSIC_HOLE_CODE, ...$instchk])));
        $rows = [];
        foreach ($results as $row) {
            $cd = $row['sisecd'] . '-' . $row['heyacd'];
            $ymd = (string) $row['taiymd'];
            foreach ([1, 2, 3] as $n) {
                if ((bool) $row['yoyano' . $n]) {
                    $rows[$ymd][$cd]['yoyflg' . $n] = '*';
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

        $cals = [];
        foreach ($instchk as $dispcd) {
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
                    // 現行は「この枠に入る日（dispDay+1）」が祝日かで赤くしていた
                    $ishly = ! empty($holy[$sysYear][$sysMon][$dispDay + 1]);
                    $cls = ($k === 0 || $ishly) ? 'sun' : ($k === 6 ? 'sat' : '');
                    if (! $firstFlg && $dispDay < $days) {
                        $dispDay++;
                        $dispDate = $sysYear . $sysMon . sprintf('%02d', $dispDay);
                        if ($dispDate <= $nowDate || $dispDate >= $endDate) {
                            $slots = ['-', '-', '-'];
                        } elseif (in_array($dispcd, MS::DISCOUNT_NO, true) && $dispDate <= $oneWeekLater) {
                            $slots = ['-', '-', '-'];
                        } else {
                            $st = $rows[$dispDate][$dispcd] ?? [];
                            $slots = array_map(static fn ($f) => ($st[$f] ?? '') === '*' ? '×' : 'chk', ['yoyflg1', 'yoyflg2', 'yoyflg3']);
                        }
                        $cells[] = ['label' => $dispDay . '(' . WS::WEEK_JP[$k] . ')', 'cls' => $cls, 'date' => $dispDate, 'slots' => $slots];
                    } else {
                        $cells[] = ['label' => '-', 'cls' => $cls, 'date' => null, 'slots' => ['-', '-', '-']];
                    }
                }
                $weeks[] = $cells;
                $dispDayDef = $dispDay;
                $firstFlgDef = $firstFlg;
                if ($dispDayDef >= $days) {
                    break;
                }
            }
            $cals[] = ['cd' => $dispcd, 'name' => WS::INST[$dispcd] ?? '', 'url' => WS::INST_URL[$dispcd] ?? '', 'weeks' => $weeks];
        }

        return ['sysYear' => $sysYear, 'sysMon' => $sysMon, 'comm' => $comm, 'cals' => $cals, 'now' => $this->nowInfo()];
    }

    // ───────────────────────── No.112 RV0003 ─────────────────────────

    /**
     * 申し込む枠（日・部屋・区分）ごとの来館・本番・退館の時刻の選択肢など
     *
     * 同じ日・部屋で続けて選んだ区分は、先頭の枠で通しの時刻を選べる（現行の rowspan・apn）。
     *   午前・午後・夜間 → 午前 Z（全日）・午後 PN・夜間 N
     *   午前・午後 → 午前 AP・午後 P　　午前・夜間 → 午前 A・夜間 N　　午後・夜間 → 午後 PN・夜間 P（現行のまま）
     *
     * @param array<string, array<string, list<string>>> $heya [日][部屋] => 区分（A・P・N）
     */
    public function rv0003(array $heya, array $ad): array
    {
        ksort($heya);
        $holy = array_flip($this->cal->holydays());
        $boxes = [];
        $music = false;
        $meeting = false;
        foreach ($heya as $taiymd => $heya1) {
            foreach ($heya1 as $cd => $apns) {
                if (in_array($cd, MS::ROOM_FOR_MUSIC, true)) {
                    $music = true;
                }
                if (in_array($cd, MS::ROOM_FOR_MEETING, true)) {
                    $meeting = true;
                }
                $a = in_array('A', $apns, true);
                $p = in_array('P', $apns, true);
                $n = in_array('N', $apns, true);
                // 区分 → [選択肢の種類, rowspan]
                if ($a && $p && $n) {
                    $kinds = ['A' => ['Z', 3], 'P' => ['PN', null], 'N' => ['N', null]];
                } elseif ($a && $p) {
                    $kinds = ['A' => ['AP', 2], 'P' => ['P', null]];
                } elseif ($a && $n) {
                    $kinds = ['A' => ['A', 2], 'N' => ['N', null]];
                } elseif ($p && $n) {
                    // 現行どおり：夜間の枠は「区分 P」として動く（時間の連動・明細）が、選択肢は夜間（N）のもの
                    $kinds = ['P' => ['PN', 2], 'N' => ['P', null, 'N']];
                } else {
                    $kinds = [];
                    foreach (['A', 'P', 'N'] as $x) {
                        if (in_array($x, $apns, true)) {
                            $kinds[$x] = [$x, 1];
                        }
                    }
                }
                $t = strtotime((string) $taiymd);
                foreach ($kinds as $apn => $k) {
                    [$kind, $rowspan] = $k;
                    $boxes[] = [
                        'taiymd'  => (string) $taiymd,
                        'cd'      => $cd,
                        'name'    => WS::INST[$cd] ?? '',
                        'apn'     => $apn,
                        'kind'    => $kind,
                        // 来館・開始・終了の選択肢の種類（$options のキー）。午後＋夜間の夜間の枠だけ kind と違う
                        'opt'     => $k[2] ?? $kind,
                        'rowspan' => $rowspan,
                        'endDef'  => MS::END_TIME[$apn],
                        'holyday' => isset($holy[(string) $taiymd]),
                        'y' => (int) date('Y', $t), 'm' => (int) date('m', $t), 'd' => (int) date('d', $t), 'w' => (int) date('w', $t),
                    ];
                }
            }
        }

        $options = [];
        foreach (['Z', 'AP', 'PN', 'A', 'P', 'N'] as $k) {
            foreach (['comming', 'start', 'end'] as $part) {
                $options[$k][$part] = MS::option($k, $part);
            }
        }

        // ご利用目的（音楽の部屋なら 1・2、会議の部屋なら 3〜6 を選べる。両方なら全部）
        $actions = [];
        foreach (MS::ACTION_NAME as $key => $name) {
            $ok = ($music && ($key === 1 || $key === 2)) || ($meeting && $key >= 3);
            $actions[] = ['name' => $name, 'enabled' => $ok];
        }

        return [
            'boxes'   => $boxes,
            'options' => $options,
            'actions' => $actions,
            'itemDsp' => MS::ITEM_DSP,
            'client'  => ['uid' => (string) ($ad['uid'] ?? ''), 'name' => (string) ($ad['name'] ?? ''), 'email' => (string) ($ad['email'] ?? '')],
        ];
    }

    // ───────────────────────── No.123 RV0004 ─────────────────────────

    /** 現行の受付休止の文言（dispErrorPage） */
    public const LOCK_MESSAGE = 'アクトシティ浜松をご利用いただきありがとうございます。<br />
現在、Web予約の受付を休止させていただいております。<br />
復旧後、改めてお申込みいただきますようお願い申し上げます。';

    /**
     * 申込を受け付ける（現行 RV0004/default.php を上から順に写した）
     *
     * @param array<string, mixed> $val 現行の $p->val と同じ形（heya[日][部屋][区分]、comming[日][部屋][区分]、reg_target[日][部屋][区分] …）
     * @param array<string, mixed> $ad  ログイン中の利用者（現行 $_SESSION['AD']）
     * @return array{result: 'ok'|'error'|'lock'}  error は RV0004_error（申込みが重なった・締切を過ぎた・枠が無い）
     */
    public function rv0004(array $val, array $ad): array
    {
        $now = $this->now();
        $clientcd = (string) ($ad['uid'] ?? '');

        // 管理者向けメールに使う住所・代表者名・担当者名（基幹 DB）
        $result = $this->kikan->findWithTanto($clientcd) ?? [];
        $address = ($result['kokpst'] ?? '') . ($result['addr1'] ?? '') . ($result['addr2'] ?? '') . ($result['addr3'] ?? '') . ($result['addr4'] ?? '');
        $represent = (string) ($result['daikj'] ?? '');
        $obligation = (string) ($result['renkj'] ?? '');

        $sysYear = (string) ($val['sysYear'] ?? '');
        $sysMon = (string) ($val['sysMon'] ?? '');
        $heyas = is_array($val['heya'] ?? null) ? $val['heya'] : [];
        $results = (preg_match('/^\d{4}$/', $sysYear) && preg_match('/^\d{2}$/', $sysMon)) ? $this->jyokyo->month($sysYear, $sysMon) : [];

        // ログインオンオフデータ
        if ($this->kokyaku->isLockLogin()) {
            return ['result' => 'lock'];
        }

        $nowheya = [];
        foreach ($results as $row) {
            $nowheya[(string) $row['taiymd']][$row['sisecd'] . '-' . $row['heyacd']] = $row;
        }
        foreach ($nowheya as $taiymd => $row) {
            foreach (['yoyflg1', 'yoyflg2', 'yoyflg3'] as $f) {
                if (($nowheya[$taiymd][WS::MUSIC_HOLE_CODE][$f] ?? null) === '*') {
                    foreach (WS::MUSIC_ROOM as $mcd) {
                        $nowheya[$taiymd][$mcd][$f] = '*';
                    }
                }
            }
        }

        // 3時間前には締め切る※前日の9:00PMには次の日の予約が閉じられる
        $nowDate = date('Ymd', strtotime('3 hours', $now));

        $v = static function (string $key, string $taiymd, string $cd, string $apn) use ($val): mixed {
            $x = $val[$key][$taiymd][$cd][$apn] ?? null;

            return is_scalar($x) ? $x : null;
        };
        $isEmpty = static fn (mixed $x): bool => $x === null || trim((string) $x) === '';
        $hm = static fn (mixed $x): string => number_format(((float) (is_numeric($x) ? $x : 0)) / 100, 2, ':', '');

        $msg = '';
        $actionName = (string) ($val['action_name'] ?? '');
        $head = 'ご利用目的：' . $actionName . "\n\n";
        $tail = '直前打合せ' . ((string) ($val['do_not_need'] ?? '') === '2' ? '不要' : '必要');
        $fmt = static fn (string $d): string => $head . $d . $tail;   // 現行 sprintf($str, ...)

        $insTable = [];
        $apnarr = ['A' => '午前', 'P' => '午後', 'N' => '夜間'];
        $yoyflg = ['A' => 'yoyflg1', 'P' => 'yoyflg2', 'N' => 'yoyflg3'];
        ksort($heyas);
        $detail = [];
        $pretable = [];

        foreach ($heyas as $taiymd => $heya1) {
            $taiymd = (string) $taiymd;
            if (! is_array($heya1) || ! preg_match('/^\d{8}$/', $taiymd)) {
                continue;
            }
            $dispymd = date('Y年m月d日', strtotime($taiymd));
            if ((int) $taiymd <= (int) $nowDate) {
                $msg = $dispymd . 'の予約はすでに打ち切られています。';
            }
            $detail[$taiymd] ??= [];
            foreach ($heya1 as $cds => $heya2) {
                if (! is_array($heya2)) {
                    continue;
                }
                foreach ($heya2 as $term => $heya3) {
                    foreach (explode('/', (string) $cds) as $cd) {
                        if (! in_array($cd, WS::COMM_NO, true) || ! isset($apnarr[$term])) {
                            continue;
                        }
                        $detail[$taiymd][$cd] ??= [];
                        $apn = (string) $term;
                        $apnV = $apnarr[$apn];
                        $d = '';

                        if (($nowheya[$taiymd][$cd][$yoyflg[$apn]] ?? null) === '*') {
                            $msg = $dispymd . 'の' . $apnV . 'の' . (WS::INST[$cd] ?? '') . 'はすでに予約されています。';
                        }
                        $cdarr = explode('-', $cd);
                        $pretable[$taiymd][] = 1;

                        $d .= $dispymd;
                        $d .= '（' . WS::WEEK_JP[(int) date('w', strtotime($taiymd))] . '）';
                        $d .= '　　' . $apnV . '　';
                        $d .= (WS::INST_PART[$cdarr[0]] ?? '') . '　' . (WS::INST[$cd] ?? '') . "\n";
                        $d .= '催事名称　';
                        $ename = $v('ename', $taiymd, $cd, $apn);
                        if ($isEmpty($ename)) {
                            $d .= "なし\n";
                            $d .= "　催事名称掲示希望　なし\n";
                            $d .= "　部屋看板掲示希望　なし\n";
                        } else {
                            $d .= $ename . "\n";
                            $d .= "　催事名称掲示希望　あり\n";
                            $d .= (bool) $v('isenamedsp', $taiymd, $cd, $apn) ? "　部屋看板掲示希望　あり\n" : "　部屋看板掲示希望　なし\n";
                        }
                        if ((bool) $v('comming', $taiymd, $cd, $apn)) {
                            $d .= 'ご来館時間　' . $hm($v('comming', $taiymd, $cd, $apn)) . '　';
                            $d .= '本番時間　' . $hm($v('start', $taiymd, $cd, $apn)) . '～' . $hm($v('end', $taiymd, $cd, $apn)) . '　';
                            $d .= 'ご退館時間　' . $hm($v('leave', $taiymd, $cd, $apn)) . "　\n";
                            $d .= (bool) $v('isdsp', $taiymd, $cd, $apn) ? "　ご利用時間掲示希望　あり\n" : "　ご利用時間掲示希望　なし\n";
                        }

                        $r = static fn (string $k) => $v('reg_' . $k, $taiymd, $cd, $apn);
                        if (! $isEmpty($r('target'))) {
                            $d .= '入場対象　' . $r('target');
                        }
                        if (! $isEmpty($r('attend'))) {
                            $d .= '　　利用人数　' . $r('attend') . '名';
                        }
                        if (! $isEmpty($r('fee'))) {
                            $d .= '　　入場料　' . $r('fee') . '円';
                        }
                        $d .= "\n";
                        if (! $isEmpty($r('layout'))) {
                            $d .= 'レイアウト変更　' . $r('layout');
                        }
                        if (! $isEmpty($r('food'))) {
                            $d .= '　　飲食　' . $r('food');
                        }
                        if (! $isEmpty($r('baggage'))) {
                            $d .= '　　事前荷物　' . $r('baggage') . '個';
                        }
                        $d .= "\n";
                        // 業者発注
                        if (! $isEmpty($r('supply'))) {
                            $d .= '業者発注　' . $r('supply') . "\n";
                            if ($r('supply') === 'あり') {
                                if ((bool) $r('isflower')) {
                                    $d .= '　花';
                                    $d .= $isEmpty($r('fsupply')) ? '' : '　業者名：' . $r('fsupply');
                                    $d .= $isEmpty($r('fsupplyintime')) ? '' : '　搬入時間：' . $r('fsupplyintime');
                                    $d .= $isEmpty($r('fsupplyouttime')) ? '' : '　搬出時間：' . $r('fsupplyouttime');
                                    $d .= "\n";
                                }
                                if ((bool) $r('iseat')) {
                                    $d .= '　飲食';
                                    $d .= $isEmpty($r('esupply')) ? '' : '　業者名：' . $r('esupply');
                                    $d .= $isEmpty($r('esupplyintime')) ? '' : '　搬入時間：' . $r('esupplyintime');
                                    $d .= $isEmpty($r('esupplyouttime')) ? '' : '　搬出時間：' . $r('esupplyouttime');
                                    $d .= "\n";
                                }
                                if ((bool) $r('issign')) {
                                    $d .= '　看板';
                                    // 現行のまま：看板の業者名は、飲食の業者名（esupply）を出している
                                    $d .= $isEmpty($r('esupply')) ? '' : '　業者名：' . $r('esupply');
                                    $d .= $isEmpty($r('ssupplyintime')) ? '' : '　搬入時間：' . $r('ssupplyintime');
                                    $d .= $isEmpty($r('ssupplyouttime')) ? '' : '　搬出時間：' . $r('ssupplyouttime');
                                    $d .= "\n";
                                }
                            }
                        }

                        $d .= "その他備品\n";

                        $o1 = '';
                        if ((bool) $r('isfcnt')) { $o1 .= '　譜面台：' . $r('fcnt') . '台'; }
                        if ((bool) $r('syn')) { $o1 .= '　シンセサイザー（アンプ付）'; }
                        if ((bool) $r('per')) { $o1 .= '　各種打楽器（' . $r('pname') . '）'; }
                        if ((bool) $r('mixer')) { $o1 .= '　ミキサー'; }
                        if ((bool) $r('ismcnt')) { $o1 .= '　マイクロホン'; }
                        if ((bool) $r('mamp')) { $o1 .= '　移動アンプ：' . $r('mampcnt') . '台'; }
                        if ((bool) $r('dset')) { $o1 .= '　ドラムセット'; }
                        if ((bool) $r('gamp')) { $o1 .= '　ギターアンプ：' . $r('gampcnt') . '台'; }
                        if ((bool) $r('bamp')) { $o1 .= '　ベースアンプ：' . $r('bampcnt') . '台'; }
                        if ((bool) $r('uppiano')) { $o1 .= '　アップライトピアノ'; }
                        if ((bool) $r('gdpiano')) { $o1 .= '　グランドピアノ'; }

                        $o2 = '';
                        if ((bool) $r('isstb')) {
                            $o2 .= '　音響設備セットＢ（音響調整卓、スピーカー、ＣＤ、有線マイク１本）';
                            if ((bool) $r('isstbwmic') || (bool) $r('isstbwlmic') || (bool) $r('isstbwlmic2')) {
                                $o2 .= "\n";
                            }
                            if ((bool) $r('isstbwmic')) { $o2 .= '　　追加有線マイク：' . $r('stbwmic') . '本'; }
                            if ((bool) $r('isstbwlmic')) { $o2 .= '　ワイヤレスマイク（ハンド型）：' . $r('stbwlmic') . '本'; }
                            if ((bool) $r('isstbwlmic2')) { $o2 .= '　ワイヤレスマイク（タイピン型）'; }
                            $o2 .= "\n";
                        }
                        if ((bool) $r('isstc')) {
                            $o2 .= "　音響設備セットＣ（スピーカー、ＣＤ、ＭＤ、有線マイク１本）\n";
                            if ((bool) $r('wmic')) {
                                $o2 .= '　　有線マイク：' . $r('wmic');
                                if ($r('wmic') === '必要') {
                                    $o2 .= '　マイクケーブル：' . $r('cable');
                                }
                                $o2 .= "\n";
                            }
                            if ((bool) $r('iswlmic')) {
                                $o2 .= '　　ワイヤレスマイク：' . $r('wlmic') . '本　';
                                if ((string) $r('wlmic') === '1') {
                                    $o2 .= '　マイクスタンド１本目：' . $r('stmic1');
                                } elseif ((string) $r('wlmic') === '2') {
                                    $o2 .= '　マイクスタンド１本目：' . $r('stmic1');
                                    $o2 .= '　マイクスタンド２本目：' . $r('stmic2');
                                }
                                $o2 .= "\n";
                            }
                        }
                        if ((bool) $r('isetb')) { $o2 .= "　映像設備セットＢ（大型プロジェクター、１００インチスクリーン、DVDプレーヤー）\n"; }
                        if ((bool) $r('isetc')) { $o2 .= '　映像設備セットＣ（小型プロジェクター、移動用スクリーン、DVDプレーヤー：' . ((bool) $r('dvd') ? $r('dvd') : '') . "）\n"; }
                        if ((bool) $r('isetd')) { $o2 .= '　映像設備セットＤ（３３インチモニターテレビ、映像再生装置：' . ((bool) $r('etd') ? $r('etd') : '') . "）\n"; }
                        if ((bool) $r('slide')) { $o2 .= "　スライド映写機セット（スライド映写機、移動用スクリーン）\n"; }
                        if ((bool) $r('ohp')) { $o2 .= "　ＯＨＰセット（ＯＨＰ、移動用スクリーン）\n"; }

                        $o3 = '';
                        if ((bool) $r('ohc')) { $o3 .= '　ＯＨＣセット'; }
                        if ((bool) $r('bigscreen')) { $o3 .= '　１００インチスクリーン'; }
                        if ((bool) $r('bscreen')) { $o3 .= "　スクリーン\n"; }
                        if ((bool) $r('mscreen')) { $o3 .= "　移動用スクリーン\n"; }
                        if ((bool) $r('whitebord')) { $o3 .= '　電子ホワイトボード（複写機能付き）'; }
                        if ((bool) $r('ispanel')) { $o3 .= '　展示パネル：' . $r('panel') . '枚'; }
                        if ((bool) $r('ispointer')) { $o3 .= '　レーザーポインター(赤)'; }
                        if ((bool) $r('basschair')) { $o3 .= '　バスいす：' . ((bool) $r('basschaircnt') ? $r('basschaircnt') . '脚' : ''); }
                        if ((bool) $r('whiteboard')) { $o3 .= '　追加ホワイトボード：' . ((bool) $r('whiteboardcnt') ? $r('whiteboardcnt') . '台' : ''); }
                        if ((bool) $r('dvdplayer')) { $o3 .= '　DVDプレーヤー'; }
                        if ((bool) $r('signstand_a3')) { $o3 .= '　サインスタンド（Ａ３）：' . ((bool) $r('signstand_a3cnt') ? $r('signstand_a3cnt') . '本' : ''); }
                        if ((bool) $r('signstand_b4')) { $o3 .= '　サインスタンド（Ｂ４）：' . ((bool) $r('signstand_b4cnt') ? $r('signstand_b4cnt') . '本' : ''); }
                        if ((bool) $r('signstand_l')) { $o3 .= '　サインスタンド（L字）：' . $r('signstand_lcnt') . '本'; }
                        if ((bool) $r('cellochair')) { $o3 .= '　チェロいす：' . ((bool) $r('cellochaircnt') ? $r('cellochaircnt') . '脚' : ''); }
                        if ((bool) $r('mdcdplayer')) { $o3 .= '　MDCDプレーヤー：' . ((bool) $r('mdcdplayercnt') ? $r('mdcdplayercnt') . '台' : ''); }

                        $o4 = '';
                        if ((bool) $r('ptable')) { $o4 .= '　演台'; }
                        if ((bool) $r('htable')) { $o4 .= '　司会者台'; }
                        if ((bool) $r('ftable')) { $o4 .= '　花台'; }
                        if ((bool) $r('mwhitebord')) { $o4 .= '　移動用ホワイトボード(追加)'; }

                        $o5 = '';
                        if ((bool) $r('comp')) { $o5 .= '　パソコン（音声出力あり）'; }
                        if ((bool) $r('comp_no')) { $o5 .= '　パソコン（音声出力なし）'; }
                        if ((bool) $r('project')) { $o5 .= '　プロジェクター'; }
                        if ((bool) $r('screen')) { $o5 .= '　スクリーン'; }
                        if ((bool) $r('isother')) { $o5 .= "\n　　　　　　その他：" . $r('other'); }
                        if ($o5 !== '') {
                            $o5 = '　お持込機材' . $o5;
                        }

                        $o6 = '';
                        if ((bool) $r('memo')) { $o6 .= 'その他ご要望　' . $r('memo'); }

                        if (! $isEmpty($o1)) { $d .= $o1 . "\n"; }
                        if (! $isEmpty($o2)) { $d .= $o2; }
                        if (! $isEmpty($o3)) { $d .= $o3 . "\n"; }
                        if (! $isEmpty($o4)) { $d .= $o4 . "\n"; }
                        if (! $isEmpty($o5)) { $d .= $o5 . "\n"; }
                        if (! $isEmpty($o6)) { $d .= $o6 . "\n"; }
                        $d .= "\n";

                        $detail[$taiymd][$cd][$apn] = ($detail[$taiymd][$cd][$apn] ?? '') . $d;
                        $insTable[$taiymd][$cd][$apn] = 1;
                    }
                }
            }
        }

        $allDetail = '';
        foreach ($detail as $d2) {
            foreach ($d2 as $d3) {
                foreach ($d3 as $d4) {
                    $allDetail .= $d4;
                }
            }
        }

        if (! $pretable) {
            $msg = '予約はございません。';
        }
        if ($msg !== '') {
            return ['result' => 'error', 'msg' => $msg];
        }

        $clientname = (string) ($ad['name'] ?? '');
        $clientnamej = (string) ($ad['namej'] ?? '');
        $toAddress = (string) ($ad['email'] ?? '');
        $toAddress2 = is_scalar($val['email2'] ?? null) ? (string) $val['email2'] : '';
        $toTel = (string) ($ad['tel'] ?? '');
        $strMsg = $fmt($allDetail);
        $ymd = date('Ymd', $now);
        $hms = date('His', $now);
        $webcd = sprintf('%08d', $ymd) . '-' . sprintf('%06d', $hms);

        $rows = [];
        $wno = 0;
        $row = static fn (int $wno, string $cd, string $date, string $h1, string $h2, string $txt) => [
            'wentymd' => (int) $ymd, 'wenthms' => (int) $hms, 'wno' => $wno, 'kokcd' => $clientcd, 'kokkj' => $clientnamej, 'kokkn' => $clientname,
            'mail1' => $toAddress, 'mail2' => $toAddress2, 'daitel' => $toTel, 'sisecd' => explode('-', $cd)[0], 'heyacd' => explode('-', $cd)[1] ?? '',
            'staymd' => (int) $date, 'youbcd' => (int) date('w', strtotime($date)), 'siyouh1' => $h1, 'siyouh2' => $h2, 'detailtxt' => $txt,
        ];
        foreach ($insTable as $date => $val1) {
            foreach ($val1 as $cd => $val2) {
                $wno++;
                $siyouh1 = '';
                $siyouh2 = '';
                $a = ! empty($val2['A']);
                $p = ! empty($val2['P']);
                $n = ! empty($val2['N']);
                $dt = $detail[$date][$cd];
                $strTmp = '';
                if ($a && $p && $n) {
                    $siyouh1 = 'Z';
                    $strTmp = $fmt($dt['A'] . $dt['P'] . $dt['N']);
                } elseif ($a && $p) {
                    $siyouh1 = 'A';
                    $siyouh2 = 'P';
                    $strTmp = $fmt($dt['A'] . $dt['P']);
                } elseif ($p && $n) {
                    $siyouh1 = 'P';
                    $siyouh2 = 'N';
                    $strTmp = $fmt($dt['P'] . $dt['N']);
                } elseif ($a && $n) {
                    // 午前と夜間は続いていないので 2 行に分ける
                    $strTmp = $wno === 1 ? $strMsg : $fmt($dt['A']);
                    $rows[] = $row($wno, $cd, (string) $date, 'A', '', $strTmp);
                    $wno++;
                    $siyouh1 = 'N';
                    $strTmp = $fmt($dt['N']);
                } elseif ($a) {
                    $siyouh1 = 'A';
                    $strTmp = $fmt($dt['A']);
                } elseif ($p) {
                    $siyouh1 = 'P';
                    $strTmp = $fmt($dt['P']);
                } elseif ($n) {
                    $siyouh1 = 'N';
                    $strTmp = $fmt($dt['N']);
                }
                // 1 行目には、申込の全部の内容を入れる（現行のまま）
                if ($wno === 1) {
                    $strTmp = $strMsg;
                }
                $rows[] = $row($wno, $cd, (string) $date, $siyouh1, $siyouh2, $strTmp);
            }
        }

        $this->repo->insert(
            ['entymd' => (int) $ymd, 'enthms' => (int) $hms, 'wentymd' => (int) $ymd, 'wenthms' => (int) $hms, 'kokcd' => $clientcd],
            $rows,
        );

        // お客様へ（登録のメールアドレスと、追加のメールアドレス）
        $mailMsg = sprintf(WebMailText::REQUEST_INST_MAIL_MSG, $clientname, $strMsg);
        if ($toAddress !== '') {
            $this->mailer->send($toAddress, WebMailText::REQUEST_INST_MAIL_SUB, $mailMsg);
        }
        if ($toAddress2 !== '') {
            $this->mailer->send($toAddress2, WebMailText::REQUEST_INST_MAIL_SUB, $mailMsg);
        }
        // 管理者へ
        $adminMsg = sprintf(WebMailText::RECIEVE_INST_MAIL_MSG, $webcd, $clientcd, $clientnamej, $address, $represent, $obligation, $toAddress, $toAddress2, $toTel, $strMsg);
        $admin = (string) config('webyoyaku.admin_email');
        if ($admin !== '') {
            $this->mailer->send($admin, WebMailText::RECIEVE_INST_MAIL_SUB, $adminMsg);
        }
        // 管理者のプリンターへ（HTML。右に決裁の欄）
        $print = (string) config('webyoyaku.admin_print_email');
        if ($print !== '') {
            $html = '<html><body>' . nl2br($adminMsg);
            $html .= "<br/><br/><table border='1' style='float: right;border-collapse: collapse;'><tbody>";
            $html .= "<tr><td colspan='3'>　起案:　　　年　　月　　日　</td></tr>";
            $html .= "<tr><td colspan='3'>　決裁:　　　年　　月　　日　</td></tr>";
            $html .= "<tr style='height:15pt;text-align:center;'><td>館長</td><td>担当</td><td>受付</td></tr>";
            $html .= "<tr style='height:43.5pt'><td></td><td></td><td></td></tr>";
            $html .= "<tr><td colspan='3'>予約番号：</td></tr>";
            $html .= "<tr><td style='text-align: center;' colspan='3'>詳細 □　メール □</td></tr>";
            $html .= '</tbody></table>';
            $html .= '</body></html>';
            $this->mailer->sendHtml($print, WebMailText::RECIEVE_INST_MAIL_SUB, $html);
        }

        return ['result' => 'ok'];
    }
}
