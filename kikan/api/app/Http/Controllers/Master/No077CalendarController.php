<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Exceptions\DbException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Master\No077CalendarRepository;
use App\Repositories\Master\No079ShisetuRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.77 カレンダマスタ メンテナンス（現行 マスターメンテナンス/calMst の frmCalMst）
 *
 *   GET  /api/master/no077/sisetsu                       施設の一覧（＋「** 【主要施設】」）
 *   GET  /api/master/no077/calendar?sisecd=&ym=yyyyMM     1か月分（新規か更新か、日ごとの曜日・指定・休館）
 *   POST /api/master/no077/calendar                      登録/更新
 *   POST /api/master/no077/yoyakujyokyo                  予約状況の空の行を作る（主要施設を新規登録したあと）
 *
 * 現行の読み方（calMstGet）：施設ごとに、まず曜日（1日の曜日から順に、月の日数まで。それ以降は 0）・指定なし・休館なしで用意し、
 * DB にあればその値にする。主要施設のときは10施設を読み、1つでもあれば「更新」で、最初に見つかった施設の内容を全施設に使う。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No077CalendarController extends Controller
{
    private const TITLE = 'カレンダマスタ メンテナンス';
    private const SYUYO = '**';

    public function __construct(
        private readonly No077CalendarRepository $repo,
        private readonly No079ShisetuRepository $shisetu,
    ) {
    }

    public function sisetsu(): JsonResponse
    {
        $rows = array_map(static fn ($r) => ['cd' => (string) $r['sisecd'], 'nm' => (string) ($r['sisenm'] ?? '')], $this->shisetu->list());
        $rows[] = ['cd' => self::SYUYO, 'nm' => '【主要施設】'];

        return response()->json(['rows' => $rows]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['sisecd' => ['required', 'string', 'max:2'], 'ym' => ['required', 'regex:/^\d{6}$/']]);
        [$year, $month] = [(int) substr($v['ym'], 0, 4), (int) substr($v['ym'], 4, 2)];
        $last = (int) date('t', mktime(0, 0, 0, $month, 1, $year));

        $found = null;
        foreach ($this->codes($v['sisecd']) as $cd) {
            $row = $this->repo->read($cd, (int) $v['ym']);
            if ($row !== null) {
                $found = $row;
                break;
            }
        }

        $days = [];
        $first = (int) date('w', mktime(0, 0, 0, $month, 1, $year)); // 0 日〜6 土
        for ($d = 1; $d <= 31; $d++) {
            $k = sprintf('%02d', $d);
            if ($found !== null) {
                $days[] = ['toubi' => (int) ($found["toubi{$k}"] ?? 0), 'sitei' => (string) ($found["sitei{$k}"] ?? ''), 'kyukan' => (int) ($found["kyukan{$k}"] ?? 0)];
            } else {
                // 現行：月の日数までは曜日（日=1〜土=7）、それより後は 0。31日分まわすので、月末を越えた日の曜日も順に進む
                $days[] = ['toubi' => $d <= $last ? (($first + $d - 1) % 7) + 1 : 0, 'sitei' => '', 'kyukan' => 0];
            }
        }

        return response()->json(['addnew' => $found === null, 'lastDay' => $last, 'days' => $days]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'sisecd' => ['required', 'string', 'max:2'],
            'ym' => ['required', 'regex:/^\d{6}$/'],
            'mode' => ['required', 'in:add,update'],
            'days' => ['required', 'array', 'size:31'],
            'days.*.toubi' => ['required', 'integer', 'between:0,7'],
            'days.*.sitei' => ['nullable', 'string', 'max:1'],
            'days.*.kyukan' => ['required', 'integer'],
        ]);
        $taiym = (int) $v['ym'];
        [$year, $month] = [intdiv($taiym, 100), $taiym % 100];
        $last = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
        $today = (int) now()->format('Ymd');
        $ymText = sprintf('%04d年 %02d月', $year, $month);

        // 現行 calMstAddNew／calMstUpdate：開催日数＝月の日数 − 休館の日数（0 より小さくしない）
        $base = [];
        $kaikan = $last;
        foreach (array_values($v['days']) as $i => $day) {
            $k = sprintf('%02d', $i + 1);
            $base["toubi{$k}"] = (int) $day['toubi'];
            $base["sitei{$k}"] = (string) ($day['sitei'] ?? '');
            $base["kyukan{$k}"] = (int) $day['kyukan'];
            if ((int) $day['kyukan'] !== 0) {
                $kaikan--;
            }
        }
        $base['kaikan'] = max(0, $kaikan);
        $base['rewymd'] = $today;

        $rows = [];
        foreach ($this->codes($v['sisecd']) as $cd) {
            $isNew = $this->repo->read($cd, $taiym) === null;
            $rows[] = [$isNew, $isNew
                ? $base + ['sisecd' => $cd, 'taiym' => $taiym, 'maxidx' => $last, 'entymd' => $today]
                : $base + ['sisecd' => $cd, 'taiym' => $taiym]];
        }

        $add = $v['mode'] === 'add';
        try {
            $this->repo->writeAll($rows);
        } catch (WriteDisabledException $e) {
            throw $e;
        } catch (DbException) {
            return $this->msg($add ? "{$ymText}のカレンダーの新規登録失敗しました。" : "{$ymText}のカレンダーの更新失敗しました。", 500);
        }

        return response()->json(['messages' => [[
            'title' => self::TITLE,
            'message' => $add ? "{$ymText}のカレンダーを新規登録しました。" : "{$ymText}のカレンダーを更新しました。",
        ]]]);
    }

    public function yoyakujyokyo(Request $request): JsonResponse
    {
        $v = $request->validate(['ym' => ['required', 'regex:/^\d{6}$/']]);
        $n = $this->repo->createYoyakujyokyo(intdiv((int) $v['ym'], 100), (int) $v['ym'] % 100);

        // 現行は MsgBox（タイトルはアプリ名）で「N件情報を追加しました」
        return response()->json(['messages' => [['title' => 'CalMst', 'message' => "{$n}件情報を追加しました"]], 'count' => $n]);
    }

    /** @return list<string> */
    private function codes(string $sisecd): array
    {
        return $sisecd === self::SYUYO ? No077CalendarRepository::SYUYO_SISECD : [$sisecd];
    }

    private function msg(string $message, int $status): JsonResponse
    {
        return response()->json(['messages' => [['title' => self::TITLE, 'message' => $message]], 'focus' => null], $status);
    }
}
