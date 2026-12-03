<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Kingaku\No029NyukinKakuteiRepository;
use App\Services\Common\ReportService;
use App\Services\Kingaku\No029Print;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.29 入金確定（現行 Act.Kakutei.NyukinKakutei の FormNyukinKakutei）
 *
 *   GET  /api/kingaku/no029/init           処理状況（RightUpDisp：最新入金確定済日・確定未処理・確定取消中）
 *   GET  /api/kingaku/no029/list           対象を表示（btnShoriStart_Click → ReadData。読む前に UpdateShoriDisp）
 *   POST /api/kingaku/no029/check          入金チェック表（PrintCheckReport → 表示中の入金を処理中に）
 *   POST /api/kingaku/no029/kakutei        入金確定する（btnKakutei_Click。入金再確定の異動情報も）
 *   POST /api/kingaku/no029/torikesi       確定取消する（btnCancel_Click）
 *   POST /api/kingaku/no029/jogai          選択除外（btnJyogai_Click）
 *   POST /api/kingaku/no029/nikkei-check   入金日計表の前の確かめ（集計詳細のテンプレートに無い備品の名前＝現行の「印字エラー」）
 *   POST /api/kingaku/no029/nikkei         入金日計表（btnNyukinNikkeiReport_Click）
 *   POST /api/kingaku/no029/csv            CSV（CSV_out。入金日計表のあと／CSV出力ボタン）
 *
 * Web版で変えたところ（docs/画面/No029_030_入金確定・収入確定.md・確認事項 61）：
 *   ・条件はすべてバインド
 *   ・確定・取消・除外・処理中にするのは、それぞれ1つのトランザクション（現行は1行ずつ）
 *   ・入金日計表のあとの CSV は、決めたフォルダ（ini）に置く代わりにダウンロード
 *
 * 2026-12-04 古屋さん依頼「お金：No.29 入金確定」
 */
class No029NyukinKakuteiController extends Controller
{
    private const T = '入金確定';

    /** 数の列（DB から文字で返る型でも数にそろえる） */
    private const NUM = ['顧客種別CD', '入金方法CD', '入金先口座', '合計', '前受金', '未収金', 'サポート預り金', '預り金', '施設使用料', '確定処理フラグ', '入金区分', '請求順', '入金先口座S', '数量', '単価', '使用料', '税率'];

    /** 一覧で見えている列（現行 CreateDataTableColumns で Visible = False にしていない列。CSV はこの列だけ書く） */
    private const VISIBLE = ['状態', '顧客種別', '入金日', '入金処理日', '請求書番号', '入金方法', '口座', '利用終了日', '顧客コード', '顧客名', '合計', '前受金', '未収金', 'サポート預り金', '預り金', '入金確定日'];

    public function __construct(
        private readonly No029NyukinKakuteiRepository $repo,
        private readonly No029Print $print,
        private readonly ReportService $report,
    ) {
    }

    /** 現行 RightUpDisp */
    public function init(): JsonResponse
    {
        return response()->json($this->status());
    }

    /** 現行 btnShoriStart_Click → ReadData */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'kak0' => ['required', 'boolean'], 'kak1' => ['required', 'boolean'], 'kak2' => ['required', 'boolean'], 'kak3' => ['required', 'boolean'],
            'nyuymd' => ['required', 'boolean'], 'zend' => ['required', 'boolean'],
            'sta' => ['required', 'integer'], 'end' => ['required', 'integer'], 'shori' => ['required', 'integer'],
        ]);
        if (! $v['kak0'] && ! $v['kak1'] && ! $v['kak2'] && ! $v['kak3']) {
            throw new KikanMessageException(self::T, '状態チェックボックスは必ず1箇所はチェックしてください');
        }
        if (! $v['nyuymd'] && $v['kak2']) {
            throw new KikanMessageException(self::T, '確定済データを表示対象とする場合は入金日を指定してください');
        }
        // 現行 ReadData：処理中の入金と同じ請求の入金も処理中にしてから読む
        try {
            $this->repo->tx(DbException::UPDATE, fn () => $this->repo->updateShoriDisp((int) $v['shori']));
        } catch (WriteDisabledException) {
            // 閲覧用（書き込み停止中）は読むだけ
        }
        $sta = self::slash((int) $v['sta']);
        $end = self::slash((int) $v['end']);
        $mae = self::addDays((int) $v['sta'], -1);
        $parts = [];
        $p = [];
        foreach ([0 => '入金日', 1 => '入金日', 2 => '入金確定日', 3 => '入金確定日'] as $k => $col) {
            if (! $v['kak' . $k]) {
                continue;
            }
            if ($v['nyuymd']) {
                $parts[] = "(確定処理フラグ = {$k} AND ( {$col} >= :s{$k} And {$col} <= :e{$k}))";
                $p['s' . $k] = $sta;
                $p['e' . $k] = $end;
            } else {
                $parts[] = "(確定処理フラグ = {$k})";
            }
        }
        // [No837] 前日未確定含む：処理前を選んでいなければ処理中だけ
        if ($v['zend']) {
            $parts[] = $v['kak0']
                ? '(( 確定処理フラグ = 0 OR 確定処理フラグ = 1 ) AND  入金日 = :z)'
                : '(確定処理フラグ = 1  AND  入金日 = :z)';
            $p['z'] = self::slash($mae);
        }
        $rows = $this->repo->readNyukin('nyukin_ReadData', $v['zend'] ? $mae : 0, implode(' OR ', $parts), $p,
            '顧客種別CD, 入金方法CD , 入金先口座S, 請求書番号, 入金番号');

        return response()->json(['rows' => array_map([self::class, 'norm'], $rows)]);
    }

    /** 現行 btnNyukinCheckReport_Click：チェック表を出し、表示中の入金を処理中にする（出力様式でキャンセルしても処理中にするのは現行どおり） */
    public function check(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'shori' => ['required', 'integer'], 'format' => ['required', 'in:html,xlsx,none']]);
        $rows = array_map([self::class, 'norm'], $v['rows']);
        $book = null;
        if ($v['format'] !== 'none') {
            if ($rows === []) {
                throw new KikanMessageException(self::T, '処理中のデータが存在しません');
            }
            $book = $this->print->check($rows, (string) $request->session()->get('login_name', ''));
        }
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($rows, $v) {
                foreach ($rows as $r) {
                    [$nn, $nr] = self::nyukinNo($r);
                    $this->repo->updateStart($nn, $nr, (int) $v['shori']);
                }
            });
        } catch (WriteDisabledException) {
            // 閲覧用：処理中にはしない
        }
        if ($book === null) {
            return response()->json(['ok' => true]);
        }

        return $this->output($book, $v['format'], '使用料入金チェック表.xlsx');
    }

    /** 現行 btnKakutei_Click（確かめのメッセージは画面で出し、確定する入金番号だけ送る） */
    public function kakutei(Request $request): JsonResponse
    {
        $v = $request->validate(['nos' => ['present', 'array'], 'nos.*' => ['string', 'size:8'], 'shori' => ['required', 'integer']]);
        $shori = (int) $v['shori'];
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($v, $shori) {
                // 現行：右上の「最新入金確定済日」が入金確定日より後なら、入金日計表の異動情報「入金再確定」を書く
                $nk = $this->repo->kakymdMax();
                foreach ($v['nos'] as $no) {
                    $this->repo->kakutei((int) substr($no, 0, 2), (int) substr($no, 2, 6), $shori);
                }
                if ($nk > $shori) {
                    $this->repo->idojyohounkInsert([
                        'entymd' => (int) date('Ymd'), 'enttim' => (int) date('His'), 'title' => '入金再確定', 'kakymd' => $shori, 'seikyuno' => '', 'sumi' => 0,
                    ]);
                }
            });
        } catch (DbException $e) {
            throw new KikanMessageException(self::T, '入金確定できませんでした');
        }

        return response()->json($this->status());
    }

    /** 現行 btnCancel_Click */
    public function torikesi(Request $request): JsonResponse
    {
        $v = $request->validate(['nos' => ['present', 'array'], 'nos.*' => ['string', 'size:8']]);
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($v) {
                foreach ($v['nos'] as $no) {
                    $this->repo->torikesi((int) substr($no, 0, 2), (int) substr($no, 2, 6));
                }
            });
        } catch (DbException) {
            throw new KikanMessageException(self::T, '確定取消できませんでした');
        }

        return response()->json($this->status());
    }

    /** 現行 btnJyogai_Click（選んだ行を処理前に戻す。確定済は戻さない） */
    public function jogai(Request $request): JsonResponse
    {
        $v = $request->validate(['nos' => ['required', 'array', 'min:1'], 'nos.*' => ['string', 'size:8']]);
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($v) {
                foreach ($v['nos'] as $no) {
                    $this->repo->jogai((int) substr($no, 0, 2), (int) substr($no, 2, 6));
                }
            });
        } catch (DbException) {
            throw new KikanMessageException(self::T, '処理前に戻せませんでした');
        }

        return response()->json(['ok' => true]);
    }

    /** 入金日計表の前の確かめ：集計詳細のテンプレートに無い名前があれば、現行と同じ「印字エラー」を返す */
    public function nikkeiCheck(Request $request): JsonResponse
    {
        $v = $request->validate(['shori' => ['required', 'integer'], 'zend' => ['required', 'boolean'], 'sta' => ['required', 'integer']]);
        $d = $this->nikkeiData((int) $v['shori'], (bool) $v['zend'], (int) $v['sta']);
        $messages = [];
        if ($d['bessiCount'] > 0) {
            $miss = $this->print->missingBessi2($d['bessi2']);
            if ($miss !== null) {
                $messages[] = ['title' => '印字エラー', 'message' => "「{$miss}」が見つかりません。帳票テンプレート、及びコードマスターを確認してください。"];
            }
        }

        return response()->json(['messages' => $messages]);
    }

    /** 現行 btnNyukinNikkeiReport_Click */
    public function nikkei(Request $request): Response
    {
        $v = $request->validate(['shori' => ['required', 'integer'], 'zend' => ['required', 'boolean'], 'sta' => ['required', 'integer'], 'format' => ['required', 'in:html,xlsx']]);
        $d = $this->nikkeiData((int) $v['shori'], (bool) $v['zend'], (int) $v['sta']);
        $ok = $d['bessiCount'] === 0 || $this->print->missingBessi2($d['bessi2']) === null;
        $book = $this->print->nikkei($d['nikkei'], $d['zaidan'], $d['bessi1'], $d['bessi2'], $d['cnt'],
            (string) $request->session()->get('login_name', ''), $ok);

        return $this->output($book, $v['format'], '入金日計表.xlsx');
    }

    /** 現行 CSV_out：表示中の行の見えている列（入金日計表のあとは顧客コードを外す） */
    public function csv(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'shori' => ['required', 'integer'], 'kind' => ['required', 'in:nyukin,csvout']]);
        if ($v['rows'] === []) {
            throw new KikanMessageException(self::T, '該当データがありません');
        }
        $cols = array_values(array_filter(self::VISIBLE, fn ($c) => ! ($v['kind'] === 'nyukin' && $c === '顧客コード')));
        $out = [];
        foreach ($v['rows'] as $r) {
            $r = self::norm($r);
            $line = [];
            foreach ($cols as $c) {
                $line[$c] = $r[$c] ?? null;
            }
            $out[] = $line;
        }

        return $this->report->csvResponse($out, sprintf('%08d', (int) $v['shori']) . '_nyukin_' . date('YmdHis'), true);
    }

    // ================= 内部 =================

    /** @return array{nkymd:int,mikakutei:list<int>,torikesi:list<int>} */
    private function status(): array
    {
        $nk = $this->repo->kakymdMax();

        return ['nkymd' => $nk, 'mikakutei' => $this->repo->mikakuteiDays($nk), 'torikesi' => $this->repo->torikesiDays()];
    }

    /** @return array{nikkei:list<array<string,mixed>>,zaidan:list<array<string,mixed>>,bessi1:list<array<string,mixed>>,bessi2:list<array<string,mixed>>,cnt:int,bessiCount:int} */
    private function nikkeiData(int $shori, bool $zend, int $sta): array
    {
        $date = self::slash($shori);
        $order = '入金方法CD , 入金先口座S, 請求書番号, 入金番号';
        $nikkei = array_map([self::class, 'norm'], $this->repo->readNyukin('nyukin_ReadNikkei', $zend ? self::addDays($sta, -1) : 0,
            '確定処理フラグ = 2 AND  顧客種別CD = 0 AND 入金確定日 = :d', ['d' => $date], $order));
        $zaidan = array_map([self::class, 'norm'], $this->repo->readPlain('nyukin_ReadNikkeiZaidan',
            '確定処理フラグ = 2 AND 顧客種別CD = 1 AND 入金確定日 = :d', ['d' => $date], $order));
        $bessiCount = count(array_filter($nikkei, fn ($r) => trim((string) ($r['顧客コード'] ?? '')) === No029Print::BESSI_KOKCD));
        $bessi1 = $bessi2 = [];
        if ($bessiCount > 0) {
            $bessi1 = array_map([self::class, 'norm'], $this->repo->readPlain('nyukin_ReadNikkeiBessi1', '確定処理日 = :d', ['d' => $date], '収入場所, 顧客コード'));
            $bessi2 = array_map([self::class, 'norm'], $this->repo->readPlain('nyukin_ReadNikkeiBessi2', '確定処理日 = :d', ['d' => $date], '収入場所'));
        }

        return ['nikkei' => $nikkei, 'zaidan' => $zaidan, 'bessi1' => $bessi1, 'bessi2' => $bessi2, 'cnt' => $this->repo->readCount($shori), 'bessiCount' => $bessiCount];
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private static function norm(array $r): array
    {
        // PostgreSQL は引用符なしの別名を小文字にする（顧客種別CD → 顧客種別cd）。現行の DataTable は大文字小文字を区別しないので、現行の名前に戻す
        foreach (['顧客種別cd' => '顧客種別CD', '入金方法cd' => '入金方法CD', '入金先口座s' => '入金先口座S'] as $lo => $up) {
            if (array_key_exists($lo, $r)) {
                $out = [];
                foreach ($r as $k => $v) {
                    $out[$k === $lo ? $up : $k] = $v;
                }
                $r = $out;
            }
        }
        foreach (self::NUM as $k) {
            if (array_key_exists($k, $r) && is_string($r[$k]) && is_numeric($r[$k])) {
                $r[$k] = (int) $r[$k];
            }
        }

        return $r;
    }

    /** @param array<string, mixed> $r @return array{0:int,1:int} */
    private static function nyukinNo(array $r): array
    {
        $no = (string) ($r['入金番号'] ?? '');

        return [(int) substr($no, 0, 2), (int) substr($no, 2, 6)];
    }

    private static function slash(int $ymd): string
    {
        $s = sprintf('%08d', $ymd);

        return substr($s, 0, 4) . '/' . substr($s, 4, 2) . '/' . substr($s, 6, 2);
    }

    private static function addDays(int $ymd, int $n): int
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));

        return $d ? (int) $d->modify("{$n} day")->format('Ymd') : 0;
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
