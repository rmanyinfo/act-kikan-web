# ============================================================
#  （開発用 PC で）社内サーバー用のリリース zip を作る
#    kikan\4_リリース作成.bat から呼ぶ（2026-12-03 bat のフォルダ整理で deploy\ から移した）。サーバーには Node・Composer・Git を入れないので、ここでビルドまで済ませる。
#
#    1. commit 済みの HEAD だけを使う。作業中の未 commit の変更は止めずに「含めません」と出すだけで、作業ツリーには一切触らない
#       （2026-12-02 ふるやさん：作業と並行してリリースを作れるように）
#    2. git archive で、HEAD の kikan\api・kikan\web・deploy\server を一時フォルダに取り出す
#    3. 取り出した所で composer install --no-dev（開発用の vendor には触らない）
#    4. 取り出した kikan\web で画面をビルド（node_modules は手元のものをジャンクションで借りる）し、public に写す（index.html は spa.html）
#    4-2. Web予約の画面（yoyaku\web）を置き場所の先頭 /yoyaku/ でビルドし、public\yoyaku に写す（2026-12-09）
#         → 同じ 8081 の中で http://（サーバー）:8081/yoyaku/ で開ける。API は基幹と同じ /api/webyoyaku。
#         public\yoyaku\.htaccess（yoyaku\web\public から入る）が、/yoyaku/login/ などを index.html に渡す。Apache の設定は変えない
#    5. VERSION.txt（commit・日時）を入れて zip にする（.env は入らない）→ 一時フォルダを片付ける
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
$dirty = @(& git status --porcelain)
if ($dirty.Count -gt 0) {
    Write-Host "未 commit の変更が $($dirty.Count) 件あります。リリースには含めません（commit 済みの HEAD だけで作ります。作業中のファイルには触りません）。" -ForegroundColor Yellow
}
$commit = (& git rev-parse --short HEAD).Trim()
$subject = (& git log -1 --format=%s).Trim()
$name = 'act-kikan-web_{0}_{1}' -f (Get-Date -Format 'yyyyMMdd_HHmm'), $commit
Write-Host "版の名前：$name（$subject）"

Step '2. いまの commit を取り出す'
$tmpRoot = Join-Path ([IO.Path]::GetTempPath()) "act-kikan-release\$name"
$work = Join-Path $tmpRoot 'pkg'       # zip の中身（kikan\api・deploy\server・docs）
$src = Join-Path $tmpRoot 'web'        # 画面のビルド用（kikan\web）
New-Item -ItemType Directory -Force $work, $src | Out-Null
Add-Type -AssemblyName System.IO.Compression.FileSystem
# 日本語のファイル名があるので、zip で取り出して UTF-8 として展開する（tar は日本語名で失敗するため）
$arc = Join-Path $tmpRoot 'src_pkg.zip'
Run 'git archive' { & git archive --format=zip -o $arc HEAD kikan/api deploy/server docs/サーバー配置手順.md docs/batの場所一覧.md }  # batの場所一覧.md はサーバーの置き場所の一番上に写す（2026-12-03）
[IO.Compression.ZipFile]::ExtractToDirectory($arc, $work, [Text.Encoding]::UTF8)
$arcWeb = Join-Path $tmpRoot 'src_web.zip'
Run 'git archive' { & git archive --format=zip -o $arcWeb HEAD kikan/web yoyaku/web }  # yoyaku/web は Web予約の画面（2026-12-09）
[IO.Compression.ZipFile]::ExtractToDirectory($arcWeb, $src, [Text.Encoding]::UTF8)
$api = Join-Path $work 'kikan\api'

Step '3. Laravel の部品（composer install --no-dev）'
Push-Location $api
try { Run 'composer install' { & $PHP $COMPOSER_PHAR install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress } } finally { Pop-Location }

Step '4. 画面のビルド'
$repoWeb = Join-Path $REPO 'kikan\web'
if (-not (Test-Path (Join-Path $repoWeb 'node_modules\vite\package.json'))) { Fail '手元の kikan\web\node_modules がありません。先に kikan\web で npm install をしてください' }
$web = Join-Path $src 'kikan\web'
$nm = Join-Path $web 'node_modules'
# node_modules は手元のものをジャンクションで借りる（読むだけ。手元の node_modules は変えない）
cmd /c mklink /J "$nm" "$(Join-Path $repoWeb 'node_modules')" | Out-Null
Push-Location $web
# 失敗しても必ずジャンクションを外す（あとで一時フォルダを消したときに、手元の node_modules まで消えないように）
try { Run 'npm run build' { & npm.cmd run build } } finally { Pop-Location; cmd /c rmdir "$nm" | Out-Null }
$dist = Join-Path $web 'dist'
$pub = Join-Path $api 'public'
Copy-Item (Join-Path $dist 'assets') $pub -Recurse -Force
Get-ChildItem $dist -File | Where-Object { $_.Name -ne 'index.html' } | ForEach-Object { Copy-Item $_.FullName (Join-Path $pub $_.Name) -Force }
Copy-Item (Join-Path $dist 'index.html') (Join-Path $pub 'spa.html') -Force

Step '4-2. Web予約の画面のビルド（/yoyaku/）'
# 2026-12-09 NASB（テストサーバー）に Web予約を載せる準備（ふるやさん：本番には上げない、NASB はテストサーバー）
$repoYoyaku = Join-Path $REPO 'yoyaku\web'
if (-not (Test-Path (Join-Path $repoYoyaku 'node_modules\vite\package.json'))) { Fail '手元の yoyaku\web\node_modules がありません。先に yoyaku\web で npm install をしてください' }
$yweb = Join-Path $src 'yoyaku\web'
$ynm = Join-Path $yweb 'node_modules'
# node_modules は基幹と同じく手元のものをジャンクションで借りる（読むだけ）
cmd /c mklink /J "$ynm" "$(Join-Path $repoYoyaku 'node_modules')" | Out-Null
Push-Location $yweb
# 置き場所の先頭を /yoyaku/ にしてビルドする（vite.config.ts の base。画面の中の住所は src/base.ts が合わせる）
$env:YOYAKU_BASE = '/yoyaku/'
try { Run 'npm run build（Web予約）' { & npm.cmd run build } } finally { Remove-Item Env:YOYAKU_BASE -ErrorAction SilentlyContinue; Pop-Location; cmd /c rmdir "$ynm" | Out-Null }
$ypub = Join-Path $pub 'yoyaku'
if (Test-Path $ypub) { Fail 'kikan\api\public\yoyaku が既にあります（Web予約の置き場所と名前がぶつかる）' }
New-Item -ItemType Directory -Force $ypub | Out-Null
# dist の中身を全部（.htaccess も）写す
Get-ChildItem (Join-Path $yweb 'dist') -Force | ForEach-Object { Copy-Item $_.FullName $ypub -Recurse -Force }
if (-not (Test-Path (Join-Path $ypub 'index.html')) -or -not (Test-Path (Join-Path $ypub '.htaccess'))) { Fail 'Web予約の index.html・.htaccess が public\yoyaku に入っていません' }
Write-Host 'Web予約の画面を kikan\api\public\yoyaku に入れました（http://（サーバー）:8081/yoyaku/）'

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
Write-Host "この zip をサーバー（NASB）の C:\Apache24\htdocs_kikan\incoming に写して、サーバーで一番上の サーバー更新.bat を実行してください。"  # 2026-12-03 置き場所を移したので直した
# 一時フォルダを片付ける。先にジャンクションだけを外す（手元の node_modules を消さないため）
if (-not (Test-Path $nm) -and -not (Test-Path $ynm) -and (Test-Path (Join-Path $repoWeb 'node_modules\vite\package.json')) -and (Test-Path (Join-Path $repoYoyaku 'node_modules\vite\package.json'))) {
    Remove-Item $tmpRoot -Recurse -Force
    Write-Host '一時フォルダを片付けました。'
} else {
    Write-Host "手元の node_modules が見つからないので、一時フォルダ $tmpRoot は残しました（確かめてください）" -ForegroundColor Yellow
}
