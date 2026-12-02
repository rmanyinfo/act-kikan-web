# ============================================================
#  社内サーバーの更新（GitHub の最新を取り、ビルドして、配信し直す）
#    deploy\サーバー更新.bat から呼ぶ。途中で失敗したらそこで止まる。何も消さない。
#
#    -SkipPull     … git pull をしない（手元の内容のまま作り直す）
#    -SkipComposer … composer install をしない（開発用 PC で試すとき。開発用の vendor を消さないため）
#    -NoRestart    … 最後に配信を再起動しない
#
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================
param(
    [switch]$SkipPull,
    [switch]$SkipComposer,
    [switch]$NoRestart
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"

function Step([string]$title) { Write-Host ''; Write-Host "=== $title ===" -ForegroundColor Cyan }
function Fail([string]$msg) {
    Write-Host ''
    Write-Host "[止めました] $msg" -ForegroundColor Red
    Write-Host '  上のメッセージを確かめてください。ここまでに写したものはそのまま残っています（何も消していません）。'
    exit 1
}
# 外部コマンドを動かし、失敗（終了コード 0 以外）なら止める
function Run([string]$what, [scriptblock]$cmd) {
    $global:LASTEXITCODE = 0
    & $cmd
    if ($LASTEXITCODE -ne 0) { Fail "$what が失敗しました（終了コード $LASTEXITCODE）" }
}

Step '0. 確認'
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP（deploy\server.config.ps1 の `$PHP を直してください）" }
if (-not (Test-Path (Join-Path $API_DIR '.env'))) { Fail 'kikan\api\.env がありません。docs\サーバー配置手順.md の「.env を作る」を先にしてください' }
Write-Host "リポジトリ：$REPO"

if (-not $SkipPull) {
    Step '1. GitHub から最新を取る（git pull）'
    Set-Location $REPO
    # 手で書き換えたファイルがあると上書きされるおそれがあるので、止める
    $dirty = (& $GIT status --porcelain --untracked-files=no)
    if ($dirty) { Fail "サーバー上で変更されたファイルがあります。内容を確かめてから更新してください：`n$($dirty -join "`n")" }
    Run 'git pull' { & $GIT pull --ff-only }
}

if (-not $SkipComposer) {
    Step '2. Laravel の部品（composer install --no-dev）'
    if (-not (Test-Path $COMPOSER_PHAR)) { Fail "composer.phar が見つかりません：$COMPOSER_PHAR" }
    Set-Location $API_DIR
    Run 'composer install' { & $PHP $COMPOSER_PHAR install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress }
}

Step '3. 画面のビルド（npm install → npm run build）'
Set-Location $WEB_DIR
# npm ci は node_modules を消して入れ直すので、最初の1回だけ使う。2回目からは npm install（足りない物だけ入れる。何も消さない）
if (Test-Path (Join-Path $WEB_DIR 'node_modules\vite\package.json')) {
    Run 'npm install' { & $NPM install --no-audit --no-fund }
} else {
    Run 'npm ci' { & $NPM ci --no-audit --no-fund }
}
Run 'npm run build' { & $NPM run build }
$dist = Join-Path $WEB_DIR 'dist'
if (-not (Test-Path (Join-Path $dist 'index.html'))) { Fail 'ビルドの結果（kikan\web\dist\index.html）がありません' }

Step '4. 画面を Laravel の public に写す'
$pub = Join-Path $API_DIR 'public'
# assets はファイル名が毎回変わるので、上書きで足していく（古いものも消さない）
Copy-Item -Path (Join-Path $dist 'assets') -Destination $pub -Recurse -Force
Get-ChildItem $dist -File | Where-Object { $_.Name -ne 'index.html' } | ForEach-Object { Copy-Item $_.FullName (Join-Path $pub $_.Name) -Force }
Copy-Item (Join-Path $dist 'index.html') (Join-Path $pub 'spa.html') -Force
Write-Host "写しました：$pub（spa.html・assets）"

Step '5. Laravel の設定を固める（config:cache）'
Set-Location $API_DIR
Run 'config:cache' { & $PHP artisan config:cache }
Run 'kikan:server-check' { & $PHP artisan kikan:server-check }

if (-not $NoRestart) {
    Step '6. 配信の再起動'
    $task = Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
    if ($task) {
        Stop-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
        Start-Sleep -Seconds 2
        Start-ScheduledTask -TaskName $TASK_NAME
        Write-Host "タスク $TASK_NAME を再起動しました"
    } else {
        Write-Host "タスク $TASK_NAME が登録されていません。deploy\サーバー起動.bat を閉じて、もう一度起動してください。" -ForegroundColor Yellow
    }
}

Write-Host ''
Write-Host "更新が終わりました。ブラウザで http://（このサーバーの名前）:$PORT/ を開いて確かめてください。" -ForegroundColor Green
