# 開発環境を Apache で動かす（ふるやさんの PC）

作成：2026-12-03 古屋さん依頼「Apache で動かす形に変えて環境を整える（NASB と同じ構成に寄せる）」

今までの `1_APIを起動.bat`（php artisan serve、8000）＋`2_画面を起動.bat`（Vite、5173）に加えて、**XAMPP の Apache で、社内サーバー（NASB）と同じ形**で動かせるようにする。

| | 今まで | Apache（この手順） | NASB |
|---|---|---|---|
| 入口 | http://127.0.0.1:5173/（Vite） | http://127.0.0.1:8081/ | http://192.168.12.12:8081/（2026-12-09 に NASB の IP が 192.168.12.31 から変わった。固定するかは確認中） |
| API | artisan serve（8000） | Apache（8081）の `kikan/api/public` | Apache（8081）の `current/kikan/api/public` |
| 画面 | Vite（すぐ反映） | ビルドしたもの（`public/spa.html`・`public/assets`） | 同じ（リリース zip に入れたもの） |
| PHP | XAMPP の PHP 8.5（php.exe） | XAMPP の PHP 8.5（mod_php） | PHP 8.5（FastCGI、`C:\act-kikan\php`） |
| 開ける人 | この PC だけ | この PC だけ（`Require local`） | 社内 LAN |

## 1. 調べたこと（2026-12-03、読むだけ）

- Apache は XAMPP の 2.4.58（`E:\xampp\apache`）だけ。サービスにはしておらず、XAMPP のコントロールパネルで起動する。
- PHP は XAMPP の 8.5.13（スレッドセーフ版）を mod_php（`php8apache2_4.dll`）で読み込み済み。API が今使っている PHP と同じ。
- Listen は 80（`httpd.conf`）と 443（`httpd-ssl.conf`）。`httpd-vhosts.conf` に有効な VirtualHost は無い。`htdocs` にはほかのサイト（ほかのお客さんの作業用など）がある。**8081 は空いている**。

## 2. はじめて設定する（1回だけ）

1. `kikan\3_画面ビルド.bat` をダブルクリック（画面をビルドして `kikan\api\public` に `spa.html`・`assets` を写す）。
2. `kikan\1_設定用\Apache開発設定.bat` をダブルクリック。中でやること：
   - `httpd.conf` を `httpd.conf.bak_act-kikan-dev_<日時>`、`conf\extra` を `extra.bak_act-kikan-dev_<日時>` に控える（消さない）
   - `conf\extra\httpd-act-kikan-dev.conf` を作る（Listen 8081、VirtualHost、DocumentRoot は `E:\03_アクト\act-kikan-web\kikan\api\public`、この PC だけ）。日本語のフォルダ名があるので UTF-8 で書く
   - `httpd.conf` の最後に `Include conf/extra/httpd-act-kikan-dev.conf` を1行足す（ほかの行は変えない）
   - `httpd -t` で確かめる。だめなら `httpd.conf` を控えから戻して止まる
3. XAMPP のコントロールパネルで Apache を **Stop → Start**（ほかのサイトも一緒に止まって起き直す。数秒）。
4. http://127.0.0.1:8081/ を開き、ログイン画面が出ることを確かめる。

`kikan\api\.env` はそのまま使う（DB の接続先・`KIKAN_ALLOW_WRITE` も今までどおり）。`.env` を直したら、Apache の再起動は要らない（毎回読み直す。`config:cache` はしていない）。

## 3. ふだんの使い方

| したいこと | やり方 |
|---|---|
| API（PHP）を直して確かめる | 保存してブラウザを再読み込み（Apache の再起動は要らない） |
| 画面（React）を直して確かめる | `kikan\3_画面ビルド.bat` → ブラウザを再読み込み。右下のビルド日時が新しくなる |
| 画面をすぐ反映しながら作る | 今までどおり `2_画面を起動.bat`（Vite）。API を Apache で動かしているときは、コマンドプロンプトで `set KIKAN_API=http://127.0.0.1:8081` してから `2_画面を起動.bat`（`/api` を 8081 に中継する）。`1_APIを起動.bat` は要らない |
| 今までの形に戻る | `1_APIを起動.bat`＋`2_画面を起動.bat`（Apache を止めなくても、ポートがぶつからないので両方使える） |

## 4. 戻し方

- `kikan\2_困ったとき\Apache開発設定を戻す.bat`：`httpd.conf` から Include の行（とその上のコメント）だけを外し、`httpd -t` で確かめる。今の `httpd.conf` も `httpd.conf.before_restore_<日時>` に控える。そのあと XAMPP で Apache を Stop → Start。
- 手で戻すとき：`httpd.conf` の最後の `Include conf/extra/httpd-act-kikan-dev.conf` の行を消す → `E:\xampp\apache\bin\httpd.exe -t` → XAMPP で Stop → Start。または控え（`httpd.conf.bak_act-kikan-dev_<日時>`）を `httpd.conf` に写す。
- `conf\extra\httpd-act-kikan-dev.conf` は残っていても、Include が無ければ読まれない。

## 5. NASB との違い（わざと変えているところ）

- **PHP の動かし方**：PC は XAMPP の mod_php、NASB は FastCGI（php-cgi を常駐のタスクで動かす）。PC で FastCGI にすると常駐のタスクが1つ増え、XAMPP のほかのサイトと PHP を分ける必要も無いため（確認事項 27）。Laravel から見た動きは同じ（どちらも `public/index.php` に入る）。
- **確認の範囲**：Apache・FastCGI・ファイアウォールまわり（NASB で起きた 403・APP_KEY など）は、PC では確かめられない。サーバー側の変更は、手元の Apache 2.4.58 に NASB と同じ設定を作って確かめる（今までどおり）。

## 6. 確かめたこと（2026-12-03）

- XAMPP の Apache 2.4.58＋mod_php 8.5.13 で、このテンプレートの設定（日本語のフォルダ名を含む DocumentRoot）を、`httpd.conf` の写しに足して `httpd -t` → Syntax OK。
- XAMPP の mod_php だけを読む最小の設定で 8081 を起動し、`/`（ログイン画面）・`/api/auth/me`・画像が 200 になることを確かめた（本物の `httpd.conf` は変えていない）。

## 7. 記録

| 日付 | 内容 | 担当 |
|---|---|---|
| 2026-12-03 | 第1版：調査・設定の bat（Apache開発設定・戻す・画面ビルド）・Vite の中継先を変えられるように | 古屋（Claude） |
