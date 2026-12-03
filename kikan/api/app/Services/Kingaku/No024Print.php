<?php

declare(strict_types=1);

namespace App\Services\Kingaku;

use App\Services\Common\CellReport;
use App\Services\Common\Jan13Barcode;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.24 その他使用料の帳票（現行 FormSonotaKakutei の PrintRyosyu・PrintCheckReport）
 *
 *   領収書：テンプレート「領収書.xlsx」（現行 Act.Kakutei.Sonota のもの。No.23 の領収書とは別）。
 *     「領収書」と「領収書控え」の2枚。名称1〜5・請求額1〜5 に内訳の5行目まで、6行目からは「その他」にまとめる。
 *     控えには合計が 6 桁以下ならバーコード（JAN13：200002＋金額6桁）。
 *   チェック表：テンプレート「その他使用料チェック表.xlsx」。一覧の行のあとに A 小計・D 小計・合計の行。40 行で改ページ。
 *
 * 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
 */
class No024Print
{
    /** 現行 BarCode1.BarWidth 1200・BarHeight 300（600dpi のピクセル）を mm にしたもの */
    private const BAR_W = 50.8;

    private const BAR_H = 12.7;

    /**
     * 領収書（現行 PrintRyosyu）
     *
     * @param array{ryono:int,ryoeda:int,kokpst:string,addr1:string,addr2:string,kokkj:string,sum:int,yoymn:string,symd:int,eymd:int,date:int} $h
     * @param list<array{name:string,siryo:int}> $rows 内訳（使用料が 0 の行は除いておく）
     */
    public function ryosyu(array $h, array $rows, string $tmpDir): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Kingaku/その他使用料_領収書.xlsx'));
        $ymd = static fn (int $n) => \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $n)) ?: null;
        $date = $ymd($h['date']);
        foreach (['領収書', '領収書控え'] as $i => $sheet) {
            $x->pageStart($sheet);
            $y = 0;
            $sonota = 0;
            foreach ($rows as $r) {
                if ($y === 0) {
                    $x->cell('**[発行日]', new \DateTimeImmutable());
                    $x->text('**領収番号', sprintf('%08d-%02d', $h['ryono'], $h['ryoeda']));
                    if ($h['kokpst'] !== '') {
                        $x->text('**請求先郵便番号', '〒 ' . $h['kokpst']);
                    }
                    $x->text('**請求先住所', $h['addr1']);
                    $x->text('**住所方書', $h['addr2']);
                    $x->text('**顧客名', $h['kokkj'] . '  様');
                    $x->cell('**合計入金額', $h['sum']);
                    // 現行：内消費税額＝合計 × 10 ÷ 110（切り捨て）
                    $x->cell('**内消費税額', intdiv($h['sum'] * 10, 110));
                    if ($h['yoymn'] !== '') {
                        $x->cell('**使用開始日', $ymd($h['symd']));
                        $x->cell('**使用終了日', $ymd($h['eymd']));
                        $x->text('**催物名', $h['yoymn']);
                    } else {
                        $x->cell('**使用開始日', $date);
                        $x->cell('**使用終了日', $date);
                    }
                    // 現行は「領収日付なし」（画面には出ていない）が外れているので、いつも入金日を書く
                    if ($date !== null) {
                        $x->text('**入金日', $date->format('Y年n月j日'));
                    }
                }
                if ($y <= 4) {
                    $x->text('**名称' . ($y + 1), $r['name']);
                    $x->cell('**請求額' . ($y + 1), $r['siryo']);
                } else {
                    $sonota += $r['siryo'];
                }
                $x->text('**名称6', 'その他');
                $x->cell('**請求額6', $sonota);
                $y++;
            }
            if ($i === 1 && $h['sum'] >= 0 && strlen((string) $h['sum']) <= 6) {
                $bar = $tmpDir . DIRECTORY_SEPARATOR . 'barcode_' . bin2hex(random_bytes(6)) . '.png';
                Jan13Barcode::png('200002' . sprintf('%06d', $h['sum']), $bar);
                $x->image('**BarCode', $bar, self::BAR_W, self::BAR_H);
            }
            $x->pageEnd();
        }

        return $x->finish();
    }

    /**
     * その他使用料チェック表（現行 PrintCheckReport）
     *
     * @param list<array{basyo:string,siyoub:int,kokcd:string,kokkj:string,siryo:int,ryono:int}> $rows
     */
    public function check(array $rows, int $lastNyukin, string $loginName): Spreadsheet
    {
        $x = new CellReport(resource_path('templates/Kingaku/その他使用料チェック表.xlsx'));
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $sheet = 'その他使用料チェック表';
        $a = $d = $g = 0;
        foreach ($rows as $r) {
            if ($r['basyo'] === 'A') {
                $a += $r['siryo'];
            } elseif ($r['basyo'] === 'D') {
                $d += $r['siryo'];
            }
            $g += $r['siryo'];
        }
        $list = array_map(fn ($r) => [
            'basyo' => $r['basyo'], 'siyoub' => \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $r['siyoub'])) ?: null,
            'kokcd' => $r['kokcd'], 'kokkj' => $r['kokkj'], 'siryo' => $r['siryo'], 'ryono' => $r['ryono'],
        ], $rows);
        foreach ([['A　小計', $a], ['D　小計', $d], ['合　　計', $g]] as [$nm, $kin]) {
            $list[] = ['basyo' => '', 'siyoub' => null, 'kokcd' => '', 'kokkj' => $nm, 'siryo' => $kin, 'ryono' => null];
        }
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $n = count($list);
        foreach ($list as $i => $r) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            // 現行：最後の行でなければ、次の行に書式を写す（1ページの行数まで）
            if ($n - 1 > $i && $y < $max - 1) {
                $x->rowCopy('**入金場所', $y, $y + 1);
            }
            if ($y === 0) {
                $x->text('**[担当者名]', $loginName);
                $x->cell('**[発行日]', new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
                $x->cell('**[最終入金日]', \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $lastNyukin)) ?: null);
            }
            $x->text('**入金場所', $r['basyo'], 0, $y);
            $x->cell('**使用日', $r['siyoub'], 0, $y);
            $x->text('**顧客コード', $r['kokcd'], 0, $y);
            $x->text('**顧客名', $r['kokkj'], 0, $y);
            $x->cell('**使用料', $r['siryo'], 0, $y);
            $x->cell('**領収書', $r['ryono'], 0, $y);
            $y += $dansu;
        }
        $x->pageEnd();

        return $x->finish();
    }
}
