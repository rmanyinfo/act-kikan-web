<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No014KokyakuTourokuRepository;
use App\Repositories\Yoyaku\No015KokyakuSyokaiRepository;
use App\Repositories\Yoyaku\No014WebKokyakuRepository;
use App\Services\WebYoyaku\Common\Rj256Crypt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.14 顧客登録（顧客情報登録。現行 Act.Yoyaku.KokyakuTouroku の FormKokyakuTouroku）
 *
 *   GET /api/yoyaku/no014/combos              業種・減免理由・担当者・留意区分
 *   GET /api/yoyaku/no014/kokyaku?kokcd=      顧客の読込（読込ボタン）。顧客情報と連絡者
 *
 *   GET /api/yoyaku/no014/saiban?gyocd=       採番（番号を出すだけ）
 *   GET /api/yoyaku/no014/post?pst=           郵便番号検索
 *   GET /api/yoyaku/no014/seikyuj?kokcd=      請求先住所の一覧
 *   POST /api/yoyaku/no014/kokyaku            登録/更新（顧客・連絡者・違反・請求先住所 No.1）
 *   POST /api/yoyaku/no014/seikyuj            請求先住所の登録/更新（請求者住所の画面）
 *
 * 現行の読込は Web 予約側の web_kokyaku のパスワードも読んで復号していたが、Web版では読まない（有るか無いかだけ見る）。
 * WEB申込パスワードは、連絡者No.1 の画面で新しく入力したときだけ暗号にして書く（2026-12-11 太田さん回答 確認事項 No.19。No014WebKokyakuRepository）。
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
class No014KokyakuTourokuController extends Controller
{
    public function __construct(
        private readonly No014KokyakuTourokuRepository $repo,
        private readonly No015KokyakuSyokaiRepository $combo,
        private readonly No014WebKokyakuRepository $web,
    ) {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'gyo'   => $this->repo->codeList('GYOCD'),
            'genm'  => $this->repo->codeList('GENMCD'),
            'tanto' => $this->combo->tantoCombo(),
            'ryu'   => $this->combo->ryuCombo(),
            'jiko'  => $this->repo->codeList('JIKOCD'), // 違反データ入力の事故コード（2026-12-02）
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:20']]);
        $kokcd = trim($v['kokcd']);

        // 現行 ReadShori：数字でなければ「顧客CDが正しくありません。」、数字なら左0埋め6桁・半角
        $narrow = mb_convert_kana($kokcd, 'n');
        if (! preg_match('/^\d+$/', $narrow)) {
            return response()->json(['messages' => [['title' => '警告', 'message' => '顧客CDが正しくありません。']], 'focus' => 'kokcd'], 422);
        }
        $kokcd = str_pad($narrow, 6, '0', STR_PAD_LEFT);

        $kokyaku = $this->repo->kokyaku($kokcd);
        if ($kokyaku === null) {
            return response()->json(['messages' => [['title' => '顧客情報', 'message' => '顧客情報が見つかりません。']], 'focus' => 'kokcd', 'kokcd' => $kokcd], 404);
        }

        return response()->json([
            'kokcd'   => $kokcd,
            'kokyaku' => $kokyaku,
            'tanto'   => $this->repo->tanto($kokcd),
            // 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」：現行 ReadShori のあとに読んでいたもの
            'ihan'    => $this->repo->ihan($kokcd),
            'rireki'  => $this->repo->yoyakuRireki($kokcd),
            'seikyu'  => $this->repo->seikyuRireki($kokcd),
            'alert'   => $this->repo->alert($kokcd),
            'azukin'  => $this->repo->azukin($kokcd),
            // WEB申込パスワードが入っているか（中身は返さない）。Web予約の DB に入れないときは null（画面は「分からない」として扱う）
            // 2026-12-11 太田さん回答（確認事項 No.19）
            'webPass' => $this->webHasPass($kokcd),
        ]);
    }

    // ── 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」

    /**
     * 採番（現行 btnSaiban_Click）。番号を出すだけで、採番管理はまだ書かない（登録のときに書く。現行と同じ）
     */
    public function saiban(Request $request): JsonResponse
    {
        $v = $request->validate(['gyocd' => ['nullable', 'string', 'max:2']]);
        $gyocd = (string) ($v['gyocd'] ?? '');
        if ($gyocd === '') {
            return $this->msg('業種未選択', '業種を選択してください。', 422, 'gyocd');
        }
        $row = $this->repo->saiban('KOCD' . $gyocd);
        if ($row === null) {
            return $this->msg('採番エラー', '採番情報が見つかりません。', 404);
        }
        $new = (int) $row['newno'] + 1;
        if ((int) $row['maxno'] < $new) {
            return $this->msg('採番エラー', "採番が最大値を超えました。\n管理者へ連絡してください。", 409);
        }

        return response()->json(['kokcd' => str_pad((string) $new, 6, '0', STR_PAD_LEFT)]);
    }

    /** 郵便番号検索（現行 btnPost_Click）：ハイフンを取って m_post を引き、県・市区・町村番地に入れる */
    public function post(Request $request): JsonResponse
    {
        $v = $request->validate(['pst' => ['nullable', 'string', 'max:20']]);
        $row = $this->repo->post(str_replace('-', '', (string) ($v['pst'] ?? '')));
        if ($row === null) {
            return $this->msg('警告', '住所が見つかりません。', 404);
        }

        return response()->json(['addr1' => $row['adrkj1'], 'addr2' => $row['adrkj2'], 'addr3' => $row['adrkj3']]);
    }

    /** 請求先住所の一覧（連絡者入力で選ぶ） */
    public function seikyuj(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'regex:/^\d{6}$/']]);

        return response()->json(['rows' => $this->repo->seikyujList($v['kokcd'])]);
    }

    /**
     * 請求先住所の登録/更新（現行 FormSeikyuJyusyoTourokuSub.btnUpd_Click）
     *
     * 新規か更新かは画面で決める（請求先登録№が「登録済数＋1」なら新規）。確認のメッセージも画面で出す。
     * 更新のとき、登録日は「編集」で読んだ行の登録日（編集を押さずに№だけ選んだときは今日。現行どおり）。
     */
    public function saveSeikyuj(Request $request): JsonResponse
    {
        $s = ['nullable', 'string'];
        $v = $request->validate([
            'isNew' => ['required', 'boolean'],
            'kokcd' => ['required', 'regex:/^\d{6}$/'],
            'seikyujno' => ['required', 'integer', 'min:1'],
            'kokpst' => [...$s, 'max:10'], 'addr1' => [...$s, 'max:8'], 'addr2' => [...$s, 'max:10'],
            'addr3' => [...$s, 'max:42'], 'addr4' => [...$s, 'max:40'],
            'seikj' => [...$s, 'max:60'], 'seikn' => [...$s, 'max:60'], 'seitel' => [...$s, 'max:13'],
            'entymd' => ['required', 'integer'], 'delflg' => ['boolean'],
        ]);
        if ((int) $v['seikyujno'] === 1 && ! empty($v['delflg'])) {
            return $this->msg('警告', 'No1の担当は非表示登録できません。', 422);
        }
        $today = (int) now()->format('Ymd');
        $isNew = (bool) $v['isNew'];
        $row = ['kokcd' => $v['kokcd'], 'seikyujno' => (int) $v['seikyujno']];
        foreach (['kokpst', 'addr1', 'addr2', 'addr3', 'addr4', 'seikj', 'seikn', 'seitel'] as $f) {
            $row[$f] = (string) ($v[$f] ?? '');
        }
        $row += ['rewymd' => $today, 'entymd' => $isNew ? $today : (int) $v['entymd'], 'delflg' => ! empty($v['delflg']) ? '1' : '0'];
        $this->repo->saveSeikyuj($isNew, $row);

        return response()->json(['ok' => true]);
    }

    /**
     * 登録/更新（現行 btnComplete_Click）
     *
     * 画面は、顧客の入力・連絡者の一覧・違反の一覧をまとめて送る（現行も一覧は画面の中だけで持ち、登録/更新で書いていた）。
     * Web 予約側の会員（web_kokyaku）には書かない（確認事項 4：仮に A で進める）。
     * ただし WEB申込パスワードを新しく入力したときだけ、現行と同じ列で書く（2026-12-11 太田さん回答 確認事項 No.19）。
     */
    public function save(Request $request): JsonResponse
    {
        $s = ['nullable', 'string'];
        $v = $request->validate([
            'mode'   => ['required', 'in:add,modify'],
            'kokcd'  => ['required', 'regex:/^\d{6}$/'],
            'gyocd'  => ['required', 'string', 'max:2'],
            'kokkj'  => [...$s, 'max:60'], 'kokkn' => [...$s, 'max:40'], 'kokrya' => [...$s, 'max:100'],
            'kokpst' => [...$s, 'max:10'], 'addr1' => [...$s, 'max:8'], 'addr2' => [...$s, 'max:10'],
            'addr3'  => [...$s, 'max:42'], 'addr4' => [...$s, 'max:40'],
            'daikj'  => [...$s, 'max:20'], 'daikn' => [...$s, 'max:20'], 'daiyak' => [...$s, 'max:40'],
            'daikin' => [...$s, 'max:40'], 'daitel' => [...$s, 'max:13'], 'daifax' => [...$s, 'max:13'],
            'genmcd' => [...$s, 'max:2'], 'genmri' => ['nullable', 'integer', 'between:0,100'],
            'biko'   => $s, 'bikoOrg' => $s,
            'delflg' => ['boolean'], 'otoflg' => ['boolean'], 'syuflg' => ['boolean'], 'sftnflg' => ['boolean'],
            'tantcd' => ['nullable', 'integer'], 'ryucd' => [...$s, 'max:10'],
            'kincd'  => [...$s, 'max:4'], 'kinnm' => [...$s, 'max:20'], 'sitecd' => [...$s, 'max:3'],
            'sitenm' => [...$s, 'max:30'], 'kousyu' => [...$s, 'in:普通,当座'], 'kouno' => [...$s, 'max:20'],
            'koukn'  => [...$s, 'max:30'],
            'before' => ['nullable', 'array'],
            'tanto'  => ['present', 'array'],
            'tanto.*.no' => ['required', 'integer'],
            'tanto.*.renkj' => [...$s, 'max:20'], 'tanto.*.renkn' => [...$s, 'max:20'], 'tanto.*.rensyo' => [...$s, 'max:40'],
            'tanto.*.rentel' => [...$s, 'max:13'], 'tanto.*.renfax' => [...$s, 'max:13'], 'tanto.*.renkei' => [...$s, 'max:13'],
            'tanto.*.mail1' => [...$s, 'max:60'], 'tanto.*.mail2' => [...$s, 'max:60'],
            'tanto.*.rewymd' => ['required', 'integer'], 'tanto.*.entymd' => ['required', 'integer'],
            'tanto.*.delflg' => ['required', 'in:0,1'], 'tanto.*.seikyujno' => ['required', 'integer'],
            'ihan'   => ['present', 'array'],
            'ihan.*.entymd' => ['required', 'integer'], 'ihan.*.jikocd' => ['required', 'string', 'max:2'],
            'ihan.*.biko' => [...$s, 'max:140'], 'ihan.*.entname' => [...$s, 'max:20'], 'ihan.*.updname' => [...$s, 'max:20'],
            // 新しく入力した WEB申込パスワード（入力しなければ送らない）。現行の欄は 20 文字まで
            'webPass' => ['nullable', 'string', 'max:20'],
        ]);
        $t = static fn (string $key) => (string) ($v[$key] ?? '');

        // 現行のチェック（文言・タイトルそのまま）
        if ($t('kokkj') === '') {
            return $this->msg(self::TITLE, '顧客名が未入力です。', 422, 'kokrya');
        }
        if (mb_strlen($t('kokrya')) > 15) {
            return $this->msg(self::TITLE, '顧客略称は15文字以内で設定してください。', 422, 'kokrya');
        }
        // 20211228：登録前に、顧客備考が施設予約で書き換えられていないか
        $nowBiko = $this->repo->biko($v['kokcd']);
        if ($nowBiko !== null && $nowBiko !== $t('bikoOrg')) {
            return $this->msg(self::TITLE, '顧客備考が更新されたため更新できません、最新の顧客情報を取得し直してください。', 409, 'kokcd');
        }

        $isAdd = $v['mode'] === 'add';
        $today = (int) now()->format('Ymd');
        $tanto = array_map(static fn ($r) => [
            'no' => (int) $r['no'], 'renkj' => (string) ($r['renkj'] ?? ''), 'renkn' => (string) ($r['renkn'] ?? ''),
            'rensyo' => (string) ($r['rensyo'] ?? ''), 'rentel' => (string) ($r['rentel'] ?? ''),
            'renfax' => (string) ($r['renfax'] ?? ''), 'renkei' => (string) ($r['renkei'] ?? ''),
            'mail1' => (string) ($r['mail1'] ?? ''), 'mail2' => (string) ($r['mail2'] ?? ''),
            'rewymd' => (int) $r['rewymd'], 'entymd' => (int) $r['entymd'],
            'delflg' => (string) $r['delflg'], 'seikyujno' => (int) $r['seikyujno'],
        ], $v['tanto']);
        usort($tanto, static fn ($a, $b) => $a['no'] <=> $b['no']);

        // 違反：renban は画面の並び順（現行は登録日の新しい順に並べた一覧の行番号）。
        // 顧客の jikocd は、数字の事故コードのいちばん大きいもの（なければ空）
        $ihan = [];
        $maxJiko = 0;
        foreach (array_values($v['ihan']) as $i => $r) {
            $ihan[] = [
                'renban' => $i, 'entymd' => (int) $r['entymd'], 'jikocd' => (string) $r['jikocd'],
                'biko' => (string) ($r['biko'] ?? ''), 'entname' => (string) ($r['entname'] ?? ''), 'updname' => (string) ($r['updname'] ?? ''),
            ];
            if (is_numeric($r['jikocd'])) {
                $maxJiko = max($maxJiko, (int) $r['jikocd']);
            }
        }

        // 現行 ClipCHG：備考の改行は CRLF にそろえる
        $biko = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $t('biko')));
        $kouno = $t('kouno');

        $k = [
            'gyocd' => $t('gyocd'), 'kokcd' => $v['kokcd'], 'kokkj' => $t('kokkj'), 'kokkn' => $t('kokkn'),
            'kokpst' => $t('kokpst'), 'addr1' => $t('addr1'), 'addr2' => $t('addr2'), 'addr3' => $t('addr3'), 'addr4' => $t('addr4'),
            'daikj' => $t('daikj'), 'daikn' => $t('daikn'), 'daiyak' => $t('daiyak'), 'daikin' => $t('daikin'),
            'daitel' => $t('daitel'), 'daifax' => $t('daifax'),
            // 現行 GetInputData：連絡者の一覧の先頭（No.1）のメール1
            'mail1_1' => $tanto[0]['mail1'] ?? '',
            'genmcd' => $t('genmcd'), 'genmri' => (int) ($v['genmri'] ?? 0),
            'jikocd' => $maxJiko === 0 ? '' : sprintf('%02d', $maxJiko),
            'biko' => $biko,
            // 新規は登録日＝今日、最終利用日・次回利用日は 0（現行は空の欄を数にできず 0）。更新では書かない
            'endymd' => 0, 'nexymd' => 0, 'rewtmd' => $today, 'entymd' => $today,
            'delflg' => ! empty($v['delflg']) ? 1 : 0, 'sftnflg' => ! empty($v['sftnflg']) ? 1 : 0,
            'ryucd' => $t('ryucd'), 'tantcd' => isset($v['tantcd']) ? (int) $v['tantcd'] : -1,
            'otoflg' => ! empty($v['otoflg']) ? 1 : 0, 'syuflg' => ! empty($v['syuflg']) ? 1 : 0,
            'kincd' => $t('kincd'), 'kinnm' => $t('kinnm'), 'sitecd' => $t('sitecd'), 'sitenm' => $t('sitenm'),
            'kousyb' => $t('kousyu') === '当座' ? 1 : 0,
            'kouno' => is_numeric($kouno) ? (int) $kouno : 0,
            'koukn' => $t('koukn'), 'kokrya' => $t('kokrya'),
        ];

        // 20220427：顧客名・カナ・住所が読込のときから変わっていたら、請求先住所 No.1 も合わせる
        $b = (array) ($v['before'] ?? []);
        $syncJ1 = false;
        foreach (['kokkj', 'kokkn', 'kokpst', 'addr1', 'addr2', 'addr3', 'addr4'] as $f) {
            if ((string) ($b[$f] ?? '') !== $k[$f]) {
                $syncJ1 = true;
            }
        }

        // ── WEB申込パスワード（2026-12-11 太田さん回答 確認事項 No.19）
        // 現行：パスワードのある顧客は、連絡者No.1 のメール1 が空だと止める（btnComplete_Click 20241113）
        $newPass = (string) ($v['webPass'] ?? '');
        if ($newPass !== '') {
            $ng = self::webPassError($newPass);
            if ($ng !== null) {
                return $this->msg('連絡者情報入力', $ng, 422);
            }
            // 書く前に、Web予約の DB に書けるかを確かめる（基幹だけ書けてパスワードが書けない、を避ける）
            if (! Rj256Crypt::ready() || ! $this->web->canWrite()) {
                return $this->msg(self::TITLE, "WEB申込パスワードを設定できません。\nWeb予約の設定（書き込み・暗号の鍵）を確かめてください。", 409);
            }
        }
        $hasPass = $newPass !== '' || $this->webHasPass($v['kokcd']) === true;
        if ($hasPass && $tanto !== [] && $tanto[0]['mail1'] === '') {
            return $this->msg('警告', "Web予約申込の登録済顧客です。\n連絡者№1のメールアドレス1は必ず登録してください。", 422);
        }

        $this->repo->save($isAdd, $k, $tanto, $ihan, $syncJ1, $today);

        if ($newPass !== '') {
            try {
                $this->web->savePass(
                    ['kokcd' => $v['kokcd'], 'kokkj' => $k['kokkj'], 'kokkn' => $k['kokkn'], 'mail1_1' => $k['mail1_1'], 'daitel' => $k['daitel']],
                    (new Rj256Crypt())->encrypt($newPass),
                );
            } catch (\Throwable) {
                return $this->msg(self::TITLE, "顧客情報は登録しましたが、WEB申込パスワードの設定に失敗しました。\nもう一度パスワードを入力して登録してください。", 500);
            }
        }

        return response()->json(['messages' => [['title' => '完了', 'message' => '登録しました。']], 'kokcd' => $v['kokcd']]);
    }

    /** WEB申込パスワードが入っているか。Web予約の DB に入れないときは null */
    private function webHasPass(string $kokcd): ?bool
    {
        try {
            return $this->web->hasPass($kokcd);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * WEB申込パスワードの入力チェック（現行 FormKokyakuTourokuSub.txtWebPass_Validating。文言は現行どおり）
     * 現行は半角カナも通していたが、暗号にするとき「?」に変わっていたので、半角の英数字・記号だけにした。
     */
    public static function webPassError(string $p): ?string
    {
        if (str_contains($p, ' ')) {
            return 'パスワードにスペースは使用できません。';
        }
        if (preg_match('/^[\x21-\x7E]+$/', $p) !== 1) {
            return 'パスワードに全角文字は使用できません';
        }

        return null;
    }

    private const TITLE = '顧客情報登録';

    private function msg(string $title, string $message, int $status, ?string $focus = null): JsonResponse
    {
        return response()->json(['messages' => [['title' => $title, 'message' => $message]], 'focus' => $focus], $status);
    }
}
