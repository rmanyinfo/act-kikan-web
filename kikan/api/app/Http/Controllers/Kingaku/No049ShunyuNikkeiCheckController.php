<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Kingaku\No049ShunyuNikkeiCheckRepository;
use App\Services\Kingaku\No049Print;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.49 収入日計表チェック（現行 Act.Kakutei.ShunyuNikkeiCheck の FormShunyuNikleiCheck）
 *
 *   GET  /api/kingaku/no049/idou        異動情報（sumi=0：処理済非表示＝起動時、1：処理済表示）
 *   POST /api/kingaku/no049/idou/sumi   異動情報の「済」をつける・外す（dgvIdou_CellValueChanged）
 *   GET  /api/kingaku/no049/list        確定済情報（btnShoriStart_Click → ReadData）
 *   POST /api/kingaku/no049/nikkei      収入日計表（右：btnShunyuNikkeiReport_Click、左：btnLeftNikkeiPrint_Click）
 *
 * 左の日計表 CSV（No.30 が収入日計表のあとに出すもの）は、現行は ini のフォルダから読む。Web版は画面でファイルを選んでブラウザで読む（確認事項 66）。
 * 比べる（チェック）・件数と合計は画面で計算する（現行も画面の中だけ）。
 *
 * 2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」
 */
class No049ShunyuNikkeiCheckController extends Controller
{
    /** 数の列（DB から文字で返る型でも数にそろえる。左の CSV は「#,0」の文字なので , を外して数にする） */
    private const NUM = ['顧客種別CD', '予約施設使用料', '施設使用料', '雑収入', '使用料合計', '前受金', '未収金', '請求済使用料', '施設基準料', 'その他料金',
        '確定処理フラグ', '取消フラグ', 'サポート料', '入金', '精算', '預金合算', '使用料差額', '合計'];

    public function __construct(
        private readonly No049ShunyuNikkeiCheckRepository $repo,
        private readonly No049Print $print,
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

    /**
     * 現行 btnShoriStart_Click：利用終了日がその日で、取消で 0 円のものを除き、
     * サポート料が無いか、サポート料があっても「入金 >= 精算 で預金合算が 0 かサポート料と違う」もの以外
     */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['d' => ['required', 'integer']]);
        $where = '(利用終了日 = :d1 AND NOT ( 取消フラグ = 2 AND 使用料合計 = 0 ) AND サポート料 = 0 ) '
            . 'OR (利用終了日 = :d2 AND NOT ( 取消フラグ = 2 AND 使用料合計 = 0 ) '
            . 'AND not (サポート料 <> 0 AND ( (入金 > 精算 or 入金 = 精算 ) AND ( 預金合算 = 0 OR サポート料 <> 預金合算 )))) ';
        $d = self::slash((int) $v['d']);
        $rows = $this->repo->read('seikyu_ReadKakutei', $where, ['d1' => $d, 'd2' => $d], '顧客種別 DESC, 予約番号, 利用終了日, 請求種類 DESC, 顧客種別 ');

        return response()->json(['rows' => array_map([self::class, 'norm'], $rows)]);
    }

    /** rows：右は一覧の行、左は CSV の行。d：右の利用終了日（その他使用料日計表を読む日。現行も左の印刷で右の日を使う） */
    public function nikkei(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'd' => ['required', 'integer'], 'left' => ['required', 'boolean'], 'format' => ['required', 'in:html,xlsx']]);
        if ($v['rows'] === []) {
            throw new KikanMessageException('収入確定', '確定済のデータが存在しません');
        }
        $rows = array_map([self::class, 'norm'], array_values($v['rows']));
        $bessi1 = [];
        if (count(array_filter($rows, fn ($r) => (string) ($r['顧客名'] ?? '') === '別紙のとおり')) > 0) {
            $bessi1 = array_map([self::class, 'norm'], $this->repo->read('seikyu_ReadNikkeiBessi1', '確定処理日 = :d', ['d' => self::slash((int) $v['d'])], '確定処理日, 顧客コード'));
        }
        $book = $this->print->nikkei49($rows, $bessi1, (string) $request->session()->get('login_name', ''), (bool) $v['left']);
        if ($v['format'] === 'html') {
            return response()->stream(function () use ($book) {
                $w = new Html($book);
                $w->writeAllSheets();
                $w->setEmbedImages(true);
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), '収入日計表.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private static function norm(array $r): array
    {
        // PostgreSQL は引用符なしの別名を小文字にする（顧客種別CD → 顧客種別cd）。現行の名前に戻す
        $out = [];
        foreach ($r as $k => $v) {
            $k = $k === '顧客種別cd' ? '顧客種別CD' : $k;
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
}
