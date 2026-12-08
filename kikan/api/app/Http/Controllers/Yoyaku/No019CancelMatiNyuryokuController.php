<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No019_020CancelMatiRepository;
use App\Services\Yoyaku\No019_020CancelMatiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.19 キャンセル待ち入力（現行 Act.Yoyaku.CancelMatiNyuryoku の FormCancelMatiNyuryoku）
 *
 *   GET    /api/yoyaku/no019/combos    担当者・施設のコンボ
 *   GET    /api/yoyaku/no019/heya      部屋のコンボ（施設）
 *   GET    /api/yoyaku/no019/kokyaku   顧客の読込（顧客名・連絡者）
 *   GET    /api/yoyaku/no019/read      訂正：入力日時で 1 件読む
 *   POST   /api/yoyaku/no019/check     登録の前の確かめ（新しく入れるとき：予約・キャンセル待ちの数）
 *   POST   /api/yoyaku/no019/touroku   登録（新しく入れる／訂正）
 *   DELETE /api/yoyaku/no019/delete    削除
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
 */
class No019CancelMatiNyuryokuController extends Controller
{
    private const TITLE = 'キャンセル待ち入力';

    public function __construct(private readonly No019_020CancelMatiRepository $repo, private readonly No019_020CancelMatiService $svc)
    {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'tanto'   => array_map(fn ($r) => ['cd' => (string) $r['cd'], 'name' => (string) $r['nihong']], $this->repo->tantoCombo()),
            'shisetu' => array_map(fn ($r) => ['cd' => (string) $r['施設コード'], 'name' => (string) $r['施設名漢字']], $this->repo->shisetuCombo()),
        ]);
    }

    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2']]);

        return response()->json(['list' => array_map(fn ($r) => ['cd' => (string) $r['heyacd'], 'name' => (string) $r['heyanm']], $this->repo->heyaCombo($v['sisecd']))]);
    }

    /** 顧客の読込（現行 ReadKokyaku：連絡者は「no : 名前」、1 人目と電話番号を入れる） */
    public function kokyaku(Request $request): JsonResponse
    {
        $kokcd = (string) $request->query('kokcd', '');
        $k = $kokcd === '' ? null : $this->repo->kokyaku($kokcd);
        if ($k === null) {
            throw new KikanMessageException(self::TITLE, '顧客情報が見つかりませんでした。');
        }
        $ren = array_map(fn ($r) => ['label' => $r['no'] . ' : ' . $r['担当者名'], 'tel' => (string) ($r['tel'] ?? '')], $this->repo->renraku($kokcd));

        return response()->json(['kokkj' => (string) $k['kokkj'], 'renraku' => $ren]);
    }

    /** 訂正で開いたとき（現行 ReadData・SetData） */
    public function read(Request $request): JsonResponse
    {
        $enttim = self::enttim((string) $request->query('enttim', ''));
        $r = $enttim === 0 ? null : $this->repo->read($enttim);
        if ($r === null) {
            throw new KikanMessageException('', 'キャンセル待ちデータが見つかりません');
        }
        // 現行 SetData：連絡者の候補は顧客の連絡者 1〜5（名前だけ）
        $k = $this->repo->kokyaku((string) $r['顧客コード']);
        $ren = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $n = (string) ($k["renkj_{$i}"] ?? '');
            if ($n !== '') {
                $ren[] = ['label' => $n, 'tel' => ''];
            }
        }

        return response()->json(['data' => array_map(fn ($v) => $v === null ? '' : (string) $v, $r), 'renraku' => $ren]);
    }

    /**
     * 登録の前の確かめ（現行 btnTouroku_Click の CheckYoyaku・GetCancelMatisu）
     *   free：空いている（「空いているので、予約できます」）。ほかは予約番号「NNNNNNN-EE」とキャンセル待ちの数
     */
    public function check(Request $request): JsonResponse
    {
        $v = $this->input($request);
        $hit = $this->hit($v);
        if ($hit === null) {
            return response()->json(['free' => true]);
        }

        return response()->json([
            'free'   => false,
            'mati'   => $this->svc->matiCount($v['siyoub'], $v['sisecd'], $v['heyacd'], $v['siyouh1'], $v['siyouh2']),
            'yoyano' => sprintf('%02d%05d-%02d', $hit['ynendo'], $hit['yrenbn'], $hit['yoyeda']),
        ]);
    }

    /** 登録（現行 TourokuShori。新しく入れるときは予約をもう一度探して、その予約のキャンセル待ちにする） */
    public function touroku(Request $request): JsonResponse
    {
        $v = $this->input($request);
        $edit = (string) $request->input('mode', '') === 'edit';
        $row = [
            'enttim' => $v['enttim'], 'tantou' => $v['tantou'], 'sisecd' => $v['sisecd'], 'heyacd' => $v['heyacd'], 'siyoub' => $v['siyoub'],
            'siyouh1' => $v['siyouh1'], 'siyouh2' => $v['siyouh2'], 'kokcd' => $v['kokcd'], 'kokkj' => $v['kokkj'], 'renkj' => $v['renkj'],
            'rentel' => $v['rentel'], 'biko' => $v['biko'],
        ];
        if ($edit) {
            $this->repo->update($row);
        } else {
            $hit = $this->hit($v);
            if ($hit === null) {
                throw new KikanMessageException(self::TITLE, '空いているので、予約できます');
            }
            $this->repo->insert($row + ['ynendo' => $hit['ynendo'], 'yrenbn' => $hit['yrenbn'], 'yoyeda' => $hit['yoyeda']]);
        }

        return response()->json(['message' => '登録しました']);
    }

    /** 削除（現行 btnDel_Click。入力日時が読めなければ 0 で消す＝何も消えない） */
    public function delete(Request $request): JsonResponse
    {
        $this->repo->delete(self::enttim((string) $request->input('enttim', '')));

        return response()->json(['message' => '削除が完了しました']);
    }

    /** 予約（時間帯が重なる最後の予約。予約が無い・重ならないときは null） */
    private function hit(array $v): ?array
    {
        $hit = No019_020CancelMatiService::lastMatch($this->svc->yoyakuRows($v['siyoub'], $v['sisecd'], $v['heyacd']), $v['siyouh1'], $v['siyouh2']);

        return $hit === null || ($hit['ynendo'] === 0 && $hit['yrenbn'] === 0 && $hit['yoyeda'] === 0) ? null : $hit;
    }

    /**
     * 入れた値（現行 ErrorCheck のうち、確認を聞かないもの。使用日が過去のときの確認は画面で聞く）
     *
     * @return array<string, mixed>
     */
    private function input(Request $r): array
    {
        $v = $r->validate([
            'enttim' => ['nullable', 'string', 'max:30'],
            'tantou' => ['nullable', 'string', 'max:10'],
            'kokcd'  => ['nullable', 'string', 'max:6'],
            'kokkj'  => ['nullable', 'string', 'max:60'],
            'renkj'  => ['nullable', 'string', 'max:20'],
            'rentel' => ['nullable', 'string', 'max:13'],
            'siyoub' => ['required', 'regex:/^\d{4}-?\d{2}-?\d{2}$/'],
            'gozen'  => ['boolean'], 'gogo' => ['boolean'], 'yakan' => ['boolean'],
            'sisecd' => ['nullable', 'string', 'max:2'],
            'heyacd' => ['nullable', 'string', 'max:4'],
            'biko'   => ['nullable', 'string', 'max:4000'],
        ]);
        $g = (bool) ($v['gozen'] ?? false);
        $p = (bool) ($v['gogo'] ?? false);
        $n = (bool) ($v['yakan'] ?? false);
        $tantou = (string) ($v['tantou'] ?? '');
        if ($tantou === '' || ! ctype_digit($tantou)) {
            throw new KikanMessageException(self::TITLE, '担当者が選択されていません');
        }
        if (! $g && ! $p && ! $n) {
            throw new KikanMessageException(self::TITLE, '使用時間帯が選択されていません');
        }
        if ($g && ! $p && $n) {
            throw new KikanMessageException(self::TITLE, '使用時間帯が正しくありません');
        }
        if (($v['sisecd'] ?? '') === '') {
            throw new KikanMessageException(self::TITLE, '使用施設が選択されていません');
        }
        if (($v['heyacd'] ?? '') === '') {
            throw new KikanMessageException(self::TITLE, '使用部屋が選択されていません');
        }
        [$h1, $h2] = No019_020CancelMatiService::siyouh($g, $p, $n);
        // 備考：現行 ClipCHG（改行を CRLF にそろえる）
        $biko = str_replace("\n", "\r\n", str_replace("\r\n", "\n", (string) ($v['biko'] ?? '')));

        return [
            'enttim' => self::enttim((string) ($v['enttim'] ?? '')),
            'tantou' => (int) $tantou,
            'kokcd'  => (string) ($v['kokcd'] ?? ''),
            'kokkj'  => (string) ($v['kokkj'] ?? ''),
            'renkj'  => (string) ($v['renkj'] ?? ''),
            'rentel' => (string) ($v['rentel'] ?? ''),
            'siyoub' => (int) preg_replace('/\D/', '', $v['siyoub']),
            'siyouh1' => $h1,
            'siyouh2' => $h2,
            'sisecd' => (string) $v['sisecd'],
            'heyacd' => (string) $v['heyacd'],
            'biko'   => $biko,
        ];
    }

    /** 入力日時「yyyy/MM/dd HH:mm:ss」→ yyyyMMddHHmmss（読めなければ 0。現行 Date.TryParse） */
    public static function enttim(string $s): int
    {
        $d = preg_replace('/\D/', '', $s) ?? '';

        return strlen($d) === 14 && checkdate((int) substr($d, 4, 2), (int) substr($d, 6, 2), (int) substr($d, 0, 4)) ? (int) $d : 0;
    }
}
