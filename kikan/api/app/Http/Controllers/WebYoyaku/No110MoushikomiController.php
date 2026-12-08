<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Http\Middleware\EnsureWebYoyakuLoggedIn;
use App\Exceptions\DbException;
use App\Services\WebYoyaku\Common\WebSettings as WS;
use App\Services\WebYoyaku\Moushikomi\MoushikomiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * No.110〜124 研修交流センターの申込（ログインが要る。ルートに EnsureWebYoyakuLoggedIn を付ける）
 *   /no110/init    RV0001 年・月の選択肢
 *   /no111/search  RV0002 選んだ部屋の、その月の空き（申し込める枠）
 *   /no112/init    RV0003 詳細設定の画面の材料（時刻の選択肢・ご利用目的・利用者）と、二重送信を防ぐ合言葉（トークン）
 *   /no123/regist  RV0004 申込みを受け付ける（web_siji・web_mousikomi に書く。メールは既定ではログだけ）
 * 現行：reservation/index.php → shared/modules/actions/RV0001〜RV0004、reservation/js/reservation.js・reservation_item.js
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
 */
class No110MoushikomiController extends WebYoyakuController
{
    private const TOKEN_KEY = 'webyoyaku.RV_TOKEN';

    public function __construct(private readonly MoushikomiService $service)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json($this->service->rv0001Init());
    }

    public function search(Request $request): JsonResponse
    {
        $year = (int) $request->input('year');
        $month = (int) $request->input('month');
        $instchk = $this->cds($request->input('instchk'));
        // 現行は画面（reservation.js）で止めていた。API でも同じ文言で止める
        if ($instchk === []) {
            return $this->alert('少なくとも１つの施設を選択してください。');
        }
        if (count($instchk) > 6) {
            return $this->alert('選択できる施設は6箇所までとなります。');
        }
        if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
            return $this->alert('年月を選択してください。');
        }

        return response()->json($this->service->rv0002($year, $month, $instchk));
    }

    public function detail(Request $request): JsonResponse
    {
        $heya = $this->heya($request->input('heya'));
        if ($heya === []) {
            return $this->alert('お申込みされる施設・日の時間帯をチェックしてください。');
        }
        $ad = (array) $request->session()->get(EnsureWebYoyakuLoggedIn::KEY);
        $data = $this->service->rv0003($heya, $ad);

        // 現行 issueToken（RV0004 を一度しか受け付けない）
        $tkn = Str::random(40);
        $request->session()->put(self::TOKEN_KEY, $tkn);
        $data['tkn'] = $tkn;

        return response()->json($data);
    }

    public function regist(Request $request): JsonResponse
    {
        $tkn = $this->str($request, 'tkn');
        $saved = (string) $request->session()->pull(self::TOKEN_KEY, '');
        if ($saved === '' || ! hash_equals($saved, $tkn)) {
            return $this->errorPage('当画面のリロードは許可されていません。');
        }
        $ad = (array) $request->session()->get(EnsureWebYoyakuLoggedIn::KEY);

        try {
            $r = $this->service->rv0004($request->all(), $ad);
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)');
        }
        if ($r['result'] === 'lock') {
            return $this->errorPage(MoushikomiService::LOCK_MESSAGE);
        }

        // error のときの理由（msg）は、現行の RV0004_error では出していなかった。画面は出さないが、調べるときのために返す
        return response()->json(['result' => $r['result'], 'msg' => $r['msg'] ?? '']);
    }

    /** @return list<string> 研修交流センターの部屋だけ（重なりは除く） */
    private function cds(mixed $v): array
    {
        if (! is_array($v)) {
            return [];
        }
        $out = [];
        foreach ($v as $cd) {
            if (is_string($cd) && in_array($cd, WS::COMM_NO, true) && ! in_array($cd, $out, true)) {
                $out[] = $cd;
            }
        }

        return $out;
    }

    /** @return array<string, array<string, list<string>>> [日][部屋] => 区分 */
    private function heya(mixed $v): array
    {
        $out = [];
        if (! is_array($v)) {
            return [];
        }
        foreach ($v as $ymd => $cds) {
            if (! preg_match('/^\d{8}$/', (string) $ymd) || ! is_array($cds)) {
                continue;
            }
            foreach ($cds as $cd => $apns) {
                if (! in_array((string) $cd, WS::COMM_NO, true) || ! is_array($apns)) {
                    continue;
                }
                $list = [];
                foreach (['A', 'P', 'N'] as $x) {
                    if (! empty($apns[$x])) {
                        $list[] = $x;
                    }
                }
                if ($list !== []) {
                    $out[(string) $ymd][(string) $cd] = $list;
                }
            }
        }

        return $out;
    }
}
