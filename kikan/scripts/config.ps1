# ============================================================
#  共通設定（起動用スクリプトから読み込む）
#  2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
#    台帳Webプロトタイプの scripts\config.ps1 をもとに、必要な所だけにしたもの。
# ============================================================

# PHP（Laravel 12 は 8.2 以上が必要）。XAMPP の PHP を使う。
$PHP_OVERRIDE = 'E:\xampp\php\php.exe'

# Composer。PATH 上の composer は別のPHP（古い版）に紐づいていることがあるので、
# composer.phar を上の PHP で直接動かす。
$COMPOSER_PHAR_CANDIDATES = @(
    'C:\ProgramData\ComposerSetup\bin\composer.phar'
)

# ============================================================
#  以下は触らなくて大丈夫です
# ============================================================

function Find-Php {
    if ($PHP_OVERRIDE -and (Test-Path $PHP_OVERRIDE)) { return $PHP_OVERRIDE }
    foreach ($drive in @('E:', 'C:', 'D:', 'F:')) {
        $c = "$drive\xampp\php\php.exe"
        if (Test-Path $c) { return $c }
    }
    $cmd = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    return $null
}

function Find-ComposerPhar {
    foreach ($c in $COMPOSER_PHAR_CANDIDATES) {
        if (Test-Path $c) { return $c }
    }
    $local = Join-Path $API_DIR 'composer.phar'
    if (Test-Path $local) { return $local }
    return $null
}

$ROOT    = Split-Path -Parent $PSScriptRoot
$API_DIR = Join-Path $ROOT 'api'
$WEB_DIR = Join-Path $ROOT 'web'
$PHP     = Find-Php
