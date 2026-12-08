<?php

declare(strict_types=1);

namespace App\Services\Seikyu;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Seikyu\No023SeikyuJohoRepository;
use App\Services\Common\CellReport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * 領収書発行（現行 FormSeikyuNyuryoku.FuncPrintRyosyu）
 *
 *   ・初回発行なら領収書番号を採番（m_saibankanri の RYONO：最終値＋1）、発行回数を1つ増やす（UpdateRyoeda）
 *   ・「領収書」シートと「領収書控え」シート（控えには請求番号・担当者名）
 *   ・入金の行の列名（readryosyujhoho の別名）と同じ「**列名」のセルに書く。「日付印刷なし」なら入金日を書かない
 *   ・現行は印刷だけ（出力様式選択は出さない）
 *
 * 書き込みできない環境（閲覧用のサーバー）では、領収書番号・発行回数は変えずに出す。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
 */
class No023RyosyuPrint
{
    public function __construct(private readonly No023SeikyuJohoRepository $repo)
    {
    }

    public function build(int $nnendo, int $nrenbn, bool $noDate, string $loginId, string $loginName): Spreadsheet
    {
        $n = $this->repo->ryosyuNyukin($nnendo, $nrenbn);
        if ($n === null) {
            throw new KikanMessageException('入金入力', sprintf('入金番号: %02d-%06d 入金データが見つかりません', $nnendo, $nrenbn), 404);
        }
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($n, $nnendo, $nrenbn) {
                if ((int) $n['ryosyu'] === 0) {
                    // 初回発行：領収書番号を採番（現行 RyonoSaiban。最大値の確認はしていない）
                    $sb = $this->repo->saibanLock('RYONO');
                    if ($sb === null) {
                        throw new KikanMessageException('採番エラー', '採番情報が見つかりません。', 500);
                    }
                    $no = (int) $sb['newno'] + 1;
                    $this->repo->saibanUpdate('RYONO', $no, (int) now()->format('Ymd'));
                    $this->repo->ryosyuUpdateRyono($nnendo, $nrenbn, $no);
                }
                $this->repo->ryosyuUpdateRyoeda($nnendo, $nrenbn);
            });
        } catch (WriteDisabledException) {
            // 閲覧用：番号・回数は変えない
        }

        $row = $this->repo->ryosyuRead($nnendo, $nrenbn);
        if ($row === null) {
            throw new KikanMessageException('入金入力', sprintf('入金番号: %02d-%06d 入金データが見つかりません', $nnendo, $nrenbn), 404);
        }
        $unyo = $this->repo->printUnyo() ?? [];
        $x = new CellReport(resource_path('templates/Seikyu/領収書.xlsx'));
        foreach (['領収書', '領収書控え'] as $i => $sheet) {
            $x->pageStart($sheet);
            $p = $i === 0 ? 1 : 0; // 現行：控えはページを 0 から
            $x->cell('**[発行日]', new \DateTimeImmutable());
            $x->cell('**[ページ]', $p);
            $x->cell('**[担当者]', $loginId);
            $x->cell('**[担当者名]', $loginName);
            $x->cell('**発行日', new \DateTimeImmutable());
            $x->cell('**ページ', $p);
            foreach ($row as $col => $val) {
                if ($col === '入金日' && $noDate) {
                    continue; // 日付印刷なし
                }
                if ($val === null || (string) $val === '') {
                    continue;
                }
                $v = $this->value($val);
                $x->cell("**[{$col}]", $v);
                $x->cell("**{$col}", $v);
            }
            $x->cell('**財団名', $unyo['zaikj'] ?? '');
            $x->cell('**財団住所', $unyo['zaaddr'] ?? '');
            $x->cell('**理事長名', $unyo['rijikj'] ?? '');
            if ($i === 1) {
                $x->cell('**請求番号', $row['請求番号']);
                $x->cell('**担当者名', $loginName);
            }
            $x->pageEnd();
        }

        return $x->finish();
    }

    /** 現行：IsDate かつ「/」を含めば日付として書く */
    private function value(mixed $v): mixed
    {
        if (is_string($v) && str_contains($v, '/') && preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return new \DateTimeImmutable("{$m[1]}-{$m[2]}-{$m[3]}");
        }

        return $v;
    }
}
