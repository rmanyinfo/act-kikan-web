# htdocs_ssl と htdocs_responsive の違い（軽く比べた結果）

作成：2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す」（`htdocs_responsive` を正として仮に進め、差分の有無を記録する）

比べたもの：
- `☆20261126基幹Web移行資料\Webソース\htdocs_ssl.zip`（wp/ を除いて展開）
- `アクトWEBシステムPHP移行\htdocs_kanri\htdocs_responsive`
- `_OLD*`・`_bak*`・`_bk*`・`*_old`・images・PEAR・Smarty 本体は除いた。

## 結果

**htdocs_ssl.zip は「PHP 8.4 対応版」（修正版）にあたるもので、responsive との違いはほとんどが PHP 8 の直し**（`// PHP8:` のコメント付き）。画面の作り・テンプレートの中身は同じ。

| 違い | 場所 | Web版への影響 |
|---|---|---|
| PHP 8 の直し（`=&`・`split`・`ereg`・`each`・クォートのない配列キー・`&=`・`(float)`・`mt_srand` のコメントアウトなど） | 各 index.php、actions（CA0001・FA0001・RV0001/0002/0004・SE0001/0002・DC0003・ST0003・MN0002〜0004・CT0003・CP0002・RM0002）、lib（cmnFunc・checkForms・getEnv・database・Settings） | なし（動きは同じ。修正版の「変更一覧.txt」） |
| メールの符号化 `ISO-2022-JP`（ssl）と `ISO-2022-JP-MS`（responsive） | CP0002・RM0002 ほかメールを送る所 | メールを本当に送るのを有効にするときに決める（いまは送らない） |
| 管理者メールアドレスの設定（環境ごとの分岐） | Settings.php | Web版は `.env` の `WEBYOYAKU_ADMIN_EMAIL` |
| mcrypt 互換ライブラリ（`shared/modules/vendor`）・`shared/modules/.htaccess` が ssl にだけある | － | 暗号は Web版で互換に作った（Rj256Crypt） |
| FA0001.tpl・RV0002.tpl・SE0002.tpl（Smarty 4 向けの直し）、RV0003_item_62.tpl（1 行） | テンプレート | 該当の画面を移すときに中身を見直す |
| responsive にだけある試しのファイル（REStest.html・test.html・tokoPtest*.php・`杉VerSettings.php`） | － | 移さない |

本番がどちらで動いているかは未確認（棚卸しの「決めること 5」）。中身の違いが上のとおり小さいので、responsive を正として進めて問題ないと考える。
