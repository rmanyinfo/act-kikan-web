<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seikyu;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Seikyu\No025SeikyuKensakuRepository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.25 請求データ検索（現行 Act.Seikyu.SeikyuKensaku の FormSeikyuKensaku）
 *
 *   検索：請求番号（＝／範囲）・顧客名称（漢字かカナを含む）・ダミー予約除く・請求金額（＝／範囲。「0円」「還付請求」ボタン）・
 *         催物名称・請求日・納期日・利用終了日。種類・状態・請求書発行の絞り込みは画面で（現行 DataView.RowFilter）
 *   料金情報：選んだ請求を No.23 請求情報で開く（No.23 から開いたときは、その請求を No.23 に返す）
 *
 * 条件なしだと 17 万行ほどになる（現行も全部読む）。行は列名の並び＋値の配列で返し、ブラウザが受けられるなら gzip で縮める。
 * 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
 */
class No025SeikyuKensakuController extends Controller
{
    private const T = '請求データ検索';

    public function __construct(private readonly No025SeikyuKensakuRepository $repo)
    {
    }

    public function search(Request $request): Response
    {
        $v = $request->validate([
            'no1' => ['nullable', 'string', 'max:20'], 'no2' => ['nullable', 'string', 'max:20'], 'range' => ['boolean'],
            'kokkj' => ['nullable', 'string', 'max:100'], 'dummy' => ['boolean'],
            'kinRange' => ['boolean'], 'kin1' => ['nullable', 'string', 'max:20'], 'kin2' => ['nullable', 'string', 'max:20'],
            'moyonm' => ['nullable', 'string', 'max:100'],
            'sei' => ['boolean'], 'ss' => ['nullable', 'integer'], 'se' => ['nullable', 'integer'],
            'nou' => ['boolean'], 'ns' => ['nullable', 'integer'], 'ne' => ['nullable', 'integer'],
            'end' => ['boolean'], 'es' => ['nullable', 'integer'], 'ee' => ['nullable', 'integer'],
        ]);
        // 現行は金額の文字をそのまま SQL に入れていた（数でないと DB のエラー）。Web版は数か確かめる
        $kin = static function (?string $s): ?int {
            $s = trim((string) $s);
            if ($s === '') {
                return null;
            }
            if (! preg_match('/^-?\d{1,12}$/', $s)) {
                throw new KikanMessageException(self::T, '請求金額は数字で入力してください。');
            }

            return (int) $s;
        };
        $rows = $this->repo->search([
            'no1' => (string) ($v['no1'] ?? ''), 'no2' => (string) ($v['no2'] ?? ''), 'range' => (bool) ($v['range'] ?? false),
            'kokkj' => (string) ($v['kokkj'] ?? ''), 'dummy' => (bool) ($v['dummy'] ?? false),
            'kinRange' => (bool) ($v['kinRange'] ?? false), 'kin1' => $kin($v['kin1'] ?? null), 'kin2' => $kin($v['kin2'] ?? null),
            'moyonm' => (string) ($v['moyonm'] ?? ''),
            'sei' => (bool) ($v['sei'] ?? false), 'ss' => (int) ($v['ss'] ?? 0), 'se' => (int) ($v['se'] ?? 0),
            'nou' => (bool) ($v['nou'] ?? false), 'ns' => (int) ($v['ns'] ?? 0), 'ne' => (int) ($v['ne'] ?? 0),
            'end' => (bool) ($v['end'] ?? false), 'es' => (int) ($v['es'] ?? 0), 'ee' => (int) ($v['ee'] ?? 0),
        ]);
        if ($rows === []) {
            throw new KikanMessageException(self::T, '該当データがありません');
        }
        $cols = array_keys($rows[0]);
        $body = json_encode(['cols' => $cols, 'rows' => array_map(static fn ($r) => array_values($r), $rows)], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        unset($rows);
        $headers = ['Content-Type' => 'application/json; charset=UTF-8', 'Vary' => 'Accept-Encoding'];
        if (str_contains((string) $request->header('Accept-Encoding', ''), 'gzip') && strlen($body) > 65536) {
            $body = (string) gzencode($body, 5);
            $headers['Content-Encoding'] = 'gzip';
        }

        return response($body, 200, $headers);
    }
}
