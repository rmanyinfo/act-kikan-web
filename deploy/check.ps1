# ============================================================
#  社内サーバーの初回セットアップの確認（読むだけ。何も変えない・何も入れない）
#    deploy\初回確認.bat から呼ぶ。足りないものを一覧にする。
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================
$ErrorActionPreference = 'Continue'
. "$PSScriptRoot\server.config.ps1"

$ng = 0
function Show([string]$label, [bool]$ok, [string]$value, [string]$hint = '') {
    $mark = if ($ok) { 'OK    ' } else { '要確認' }
    $color = if ($ok) { 'Gray' } else { 'Yellow' }
    Write-Host ("  [{0}] {1,-26} {2}" -f $mark, $label, $value) -ForegroundColor $color
    if (-not $ok -and $hint) { Write-Host "           → $hint" -ForegroundColor Yellow }
    if (-not $ok) { $script:ng++ }
}

Write-Host ''
Write-Host '=== 1. ソフト ===' -ForegroundColor Cyan
if (Test-Path $PHP) {
    $v = (& $PHP -r 'echo PHP_VERSION;')
    Show 'PHP' ([version]($v -replace '[^0-9\.].*$', '') -ge [version]'8.2.0') "$PHP（$v）" '8.2 以上（開発は 8.5 系）'
    $mods = (& $PHP -m) | ForEach-Object { $_.Trim().ToLower() }
    foreach ($m in @('pdo_pgsql', 'pgsql', 'mbstring', 'openssl', 'fileinfo', 'gd', 'intl', 'zip', 'xml', 'xmlwriter', 'dom', 'ctype', 'curl')) {
        Show "PHP拡張 $m" ($mods -contains $m) $(if ($mods -contains $m) { '有効' } else { '無効' }) "php.ini の ;extension=$m の ; を消す"
    }
} else {
    Show 'PHP' $false $PHP 'deploy\server.config.ps1 の $PHP を直す'
}
Show 'composer.phar' (Test-Path $COMPOSER_PHAR) $COMPOSER_PHAR 'Composer を入れて、場所を server.config.ps1 に書く'
$node = Get-Command node.exe -ErrorAction SilentlyContinue
Show 'Node.js' ($null -ne $node) $(if ($node) { (& node -v) } else { 'なし' }) 'Node.js（LTS）を入れる。画面のビルドにだけ使う'
$git = Get-Command $GIT -ErrorAction SilentlyContinue
Show 'Git' ($null -ne $git) $(if ($git) { (& $GIT --version) } else { 'なし' }) 'Git for Windows を入れる'
$psql = Get-ChildItem 'C:\Program Files\PostgreSQL\*\bin\psql.exe' -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1
Show 'PostgreSQL（psql）' ($null -ne $psql) $(if ($psql) { $psql.FullName } else { 'なし' }) 'PostgreSQL 18 を入れる（DB を同じサーバーに置くとき）'

Write-Host ''
Write-Host '=== 2. リポジトリと .env ===' -ForegroundColor Cyan
Show 'リポジトリ' (Test-Path (Join-Path $REPO '.git')) $REPO 'git clone で取得する（docs\サーバー配置手順.md）'
$envPath = Join-Path $API_DIR '.env'
if (Test-Path $envPath) {
    # 値は出さない。決まった項目があるかと、本番向けの値かだけを見る
    $lines = Get-Content $envPath
    $get = { param($k) ($lines | Where-Object { $_ -match "^$k=" } | Select-Object -First 1) -replace "^$k=", '' }
    Show 'APP_ENV' ((& $get 'APP_ENV') -eq 'production') (& $get 'APP_ENV') 'production にする'
    Show 'APP_DEBUG' ((& $get 'APP_DEBUG') -eq 'false') (& $get 'APP_DEBUG') 'false にする'
    Show 'APP_KEY' ((& $get 'APP_KEY') -match '^base64:') $(if ((& $get 'APP_KEY') -match '^base64:') { '設定あり' } else { 'なし' }) 'php artisan key:generate'
    Show 'DB_PASSWORD' ((& $get 'DB_PASSWORD') -ne '') $(if ((& $get 'DB_PASSWORD') -ne '') { '設定あり（値は出しません）' } else { 'なし' }) 'act_app のパスワードを書く'
    $w = (& $get 'KIKAN_ALLOW_WRITE')
    Show 'KIKAN_ALLOW_WRITE' ($w -ne 'true') $(if ($w) { $w } else { '（行なし＝false）' }) '見るだけの運用なら false'
} else {
    Show '.env' $false 'なし' 'docs\サーバー配置手順.md の「.env を作る」'
}

Write-Host ''
Write-Host '=== 3. ポート ===' -ForegroundColor Cyan
$used = Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue
Show "ポート $PORT" ($null -eq $used) $(if ($used) { "使用中（プロセス $($used[0].OwningProcess)）" } else { '空き' }) '別のソフトが使っているなら server.config.ps1 の $PORT を変える'

if ((Test-Path $PHP) -and (Test-Path $envPath) -and (Test-Path (Join-Path $API_DIR 'vendor\autoload.php'))) {
    Write-Host ''
    Write-Host '=== 4. Laravel から DB に繋がるか ===' -ForegroundColor Cyan
    Push-Location $API_DIR
    & $PHP artisan config:clear | Out-Null
    & $PHP artisan kikan:server-check
    if ($LASTEXITCODE -ne 0) { $ng++ }
    Pop-Location
}

Write-Host ''
if ($ng -eq 0) { Write-Host 'すべて OK です。deploy\サーバー更新.bat に進んでください。' -ForegroundColor Green }
else { Write-Host "要確認が $ng 件あります。上の → の通りに直してから、もう一度実行してください。" -ForegroundColor Yellow }
