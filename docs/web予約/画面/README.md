# Web予約 画面の移行（React＋TS）

作成：2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す」（進め方は 12/8 了承どおり）

現行のアクトWeb予約（PHP＋Smarty、`htdocs_responsive`）を、基幹 Web 版と同じ構成で作り直す。
**まずは現行と同じに作る**（画面・文言・チェック・メッセージ・見た目。見た目は現行の css と画像をそのまま使う）。

関連：[Web予約_棚卸し_20261208.md](../Web予約_棚卸し_20261208.md)、[htdocs_ssl と responsive の違い](../htdocs_ssl_responsive差分.md)、[開発ルール](../../開発ルール.md)

## 構成

| もの | 場所 |
|---|---|
| 画面（React 18・TypeScript・Vite） | `yoyaku/web/`（`src/pages/No{番号}{英名}.tsx`。何画面も続く流れは `src/pages/{現行のフォルダ名}/`。フォルダの地図は [../README.md](../README.md)） |
| 現行の css・画像 | `yoyaku/web/public/css`・`public/images`・`public/shared/css`（現行 `htdocs_responsive` から写したもの。`_OLD`・`Thumbs.db` は除いた） |
| API | 基幹と同じ `kikan/api`（Laravel 12）。ルートは **`/api/webyoyaku/no{番号}/…`** |
| API の入口 | `kikan/api/app/Http/Controllers/WebYoyaku/` |
| 業務の処理 | `kikan/api/app/Services/WebYoyaku/` |
| DB の読み書き | `kikan/api/app/Repositories/WebYoyaku/`（`WebBaseRepository` を継ぐ） |
| SQL | `kikan/api/resources/sql/WebYoyaku/` |
| 設定 | `kikan/api/config/webyoyaku.php`（値は `api/.env`） |

- URL は現行のフォルダ名と同じ：`/login/`・`/admin/`・`/menu/`・`/reminder/`・`/change_password/`（以降も `/reservation/`・`/discount/`・`/status/`・`/search/`・`/calendar/`・`/facility/`・`/manage/`）。まだ作っていない画面は「準備中」。
- 現行の `jAlert`・`jConfirm`（jquery.alerts.js）は `components/JAlert.tsx`（見た目は現行の jquery.alerts.css）。
- 現行の `dispErrorPage`（error_wm.tpl）は `components/ErrorPage.tsx`（画面の中から `useErrorPage()` で切り替える。古い作りの css）。
- 画面ごとの css（`login_rwd.css` など）は、開いた画面のぶんだけ `<link>` で読む（`components/usePage.ts`）。共通の `common_rwd.css`（古い作りの画面は `style.css`）もここで読む。
- URL：`/`（空き室情報）・`/search/`・`/calendar/`・`/facility/` も作った。

## DB

| DB | 接続 | 使い方 |
|---|---|---|
| Web予約 DB `web_actdb2022` | `pgsql_web`（`.env` の `WEB_DB_*`。指定がなければ基幹と同じサーバー・ユーザー） | 当面は基幹とは別の DB のまま使う。書き込みは `WEBYOYAKU_ALLOW_WRITE=true` のときだけ（既定 false） |
| 基幹 DB（`f_yoyakujyokyo`・`f_yoyakukyotu`・`m_kokyaku`・`f_tanto`） | 既定の接続（基幹の `.env` の `DB_*`） | 読むだけ（申込・空き状況の画面で使う） |

- 開発の既定は **架空データ版 `web_actdb2022_kakuu`**（`.env` の `WEB_DB_DATABASE`）。本物の `web_actdb2022` は、いまは `act_app` に権限が無い（読むには `GRANT` が要る）。
- 架空データ版の `web_kokyaku.pass` は全部「0 の並び」に置き換えてあるので、**ブラウザでログインまで試すには、テスト用の利用者にパスワードを入れる必要がある**（下の「確かめ方」）。
- 書き込みのスイッチは基幹（`KIKAN_ALLOW_WRITE`）と別。`BaseRepository` に「つなぐ DB」「書き込みを許すか」を選べるようにした（基幹の動きは変わらない）。

## パスワードの暗号（現行と互換）

- 現行 `encryptRJ256`／`decryptRJ256`（mcrypt の Rijndael-256・CBC、"\0" 埋め、base64）を `Services/WebYoyaku/Common/Rj256Crypt.php` で作り直した（phpseclib3 の Rijndael。`composer.json` に `phpseclib/phpseclib` を足した）。
- 鍵・初期ベクトルは **`api/.env` の `WEBYOYAKU_CRYPT_KEY`・`WEBYOYAKU_CRYPT_IV`**（現行 `Settings.php` の `CBF_KEY`・`CBF_IV` と同じ値。ソース・Git には書かない）。ふるやさんの PC の `.env` には入れた。
- 確かめ：修正版（PHP 8.4・mcrypt_compat）の `mcrypt_encrypt`／`mcrypt_decrypt` と、6 種類の文字列（32 バイトちょうど・33 バイトを含む）の暗号化・復号、架空データの「0 の並び」の復号が 13/13 一致。

## メール

- 既定は **送らない**（`WEBYOYAKU_MAIL_SEND=false`）。送る代わりに `kikan/api/storage/logs/webyoyaku_mail-YYYYMMDD.log` に、現行の `sendMailLog` と同じ「SUBJECT: TO: FROM: BODY:」を書く。
- 現行どおり本文（仮パスワードを含む）もログに入る。ログは Git に入らない（`storage/logs`）。
- 本当に送るときは `WEBYOYAKU_MAIL_SEND=true`・`WEBYOYAKU_ADMIN_EMAIL`・Laravel の `MAIL_*`。いまはテキストだけ（現行はテキストと HTML のマルチパート・ISO-2022-JP-MS）。送るのを有効にするときに合わせる。

## 起動のしかた

1. `yoyaku\1_APIを起動.bat`（中身は `kikan\1_APIを起動.bat` と同じ。基幹の API を起動済みなら要らない）
2. `yoyaku\2_画面を起動.bat`（画面：http://127.0.0.1:5180/login/ 。基幹の画面 5173 とは別の番号）
- `api\.env` に `WEB_DB_DATABASE`・`WEBYOYAKU_CRYPT_KEY`・`WEBYOYAKU_CRYPT_IV` が要る（`.env.example` に書き方）。

## ログイン

- 現行は `$_SESSION['AD']` に利用者（uid・name・namej・email・tel・time）を入れていた。Web版は Laravel のセッションの `webyoyaku.AD` に同じものを入れる（基幹の職員のログイン `login_id` とは別。どちらかのログアウトで、もう片方は消えない）。
- 有効時間は、最後に使ってから 60 分（現行の Sessions.php の 1 時間。`WEBYOYAKU_SESSION_MINUTES`）。
- ログインしていないと使えない API には `EnsureWebYoyakuLoggedIn` を付ける（申込・予約状況の画面から使う）。

## 移す順（12/8 了承）

| 順 | 画面 | 状態 |
|---|---|---|
| 1 | LI0001（No.97）・RM0001/0002（No.98/99）・CP0001/0002（No.100/101）・AD0001（No.102）・ME0001（No.128） | **済**（[No097-102・128](No097-102_128_ログイン・パスワード・メニュー.md)） |
| 2 | TP0001（No.96）・SE0001/0002（No.129/130）・CA0001（No.131）・FA0001（No.132）・error_wm（No.109） | **済**（[No096・109・129〜132](No096_109_129-132_空き室・検索.md)） |
| 3 | RV0001〜RV0004（No.110〜124、備品入力 10 種・RV0004_error） | **済**（[No110〜124](No110-124_研修交流センター申込.md)。No.113 は使われないため作っていない） |
| 4 | DC0001〜0003・ST0001〜0003 | **ほぼ済**（12/8 使用量のため一時停止。下の「4 の途中経過」） |
| 5 | MN0001〜0004（Web 管理） | 未 |
| － | CT0001〜0003・AI0001 | 移さない |

連携バッチ 5 本・WordPress（wp/）は、今回は触らない。社内サーバー（NASB）への配置もまだ。

## 確かめ方（いまの時点）

- API：架空データ版で、テスト用の利用者 1 人にパスワードを入れ、ログイン・パスワード変更・再設定を呼び、**最後にロールバックする**スクリプトで 25 項目を確かめた（DB は元のまま）。
- 画面：Chrome（ヘッドレス）で各画面を開き、見た目・jAlert の文言・ログアウトの確認・未ログインのときの戻り先・スマホ幅の「流れ」の開け閉めを確かめた。ログイン後のメニューは、ログイン中の返事を差し替えて見た。
- ブラウザで実際にログインするには、テスト用の利用者にパスワードが要る。架空データ版の 1 人に入れるか、本物の `web_actdb2022` を読めるようにするか（どちらも、ふるやさんの判断）。

## 4 の途中経過（12/8、使用量が多いため一時停止）

- できたこと
  - API：/no103・no104・no107（直前割引）、/no125・no126・no127（予約状況）。架空データで登録・ステータス変更・指示・メール（ログだけ）を確かめ、全部 OK（最後にロールバック）。
  - 画面：pages/discount/（DC0001・DC0001_detail・DC0001_item・DC0003・DC0003_error）、pages/status/（ST0001〜ST0003）。DC は一通り、ST は ST0003 まで画面で確かめた。
  - web_siji の kokcd は、現行と同じ数字の形（000123 → 123）で入れる（研修交流センター申込も同じにした）。
  - ST0003：送られてきた番号のうち、その利用者の申込にあるものだけ指示を足す（現行は送られてきたまま足していた）。
  - DC0002（No.106）は、今の画面の流れからは呼ばれないので作らない。
- 残り
  - ST：ST0003 から一覧に戻ってすぐ「キャンセル」を押したときに「申込」が押せないことがある（一覧の読み直しと重なる）。確かめと直し。
  - 画面ごとの移行メモ（No103-108・125-127）を書く。
