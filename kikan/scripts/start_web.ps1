# ============================================================
#  ② 画面を起動する（http://127.0.0.1:5173）
#     ※このウィンドウも開いたままにしてください
#  2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\config.ps1"

Write-Host ''
Write-Host '=== ② 画面の起動 ===' -ForegroundColor Cyan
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

# ── API が起動しているか確認する（起動していなくても画面は開く）
try {
    Invoke-WebRequest -Uri 'http://127.0.0.1:8000/api/health' -TimeoutSec 3 -UseBasicParsing | Out-Null
    Write-Host 'APIの疎通確認: OK'
} catch {
    Write-Host '[注意] API（http://127.0.0.1:8000）に接続できません' -ForegroundColor Yellow
    Write-Host '  先に 1_APIを起動.bat を実行し、そのウィンドウを開いたままにしてください'
}

Write-Host ''
Write-Host '=== 画面を起動します ===' -ForegroundColor Green
Write-Host '  ブラウザ : http://127.0.0.1:5173  （自動で開きます）'
Write-Host '  終了する : このウィンドウで Ctrl+C'
Write-Host ''

& npm run dev -- --open
