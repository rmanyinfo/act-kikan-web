# ============================================================
#  社内サーバー用の設定（deploy\*.ps1 から読み込む）
#  サーバーに合わせて、ここだけ書き換える。パスワードは書かない（DB のパスワードは kikan\api\.env にだけ書く）。
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================

# PHP（8.2 以上。開発と同じ 8.5 系を推奨）
$PHP = 'C:\php\php.exe'

# composer.phar（PATH 上の composer が別の PHP に紐づいていることがあるので、上の PHP で直接動かす）
$COMPOSER_PHAR = 'C:\ProgramData\ComposerSetup\bin\composer.phar'

# npm（Node.js。画面のビルドにだけ使う）
$NPM = 'npm.cmd'

# git
$GIT = 'git.exe'

# 配信のポート（社内の PC からこのポートで開く。ファイアウォールで社内 LAN だけに許可する）
$PORT = 8080

# 常駐させるときのタスク名（タスクスケジューラ。deploy\サーバー起動.bat を「起動時に実行」で登録したときの名前）
$TASK_NAME = 'ActKikanWeb'

# ============================================================
#  以下は触らなくて大丈夫です
# ============================================================
$REPO = Split-Path -Parent $PSScriptRoot
$API_DIR = Join-Path $REPO 'kikan\api'
$WEB_DIR = Join-Path $REPO 'kikan\web'

# 開発用 PC で試すとき：この PC の設定（kikan\scripts\config.ps1）があれば、そちらの PHP・composer を使う
$devConfig = Join-Path $REPO 'kikan\scripts\config.ps1'
if (-not (Test-Path $PHP) -and (Test-Path $devConfig)) {
    . $devConfig
    $PHP = Find-Php
    $COMPOSER_PHAR = Find-ComposerPhar
}
