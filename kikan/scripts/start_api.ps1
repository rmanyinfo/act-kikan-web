# ============================================================
#  ① API を起動する（http://127.0.0.1:8000）
#     ※このウィンドウは開いたままにしてください
#  2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\config.ps1"

Write-Host ''
Write-Host '=== ① API の起動 ===' -ForegroundColor Cyan
Write-Host ''

if (-not $PHP) {
    Write-Host '[エラー] php.exe が見つかりません' -ForegroundColor Red
    Write-Host '  scripts\config.ps1 の $PHP_OVERRIDE に、PHP 8.2 以上の php.exe の場所を書いてください'
    exit 1
}
$phpVer = (& $PHP -r "echo PHP_VERSION;").Trim()
Write-Host "PHP : $PHP (v$phpVer)"
if ([version]($phpVer -replace '[^0-9\.].*$', '') -lt [version]'8.2.0') {
    Write-Host "[エラー] PHP $phpVer では Laravel 12 を動かせません（8.2 以上が必要）" -ForegroundColor Red
    exit 1
}

# ── PHP拡張の確認（PostgreSQL への接続などに必要）
$mods = (& $PHP -m) | ForEach-Object { $_.Trim().ToLower() }
foreach ($m in @('pdo_pgsql', 'mbstring', 'openssl', 'fileinfo')) {
    if ($mods -notcontains $m) {
        $ini = (& $PHP --ini | Select-String 'Loaded Configuration File').ToString() -replace '.*:\s*', ''
        Write-Host "[エラー] PHP拡張 '$m' が有効になっていません" -ForegroundColor Red
        Write-Host "  $ini の ;extension=$m の先頭の ; を消してください（php.ini の変更なので、古屋さんの判断で）"
        exit 1
    }
}

Set-Location $API_DIR

# ── Laravel 本体（vendor）がなければ取得する
if (-not (Test-Path (Join-Path $API_DIR 'vendor\autoload.php'))) {
    $phar = Find-ComposerPhar
    if (-not $phar) {
        Write-Host '[エラー] composer.phar が見つかりません' -ForegroundColor Red
        Write-Host '  scripts\config.ps1 の $COMPOSER_PHAR_CANDIDATES に場所を書いてください'
        exit 1
    }
    Write-Host 'Laravel を取得しています（初回のみ・数分かかります）...' -ForegroundColor Yellow
    # PhpSpreadsheet は gd 拡張を求めるが、XAMPP の php.ini では無効（php.ini は変えない方針）。
    # 帳票の差し込みには gd を使わないので、この1つだけ確認を外して取得する。
    # 2026-12-01 古屋さん依頼「共通部品②」
    & $PHP $phar install --no-interaction --prefer-dist --no-progress --ignore-platform-req=ext-gd
    if (-not (Test-Path (Join-Path $API_DIR 'vendor\autoload.php'))) {
        Write-Host '[エラー] Laravel の取得に失敗しました。上のメッセージを確認してください' -ForegroundColor Red
        exit 1
    }
}

# ── .env がなければ .env.example から作る（.env は Git に入れない）
$envPath = Join-Path $API_DIR '.env'
if (-not (Test-Path $envPath)) {
    Copy-Item (Join-Path $API_DIR '.env.example') $envPath
    Write-Host '.env を作成しました'
}
if (-not (Select-String -Path $envPath -Pattern '^APP_KEY=base64' -Quiet)) {
    & $PHP artisan key:generate --force | Out-Null
}

# ── DB のパスワードが空なら知らせる（起動はする）
if (Select-String -Path $envPath -Pattern '^DB_PASSWORD=\s*$' -Quiet) {
    Write-Host ''
    Write-Host '[注意] api\.env の DB_PASSWORD が空です' -ForegroundColor Yellow
    Write-Host '  act_app のパスワードを入れるまで、ログインは「データベースへの接続に失敗しました。」になります'
    Write-Host ''
}

# ── パスワードに # や空白があるのに "..." で囲んでいないと、.env ではそこから先が消える（値は表示しない）
#    2026-12-01 古屋さん依頼「まだパスワード入れても入れない？」の原因がこれだったため、毎回確かめる
$pwLine = Get-Content $envPath | Where-Object { $_ -match '^DB_PASSWORD=' } | Select-Object -First 1
if ($pwLine) {
    $pwVal = $pwLine.Substring('DB_PASSWORD='.Length)
    if ($pwVal -and $pwVal -notmatch '^".*"$' -and $pwVal -notmatch "^'.*'$" -and $pwVal -match '[#\s]') {
        Write-Host ''
        Write-Host '[注意] api\.env の DB_PASSWORD に # か空白が入っていますが、"..." で囲まれていません' -ForegroundColor Yellow
        Write-Host '  このままだと # から後ろが消えて、ログインが「データベースへの接続に失敗しました。」になります'
        Write-Host '  DB_PASSWORD="パスワード" のように、値をダブルクォートで囲んでください'
        Write-Host ''
    }
}

& $PHP artisan config:clear | Out-Null

Write-Host ''
Write-Host '=== API を起動します ===' -ForegroundColor Green
Write-Host '  疎通確認 : http://127.0.0.1:8000/api/health'
Write-Host '  終了する : このウィンドウで Ctrl+C'
Write-Host '  ※このウィンドウは開いたままにして、2_画面を起動.bat を実行してください'
Write-Host ''

& $PHP artisan serve --host=127.0.0.1 --port=8000
