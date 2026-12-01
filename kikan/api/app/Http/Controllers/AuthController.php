<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ログイン・ログアウト
 *
 * 現行の Act.Menu.Login（FormLogin.vb）と同じ判定を再現する。
 *   ・オペレーターID・パスワードは前後の半角スペースを取る（VB の Trim）
 *   ・オペレーターIDが空なら「「オペレーターID」が入力されていません。」
 *   ・パスワードの未入力チェックは現行でコメントアウトされているので、しない
 *   ・オペレーターIDを左0埋めで5桁にし（PadLeft と同じく、5桁より長ければそのまま）、
 *     m_code の cdsyu='OPECD' の行を読み、pass と完全一致すればログインOK
 *   ・ログイン中の人として、cd（ログインID）と nihong（ログイン名）をセッションに持つ
 *     （現行の LoginData.LoginId / LoginName。各画面へ引数で渡していた値）
 *
 * 現行のメニューは、ログイン後に exe のフォルダの LoginUser.txt にログインIDを書き出していたが、
 * これはPCのファイルで、DBへの書き込みではない。Web版では実装しない（報告済み）。
 *
 * 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
 */
class AuthController extends Controller
{
    /** 現行 m_codeDAO.CdsyuType.OPECD */
    private const CDSYU_OPECD = 'OPECD';

    // 現行の画面に出ていたメッセージ（文言は変えない）
    private const MSG_ID_EMPTY      = '「オペレーターID」が入力されていません。';
    private const MSG_LOGIN_NG      = '「オペレーターID」、または「パスワード」を確認してください。';
    private const CAP_LOGIN_NG      = 'ログインできません';
    // 現行 Act.DBAccess.ModuleDBAccess の定数
    private const MSG_DB_OPEN_ERROR = 'データベースへの接続に失敗しました。';
    private const CAP_DB_OPEN_ERROR = '接続エラー';
    private const MSG_DB_READ_ERROR = 'データの読込に失敗しました';
    private const CAP_DB_READ_ERROR = '読込エラー';

    /**
     * ログイン中の人を返す（画面の起動時に呼ぶ。CSRF 用の Cookie もここで配られる）
     */
    public function me(Request $request): JsonResponse
    {
        $id = $request->session()->get('login_id');
        if ($id === null) {
            return response()->json(['loggedIn' => false]);
        }

        return response()->json([
            'loggedIn'  => true,
            'loginId'   => $id,
            'loginName' => $request->session()->get('login_name', ''),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        // VB の Trim は前後の半角スペースだけを取る
        $loginId  = trim((string) $request->input('loginId', ''), ' ');
        $password = trim((string) $request->input('password', ''), ' ');

        if ($loginId === '') {
            // 現行は MessageBox.Show(文言) だけ（タイトルなし）
            return $this->messages(422, [['title' => '', 'message' => self::MSG_ID_EMPTY]], 'loginId');
        }

        // 現行: strLoginId.PadLeft(5, "0"c)
        $cd = str_pad($loginId, 5, '0', STR_PAD_LEFT);

        // 現行 m_codeDAO.ReadCode と同じ SQL（SELECT * FROM m_code WHERE cdsyu = @cdsyu AND cd = @cd）。読むだけ。
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            Log::error('DB接続エラー（ログイン）: ' . $e->getMessage());

            // 現行は接続エラーのメッセージのあと、続けて「ログインできません」も出ていた
            return $this->messages(500, [
                ['title' => self::CAP_DB_OPEN_ERROR, 'message' => self::MSG_DB_OPEN_ERROR],
                ['title' => self::CAP_LOGIN_NG, 'message' => self::MSG_LOGIN_NG],
            ]);
        }

        try {
            $row = DB::table('m_code')
                ->where('cdsyu', self::CDSYU_OPECD)
                ->where('cd', $cd)
                ->first();
        } catch (Throwable $e) {
            Log::error('DB読込エラー（ログイン）: ' . $e->getMessage());

            return $this->messages(500, [
                ['title' => self::CAP_DB_READ_ERROR, 'message' => self::MSG_DB_READ_ERROR],
                ['title' => self::CAP_LOGIN_NG, 'message' => self::MSG_LOGIN_NG],
            ]);
        }

        // 現行: dr.Item("pass").ToString（NULL は空文字）と、入力のパスワードを完全一致で比べる
        if ($row === null || (string) ($row->pass ?? '') !== $password) {
            return $this->messages(401, [['title' => self::CAP_LOGIN_NG, 'message' => self::MSG_LOGIN_NG]]);
        }

        // セッションを作り直してから、ログイン中の人を保存する（セッション固定攻撃の対策）
        $request->session()->regenerate();
        $request->session()->put('login_id', (string) $row->cd);
        $request->session()->put('login_name', (string) ($row->nihong ?? ''));

        return response()->json([
            'loggedIn'  => true,
            'loginId'   => (string) $row->cd,
            'loginName' => (string) ($row->nihong ?? ''),
        ]);
    }

    /**
     * ログアウト（現行メニューの「終了」にあたる）
     */
    public function logout(Request $request): JsonResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['loggedIn' => false]);
    }

    /**
     * 現行の MessageBox を順番に出すためのメッセージを返す
     *
     * @param list<array{title: string, message: string}> $messages
     */
    private function messages(int $status, array $messages, ?string $focus = null): JsonResponse
    {
        return response()->json(['messages' => $messages, 'focus' => $focus], $status);
    }
}
