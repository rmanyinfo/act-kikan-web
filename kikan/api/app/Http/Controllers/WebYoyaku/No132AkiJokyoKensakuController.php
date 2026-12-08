<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Services\WebYoyaku\Common\WebSettings;
use App\Services\WebYoyaku\Kensaku\KensakuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.132 FA0001 施設名から空き状況検索（1 施設の空いている日）。ログイン不要。
 * 現行：facility/index.php → FA0001/default.php、facility/js/facility.js
 *   ・期間・曜日・区分は「指定する」にチェックしたときだけ送る（現行は disabled の項目が送られなかった）
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class No132AkiJokyoKensakuController extends WebYoyakuController
{
    private const WEEK = ['0', '1', '2', '3', '4', '5', '6', 'h'];
    private const TIME = ['A', 'P', 'N', 'AP', 'PN', 'Z'];

    public function __construct(private readonly KensakuService $service)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json($this->service->fa0001Init());
    }

    public function search(Request $request): JsonResponse
    {
        $instchk = $this->str($request, 'instchk');
        if (! array_key_exists($instchk, WebSettings::INST)) {
            return $this->alert('施設を一つを選択してください。');
        }

        $from = $to = null;
        if ($request->boolean('is_term')) {
            $from = $this->ymd($request, 'from');
            $to = $this->ymd($request, 'to');
            if ($from === null || $to === null) {
                return $this->alert('検索期間を選択してください。');
            }
        }
        $week = null;
        if ($request->boolean('is_week')) {
            $week = $this->pick($request, 'week', self::WEEK);
            if ($week === []) {
                return $this->alert('最低一つの曜日を指定してください。');
            }
        }
        $time = null;
        if ($request->boolean('is_time')) {
            $time = $this->pick($request, 'time', self::TIME);
            if ($time === []) {
                return $this->alert('最低一つの区分を指定してください。');
            }
        }

        return response()->json($this->service->fa0001Search($instchk, $from, $to, $week, $time));
    }

    /** @return array{int,int,int}|null */
    private function ymd(Request $request, string $p): ?array
    {
        $y = (int) $request->input("{$p}_year");
        $m = (int) $request->input("{$p}_month");
        $d = (int) $request->input("{$p}_day");

        return checkdate($m, $d, $y) ? [$y, $m, $d] : null;
    }

    /** @return list<string> */
    private function pick(Request $request, string $key, array $allow): array
    {
        return array_values(array_filter(
            array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', (array) $request->input($key, [])),
            static fn ($v) => in_array($v, $allow, true),
        ));
    }
}
