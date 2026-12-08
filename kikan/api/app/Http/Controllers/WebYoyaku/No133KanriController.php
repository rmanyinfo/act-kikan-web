<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Exceptions\DbException;
use App\Http\Middleware\EnsureWebKanriLoggedIn;
use App\Services\WebYoyaku\Kanri\No133KanriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * No.133〜137 Web管理（職員用）。URL は現行と同じ /manage/（画面は ?act= で切り替える）
 *   POST /no133/auth      MN0001 ログイン（ログインは要らない）
 *   POST /no134/list      MN0002 予約一覧（検索）・受付休止中か・案内の URL
 *   POST /no134/lock      MN0002 受付休止・受付休止解除
 *   GET  /no135/select    MN0002_select 処理選択（キャン中停止の合言葉も返す）
 *   POST /no136/stopcan   MN0003_stopcan キャン中停止
 *   GET  /no136/init      MN0003 確定配信・キャンセル配信の画面（配信の合言葉も返す）
 *   POST /no137/haisin    MN0004 配信（メール・ステータス）
 * 134〜137 はルートに EnsureWebKanriLoggedIn を付ける（現行は $_SESSION['MN'] が無ければ ../manage/ へ）。
 * 合言葉（トークン）は現行の issueToken／chkToken（1 回使うと消える。リロード・二重送信は「当画面のリロードは許可されていません。」）。
 *
 * 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
 */
class No133KanriController extends WebYoyakuController
{
    private const TOKEN_SELECT = 'webyoyaku.MN_TOKEN_SELECT';
    private const TOKEN_HAISIN = 'webyoyaku.MN_TOKEN_HAISIN';
    private const RELOAD = '当画面のリロードは許可されていません。';

    public function __construct(private readonly No133KanriService $service)
    {
    }

    /** MN0001：現行 login.js の返事（3＝よい、2・1＝jAlert） */
    public function auth(Request $request): JsonResponse
    {
        [$r, $mid] = $this->service->auth($this->str($request, 'uid'), $this->str($request, 'password'));
        if ($r === '2') {
            return $this->alert('ID・パスワードが未入力もしくは間違っているためログインできません。');
        }
        if ($r === '1') {
            return $this->alert('該当IDのパスワードはまだ登録されていません。');
        }
        $request->session()->regenerate();
        $request->session()->put(EnsureWebKanriLoggedIn::KEY, ['uid' => $mid, 'time' => time(), 'last' => time()]);

        return response()->json(['result' => '3']);
    }

    public function list(Request $request): JsonResponse
    {
        return response()->json($this->service->list($this->searchVal($request), time()));
    }

    /** 現行 MN0002 の islock（1＝休止、0＝解除）。書いたあと、画面は同じ条件で一覧を読み直す */
    public function lock(Request $request): JsonResponse
    {
        $islock = $this->str($request, 'islock');
        if ($islock !== '0' && $islock !== '1') {
            return $this->alert('処理が正しくありません。');
        }
        try {
            $this->service->lock($islock === '1', $this->str($request, 'guidelink'));
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました');
        }

        return response()->json(['result' => 'ok']);
    }

    public function select(Request $request): JsonResponse
    {
        [$wentymd, $wenthms, $wno] = $this->keys($request);
        $tkn = Str::random(40);
        $request->session()->put(self::TOKEN_SELECT, $tkn);

        return response()->json($this->service->select($wentymd, $wenthms, $wno, time()) + ['tkn' => $tkn]);
    }

    /** 現行 MN0003_stopcan：no_mail が 1 ならメールを送らない。終わったら画面は処理選択を読み直す */
    public function stopcan(Request $request): JsonResponse
    {
        if (! $this->token($request, self::TOKEN_SELECT)) {
            return $this->errorPage(self::RELOAD);
        }
        [$wentymd, $wenthms, $wno] = $this->keys($request);
        try {
            $this->service->stopCancel($wentymd, $wenthms, $wno, $this->str($request, 'no_mail') === '', time());
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)');
        }

        return response()->json(['result' => 'ok']);
    }

    public function haisinInit(Request $request): JsonResponse
    {
        [$wentymd, $wenthms, $wno] = $this->keys($request);
        $tkn = Str::random(40);
        $request->session()->put(self::TOKEN_HAISIN, $tkn);
        $data = $this->service->haisinInit($wentymd, $wenthms, $wno, $this->str($request, 'regs') !== '', time());

        return response()->json(['data' => $data, 'tkn' => $tkn]);
    }

    public function haisin(Request $request): JsonResponse
    {
        if (! $this->token($request, self::TOKEN_HAISIN)) {
            return $this->errorPage(self::RELOAD);
        }
        [$wentymd, $wenthms, $wno] = $this->keys($request);
        $isemail = [];
        foreach ((array) $request->input('isemail', []) as $v) {
            if (is_scalar($v)) {
                $isemail[] = (string) $v;
            }
        }
        $in = [
            'email1' => $this->str($request, 'email1'),
            'email2' => $this->str($request, 'email2'),
            'isemail' => $isemail,
            'title' => $this->str($request, 'title'),
            'message' => $this->str($request, 'message'),
            'btn' => $this->str($request, 'btn'),
        ];
        try {
            $r = $this->service->haisin($wentymd, $wenthms, $wno, $this->str($request, 'isallupdate') !== '', $in, time());
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)');
        }

        return response()->json($r);
    }

    /** 検索の条件（現行 MN0002 の $p->val） @return array<string, string> */
    private function searchVal(Request $request): array
    {
        $out = [];
        foreach (['wentfrom', 'wentto', 'ustatus', 'kokcd', 'staymdfrom', 'staymdto'] as $k) {
            $out[$k] = $this->str($request, $k);
        }

        return $out;
    }

    /** 申込番号（日・時刻）と連番。現行は SQL にそのまま書いていた（数字でないと読込みの失敗）。ここでは数字にする @return array{0:int,1:int,2:int} */
    private function keys(Request $request): array
    {
        return [(int) $this->str($request, 'wentymd'), (int) $this->str($request, 'wenthms'), (int) $this->str($request, 'wno')];
    }

    /** 合言葉が合っているか（1 回使うと消える） */
    private function token(Request $request, string $key): bool
    {
        $saved = (string) $request->session()->pull($key, '');

        return $saved !== '' && hash_equals($saved, $this->str($request, 'tkn'));
    }
}
