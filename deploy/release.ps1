# ============================================================
#  （開発用 PC で）社内サーバー用のリリース zip を作る
#    リリース作成.bat から呼ぶ。サーバーには Node・Composer・Git を入れないので、ここでビルドまで済ませる。
#
#    1. 手元に commit していない変更がないか確かめる（zip の中身を commit と一致させるため）
#    2. git archive で、いまの commit の kikan\api と deploy\server を一時フォルダに取り出す
#    3. 取り出した所で composer install --no-dev（開発用の vendor には触らない）
#    4. 画面をビルド（kikan\web で npm run build）し、public に写す（index.html は spa.html）
#    5. VERSION.txt（commit・日時）を入れて zip にする（.env は入らない）
#
#    -OutDir <フォルダ>  … zip の置き場所（既定：作業フォルダの「リリース」。Git の外）
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」（NASB 向け）
# ============================================================
param(
    [string]$OutDir = 'E:\03_アクト\☆20261126基幹Web移行資料\作業\リリース'
)
$ErrorActionPreference = 'Stop'
$REPO = Split-Path -Parent $PSScriptRoot
. (Join-Path $REPO 'kikan\scripts\config.ps1')   # $PHP（開発用 PC の PHP）・Find-ComposerPhar
$COMPOSER_PHAR = Find-ComposerPhar

function Step([string]$title) { Write-Host ''; Write-Host "=== $title ===" -ForegroundColor Cyan }
function Fail([string]$msg) { Write-Host ''; Write-Host "[止めました] $msg" -ForegroundColor Red; exit 1 }
function Run([string]$what, [scriptblock]$cmd) { $global:LASTEXITCODE = 0; & $cmd; if ($LASTEXITCODE -ne 0) { Fail "$what が失敗しました（終了コード $LASTEXITCODE）" } }

Step '1. 確認'
if (-not $PHP) { Fail 'PHP が見つかりません（kikan\scripts\config.ps1）' }
if (-not $COMPOSER_PHAR) { Fail 'composer.phar が見つかりません（kikan\scripts\config.ps1）' }
Set-Location $REPO
$dirty = (& git status --porcelain --untracked-files=no)
if ($dirty) { Fail "commit していない変更があります。commit してから作ってください：`n$($dirty -join "`n")" }
$commit = (& git rev-parse --short HEAD).Trim()
$subject = (& git log -1 --format=%s).Trim()
$name = 'act-kikan-web_{0}_{1}' -f (Get-Date -Format 'yyyyMMdd_HHmm'), $commit
Write-Host "版の名前：$name（$subject）"

Step '2. いまの commit を取り出す'
$work = Join-Path ([IO.Path]::GetTempPath()) "act-kikan-release\$name"
New-Item -ItemType Directory -Force $work | Out-Null
$arc = Join-Path ([IO.Path]::GetTempPath()) "act-kikan-release\$name.src.zip"
# 日本語のファイル名があるので、zip で取り出して UTF-8 として展開する（tar は日本語名で失敗するため）
Run 'git archive' { & git archive --format=zip -o $arc HEAD kikan/api deploy/server docs/サーバー配置手順.md }
Add-Type -AssemblyName System.IO.Compression.FileSystem
[IO.Compression.ZipFile]::ExtractToDirectory($arc, $work, [Text.Encoding]::UTF8)
$api = Join-Path $work 'kikan\api'

Step '3. Laravel の部品（composer install --no-dev）'
Push-Location $api
try { Run 'composer install' { & $PHP $COMPOSER_PHAR install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress } } finally { Pop-Location }

Step '4. 画面のビルド'
$web = Join-Path $REPO 'kikan\web'
Push-Location $web
try {
    if (-not (Test-Path (Join-Path $web 'node_modules\vite\package.json'))) { Run 'npm ci' { & npm.cmd ci --no-audit --no-fund } }
    Run 'npm run build' { & npm.cmd run build }
} finally { Pop-Location }
$dist = Join-Path $web 'dist'
$pub = Join-Path $api 'public'
Copy-Item (Join-Path $dist 'assets') $pub -Recurse -Force
Get-ChildItem $dist -File | Where-Object { $_.Name -ne 'index.html' } | ForEach-Object { Copy-Item $_.FullName (Join-Path $pub $_.Name) -Force }
Copy-Item (Join-Path $dist 'index.html') (Join-Path $pub 'spa.html') -Force

Step '5. zip にする'
@(
    "版の名前：$name",
    "commit：$commit $subject",
    "作成：$(Get-Date -Format 'yyyy-MM-dd HH:mm') $env:COMPUTERNAME"
) | Set-Content (Join-Path $work 'VERSION.txt') -Encoding UTF8
if (Test-Path (Join-Path $api '.env')) { Fail '.env が入っています（入れてはいけない）' }
if (-not (Test-Path $OutDir)) { New-Item -ItemType Directory -Force $OutDir | Out-Null }
$zip = Join-Path $OutDir "$name.zip"
Add-Type -AssemblyName System.IO.Compression.FileSystem
# 日本語のファイル名があるので UTF-8 で書く
[IO.Compression.ZipFile]::CreateFromDirectory($work, $zip, [IO.Compression.CompressionLevel]::Optimal, $false, [Text.Encoding]::UTF8)
$mb = [math]::Round((Get-Item $zip).Length / 1MB, 1)
Write-Host ''
Write-Host "できました：$zip（$mb MB）" -ForegroundColor Green
Write-Host "この zip をサーバー（NASB）の C:\act-kikan\incoming に写して、サーバーで サーバー更新.bat を実行してください。"
Write-Host "（一時フォルダ $work はそのまま残しています）"
