<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Exceptions\DbException;
use App\Http\Middleware\EnsureWebYoyakuLoggedIn;
use App\Services\WebYoyaku\Moushikomi\MoushikomiService;
use App\Services\WebYoyaku\Waribiki\WaribikiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * No.103〜108 直前割引予約（ログインが要る。ルートに EnsureWebYoyakuLoggedIn を付ける）
 *   /no103/init    DC0001 空き室数の表（先頭 8 日）
 *   /no104/init    DC0001_detail 詳細設定の画面の材料と、二重送信を防ぐ合言葉（トークン）
 *   /no107/regist  DC0003 申請を受け付ける（web_siji・web_mousikomi に書き、web_akisuu を減らす。メールは既定ではログだけ）
 * 現行：discount/index.php → shared/modules/actions/DC0001・DC0003、discount/js/discount.js・discount_item.js
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
class No103WaribikiController extends WebYoyakuController
{
    private const TOKEN_KEY = 'webyoyaku.DC_TOKEN';

    public function __construct(private readonly WaribikiService $service)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json($this->service->dc0001());
    }

    /** 入力：taiymd[]（画面に出ていた日）、sel[日][] = A・P・N（選んだ区分） */
    public function detail(Request $request): JsonResponse
    {
        $taiymds = [];
        foreach ((array) $request->input('taiymd', []) as $d) {
            if (is_scalar($d) && preg_match('/^\d{8}$/', (string) $d) && ! in_array((string) $d, $taiymds, true)) {
                $taiymds[] = (string) $d;
            }
        }
        $sel = [];
        $cnt = 0;
        foreach ((array) $request->input('sel', []) as $ymd => $apns) {
            if (! in_array((string) $ymd, $taiymds, true) || ! is_array($apns)) {
                continue;
            }
            $list = array_values(array_intersect(['A', 'P', 'N'], array_map('strval', $apns)));
            $cnt += count($list);
            $sel[(string) $ymd] = $list;
        }
        // 現行は画面（discount.js）で止めていた。API でも同じ文言で止める
        if ($cnt === 0) {
            return $this->alert('区分の予約がございません。');
        }
        // 3 つまで（現行は画面でチェックを止めるだけで文言は無い。API の守りなので文言はこちらで決めた）
        if ($cnt > 3) {
            return $this->alert('選択できる区分は3つまでとなります。');
        }

        $data = $this->service->dc0001Detail($taiymds, $sel);
        // 画面の下の表（ID・お名前（カナ）・ご登録メールアドレス。現行 $smarty.session.AD）
        $ad = (array) $request->session()->get(EnsureWebYoyakuLoggedIn::KEY);
        $data['client'] = ['uid' => (string) ($ad['uid'] ?? ''), 'name' => (string) ($ad['name'] ?? ''), 'email' => (string) ($ad['email'] ?? '')];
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
            $r = $this->service->dc0003($request->all(), $ad);
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)');
        }
        if ($r['result'] === 'lock') {
            return $this->errorPage(MoushikomiService::LOCK_MESSAGE);
        }

        return response()->json(['result' => $r['result'], 'emsg' => $r['emsg'] ?? [], 'msg' => $r['msg'] ?? '']);
    }
}
