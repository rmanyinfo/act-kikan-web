# ============================================================
#  社内サーバーで Web 版を配信する（ビルド済みの画面と API を、1つのポートで出す）
#    deploy\サーバー起動.bat から呼ぶ。タスクスケジューラで「起動時に実行」に登録すると常駐する。
#    PHP の組み込みサーバー（php artisan serve）を使う。同時に使う人が少ない（見るだけ）前提の、一番簡単な方式。
#    人数が増えたら Apache または IIS に替える（docs\サーバー配置手順.md）。
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"

if (-not (Test-Path (Join-Path $API_DIR 'public\spa.html'))) {
    Write-Host '[エラー] 画面がまだビルドされていません。先に deploy\サーバー更新.bat を実行してください' -ForegroundColor Red
    exit 1
}
Set-Location $API_DIR
Write-Host "配信します：http://0.0.0.0:$PORT/（止めるときはこのウィンドウで Ctrl+C）"
# 0.0.0.0：社内の他の PC から開けるようにする（社内 LAN 以外からはファイアウォールで止める）
& $PHP artisan serve --host=0.0.0.0 --port=$PORT --no-reload
