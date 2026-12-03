<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Kingaku\No048NyukinNikkeiCheckRepository;
use App\Services\Kingaku\No029Print;
use App\Services\Kingaku\No048Print;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.48 入金日計表チェック（現行 Act.Kakutei.NyukinNikkeiCheck の FormNyukinNikleiCheck）
 *
 *   GET  /api/kingaku/no048/idou          異動情報（sumi=0：処理済非表示＝起動時、1：処理済表示）
 *   POST /api/kingaku/no048/idou/sumi     異動情報の「済」をつける・外す（dgvIdou_CellValueChanged）
 *   GET  /api/kingaku/no048/list          確定済情報（btnShoriStart_Click → ReadData）
 *   POST /api/kingaku/no048/nikkei-check  入金日計表の前の確かめ（集計詳細のテンプレートに無い備品の名前＝現行の「印字エラー」）
 *   POST /api/kingaku/no048/nikkei        入金日計表（右：btnNyukinNikkeiReport_Click、左：btnLeftNikkeiPrint_Click）
 *
 * 左の日計表 CSV（No.29 が入金日計表のあとに出すもの）は、現行は ini のフォルダから読む。Web版は画面でファイルを選んでブラウザで読む（確認事項 65）。
 * 比べる（チェック）・件数と合計は画面で計算する（現行も画面の中だけ）。
 *
 * 2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
 */
class No048NyukinNikkeiCheckController extends Controller
{
    /** 数の列（DB から文字で返る型でも数にそろえる。左の CSV は「#,0」の文字なので , を外して数にする） */
    private const NUM = ['顧客種別CD', '入金方法CD', '入金先口座', '合計', '前受金', '未収金', 'サポート預り金', '預り金', '施設使用料', '確定処理フラグ', '入金区分', '請求順', '入金先口座S', '数量', '単価', '使用料', '税率'];

    private const ORDER = '顧客種別CD, 入金方法CD, 入金先口座S, 請求書番号, 入金番号 ';

    public function __construct(
        private readonly No048NyukinNikkeiCheckRepository $repo,
        private readonly No048Print $print,
    ) {
    }

    public function idou(Request $request): JsonResponse
    {
        $v = $request->validate(['sumi' => ['required', 'in:0,1']]);

        return response()->json(['rows' => $this->repo->idou((int) $v['sumi'] === 1)]);
    }

    /** 現行：済の欄を変えたらすぐ書く（一覧は読み直さない） */
    public function idouSumi(Request $request): JsonResponse
    {
        $v = $request->validate(['entymd' => ['required', 'integer'], 'enttim' => ['required', 'integer'], 'sumi' => ['required', 'boolean']]);
        $this->repo->updateIdou((int) $v['entymd'], (int) $v['enttim'], (bool) $v['sumi']);

        return response()->json(['ok' => true]);
    }

    /** 現行 btnShoriStart_Click：入金確定日の確定済（確定処理フラグ = 2） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['d' => ['required', 'integer']]);
        $rows = $this->repo->read('nyukin_ReadData', '確定処理フラグ = 2 AND  入金確定日 = :d', ['d' => self::slash((int) $v['d'])], self::ORDER);

        return response()->json(['rows' => array_map([self::class, 'norm'], $rows)]);
    }

    public function nikkeiCheck(Request $request): JsonResponse
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'd' => ['required', 'integer']]);
        $d = $this->data($v['rows'], (int) $v['d']);
        $messages = [];
        if ($d['bessi'] && ($miss = $this->print->missingBessi2($d['bessi2'])) !== null) {
            $messages[] = ['title' => '印字エラー', 'message' => "「{$miss}」が見つかりません。帳票テンプレート、及びコードマスターを確認してください。"];
        }

        return response()->json(['messages' => $messages]);
    }

    /** rows：右は一覧の行、左は CSV の行。d：右の入金確定日（別紙・財団を読む日。現行も左の印刷で右の日を使う） */
    public function nikkei(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'd' => ['required', 'integer'], 'format' => ['required', 'in:html,xlsx']]);
        if ($v['rows'] === []) {
            throw new KikanMessageException('入金日計表チェック', '確定済のデータが存在しません');
        }
        $d = $this->data($v['rows'], (int) $v['d']);
        $ok = ! $d['bessi'] || $this->print->missingBessi2($d['bessi2']) === null;
        $book = $this->print->nikkei($d['rows'], $d['zaidan'], $d['bessi1'], $d['bessi2'], 0,
            (string) $request->session()->get('login_name', ''), $ok);

        return $this->output($book, $v['format'], '入金日計表.xlsx');
    }

    // ================= 内部 =================

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{rows:list<array<string,mixed>>,zaidan:list<array<string,mixed>>,bessi1:list<array<string,mixed>>,bessi2:list<array<string,mixed>>,bessi:bool}
     */
    private function data(array $rows, int $ymd): array
    {
        $rows = array_map([self::class, 'norm'], array_values($rows));
        $date = self::slash($ymd);
        $bessi = count(array_filter($rows, fn ($r) => trim((string) ($r['顧客コード'] ?? '')) === No029Print::BESSI_KOKCD)) > 0;
        $bessi1 = $bessi2 = [];
        if ($bessi) {
            $bessi1 = array_map([self::class, 'norm'], $this->repo->read('nyukin_ReadNikkeiBessi1', '確定処理日 = :d', ['d' => $date], '収入場所, 顧客コード'));
            $bessi2 = array_map([self::class, 'norm'], $this->repo->read('nyukin_ReadNikkeiBessi2', '確定処理日 = :d', ['d' => $date], '収入場所'));
        }
        $zaidan = array_map([self::class, 'norm'], $this->repo->read('nyukin_ReadNikkeiZaidan',
            '確定処理フラグ = 2 AND 顧客種別CD = 1 AND 入金確定日 = :d', ['d' => $date], '入金方法CD , 入金先口座S, 請求書番号, 入金番号 '));

        return ['rows' => $rows, 'zaidan' => $zaidan, 'bessi1' => $bessi1, 'bessi2' => $bessi2, 'bessi' => $bessi];
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private static function norm(array $r): array
    {
        // PostgreSQL は引用符なしの別名を小文字にする（顧客種別CD → 顧客種別cd）。現行の名前に戻す
        $map = ['顧客種別cd' => '顧客種別CD', '入金方法cd' => '入金方法CD', '入金先口座s' => '入金先口座S'];
        $out = [];
        foreach ($r as $k => $v) {
            $k = $map[$k] ?? $k;
            if (in_array($k, self::NUM, true) && is_string($v)) {
                $n = str_replace(',', '', $v);
                $v = is_numeric($n) ? (int) $n : $v;
            }
            $out[$k] = $v;
        }

        return $out;
    }

    private static function slash(int $ymd): string
    {
        $s = sprintf('%08d', $ymd);

        return substr($s, 0, 4) . '/' . substr($s, 4, 2) . '/' . substr($s, 6, 2);
    }

    private function output(Spreadsheet $book, string $format, string $name): Response
    {
        if ($format === 'html') {
            return response()->stream(function () use ($book) {
                $w = new Html($book);
                $w->writeAllSheets();
                $w->setEmbedImages(true);
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), $name,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
