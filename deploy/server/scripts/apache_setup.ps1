# ============================================================
#  既存の Apache（C:\Apache24）に、Web 版の VirtualHost（8081 番）を足す
#    1_設定用\Apache設定.bat から呼ぶ。管理者で実行する。何度実行しても同じ結果になる（設定ファイルを作り直すだけ）。
#
#    1. 確認：httpd.exe・mod_proxy／mod_proxy_fcgi／mod_rewrite・PHP 8.5 の FastCGI（1_設定用\常駐登録.bat）・配信する版（current）があるか
#    2. httpd.conf と conf\extra を日付付きで控える（httpd.conf.bak_act-kikan_<日時>・extra.bak_act-kikan_<日時>）。消さない
#    3. conf\extra\httpd-act-kikan.conf を作る（テンプレートから。前のものがあれば日付付きで控える）
#    4. httpd.conf の最後に Include を 1 行だけ足す（もうあれば足さない）。ほかの行は変えない
#    5. httpd -t で構文を確かめる。だめなら httpd.conf を控えから戻して止める（Apache は再起動しない）
#    6. 聞いてから Apache を再起動する（既存のサイトも数秒止まる）
#
#    7. 既存のサイト（server.config.ps1 の $CHECK_SITES）の応答を再起動の前後で比べる。違えば戻し方を案内する`r`n#`r`n#  既存の htdocs・htdocs_kanri・htdocs_responsive・htdocs_ssl・既存の VirtualHost・mod_php（C:\php）・C:\php8.4.28・C:\php8.5.13 には触らない。
#  戻し方は 2_困ったとき\Apache設定を戻す.bat（docs\サーバー配置手順.md の 4章）。
#  2026-12-02 ふるやさん決定「Apache に載せる形で」（A案：Web 版だけ PHP 8.5 を FastCGI で。mod_proxy_fcgi）
# ============================================================
param([switch]$NoRestart)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Fail '管理者として実行してください（1_設定用\Apache設定.bat を右クリック →「管理者として実行」）' }

Step '1. 確認'
if (-not (Test-Path $HTTPD)) { Fail "httpd.exe が見つかりません：$HTTPD（server.config.ps1 の `$APACHE_ROOT）" }
if (-not (Test-Path $HTTPD_CONF)) { Fail "httpd.conf が見つかりません：$HTTPD_CONF" }
$loaded = (cmd /c "`"$HTTPD`" -M 2>&1" | Out-String)
foreach ($m in @(@('mod_proxy.so', 'proxy_module'), @('mod_proxy_fcgi.so', 'proxy_fcgi_module'), @('mod_rewrite.so', 'rewrite_module'))) {
    $so = Join-Path $APACHE_ROOT "modules\$($m[0])"
    if (-not (Test-Path $so) -and $loaded -notmatch $m[1]) { Fail "$($m[0]) がありません：$so（Apache 2.4 に標準で入っているもの。無ければ Apache の版を確かめる）" }
}
if (-not (Test-Path $PHP_CGI)) { Fail "PHP 8.5 の php-cgi.exe がありません：$PHP_CGI（PHP 8.5 の NTS の ZIP を展開する）" }
if (-not (Get-NetTCPConnection -LocalPort $FCGI_PORT -State Listen -ErrorAction SilentlyContinue)) {
    Fail "PHP 8.5 の FastCGI（127.0.0.1:$FCGI_PORT）が動いていません。先に 1_設定用\常駐登録.bat（管理者で実行）をしてください"
}
if (Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue) {
    if (-not ((Test-Path $HTTPD_CONF) -and ((Get-Content $HTTPD_CONF) | Where-Object { $_.Trim() -eq $ACT_INCLUDE }))) { Fail "ポート $PORT は別のソフトが使っています。server.config.ps1 の `$PORT を変えてください" }
}
$tpl = Join-Path $CURRENT 'deploy\server\apache\httpd-act-kikan.conf.template'
if (-not (Test-Path $tpl)) { Fail "配信する版がありません（$tpl）。先に サーバー更新.bat を実行してください" }
$public = Join-Path $CURRENT 'kikan\api\public'
Write-Host "Apache：$APACHE_ROOT（サービス $APACHE_SERVICE）"
Write-Host "公開するフォルダ：$public（ポート $PORT、許可する範囲 $LAN）"
Write-Host "PHP：$PHP_CGI（Web 版だけ。既存のサイトの PHP はそのまま）"

$stamp = Get-Date -Format 'yyyyMMdd_HHmm'
Step '2. httpd.conf と conf\extra を控える'
$bak = "$HTTPD_CONF.bak_act-kikan_$stamp"
Copy-Item $HTTPD_CONF $bak
$extraBak = Join-Path $APACHE_ROOT "conf\extra.bak_act-kikan_$stamp"
Copy-Item (Join-Path $APACHE_ROOT 'conf\extra') $extraBak -Recurse
Write-Host "控えました：$bak"
Write-Host "控えました：$extraBak"

Step '3. Web 版の設定ファイルを作る'
if (Test-Path $ACT_CONF) {
    Copy-Item $ACT_CONF "$ACT_CONF.bak_$stamp"
    Write-Host "前の設定を控えました：$ACT_CONF.bak_$stamp"
}
$fw = { param($p) $p -replace '\\', '/' }
# WordPress（/wp/）：1_設定用\WordPressを載せる.bat で $WP_DIR に置いてあるときだけ、/wp/ の設定（httpd-act-kikan-wp.part）を入れる
#   置いていなければ空（今までと同じ設定）。2026-12-09 ふるやさん決定：WordPress は最新版にしてそのまま NASB に載せる
$wpBlock = ''
$wpPart = Join-Path $CURRENT 'deploy\server\apache\httpd-act-kikan-wp.part'
if ((Test-Path (Join-Path $WP_DIR 'wp-config.php')) -and (Test-Path $wpPart)) {
    $wpBlock = (Get-Content $wpPart -Raw).TrimEnd().Replace('{{WP}}', (& $fw $WP_DIR))
    Write-Host "WordPress：$WP_DIR を /wp/ で出します"
}
$text = (Get-Content $tpl -Raw).Replace('{{WP_BLOCK}}', $wpBlock).Replace('{{PORT}}', [string]$PORT).Replace('{{PUBLIC}}', (& $fw $public)).Replace('{{FCGI_PORT}}', [string]$FCGI_PORT).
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

# 再起動しなかったときは終了コード 2（1_設定用\置き場所を移す.bat が見て、最後に「再起動がまだ」と出す。2026-12-03）
if ($NoRestart) { Write-Host 'Apache の再起動はしていません（-NoRestart）。'; Write-ApacheRestartWarning; exit 2 }
Step '6. Apache の再起動'
Write-Host '再起動すると、既存のサイト（htdocs など）も数秒止まります。人が使っていない時間に行ってください。' -ForegroundColor Yellow
if (-not (Confirm-Yes 'Apache を再起動しますか？（y で実行）')) { Write-Host 'やめました。設定ファイルは入っていますが、次に Apache を再起動するまで Web 版は新しい設定で動きません。'; Write-ApacheRestartWarning; exit 2 }
Write-Host '再起動の前に、既存のサイトの応答を記録します'
$before = Get-SiteStatus $CHECK_SITES
$global:LASTEXITCODE = 0
cmd /c "`"$HTTPD`" -k restart -n `"$APACHE_SERVICE`" 2>&1" | Write-Host
Start-Sleep -Seconds 5
$svc = Get-Service -Name $APACHE_SERVICE -ErrorAction SilentlyContinue
$listen = Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue
Write-Log "apache restart (service $($svc.Status), port $PORT listen=$([bool]$listen))"
if ($svc.Status -ne 'Running') {
    Fail "Apache が動いていません。すぐに 2_困ったとき\Apache設定を戻す.bat で元に戻してください（$APACHE_ROOT\logs\error.log を確かめる）"
}

Step '7. 既存のサイトの応答（再起動の前と後）'
$after = Get-SiteStatus $CHECK_SITES
$diff = 0
foreach ($u in $CHECK_SITES) {
    $same = $before[$u] -eq $after[$u]
    if (-not $same) { $diff++ }
    Write-Host ("  [{0}] {1}  前 {2} → 後 {3}" -f $(if ($same) { '同じ' } else { '違う' }), $u, $before[$u], $after[$u]) -ForegroundColor $(if ($same) { 'Gray' } else { 'Red' })
}
$mine = Get-SiteStatus @("http://127.0.0.1:$PORT/")
Write-Host "  Web 版 http://127.0.0.1:$PORT/ → $($mine["http://127.0.0.1:$PORT/"])"
Write-Log "apache check: existing sites changed=$diff, web=$($mine["http://127.0.0.1:$PORT/"])"
if ($diff -gt 0) {
    Write-Host "既存のサイトの応答が再起動の前と違います。2_困ったとき\Apache設定を戻す.bat で元に戻すか、ふるやさんに相談してください。" -ForegroundColor Red
    exit 1
}
if (-not $listen) { Write-Host "既存のサイトは前と同じですが、ポート $PORT が開いていません。$APACHE_ROOT\logs\error.log を確かめてください" -ForegroundColor Yellow }
else { Write-Host "終わりました。既存のサイトは前と同じ応答です。http://（このサーバーの IP）:$PORT/ を開いてください。" -ForegroundColor Green }
