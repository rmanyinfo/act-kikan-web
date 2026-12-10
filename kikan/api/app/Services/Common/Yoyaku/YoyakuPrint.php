<?php

declare(strict_types=1);

namespace App\Services\Common\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\Yoyaku\YoyakuPrintRepository;
use App\Services\Common\CellReport;
use App\Services\Common\ReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * No.8 施設予約・No.11 予約詳細の帳票（区切り6a）
 *
 *   uchiawase … No.11「打合せ」研修交流センター鍵使用書（現行 FormShisetuYoyakuSyosai.PrintUchiawase）
 *   bihin     … No.11「備品明細」備品ご利用明細書（現行 PrintBihinMeisai）
 *   ichiran   … No.8「一覧印刷」予約詳細枝番情報一覧（現行 FormShisetuYoyaku.btnIchiranP_Click）
 *
 * テンプレートは現行の実行フォルダの xlsx をそのまま resources/templates/Yoyaku/ に置いた。
 * 現行の鍵使用書は、印刷のときだけ同じページをもう1枚（両面印刷用）出していた（Page.Repeat）。Web版は1枚（部数はブラウザの印刷で選ぶ）。
 *
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
 */
class YoyakuPrint
{
    private const T = 'templates/Yoyaku/';

    private const YOUBI = ['日', '月', '火', '水', '木', '金', '土'];

    public function __construct(
        private readonly YoyakuPrintRepository $repo,
        private readonly ReportService $report,
    ) {
    }

    // ================================================================ 研修交流センター鍵使用書

    public function uchiawase(int $yn, int $yr, int $ye): Spreadsheet
    {
        $rows = $this->repo->uchiawase($yn, $yr, $ye);
        if ($rows === []) {
            throw new KikanMessageException('予約詳細', '印刷データがありません。', 404);
        }
        $x = new CellReport(resource_path(self::T . '研修交流センター鍵使用書.xlsx'));
        $x->pageStart('研修交流センター鍵使用書');
        foreach ($rows as $row) {
            $this->uchiawaseRow($x, $row, $yn, $yr);
        }

        return $x->finish();
    }

    /** @param array<string, mixed> $row */
    private function uchiawaseRow(CellReport $x, array $row, int $yn, int $yr): void
    {
        // 2026-12-10 太田さんのご質問（No.50 の預り金が 0）からの点検：PostgreSQL は英字の別名を小文字で返す（PC・PJ・SS → pc・pj・ss）。前は PC・PJ が空、SS がいつも「なし」だった
        $s = static fn (string $k): string => (string) ($row[$k] ?? $row[mb_strtolower($k)] ?? '');
        $i = static fn (string $k): int => (int) ($row[$k] ?? $row[mb_strtolower($k)] ?? 0);
        $kounou = $s('後納') === '1';
        $seiinf = $s('請求状態');

        $yoyano = sprintf('%02d', $i('予約年度')) . sprintf('%05d', $i('予約連番'));
        $x->cell('**予約番号枝番', $yoyano . '-' . sprintf('%02d', $i('予約枝番')));
        $siyou = sprintf('%08d', $i('使用日'));
        $d = \DateTimeImmutable::createFromFormat('!Ymd', $siyou);
        $x->cell('**使用日', $d === false ? '' : $d->format('Y年n月j日') . '(' . self::YOUBI[(int) $d->format('w')] . ')');
        $saisyu = sprintf('%08d', $i('最終日'));
        $x->cell('**最終日', (int) substr($saisyu, 4, 2) . '/' . (int) substr($saisyu, 6, 2));
        $x->cell('**顧客番号', $row['顧客番号'] ?? null);
        $x->cell('**顧客情報', $s('顧客名') . '　　様');
        $x->cell('**予約番号', $yoyano);
        $x->cell('**利用施設', $row['部屋名'] ?? null);
        $x->cell('**利用時間', self::hm($i('開始時間')) . '～' . self::hm($i('終了時間')));

        // 入金状態・請求済額・未入金額（現行 20171002 新入金、請求状態のセット）
        $nyukin = '';
        $seikyuZumi = '';
        $minyukin = '';
        $chokuAdd = '';
        switch ($seiinf) {
            case 'Z':
            case 'S':
                $list = $this->repo->seikyuChk('Z', $yn, $yr);
                $gks = 0;
                $gkn = 0;
                // 現行：請求が無いときは読込が「データなし」になり、入金状態は空のまま（金額は 0）
                if ($list !== []) {
                    $al32 = $al0 = $al1 = 0;
                    foreach ($list as $c) {
                        match ((string) $c['入金状態']) {
                            '1' => $al1++,
                            '2', '3' => $al32++,
                            '0' => $al0++,
                            default => null,
                        };
                        $gks += (int) $c['入金済'];
                        $gkn += (int) $c['入金未'];
                    }
                    if (count($list) === $al32) {
                        $nyukin = '入金済';
                    } elseif (count($list) === $al0) {
                        $nyukin = $kounou ? '後納' : 'あり';
                    } elseif ($al1 > 0) {
                        $nyukin = $kounou ? '後納（一部入金済）' : 'あり（一部入金済）';
                    } else {
                        $nyukin = $kounou ? '後納' : 'あり';
                    }
                }
                $seikyuZumi = self::yen($gks);
                $minyukin = self::yen($gks - $gkn);
                if ($this->repo->seikyuBun('Z', $yn, $yr)) {
                    $chokuAdd = '※分割';
                }
                break;
            case '3':
            case '7':
                if ($kounou) {
                    $nyukin = '後納';
                    $seikyuZumi = self::yen($i('主請求済額'));
                    $minyukin = self::yen($i('主請求済額') - $i('入金済額'));
                    $chokuAdd = '※３割・７割';
                } else {
                    $nyukin = 'あり';
                    $chokuAdd = '＊端末確認・データ入力後、発行';
                }
                break;
            default:
                if ($kounou) {
                    $nyukin = '後納';
                    $seikyuZumi = '－';
                    $minyukin = '－';
                } else {
                    $nyukin = '未請求';
                    $seikyuZumi = '¥0';
                    $minyukin = '¥0';
                }
        }
        $x->cell('**入金状態', $nyukin);
        $x->cell('**請求済額', $seikyuZumi);
        $x->cell('**未入金額', $minyukin);
        if ($i('直前割引') === 1) {
            $x->cell('**直割', $chokuAdd === '' ? '＊直割' : "＊直割\n" . $chokuAdd);
        } else {
            $x->cell('**直割', $chokuAdd);
        }

        // 精算の請求（現行 20171002 精算請求の処理追加）
        $seiJotai = '';
        $title = '';
        $seigaku = '';
        $seiMinyu = '';
        $seiBiko = '';
        $seiBikoAdd = '';
        if ($seiinf === 'S') {
            $list = $this->repo->seikyuChk('S', $yn, $yr);
            $gks = 0;
            $gkn = 0;
            if ($list !== []) {
                $al32 = $al0 = 0;
                foreach ($list as $c) {
                    match ((string) $c['入金状態']) {
                        '2', '3' => $al32++,
                        '0' => $al0++,
                        default => null,
                    };
                    $gks += (int) $c['入金済'];
                    $gkn += (int) $c['入金未'];
                }
                if (count($list) === $al32) {
                    $seiJotai = '入金済';
                } elseif (count($list) === $al0) {
                    $seiJotai = "あり\n（未納）";
                } else {
                    $seiJotai = 'あり（一部入金済）';
                }
            }
            $title = '請求額';
            $seigaku = self::yen($gks);
            $seiMinyu = self::yen($gks - $gkn);
            $seiBikoAdd = $this->repo->seikyuBun('S', $yn, $yr) ? '※発行済（分割）' : '※発行済';
        } else {
            $sa = $i('使用料合計') - $i('主請求済額');
            if ($kounou) {
                $seiJotai = '後納';
            } elseif ($sa > 0) {
                $seiJotai = 'あり';
            } elseif ($sa === 0) {
                $seiJotai = 'なし';
            }
            $title = "請求額\n（予定）";
            $seigaku = $sa === 0 ? '－' : self::yen($sa);
            $seiBiko = $sa > 0 ? '（ 備品／部屋代追加分／ｻﾎﾟｰﾄｻｰﾋﾞｽ／その他 ）' : '';
            $seiMinyu = '－';
        }
        $x->cell('**請求状態', $seiJotai);
        $x->cell('**精算Title', $title);
        $x->cell('**請求額', $seigaku);
        $x->cell('**精算未入金額', $seiMinyu);
        $x->cell('**精算備考', $seiBikoAdd === '' ? $seiBiko : ($seiBiko === '' ? $seiBikoAdd : $seiBiko . "\n" . $seiBikoAdd));
        if ($i('使用日') < $i('最終日')) {
            $x->cell('**精算請求書', '最終日');
        } elseif ($i('使用日') === $i('最終日')) {
            $v = match ($seiJotai) {
                '後納' => '後日郵送',
                'なし' => 'なし',
                '入金済' => 'なし（お支払い済）',
                'あり', 'あり（一部入金済）', "あり\n（未納）" => 'あり（お渡し済／郵送）',
                default => null,
            };
            if ($v !== null) {
                $x->cell('**精算請求書', $v);
            }
        } else {
            $x->cell('**精算請求書', '');
        }

        $x->cell('**施設', $row['部屋名'] ?? null);
        $x->cell('**催事名称', $s('催事名'));
        $x->cell('**催事表示', self::pick($i('催事表示'), [0 => '', 1 => 'なし', 2 => 'あり']));
        $x->cell('**催事補足', $s('催事補足'));
        $x->cell('**入館時間', self::hm($i('入館時間')));
        // 0 のときは空（現行 0の時カラセット処理）
        foreach (['準備開始', '準備終了', 'リハ開始', 'リハ終了', '開場時間1', '本番1開始', '本番1終了', '撤去開始', '撤去終了', '開場時間2', '本番2開始', '本番2終了'] as $k) {
            if ($i($k) !== 0) {
                $x->cell("**{$k}", self::hm($i($k)));
            }
        }
        $x->cell('**退館時間', self::hm($i('退館時間')));
        $x->cell('**時間表示', self::pick($i('時間表示'), [0 => '', 1 => 'なし', 2 => 'あり']));
        $x->cell('**時間備考', $s('時間備考'));
        $x->cell('**入場料1', $s('入場料1'));
        $x->cell('**レイアウト', self::pick($i('レイアウト'), [0 => '', 1 => 'スクール', 2 => 'シアター', 3 => 'スクール+シアター', 4 => 'ロの字', 5 => 'コの字', 6 => '平土間', 7 => 'その他']));
        $x->cell('**入場料2', $s('入場料2'));
        $x->cell('**使用予定人数1', $s('使用予定人数1'));
        $x->cell('**使用予定人数2', $s('使用予定人数2'));
        $x->cell('**備品一覧', '＊別紙備品一覧表参照');
        $x->cell('**備品使用', self::pick($i('備品使用'), [0 => '', 1 => '無料備品のみ', 2 => 'なし', 3 => 'あり']));
        if ($i('備品使用') === 2) {
            $x->cell('**備品一覧', '');
        }
        $x->cell('**映像指示', self::pick($i('映像指示'), [0 => '', 1 => 'PC音あり', 2 => 'PC音なし', 3 => 'DVD音あり', 4 => 'DVD音なし']));
        $x->cell('**映像補足', $s('映像補足'));
        $x->cell('**ケーブル指示', self::pick($i('ケーブル指示'), [0 => '', 1 => 'D-Sub', 2 => 'HDMI', 3 => 'D-Sub+HDMI', 4 => 'その他', 5 => '持込み']));
        $x->cell('**ケーブル補足', $s('ケーブル補足'));
        $x->cell('**持込指示', self::pick($i('持込指示'), [0 => '', 1 => 'なし', 2 => 'あり']));
        $x->cell('**PC', $i('PC') === 0 ? '' : 'PC');
        $x->cell('**PJ', $i('PJ') === 0 ? '' : 'PJ');
        $x->cell('**持込補足', $s('持込補足'));
        $aruNasi = [0 => '', 1 => 'あり', 2 => 'なし'];
        $x->cell('**飲食指示', self::pick($i('飲食指示'), $aruNasi));
        $x->cell('**飲食補足', $s('飲食補足'));
        $x->cell('**業者名', $s('業者名'));
        $x->cell('**物品販売指示', self::pick($i('物品販売指示'), $aruNasi));
        $x->cell('**物品販売補足', $s('物品販売補足'));
        $x->cell('**事前荷物着指示', self::pick($i('事前荷物着指示'), $aruNasi));
        $x->cell('**事前荷物着補足', $s('事前荷物着補足'));
        if ($i('SS') === 0) {
            $x->cell('**SS', 'なし');
            $x->cell('**SS一覧', '');
        } else {
            $x->cell('**SS', 'あり');
            $x->cell('**SS一覧', '＊別紙受託一覧表参照');
        }
        // 備考は行数で文字の大きさを変える（現行 20171005 備考行数による文字サイズの自動変更）
        foreach (['打合備考', '予約備考', '請求備考'] as $k) {
            $x->cell("**{$k}", $s($k));
            $x->font("**{$k}", self::bikoPoint($s($k)));
        }
    }

    /** 備考の行数（現行 Split(text, vbNewLine).Length）で文字の大きさ */
    public static function bikoPoint(string $text): float
    {
        return match (count(explode("\r\n", $text))) {
            1, 2, 3, 4, 5 => 11,
            6 => 9,
            7 => 6,
            8 => 5,
            9, 10 => 4,
            default => 1,
        };
    }

    /** 現行 String.Format("{0:0:00}", 900) → "9:00" */
    public static function hm(int $v): string
    {
        $sign = $v < 0 ? '-' : '';
        $v = abs($v);

        return $sign . intdiv($v, 100) . ':' . sprintf('%02d', $v % 100);
    }

    /** 現行 CInt(x).ToString("C")（日本の通貨の書式：¥12,345、負は -¥12,345） */
    public static function yen(int $v): string
    {
        return ($v < 0 ? '-' : '') . '¥' . number_format(abs($v));
    }

    /**
     * 現行の Select Case（どれにも当たらないときは何も書かない）
     *
     * @param array<int, string> $map
     */
    private static function pick(int $v, array $map): ?string
    {
        return $map[$v] ?? null;
    }

    // ================================================================ 備品ご利用明細書

    public function bihin(int $yn, int $yr, int $ye): Spreadsheet
    {
        $rows = $this->repo->bihin($yn, $yr, $ye);
        if ($rows === []) {
            throw new KikanMessageException('予約詳細', '印刷データがありません', 404);
        }
        // 合計料金（現行：使用料を Integer.TryParse して足す。整数として読めないものは 0）
        $gokei = 0;
        foreach ($rows as $r) {
            $v = trim((string) ($r['使用料'] ?? ''));
            if (preg_match('/^[+-]?\d+$/', $v) === 1) {
                $gokei += (int) $v;
            }
        }
        // 合計料金は見出し（**[合計料金]）だけに出る。明細に「**合計料金」は無い
        $rows = array_map(static fn (array $r): array => $r + ['合計料金' => $gokei], $rows);

        return $this->report->fill(resource_path(self::T . '備品ご利用明細書.xlsx'), $rows);
    }

    // ================================================================ 予約詳細枝番情報一覧

    /**
     * @param list<array<string, mixed>> $syosai 施設予約の一覧の行（No008ShisetuYoyakuController::syosaiDisp と同じ形。作業用の詳細も入る）
     * @param array{yoyano:string, tanto:string, startDate:string, endDate:string, kokkj:string, saiji:string, tDisp:bool} $h 画面の値
     */
    public function ichiran(array $syosai, array $h): Spreadsheet
    {
        return $this->ichiranBook($syosai, $h, '予約詳細枝番情報一覧', ['使用施設', '使用部屋', '使用日'], true);
    }

    /**
     * 見積詳細枝番情報一覧（No.16 見積のみ登録の「一覧出力」。現行 Act.Yoyaku.MitumoriSakusei の btnIchiranP_Click）。
     * 予約詳細枝番情報一覧と同じ組み方で、見出しの名前（施設名称・部屋名称・日付）とテンプレートだけちがう。他規制は読まない（現行どおり）
     * 2026-12-04 古屋さん依頼「取りこぼし一覧」
     *
     * @param list<array<string, mixed>> $syosai No016MitumoriSakuseiController::syosaiDisp の行
     * @param array{yoyano:string, tanto:string, startDate:string, endDate:string, kokkj:string, saiji:string, tDisp:bool} $h 画面の値
     */
    public function mitumoriIchiran(array $syosai, array $h): Spreadsheet
    {
        return $this->ichiranBook($syosai, $h, '見積詳細枝番情報一覧', ['施設名称', '部屋名称', '日付'], false);
    }

    /**
     * @param list<array<string, mixed>> $syosai
     * @param array{yoyano:string, tanto:string, startDate:string, endDate:string, kokkj:string, saiji:string, tDisp:bool} $h
     * @param array{0:string,1:string,2:string} $names 施設・部屋・日付の列の名前（テンプレートの「**名前」）
     */
    private function ichiranBook(array $syosai, array $h, string $sheet, array $names, bool $kisei): Spreadsheet
    {
        $x = new CellReport(resource_path(self::T . $sheet . '.xlsx'));
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $start = self::date($h['startDate']);
        $end = self::date($h['endDate']);
        $yoyano = (int) preg_replace('/\D/', '', $h['yoyano']);

        // 他規制（現行 20240722：印刷の直前に、一覧の i 行目について枝番 i+1 で読む。読めなければ空のまま）
        foreach ($kisei ? $syosai : [] as $n => &$r) {
            $k = $this->repo->kiseiDisp($yoyano, $n + 1, (int) ($start?->format('Ymd') ?? 0), (int) ($end?->format('Ymd') ?? 0));
            $r['kisei'] = $k === [] ? '' : (string) ($k[0]['他規制'] ?? '');
        }
        unset($r);

        $pages = $max > 0 ? (int) ceil(count($syosai) / $max) : 0;
        $p = 1;
        $y = 0;
        $x->pageStart($sheet);
        foreach ($syosai as $r) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**[発行日]', date('Y/n/j G:i'));
                $x->cell('**[ページ]', "{$p} / {$pages}");
                $x->cell('**[予約番号]', $h['yoyano']);
                $x->cell('**[担当者]', $h['tanto']);
                $x->cell('**[利用開始日]', $start);
                $x->cell('**[利用終了日]', $end);
                $x->cell('**[顧客名]', $h['kokkj']);
                $x->cell('**[催事名]', $h['saiji']);
            }
            // 「取消除く」のときは取消の行を出さない（行は詰める。ページ数は全部の行で数える＝現行どおり）
            if ($h['tDisp'] && (string) ($r['torDisp'] ?? '') === '取消') {
                continue;
            }
            $cols = [
                '枝番' => $r['eda'] ?? '', $names[0] => $r['sisenm'] ?? '', $names[1] => $r['heyanm'] ?? '',
                $names[2] => self::date((string) ($r['siyou'] ?? '')) ?? ($r['siyou'] ?? ''), '曜日' => $r['youbi'] ?? '',
                '時間帯1' => $r['h1'] ?? '', '時間帯2' => $r['h2'] ?? '',
                '開始時刻' => is_numeric($r['sta'] ?? '') ? (int) $r['sta'] : ($r['sta'] ?? ''),
                '終了時刻' => is_numeric($r['end'] ?? '') ? (int) $r['end'] : ($r['end'] ?? ''),
                '打合' => $r['uchi'] ?? '', '諸室' => $r['syo'] ?? '', '備品' => $r['bih'] ?? '', '雑収' => $r['zatu'] ?? '',
                '使用料' => $r['ryo'] ?? '', 'メモ' => $r['memo'] ?? '', 'キャン中' => $r['can'] ?? '',
                '他規制' => $r['kisei'] ?? '', '表示取消' => $r['torDisp'] ?? '',
            ];
            foreach ($cols as $k => $v) {
                // 現行：空の値は書かない
                if ($v !== '' && $v !== null) {
                    $x->cell("**{$k}", $v, 0, $y);
                }
            }
            $y += $dansu;
        }

        return $x->finish();
    }

    /** "yyyy/MM/dd" → 日付（読めなければ null） */
    private static function date(string $s): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Y/m/d', trim($s));

        return $d === false ? null : $d;
    }
}
