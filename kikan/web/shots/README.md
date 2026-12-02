# 見た目の比較用スクリーンショット

架空データ（名前などは「テスト…」）で画面を開いて撮る仕組みです。API・DB は使いません。

1. `kikan\2_画面を起動.bat` で開発サーバー（127.0.0.1:5173）を動かす
2. PowerShell で撮る（Edge のヘッドレス。いつものプロファイルは使わない）

```powershell
powershell -ExecutionPolicy Bypass -File E:\03_アクト\act-kikan-web\kikan\web\shots\take.ps1 -Out E:\03_アクト\act-kikan-web\作業\見た目比較\after
```

- 撮る画面は `shot.js` の `page`（menu・no078・no078sel）。画面を足すときは、`shot.js` に架空データと開き方を足す。
- 画像は `作業\` に置く（Git に入れない）。現行のスクリーンショットは本物のデータが写るので、Git・チャットに出さない。

2026-12-02 古屋さん依頼「グリッドやボタンの見た目を現行に合わせる」
