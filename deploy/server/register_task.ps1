# ============================================================
#  PHP 8.5 の FastCGI（php-cgi.exe -b 127.0.0.1:$FCGI_PORT）をタスクスケジューラに登録して常駐させる
#    常駐登録.bat から呼ぶ。管理者で実行する。既にあるときは聞いてから登録し直す。
#    Apache（既存）は、Web 版の VirtualHost の .php をこの FastCGI に渡す（mod_proxy_fcgi）。
#    SYSTEM で動かす（既存の Apache のサービスと同じ LocalSystem。パスワードの入力は要らない）。
#    PHP_FCGI_MAX_REQUESTS=0：既定（500 回）で php-cgi が終わってしまうのを止める。
#  2026-12-02 ふるやさん決定「Apache に載せる形で」
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Fail '管理者として実行してください（常駐登録.bat を右クリック →「管理者として実行」）' }
if (-not (Test-Path $PHP_CGI)) { Fail "PHP 8.5 の php-cgi.exe が見つかりません：$PHP_CGI" }
$used = Get-NetTCPConnection -LocalPort $FCGI_PORT -State Listen -ErrorAction SilentlyContinue
if ($used) {
    $pp = (Get-Process -Id $used[0].OwningProcess -ErrorAction SilentlyContinue).Path
    if ($pp -ne (Resolve-Path $PHP_CGI).Path) { Fail "ポート $FCGI_PORT は別のソフトが使っています（$pp）。server.config.ps1 の `$FCGI_PORT を変えてください" }
}

if (Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue) {
    $ans = Read-Host "タスク $TASK_NAME は登録済みです。登録し直しますか？（y で実行）"
    if ($ans -ne 'y') { Write-Host 'やめました。'; exit 0 }
    Stop-Serve
    Unregister-ScheduledTask -TaskName $TASK_NAME -Confirm:$false
}

$arg = "/c set PHP_FCGI_MAX_REQUESTS=0&& `"$PHP_CGI`" -b 127.0.0.1:$FCGI_PORT"
$act = New-ScheduledTaskAction -Execute 'cmd.exe' -Argument $arg -WorkingDirectory (Split-Path $PHP_CGI)
$trg = New-ScheduledTaskTrigger -AtStartup
$set = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$pri = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Limited
Register-ScheduledTask -TaskName $TASK_NAME -Action $act -Trigger $trg -Settings $set -Principal $pri | Out-Null
Write-Log "register task $TASK_NAME (php-cgi FastCGI 127.0.0.1:$FCGI_PORT)"
Start-ScheduledTask -TaskName $TASK_NAME
Start-Sleep -Seconds 3
if (Get-NetTCPConnection -LocalPort $FCGI_PORT -State Listen -ErrorAction SilentlyContinue) {
    Write-Host "登録して起動しました（PHP 8.5 FastCGI 127.0.0.1:$FCGI_PORT）。" -ForegroundColor Green
} else {
    Write-Host "登録しましたが、ポート $FCGI_PORT が開いていません。タスクスケジューラの $TASK_NAME の履歴を確かめてください。" -ForegroundColor Yellow
}
