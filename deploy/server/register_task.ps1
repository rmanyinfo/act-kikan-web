# ============================================================
#  Web 版の配信をタスクスケジューラに登録する（サーバーを再起動しても自動で動くように）
#    常駐登録.bat から呼ぶ。管理者で実行する。既にあるときは聞いてから登録し直す。
#    パスワードはこの画面で入力するだけで、ファイルには書かない。
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Fail '管理者として実行してください（常駐登録.bat を右クリック →「管理者として実行」）' }
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP" }

$public = Join-Path $CURRENT 'kikan\api\public'
$router = Join-Path $CURRENT 'kikan\api\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'

if (Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue) {
    $ans = Read-Host "タスク $TASK_NAME は登録済みです。登録し直しますか？（y で実行）"
    if ($ans -ne 'y') { Write-Host 'やめました。'; exit 0 }
    Stop-Serve
    Unregister-ScheduledTask -TaskName $TASK_NAME -Confirm:$false
}

Write-Host '配信を動かすユーザーを入力してください（例：NASB\actweb。管理者でないユーザーがおすすめ）'
$cred = Get-Credential -Message "タスク $TASK_NAME を動かすユーザー"
# php.exe を直接動かす（止めるときにタスクの停止で確実に止まるように）
$act = New-ScheduledTaskAction -Execute $PHP -Argument "-S 0.0.0.0:$PORT `"$router`"" -WorkingDirectory $public
$trg = New-ScheduledTaskTrigger -AtStartup
$set = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
Register-ScheduledTask -TaskName $TASK_NAME -Action $act -Trigger $trg -Settings $set -User $cred.UserName -Password $cred.GetNetworkCredential().Password -RunLevel Limited | Out-Null
Write-Log "register task $TASK_NAME as $($cred.UserName)"
Start-ScheduledTask -TaskName $TASK_NAME
Start-Sleep -Seconds 3
if (Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue) {
    Write-Host "登録して起動しました。http://（このサーバーの IP）:$PORT/" -ForegroundColor Green
} else {
    Write-Host "登録しましたが、ポート $PORT が開いていません。タスクスケジューラの $TASK_NAME の履歴と、ユーザーが $BASE を読めるかを確かめてください。" -ForegroundColor Yellow
}
