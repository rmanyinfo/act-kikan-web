# ============================================================
#  設定だけ反映（shared\.env を直したあと、配信中の版のまま .env を写し直して設定を固め直す）
#    2_困ったとき\設定だけ反映.bat から呼ぶ。版は切り替えない。何も消さない。
#    1. 確認（current・.env があるか）
#    2. shared\.env を current\kikan\api\.env に写す → config:cache → kikan:server-check
#    3. PHP 8.5 の FastCGI（タスク）を起動し直す（Apache は再起動しない）
#
#  2026-12-02 古屋さん依頼（NASB で APP_KEY を直したとき、サーバー更新.bat は「展開済み」、
#  2_困ったとき\前の版に戻す.bat は「前の版がありません」で止まり、.env を反映する道具が無かったため）
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

Step '1. 確認'
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP" }
if (-not (Test-Path $ENV_FILE)) { Fail ".env がありません：$ENV_FILE（docs\サーバー配置手順.md の「.env を作る」）" }
$cur = Get-CurrentRelease
if (-not $cur) { Fail '配信している版がありません。先に サーバー更新.bat を実行してください' }
$api = Join-Path $cur 'kikan\api'
Write-Host "配信中の版：$(Split-Path $cur -Leaf)"

Step '2. .env を写して設定を固める'
Copy-Item $ENV_FILE (Join-Path $api '.env') -Force
Push-Location $api
try {
    Run 'config:cache' { & $PHP artisan config:cache }
    if ($DB_READY) { Run 'kikan:server-check' { & $PHP artisan kikan:server-check } }
    else { Run 'kikan:server-check' { & $PHP artisan kikan:server-check --no-db } }
} finally { Pop-Location }
Write-Log "env-apply $(Split-Path $cur -Leaf)"

Step '3. 配信の再起動'
Restart-Serve

Write-Host ''
Write-Host '反映しました。ブラウザで http://（このサーバーの IP）:8081/ を開いて確かめてください。' -ForegroundColor Green
