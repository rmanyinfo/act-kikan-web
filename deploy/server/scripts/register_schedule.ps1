# ============================================================
#  Web予約の連携バッチ（No.90〜93）を動かすため、php artisan schedule:run を 1 分おきに動かすタスクを登録する
#    1_設定用\定時バッチ登録.bat から呼ぶ。管理者で実行する。既にあるときは聞いてから登録し直す。
#    何時に何を動かすかは kikan\api\routes\console.php（.env の WEBYOYAKU_BATCH_SCHEDULE=true のときだけ載る）。
#    SYSTEM で動かす（常駐登録.bat の PHP FastCGI と同じ）。
#  登録の前に：現行の exe（ResUpdateProc・ResInfCnvProc・ResInfCnvBAProc・CusSyncProg）のタスクを止める
#  （両方が動くと Web の申込が二重に基幹へ登録される）。手順は docs\web予約\バッチ\README.md の「本番に切り替える手順」。
#  2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（bat は用意だけ。登録はまだしない）
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$SCHEDULE_TASK = 'ActKikanWebSchedule'
$API = Join-Path $CURRENT 'kikan\api'

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Fail '管理者として実行してください（1_設定用\定時バッチ登録.bat を右クリック →「管理者として実行」）' }
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP" }
if (-not (Test-Path (Join-Path $API 'artisan'))) { Fail "配信中の版に artisan がありません：$API" }

# .env に WEBYOYAKU_BATCH_SCHEDULE=true が無ければ、登録してもバッチは動かない（schedule:run が空で終わる）。念のため知らせる
$on = (Test-Path $ENV_FILE) -and (Select-String -Path $ENV_FILE -Pattern '^\s*WEBYOYAKU_BATCH_SCHEDULE\s*=\s*true\s*$' -Quiet)
if (-not $on) { Write-Host "注意：$ENV_FILE に WEBYOYAKU_BATCH_SCHEDULE=true がありません。登録しても連携バッチは動きません。" -ForegroundColor Yellow }

Write-Host '現行の exe（ResUpdateProc・ResInfCnvProc・ResInfCnvBAProc・CusSyncProg）のタスクは止めましたか？' -ForegroundColor Yellow
if (-not (Confirm-Yes '止めたなら y（止めていないなら Enter でやめる）')) { Write-Host 'やめました。'; exit 0 }

if (Get-ScheduledTask -TaskName $SCHEDULE_TASK -ErrorAction SilentlyContinue) {
    if (-not (Confirm-Yes "タスク $SCHEDULE_TASK は登録済みです。登録し直しますか？（y で実行）")) { Write-Host 'やめました。'; exit 0 }
    Unregister-ScheduledTask -TaskName $SCHEDULE_TASK -Confirm:$false
}

$act = New-ScheduledTaskAction -Execute $PHP -Argument 'artisan schedule:run' -WorkingDirectory $API
$trg = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 1)
$set = New-ScheduledTaskSettingsSet -ExecutionTimeLimit (New-TimeSpan -Hours 2) -MultipleInstances IgnoreNew -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$pri = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Limited
Register-ScheduledTask -TaskName $SCHEDULE_TASK -Action $act -Trigger $trg -Settings $set -Principal $pri | Out-Null
Write-Log "register task $SCHEDULE_TASK (php artisan schedule:run every minute)"
Write-Host "登録しました（$SCHEDULE_TASK：1 分おきに php artisan schedule:run）。" -ForegroundColor Green
Write-Host "動いた記録は $API\storage\logs\webyoyaku_batch-YYYYMMDD.log に出ます。"
Write-Host "止めるとき：タスクスケジューラで $SCHEDULE_TASK を無効にする（または .env の WEBYOYAKU_BATCH_SCHEDULE を false にして env 反映）。"
