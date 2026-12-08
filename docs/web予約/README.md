# Web予約 フォルダの地図

Web予約（現行 `htdocs_responsive`、PHP＋Smarty）を React＋TS と Laravel で作り直したものの、どこに何があるか。
決まりそのものは [開発ルール](../開発ルール.md) の 2 章（ファイル構成）・4 章（コメント）・9 章（保守しやすいソース）。画面ごとの移行メモは [画面/README.md](画面/README.md)。

## 探し方

**画面の番号（プログラム一覧の No.）で検索すると、画面・API・処理・SQL がまとめて出る。**
例：`No110` → `pages/reservation/No110Moushikomi.tsx`・`Controllers/WebYoyaku/No110MoushikomiController.php`・ルート `/api/webyoyaku/no110/…`。
業務のまとまり（検索・申込…）の処理は番号ではなく、まとまりの名前のフォルダ（`Services/WebYoyaku/Moushikomi/` など）にある。

## 画面（`yoyaku/web/`）

| 場所 | 中身 |
|---|---|
| `yoyaku/1_APIを起動.bat`・`2_画面を起動.bat` | 開発のパソコンで起動する bat |
| `web/src/App.tsx` | URL と画面のつなぎ（現行のフォルダ名と同じ URL：`/login/`・`/reservation/` …） |
| `web/src/api.ts`・`router.ts` | API の呼び出し・画面の切り替え |
| `web/src/components/` | 2 つ以上の画面で使う部品（jAlert・エラー画面・ヘッダー・施設の一覧・css の読み分け） |
| `web/src/pages/No{番号}{英名}.tsx` | 1 つの画面（例：`No097Login.tsx`） |
| `web/src/pages/{現行のフォルダ名}/` | 何画面も続く流れ（例：`reservation/` ＝研修交流センター申込 RV0001〜RV0004）。流れを持つファイル（`No110Moushikomi.tsx`）と、1 画面ずつのファイル（`No111Rv0002HiKubun.tsx` など）、型（`No110Types.ts`） |
| `web/public/css`・`images`・`shared` | 現行から写した css・画像（手で直さない） |

## API（`kikan/api/`、基幹と同じ Laravel）

| 場所 | 中身 |
|---|---|
| `routes/api.php` の `webyoyaku` | ルート `/api/webyoyaku/no{番号}/…` |
| `app/Http/Controllers/WebYoyaku/No{番号}{英名}Controller.php` | API の入口（受けとる値の確認 → Service → 返す） |
| `app/Http/Middleware/EnsureWebYoyakuLoggedIn.php` | ログインが要る API に付ける |
| `app/Services/WebYoyaku/Common/` | Web予約の共通（施設の表・祝日・暗号・メール） |
| `app/Services/WebYoyaku/Kensaku/` | 空き室・検索（No.96・129〜132） |
| `app/Services/WebYoyaku/Moushikomi/` | 研修交流センター申込（No.110〜124） |
| `app/Repositories/WebYoyaku/` | DB の読み書き（Web予約 DB は `WebBaseRepository` を継ぐ。基幹 DB は読むだけ） |
| `resources/sql/WebYoyaku/{まとまり}/` | 現行から移した SQL |
| `resources/webyoyaku/holyday/` | 祝日・休館日の CSV（年が変わるときに足す） |
| `config/webyoyaku.php` | 設定（値は `.env`：DB・書き込みのスイッチ・メール・暗号の鍵） |

## 道具・文書

| 場所 | 中身 |
|---|---|
| `tools/webyoyaku_bihin/` | 備品入力の表（`No114BihinForms.ts`）を現行のテンプレートから作る道具 |
| `docs/web予約/画面/` | 画面ごとの移行メモ（読んだ現行のソース・現行どおりにした所・変えた所・確かめたこと） |
| `docs/web予約/バッチ/` | 基幹⇔Web予約の連携バッチ（No.90〜93）と直前割引予約管理（No.21）のまとめと、Laravel コマンド（2026-12-09 作成。本番の切り替え手順もここ） |
| `docs/web予約/Web予約_棚卸し_20261208.md` | 現行の画面の棚卸し |
| `docs/web予約/htdocs_ssl_responsive差分.md` | 現行の 2 つの版の違い |

## 新しく作るとき

- 画面は `pages/No{番号}{英名}.tsx`。何画面も続く流れなら `pages/{現行のフォルダ名}/` を作り、中のファイルも `No{番号}` で始める。
- API は `Controllers/WebYoyaku/No{番号}{英名}Controller.php`、処理は `Services/WebYoyaku/{まとまり}/`、SQL は `resources/sql/WebYoyaku/{まとまり}/`。
- ファイルの頭に、現行のどのファイル（action・tpl・js）に当たるかを書く（4 章）。
