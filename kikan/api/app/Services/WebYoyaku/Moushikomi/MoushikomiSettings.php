<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Moushikomi;

/**
 * 研修交流センター申込（RV0001〜RV0004）で使う現行 Settings.php の表（値は現行のまま写した）
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
 */
final class MoushikomiSettings
{
    /** LIMIT_ROOM_NUM（現行の RV0002 は文言を作るだけで止めていなかった。画面は 6 か所まで） */
    public const LIMIT_ROOM_NUM = 5;

    /** $TBL_DISCOUNT_NO：31〜35音楽セミナー室は 1 週間先までは申し込めない（－） */
    public const DISCOUNT_NO = ['21-3001', '21-3002', '21-3003', '21-3004', '21-3005'];

    /** $TBL_ROOM_FOR_MUSIC：ご利用目的の「音楽活動・各種練習」が選べる部屋 */
    public const ROOM_FOR_MUSIC = [
        '21-2003', '21-2004', '21-2005', '21-2006', '21-2007', '21-3001',
        '21-3002', '21-3003', '21-3004', '21-3005', '21-3006', '21-3007', '21-3008',
    ];

    /** $TBL_ROOM_FOR_MEETING：ご利用目的の「会議・講演会・研修会・講習会・展示会」が選べる部屋 */
    public const ROOM_FOR_MEETING = [
        '21-3006', '21-3007', '21-4001', '21-4002', '21-4003', '21-4004', '21-4005',
        '21-5001', '21-5002', '21-5003', '21-6001', '21-6002',
    ];

    /** $TBL_ACTION_NAME：ご利用目的 */
    public const ACTION_NAME = [1 => '音楽活動', 2 => '各種練習', 3 => '会議', 4 => '講演会', 5 => '研修会・講習会', 6 => '展示会'];

    /** $TBL_ITEM_DSP：部屋ごとの備品入力の画面（現行のテンプレート名から .tpl と RV0003_item_ を除いたもの） */
    public const ITEM_DSP = [
        '21-2003' => '23_27', '21-2004' => '24_25', '21-2005' => '24_25', '21-2006' => '26', '21-2007' => '23_27',
        '21-3001' => '31-35', '21-3002' => '31-35', '21-3003' => '31-35', '21-3004' => '31-35', '21-3005' => '31-35',
        '21-3006' => '36_37', '21-3007' => '36_37', '21-3008' => '38',
        '21-4001' => '41_42_51_52', '21-4002' => '41_42_51_52', '21-4003' => '43_44_45_51_61', '21-4004' => '43_44_45_51_61',
        '21-4005' => '43_44_45_51_61', '21-5001' => '43_44_45_51_61', '21-5002' => '41_42_51_52', '21-5003' => '41_42_51_52',
        '21-6001' => '43_44_45_51_61', '21-6002' => '62',
    ];

    /** $TBL_ITEMFORMS_CHK_FOR_CENTER：これのどれかに値があれば「設定済」 */
    public const ITEMFORMS_CHK_FOR_CENTER = [
        'target', 'attend', 'fee', 'isfcnt', 'syn', 'per', 'pname', 'dset', 'bamp', 'gamp', 'mamp', 'mixer', 'ismcnt', 'isetc', 'isetd',
        'uppiano', 'food', 'gdpiano', 'layout', 'whitebord', 'bscreen', 'mscreen', 'ispanel', 'ispointer', 'comp', 'comp_no', 'project', 'screen', 'isother',
        'isstc', 'iswlmic', 'slide', 'ohp', 'isflower', 'iseat', 'issign', 'isstb', 'isstbwmic', 'isstbwlmic', 'isstbwlmic2', 'isetb',
        'ohc', 'bigscreen', 'ptable', 'htable', 'ftable', 'mwhitebord', 'baggage', 'signstand_l', 'signstand_lcnt', 'memochk',
    ];

    /** $TBL_ITEMFORMS_FOR_CENTER：備品入力の項目（画面から reg_項目名 で受け取る） */
    public const ITEMFORMS_FOR_CENTER = [
        'target', 'attend', 'fee', 'isfcnt', 'fcnt', 'syn', 'per', 'pname', 'dset', 'bamp', 'gamp', 'mamp', 'bampcnt', 'gampcnt', 'mampcnt', 'mixer', 'ismcnt', 'mcnt', 'isetc', 'isetd', 'dvd',
        'etd', 'uppiano', 'food', 'gdpiano', 'layout', 'whitebord', 'bscreen', 'mscreen', 'ispanel', 'panel', 'ispointer', 'pointer', 'comp', 'comp_no', 'project', 'screen',
        'isother', 'other', 'isstc', 'wmic', 'cable', 'iswlmic', 'wlmic', 'stmic1', 'stmic2', 'slide', 'ohp', 'supply', 'isflower', 'fsupply', 'fsupplyintime',
        'fsupplyouttime', 'iseat', 'esupply', 'esupplyintime', 'esupplyouttime', 'issign', 'ssupply', 'ssupplyintime', 'ssupplyouttime', 'isstb', 'isstbwmic',
        'stbwmic', 'isstbwlmic', 'stbwlmic', 'isstbwlmic2', 'isetb', 'etb', 'ohc', 'bigscreen', 'ptable', 'htable', 'ftable', 'mwhitebord', 'memo', 'basschair',
        'basschaircnt', 'whiteboard', 'whiteboardcnt', 'dvdplayer', 'signstand_a3', 'signstand_a3cnt', 'signstand_b4', 'signstand_b4cnt',
        'cellochair', 'cellochaircnt', 'mdcdplayer', 'mdcdplayercnt', 'baggage', 'signstand_l', 'signstand_lcnt', 'memochk',
    ];

    /** 現行の $TBL_COMING_TIME_A など（時刻 → 表示） */
    private const T = [
        'COMING_A' => [850 => '8:50'],
        'START_A' => [900 => '9:00'],
        'TIME_A' => [915 => '9:15', 930 => '9:30', 945 => '9:45', 1000 => '10:00', 1015 => '10:15', 1030 => '10:30', 1045 => '10:45',
            1100 => '11:00', 1115 => '11:15', 1130 => '11:30', 1145 => '11:45', 1200 => '12:00'],
        'START_TO_A' => [1215 => '12:15'],
        'END_A' => [1230 => '12:30'],
        'INTERVAL_P' => [1245 => '12:45'],
        'COMING_P' => [1250 => '12:50'],
        'START_P' => [1300 => '13:00'],
        'TIME_P' => [1315 => '13:15', 1330 => '13:30', 1345 => '13:45', 1400 => '14:00', 1415 => '14:15', 1430 => '14:30', 1445 => '14:45',
            1500 => '15:00', 1515 => '15:15', 1530 => '15:30', 1545 => '15:45', 1600 => '16:00', 1615 => '16:15', 1630 => '16:30'],
        'START_TO_P' => [1645 => '16:45'],
        'END_P' => [1700 => '17:00'],
        'INTERVAL_N' => [1715 => '17:15', 1730 => '17:30', 1745 => '17:45'],
        'COMING_N' => [1750 => '17:50'],
        'START_N' => [1800 => '18:00'],
        'TIME_N' => [1815 => '18:15', 1830 => '18:30', 1845 => '18:45', 1900 => '19:00', 1915 => '19:15', 1930 => '19:30', 1945 => '19:45',
            2000 => '20:00', 2015 => '20:15', 2030 => '20:30', 2045 => '20:45', 2100 => '21:00', 2115 => '21:15', 2130 => '21:30'],
        'START_TO_N' => [2145 => '21:45'],
        'END_N' => [2200 => '22:00'],
    ];

    /** 現行 RV0003 の $option の組み立て（どの表をつなぐか。順番も現行のまま） */
    private const OPTION = [
        'Z' => [
            'comming' => ['COMING_A', 'START_A', 'TIME_A', 'START_TO_A', 'END_A', 'INTERVAL_P', 'START_P', 'TIME_P', 'START_TO_P', 'END_P', 'INTERVAL_N', 'START_N', 'TIME_N', 'START_TO_N'],
            'start'   => ['START_A', 'TIME_A', 'START_TO_A', 'END_A', 'INTERVAL_P', 'START_P', 'TIME_P', 'START_TO_P', 'END_P', 'INTERVAL_N', 'START_N', 'TIME_N', 'START_TO_N'],
            'end'     => ['TIME_A', 'START_TO_A', 'END_A', 'INTERVAL_P', 'START_P', 'TIME_P', 'START_TO_P', 'END_P', 'INTERVAL_N', 'START_N', 'TIME_N', 'START_TO_N', 'END_N'],
        ],
        'AP' => [
            'comming' => ['COMING_A', 'START_A', 'TIME_A', 'START_TO_A', 'END_A', 'INTERVAL_P', 'START_P', 'TIME_P', 'START_TO_P'],
            'start'   => ['START_A', 'TIME_A', 'START_TO_A', 'END_A', 'INTERVAL_P', 'START_P', 'TIME_P', 'START_TO_P'],
            'end'     => ['TIME_A', 'START_TO_A', 'END_A', 'INTERVAL_P', 'START_P', 'TIME_P', 'START_TO_P', 'END_P'],
        ],
        'PN' => [
            'comming' => ['COMING_P', 'START_P', 'TIME_P', 'START_TO_P', 'END_P', 'INTERVAL_N', 'START_N', 'TIME_N', 'START_TO_N'],
            'start'   => ['START_P', 'TIME_P', 'START_TO_P', 'END_P', 'INTERVAL_N', 'START_N', 'TIME_N', 'START_TO_N'],
            'end'     => ['TIME_P', 'START_TO_P', 'END_P', 'INTERVAL_N', 'START_N', 'TIME_N', 'START_TO_N', 'END_N'],
        ],
        'A' => [
            'comming' => ['COMING_A', 'START_A', 'TIME_A', 'START_TO_A'],
            'start'   => ['START_A', 'TIME_A', 'START_TO_A'],
            'end'     => ['TIME_A', 'START_TO_A', 'END_A'],
        ],
        'P' => [
            'comming' => ['COMING_P', 'START_P', 'TIME_P', 'START_TO_P'],
            'start'   => ['START_P', 'TIME_P', 'START_TO_P'],
            'end'     => ['TIME_P', 'START_TO_P', 'END_P'],
        ],
        'N' => [
            'comming' => ['COMING_N', 'START_N', 'TIME_N'],
            'start'   => ['START_N', 'TIME_N', 'START_TO_N'],
            'end'     => ['TIME_N', 'START_TO_N', 'END_N'],
        ],
    ];

    /** END_TIME_A・P・N（利用終了・退館の初めの選択） */
    public const END_TIME = ['A' => 1230, 'P' => 1700, 'N' => 2200];

    /**
     * 選択肢（[値, 表示] の並び。JSON で順番が崩れないように並びで返す）
     *
     * @param 'Z'|'AP'|'PN'|'A'|'P'|'N'       $kind
     * @param 'comming'|'start'|'end'         $part
     * @return list<array{0:int,1:string}>
     */
    public static function option(string $kind, string $part): array
    {
        $out = [];
        foreach (self::OPTION[$kind][$part] as $t) {
            foreach (self::T[$t] as $v => $label) {
                $out[] = [$v, $label];
            }
        }

        return $out;
    }

    /**
     * 同じ日（・部屋）で選んだ区分から、枠ごとの [選択肢の種類（apn）, rowspan, 選択肢のキー] を決める
     * 現行 RV0003/default.php・DC0001/detail.php の if の並び（どちらも同じ組み合わせ）を 1 つにしたもの。
     *   午前・午後・夜間 → 午前 Z（全日）・午後 PN・夜間 N
     *   午前・午後 → 午前 AP・午後 P　　午前・夜間 → 午前 A・夜間 N
     *   午後・夜間 → 午後 PN・夜間 P（現行のまま：夜間の枠は「区分 P」として動くが、選択肢は夜間のもの）
     *   1 つだけ → その区分
     *
     * @return array<string, array{0:string,1:int|null,2:string}>  区分（A・P・N） => [kind, rowspan, opt]
     */
    public static function kinds(bool $a, bool $p, bool $n): array
    {
        if ($a && $p && $n) {
            return ['A' => ['Z', 3, 'Z'], 'P' => ['PN', null, 'PN'], 'N' => ['N', null, 'N']];
        }
        if ($a && $p) {
            return ['A' => ['AP', 2, 'AP'], 'P' => ['P', null, 'P']];
        }
        if ($a && $n) {
            return ['A' => ['A', 2, 'A'], 'N' => ['N', null, 'N']];
        }
        if ($p && $n) {
            return ['P' => ['PN', 2, 'PN'], 'N' => ['P', null, 'N']];
        }
        $out = [];
        foreach (['A' => $a, 'P' => $p, 'N' => $n] as $x => $on) {
            if ($on) {
                $out[$x] = [$x, 1, $x];
            }
        }

        return $out;
    }

    /** 来館・開始・終了の選択肢を全部の種類について（画面に渡す） */
    public static function allOptions(): array
    {
        $options = [];
        foreach (['Z', 'AP', 'PN', 'A', 'P', 'N'] as $k) {
            foreach (['comming', 'start', 'end'] as $part) {
                $options[$k][$part] = self::option($k, $part);
            }
        }

        return $options;
    }
}
