# 見た目の比較用スクリーンショットを撮る（Edge のヘッドレス。PC の設定は変えない）
#   powershell -ExecutionPolicy Bypass -File kikan\web\shots\take.ps1 -Out E:\03_アクト\act-kikan-web\作業\見た目比較\after
# 先に 2_画面を起動.bat（Vite の開発サーバー 127.0.0.1:5173）を動かしておく。API・DB は使わない（shot.js の架空データ）。
# 2026-12-02 古屋さん依頼「グリッドやボタンの見た目を現行に合わせる」
param(
  [Parameter(Mandatory = $true)][string]$Out,
  [string[]]$Pages = @('menu', 'no078', 'no078sel'),
  [int]$Width = 1600,
  [int]$Height = 900
)
$ErrorActionPreference = 'Stop'
$edge = @('C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe', 'C:\Program Files\Microsoft\Edge\Application\msedge.exe') | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $edge) { throw 'Edge が見つかりません' }
New-Item -ItemType Directory -Force $Out | Out-Null
# いつものプロファイルを使わないよう、一時のフォルダを使う
$prof = Join-Path $env:TEMP 'act-kikan-shot-profile'
# Edge は結果を標準エラーに書くので、ここからは止めない
$ErrorActionPreference = 'Continue'
foreach ($p in $Pages) {
  $png = Join-Path $Out "$p.png"
  $url = "http://127.0.0.1:5173/shots/shot.html?page=$p"
  & $edge --headless=new --disable-gpu --hide-scrollbars --user-data-dir="$prof" --window-size="$Width,$Height" --virtual-time-budget=6000 --screenshot="$png" $url 2>$null | Out-Null
  Start-Sleep -Milliseconds 300
  if (Test-Path $png) { "撮影：$png" } else { "失敗：$p" }
}
