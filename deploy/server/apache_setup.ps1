# ============================================================
#  既存の Apache（C:\Apache24）に、Web 版の VirtualHost（8081 番）を足す
#    Apache設定.bat から呼ぶ。管理者で実行する。何度実行しても同じ結果になる（設定ファイルを作り直すだけ）。
#
#    1. 確認：httpd.exe・mod_fcgid.so・PHP 8.5 の php-cgi.exe・配信する版（current）があるか
#    2. httpd.conf を日付付きで控える（conf\httpd.conf.bak_act-kikan_<日時>）。消さない
#    3. conf\extra\httpd-act-kikan.conf を作る（テンプレートから。前のものがあれば日付付きで控える）
#    4. httpd.conf の最後に Include を 1 行だけ足す（もうあれば足さない）。ほかの行は変えない
#    5. httpd -t で構文を確かめる。だめなら httpd.conf を控えから戻して止める（Apache は再起動しない）
#    6. 聞いてから Apache を再起動する（既存のサイトも一瞬止まる）
#
#  既存の htdocs・htdocs_kanri・htdocs_responsive・htdocs_ssl・既存の VirtualHost・C:\php8.4.28 には触らない。
#  戻し方は Apache設定を戻す.bat（docs\サーバー配置手順.md の 4章）。
#  2026-12-02 古屋さん依頼「Apache で動かしたい。環境使って」（A案：Web 版だけ PHP 8.5 を mod_fcgid）
# ============================================================
param([switch]$NoRestart)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Fail '管理者として実行してください（Apache設定.bat を右クリック →「管理者として実行」）' }

Step '1. 確認'
if (-not (Test-Path $HTTPD)) { Fail "httpd.exe が見つかりません：$HTTPD（server.config.ps1 の `$APACHE_ROOT）" }
if (-not (Test-Path $HTTPD_CONF)) { Fail "httpd.conf が見つかりません：$HTTPD_CONF" }
$fcgid = Join-Path $APACHE_ROOT 'modules\mod_fcgid.so'
$loaded = (cmd /c "`"$HTTPD`" -M 2>&1" | Out-String)
if (-not (Test-Path $fcgid) -and $loaded -notmatch 'fcgid_module') {
    Fail "mod_fcgid.so がありません：$fcgid`n  Apache Lounge の mod_fcgid（Apache と同じ VS17・x64）を modules に置いてから、もう一度実行してください（docs の 4章）"
}
if (-not (Test-Path $PHP_CGI)) { Fail "PHP 8.5 の php-cgi.exe がありません：$PHP_CGI（PHP 8.5 の NTS の ZIP を展開する）" }
$tpl = Join-Path $CURRENT 'deploy\server\apache\httpd-act-kikan.conf.template'
if (-not (Test-Path $tpl)) { Fail "配信する版がありません（$tpl）。先に サーバー更新.bat を実行してください" }
$public = Join-Path $CURRENT 'kikan\api\public'
Write-Host "Apache：$APACHE_ROOT（サービス $APACHE_SERVICE）"
Write-Host "公開するフォルダ：$public（ポート $PORT、許可する範囲 $LAN）"
Write-Host "PHP：$PHP_CGI（Web 版だけ。既存のサイトの PHP はそのまま）"

$stamp = Get-Date -Format 'yyyyMMdd_HHmm'
Step '2. httpd.conf を控える'
$bak = "$HTTPD_CONF.bak_act-kikan_$stamp"
Copy-Item $HTTPD_CONF $bak
Write-Host "控えました：$bak"

Step '3. Web 版の設定ファイルを作る'
if (Test-Path $ACT_CONF) {
    Copy-Item $ACT_CONF "$ACT_CONF.bak_$stamp"
    Write-Host "前の設定を控えました：$ACT_CONF.bak_$stamp"
}
$fw = { param($p) $p -replace '\\', '/' }
$text = (Get-Content $tpl -Raw).Replace('{{PORT}}', [string]$PORT).Replace('{{PUBLIC}}', (& $fw $public)).Replace('{{PHPCGI}}', (& $fw $PHP_CGI)).
    Replace('{{PHP}}', (& $fw (Split-Path $PHP))).Replace('{{LAN}}', $LAN).Replace('{{DATE}}', (Get-Date -Format 'yyyy-MM-dd HH:mm'))
[IO.File]::WriteAllText($ACT_CONF, $text, [Text.Encoding]::ASCII)
Write-Host "作りました：$ACT_CONF"

Step '4. httpd.conf に Include を 1 行足す'
$lines = Get-Content $HTTPD_CONF
if ($lines | Where-Object { $_.Trim() -eq $ACT_INCLUDE }) {
    Write-Host 'もう入っています（足しません）'
} else {
    # 最後に足すだけ。ほかの行は変えない
    Add-Content -Path $HTTPD_CONF -Encoding ASCII -Value @('', "# Act kikan Web (added by apache_setup.ps1 on $stamp. To undo: Apache-restore / remove this line)", $ACT_INCLUDE)
    Write-Host "足しました：$ACT_INCLUDE"
}

Step '5. 構文の確認（httpd -t）'
$global:LASTEXITCODE = 0
$t = (cmd /c "`"$HTTPD`" -t 2>&1" | Out-String)
Write-Host $t
if ($LASTEXITCODE -ne 0 -or $t -notmatch 'Syntax OK') {
    Copy-Item $bak $HTTPD_CONF -Force
    Write-Log "apache setup FAILED (httpd -t). httpd.conf restored from $bak"
    Fail "構文の確認で失敗したので、httpd.conf を控え（$bak）から戻しました。Apache は再起動していません（既存のサイトに影響なし）。上のメッセージを確かめてください"
}
Write-Log "apache setup: include added, httpd -t OK (backup $bak)"

if ($NoRestart) { Write-Host 'Apache の再起動はしていません（-NoRestart）。'; exit 0 }
Step '6. Apache の再起動'
Write-Host '再起動すると、既存のサイト（htdocs など）も数秒止まります。人が使っていない時間に行ってください。' -ForegroundColor Yellow
$ans = Read-Host 'Apache を再起動しますか？（y で実行）'
if ($ans -ne 'y') { Write-Host 'やめました。設定ファイルは入っていますが、次に Apache を再起動するまで Web 版は開けません。'; exit 0 }
$global:LASTEXITCODE = 0
cmd /c "`"$HTTPD`" -k restart -n `"$APACHE_SERVICE`" 2>&1" | Write-Host
Start-Sleep -Seconds 5
$svc = Get-Service -Name $APACHE_SERVICE -ErrorAction SilentlyContinue
$listen = Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue
Write-Log "apache restart (service $($svc.Status), port $PORT listen=$([bool]$listen))"
if ($svc.Status -ne 'Running') {
    Fail "Apache が動いていません。Apache設定を戻す.bat で元に戻してください（$APACHE_ROOT\logs\error.log を確かめる）"
}
if (-not $listen) { Write-Host "Apache は動いていますが、ポート $PORT が開いていません。$APACHE_ROOT\logs\error.log を確かめてください" -ForegroundColor Yellow }
else { Write-Host "終わりました。http://（このサーバーの IP）:$PORT/ を開いてください。" -ForegroundColor Green }
