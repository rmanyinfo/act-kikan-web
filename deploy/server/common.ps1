# ============================================================
#  社内サーバー用の道具で共通に使う関数（server.config.ps1 の後に読み込む）
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================

function Step([string]$title) { Write-Host ''; Write-Host "=== $title ===" -ForegroundColor Cyan }

function Fail([string]$msg) {
    Write-Host ''
    Write-Host "[止めました] $msg" -ForegroundColor Red
    Write-Host '  上のメッセージを確かめてください。配信中の版はそのままです（何も消していません）。'
    exit 1
}

# 外部コマンドを動かし、失敗（終了コード 0 以外）なら止める
function Run([string]$what, [scriptblock]$cmd) {
    $global:LASTEXITCODE = 0
    & $cmd
    if ($LASTEXITCODE -ne 0) { Fail "$what が失敗しました（終了コード $LASTEXITCODE）" }
}

function Write-Log([string]$msg) {
    if (-not (Test-Path $LOG_DIR)) { New-Item -ItemType Directory $LOG_DIR | Out-Null }
    $line = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + "`t" + $env:USERNAME + "`t" + $msg
    Add-Content -Path (Join-Path $LOG_DIR 'deploy.log') -Value $line -Encoding UTF8
}

# いま配信している版のフォルダ（current ジャンクションの行き先）。無ければ $null
function Get-CurrentRelease {
    if (-not (Test-Path $CURRENT)) { return $null }
    $t = (Get-Item $CURRENT).Target
    if ($t -is [array]) { $t = $t[0] }
    return $t
}

# current ジャンクションを付け替える（ジャンクションだけを外す。行き先のフォルダは消えない）
function Set-CurrentRelease([string]$dir) {
    if (Test-Path $CURRENT) {
        $item = Get-Item $CURRENT -Force
        if (-not ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { Fail "$CURRENT がジャンクションではありません。中身を確かめてください（上書きしません）" }
        cmd /c rmdir "$CURRENT" | Out-Null
    }
    cmd /c mklink /J "$CURRENT" "$dir" | Out-Null
    if (-not (Test-Path (Join-Path $CURRENT 'kikan\api\artisan'))) { Fail "切り替えに失敗しました：$CURRENT → $dir" }
}

# この Web 版の PHP（$PHP）で動いているものだけを止める。既存の Apache が使う C:\php のものは止めない
function Stop-Serve {
    $task = Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
    if ($task) { Stop-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue }
    $full = (Resolve-Path $PHP).Path
    Get-Process php -ErrorAction SilentlyContinue | Where-Object { $_.Path -eq $full } | ForEach-Object {
        Write-Host "  止めます：php（プロセス $($_.Id)）"
        Stop-Process -Id $_.Id -Force
    }
}

function Restart-Serve {
    if ($SERVE_MODE -eq 'apache') {
        # Apache の方式：Apache は再起動しない（既存のサイトを止めないため）。Web 版の PHP（php-cgi.exe）だけを止めると、
        # 次の要求で mod_fcgid が新しい版で起動し直す。既存のサイトの PHP（C:\php8.4.28）は止めない
        $full = (Resolve-Path $PHP_CGI -ErrorAction SilentlyContinue).Path
        $n = 0
        Get-Process php-cgi -ErrorAction SilentlyContinue | Where-Object { $full -and $_.Path -eq $full } | ForEach-Object { Stop-Process -Id $_.Id -Force; $n++ }
        Write-Host "Web 版の PHP（php-cgi.exe）を $n 個止めました。次に開いたときに新しい版で動きます（Apache は再起動していません）"
        return
    }
    $task = Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
    if (-not $task) {
        Write-Host "タスク $TASK_NAME が登録されていません。常駐登録.bat で登録するか、サーバー起動.bat を開き直してください。" -ForegroundColor Yellow
        return
    }
    Stop-Serve
    Start-Sleep -Seconds 2
    Start-ScheduledTask -TaskName $TASK_NAME
    Start-Sleep -Seconds 3
    $ok = Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue
    if ($ok) { Write-Host "タスク $TASK_NAME を再起動しました（ポート $PORT で待ち受け中）" }
    else { Write-Host "タスク $TASK_NAME を起動しましたが、ポート $PORT がまだ開いていません。タスクスケジューラの履歴を確かめてください。" -ForegroundColor Yellow }
}
