# ============================================================
#  Apache の設定を、Web 版を足す前に戻す（Apache設定を戻す.bat から呼ぶ。管理者で実行）
#    -Backup <控えのファイル>  … 戻す控え（省略すると一番新しい httpd.conf.bak_act-kikan_*）
#
#    1. 今の httpd.conf も日付付きで控える（conf\httpd.conf.before_restore_<日時>）。消さない
#    2. 控えを httpd.conf に写す（Web 版の Include が無い状態に戻る）。httpd-act-kikan.conf は残すが読まれない
#    3. httpd -t → 聞いてから Apache を再起動（既存のサイトも数秒止まる）
#  2026-12-02 古屋さん依頼「Apache で動かしたい。環境使って」
# ============================================================
param([string]$Backup = '')
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Fail '管理者として実行してください' }
$conf = Split-Path $HTTPD_CONF
$list = @(Get-ChildItem $conf -Filter 'httpd.conf.bak_act-kikan_*' | Sort-Object Name -Descending)
if ($list.Count -eq 0) { Fail "控えがありません（$conf\httpd.conf.bak_act-kikan_*）" }
Write-Host '控え（新しい順）：'
$list | ForEach-Object { Write-Host "  $($_.Name)" }
$src = if ($Backup) { Get-Item $Backup } else { $list[0] }
$ans = Read-Host "httpd.conf を「$($src.Name)」に戻します。よろしいですか？（y で実行）"
if ($ans -ne 'y') { Write-Host 'やめました。'; exit 0 }

$stamp = Get-Date -Format 'yyyyMMdd_HHmm'
Copy-Item $HTTPD_CONF "$HTTPD_CONF.before_restore_$stamp"
Copy-Item $src.FullName $HTTPD_CONF -Force
Write-Host "戻しました（今までのものは httpd.conf.before_restore_$stamp に控えました）"
$t = (cmd /c "`"$HTTPD`" -t 2>&1" | Out-String)
Write-Host $t
if ($t -notmatch 'Syntax OK') { Fail '構文の確認で失敗しました。上のメッセージを確かめてください（Apache は再起動していません）' }
Write-Log "apache restore from $($src.Name)"
Write-Host '再起動すると、既存のサイト（htdocs など）も数秒止まります。' -ForegroundColor Yellow
if ((Read-Host 'Apache を再起動しますか？（y で実行）') -eq 'y') {
    cmd /c "`"$HTTPD`" -k restart -n `"$APACHE_SERVICE`" 2>&1" | Write-Host
    Start-Sleep -Seconds 5
    Write-Host "Apache：$((Get-Service -Name $APACHE_SERVICE).Status)"
}
