# ============================================================
#  Web予約の画面を起動する（http://127.0.0.1:5180）
#     ※このウィンドウは開いたままにしてください
#  API は基幹と同じ（kikan\api。http://127.0.0.1:8000）。先に 1_APIを起動.bat を動かしておく
#  2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
# ============================================================
$ErrorActionPreference = 'Stop'
$WEB_DIR = Join-Path (Split-Path -Parent $PSScriptRoot) 'web'

Write-Host ''
Write-Host '=== Web予約の画面の起動 ===' -ForegroundColor Cyan
Write-Host ''

if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    Write-Host '[エラー] npm が見つかりません（Node.js が必要です）' -ForegroundColor Red
    exit 1
}

Set-Location $WEB_DIR

if (-not (Test-Path (Join-Path $WEB_DIR 'node_modules\react'))) {
    Write-Host 'パッケージを取得しています（初回のみ・1〜3分かかります）...' -ForegroundColor Yellow
    & npm install --no-audit --no-fund
}

try {
    Invoke-WebRequest -Uri 'http://127.0.0.1:8000/api/webyoyaku/no097/init' -TimeoutSec 5 -UseBasicParsing | Out-Null
    Write-Host 'APIの疎通確認: OK'
} catch {
    Write-Host '[注意] API（http://127.0.0.1:8000）に接続できないか、Web予約の DB に接続できません' -ForegroundColor Yellow
    Write-Host '  先に 1_APIを起動.bat を実行し、api\.env の WEB_DB_DATABASE などを確認してください'
}

Write-Host ''
Write-Host '=== 画面を起動します ===' -ForegroundColor Green
Write-Host '  ログイン : http://127.0.0.1:5180/login/  （自動で開きます）'
Write-Host '  終了する : このウィンドウで Ctrl+C'
Write-Host ''

& npm run dev -- --open /login/
