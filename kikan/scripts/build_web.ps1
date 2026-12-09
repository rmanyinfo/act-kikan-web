# ============================================================
#  画面をビルドして、Apache で開ける形にする（kikan\web → kikan\api\public）
#    kikan\3_画面ビルド.bat から呼ぶ。npm run build → dist の assets と index.html（spa.html という名前で）を public に写す。
#    サーバー（NASB）のリリース作成（deploy\release.ps1）と同じ写し方。public の index.php などは触らない。
#  2026-12-03 古屋さん依頼「Apache で動かす形に変えて環境を整える」
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\config.ps1"

if (-not (Get-Command npm -ErrorAction SilentlyContinue)) { Write-Host '[エラー] npm が見つかりません（Node.js が必要です）' -ForegroundColor Red; exit 1 }
Set-Location $WEB_DIR
if (-not (Test-Path (Join-Path $WEB_DIR 'node_modules\react'))) {
    Write-Host 'パッケージを取得しています（初回のみ）...' -ForegroundColor Yellow
    & npm install --no-audit --no-fund
}
Write-Host '=== 画面をビルドしています ===' -ForegroundColor Cyan
& npm.cmd run build
if ($LASTEXITCODE -ne 0) { Write-Host '[止めました] ビルドに失敗しました。上のメッセージを確かめてください' -ForegroundColor Red; exit 1 }

$dist = Join-Path $WEB_DIR 'dist'
$pub = Join-Path $API_DIR 'public'
# 上書きで写す（消さない。古いファイル名の assets は残るが、spa.html が新しいものだけを読む）
Copy-Item (Join-Path $dist 'assets') $pub -Recurse -Force
Get-ChildItem $dist -File | Where-Object { $_.Name -ne 'index.html' } | ForEach-Object { Copy-Item $_.FullName (Join-Path $pub $_.Name) -Force }
Copy-Item (Join-Path $dist 'index.html') (Join-Path $pub 'spa.html') -Force

# Web予約の画面（yoyaku\web）も /yoyaku/ でビルドして public\yoyaku に写す（NASB のリリース作成と同じ。http://127.0.0.1:8081/yoyaku/）
# yoyaku\web\node_modules が無いときは飛ばす（基幹の画面だけ）。2026-12-09 NASB（テストサーバー）に Web予約を載せる準備
$yweb = Join-Path (Split-Path $ROOT -Parent) 'yoyaku\web'
if (Test-Path (Join-Path $yweb 'node_modules\vite\package.json')) {
    Write-Host '=== Web予約の画面をビルドしています（/yoyaku/） ===' -ForegroundColor Cyan
    Push-Location $yweb
    $env:YOYAKU_BASE = '/yoyaku/'
    # 開発用（npm run dev）の dist とぶつからないよう、別の場所に出す
    $ydist = Join-Path $env:TEMP 'act-yoyaku-dist'
    try { & npm.cmd run build -- --outDir $ydist --emptyOutDir } finally { Remove-Item Env:YOYAKU_BASE -ErrorAction SilentlyContinue; Pop-Location }
    if ($LASTEXITCODE -ne 0) { Write-Host '[止めました] Web予約のビルドに失敗しました（基幹の画面は写してあります）' -ForegroundColor Red; exit 1 }
    $ypub = Join-Path $pub 'yoyaku'
    # 上書きで写す（2 回目以降もフォルダが入れ子にならないよう robocopy。消さない）
    & robocopy.exe $ydist $ypub /E /NFL /NDL /NJH /NJS /NP | Out-Null
    if ($LASTEXITCODE -ge 8) { Write-Host '[止めました] Web予約の画面を写せませんでした' -ForegroundColor Red; exit 1 }
} else {
    Write-Host 'yoyaku\web\node_modules が無いので、Web予約の画面は飛ばしました（使うときは yoyaku\web で npm install）。' -ForegroundColor Yellow
}
Write-Host ''
Write-Host '写しました。Apache で http://127.0.0.1:8081/ を開き直してください（右下のビルド日時が新しくなります）。Web予約は http://127.0.0.1:8081/yoyaku/' -ForegroundColor Green
