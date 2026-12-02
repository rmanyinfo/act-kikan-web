# ============================================================
#  Web 版を配信する（画面と API を1つのポートで出す）。手で動かすとき用（サーバー起動.bat から呼ぶ）。
#  常駐させるときは 常駐登録.bat でタスクにする（タスクは php.exe を直接動かす。中身はこれと同じ）。
#
#  PHP の組み込みサーバー（php artisan serve と同じ仕組み）。既存の Apache には触らない。
#  Windows では1度に1つの要求しか処理しないので、数人が見る・使う程度の前提。
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"

$public = Join-Path $CURRENT 'kikan\api\public'
$router = Join-Path $CURRENT 'kikan\api\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
if (-not (Test-Path (Join-Path $public 'spa.html'))) {
    Write-Host '[エラー] 配信する版がありません。先に サーバー更新.bat を実行してください' -ForegroundColor Red
    exit 1
}
Set-Location $public
Write-Host "配信します：http://0.0.0.0:$PORT/（止めるときはこのウィンドウで Ctrl+C）"
& $PHP -S "0.0.0.0:$PORT" $router
