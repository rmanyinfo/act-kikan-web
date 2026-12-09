# Web予約（yoyaku）

作成：2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す」

現行のアクトWeb予約（PHP＋Smarty。利用者が研修交流センターの申込・直前割引・予約状況の確認をする Web サイト）を、
基幹 Web 版と同じ作り（React＋TypeScript の画面・Laravel の API）で作り直したものです。まずは現行と同じに作ります。

| フォルダ | 中身 |
|---|---|
| `web/` | 画面（React 18・TypeScript・Vite）。見た目は現行の css・画像（`web/public`） |
| （API） | 基幹と同じ `kikan/api` の `/api/webyoyaku` |

## 起動のしかた

1. `1_APIを起動.bat`（基幹の API と同じもの。基幹で起動済みなら要らない）
2. `2_画面を起動.bat` → http://127.0.0.1:5180/login/

`kikan\api\.env` に次が要ります（書き方は `.env.example`）。
- `WEB_DB_DATABASE`（開発は架空データ版 `web_actdb2022_kakuu`）
- `WEBYOYAKU_CRYPT_KEY`・`WEBYOYAKU_CRYPT_IV`（パスワードの暗号の鍵。現行と同じ値。Git に入れない）

メールは既定で送りません（`kikan\api\storage\logs\webyoyaku_mail-日付.log` に書くだけ）。

詳しくは `docs/web予約/画面/README.md`。

## 社内テストサーバー（NASB）・開発用 PC の Apache（2026-12-09）

- `http://（サーバー）:8081/yoyaku/` で開く（基幹と同じ 8081 の中。リリース zip・`kikan\3_画面ビルド.bat` が `YOYAKU_BASE=/yoyaku/` でビルドして `kikan\api\public\yoyaku` に入れる）。
- 画面の中のリンク・画像・css は今までどおり `/login/`・`/images/…` の形で書き、`src/base.ts` の `url()`（`linkProps`・`navigate` は中で通す）で置き場所の先頭を付ける。`<img src="/images/…">` のように直接書かない。
- NASB への載せ方は `docs/サーバー配置手順.md` の 9-4.（12/9 ふるやさん：本番には上げない、NASB はテストサーバー）。
