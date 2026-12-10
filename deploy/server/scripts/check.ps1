# ============================================================
#  社内サーバー（NASB）の初回セットアップの確認（読むだけ。何も変えない・何も入れない）
#    初回確認.bat から呼ぶ。足りないものを一覧にする。値（パスワードなど）は出さない。
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」（NASB 向けに作り直し）
# ============================================================
$ErrorActionPreference = 'Continue'
. "$PSScriptRoot\..\server.config.ps1"
# Test-ApacheRestartPending・Write-ApacheRestartWarning を使う（関数を読むだけ。2026-12-03）
. "$PSScriptRoot\common.ps1"

$ng = 0
function Show([string]$label, [bool]$ok, [string]$value, [string]$hint = '') {
    $mark = if ($ok) { 'OK    ' } else { '要確認' }
    $color = if ($ok) { 'Gray' } else { 'Yellow' }
    Write-Host ("  [{0}] {1,-24} {2}" -f $mark, $label, $value) -ForegroundColor $color
    if (-not $ok -and $hint) { Write-Host "           → $hint" -ForegroundColor Yellow }
    if (-not $ok) { $script:ng++ }
}

Write-Host ''
Write-Host "=== 1. Web 版専用の PHP（$PHP） ===" -ForegroundColor Cyan
if (Test-Path $PHP) {
    $v = (& $PHP -r 'echo PHP_VERSION;')
    Show 'PHP の版' ([version]($v -replace '[^0-9\.].*$', '') -ge [version]'8.2.0') $v '8.5 系を置く'
    $mods = (& $PHP -m) | ForEach-Object { $_.Trim().ToLower() }
    foreach ($m in @('pdo_pgsql', 'pgsql', 'mbstring', 'openssl', 'fileinfo', 'gd', 'intl', 'zip', 'curl', 'xml', 'dom', 'ctype')) {
        Show "拡張 $m" ($mods -contains $m) $(if ($mods -contains $m) { '有効' } else { '無効' }) "$(Split-Path $PHP)\php.ini の ;extension=$m の ; を消す"
    }
    Show '既存の PHP と別か' ((Split-Path $PHP) -notin @('C:\php', 'C:\php8.4.28', 'C:\php8.5.13')) (Split-Path $PHP) '既存の C:\php・C:\php8.4.28・C:\php8.5.13 とは別の C:\act-kikan\php にする（2026-12-02 NASB の調査で判明）'
} else {
    Show 'PHP' $false 'なし' "PHP 8.5 の ZIP を $(Split-Path $PHP) に展開する（docs\サーバー配置手順.md）"
}

Write-Host ''
Write-Host '=== 2. フォルダと .env ===' -ForegroundColor Cyan
Show 'incoming' (Test-Path $INCOMING) $INCOMING 'フォルダを作り、リリース zip を置く'
Show 'shared' (Test-Path $SHARED) $SHARED 'フォルダを作る'
if (Test-Path $ENV_FILE) {
    # 値は出さない。決まった項目があるかと、サーバー向けの値かだけを見る
    $lines = Get-Content $ENV_FILE
    $get = { param($k) ($lines | Where-Object { $_ -match "^$k=" } | Select-Object -First 1) -replace "^$k=", '' }
    Show 'APP_ENV' ((& $get 'APP_ENV') -eq 'production') (& $get 'APP_ENV') 'production にする'
    Show 'APP_DEBUG' ((& $get 'APP_DEBUG') -eq 'false') (& $get 'APP_DEBUG') 'false にする'
    # APP_KEY は「base64:」＋ 32 バイトを base64 にしたもの（全部で 51 文字）。形が違うと画面が 500 になる（2026-12-02 NASB で起きた）。値は出さない
    $ak = ([string](& $get 'APP_KEY')).Trim().Trim('"')
    $akOk = $false
    if ($ak -match '^base64:(.+)$') { try { $akOk = ([Convert]::FromBase64String($Matches[1])).Length -eq 32 } catch { $akOk = $false } }
    $akMsg = if ($akOk) { '設定あり（形 OK）' } elseif ($ak -eq '') { 'なし' } else { "形が違う（$($ak.Length) 文字。正しくは 51 文字）" }
    Show 'APP_KEY' $akOk $akMsg 'docs の「6. .env を作る」の php.exe -r ... を実行し、出た base64:... を 1 行そのまま APP_KEY= の後ろに書く（空白・改行を入れない）'
    Show 'DB_DATABASE' ((& $get 'DB_DATABASE') -ne '') (& $get 'DB_DATABASE') '共用 DB の名前（act_kikan）'
    Show 'DB_PASSWORD' ((& $get 'DB_PASSWORD') -ne '') $(if ((& $get 'DB_PASSWORD') -ne '') { '設定あり（値は出しません）' } else { 'なし' }) 'DB の準備のあとで書く'
    $w = (& $get 'KIKAN_ALLOW_WRITE')
    # どちらでも OK（2026-12-02 ふるやさん決定：NASB は架空データなので書き込み可。壊れたら 2_困ったとき\DB入れ直し.bat で戻す）。今の状態を出すだけ
    Show 'KIKAN_ALLOW_WRITE' $true $(if ($w -eq 'true') { 'true（書き込みできる）' } else { 'false（見るだけ）' }) ''
    # Web予約（/yoyaku/）。2026-12-09 NASB（テストサーバー）に載せる準備。値は出さない。
    #   NASB ではメールは送らない（ログだけ）・定時バッチは動かさない、を守っているかを見る（true なら要確認）
    $wdb = (& $get 'WEB_DB_DATABASE')
    $hint = '1_設定用\Web予約の設定を足す.bat'
    Show 'Web予約 WEB_DB_DATABASE' $true $(if ($wdb -ne '') { $wdb } else { 'まだ（Web予約を使うときに足す）' }) ''
    if ($wdb -ne '') {
        Show 'Web予約 暗号の鍵' (((& $get 'WEBYOYAKU_CRYPT_KEY') -ne '') -and ((& $get 'WEBYOYAKU_CRYPT_IV') -ne '')) $(if ((& $get 'WEBYOYAKU_CRYPT_KEY') -ne '' -and (& $get 'WEBYOYAKU_CRYPT_IV') -ne '') { '設定あり（値は出しません）' } else { 'なし（ログインできない）' }) $hint
        # 基幹が本物データ（act_honban）でも、Web予約は架空データの act_webyoyaku を持ち主 act_kikan で読む（2026-12-09）
        $wu = (& $get 'WEB_DB_USERNAME')
        Show 'Web予約 WEB_DB_USERNAME' ($wu -eq 'act_kikan') $(if ($wu -ne '') { $wu } else { 'なし（基幹の DB_USERNAME で繋ぐ。本物データのときは読めない）' }) $hint
        Show 'Web予約 WEBYOYAKU_ALLOW_WRITE' $true $(if ((& $get 'WEBYOYAKU_ALLOW_WRITE') -eq 'true') { 'true（書き込みできる）' } else { 'false（見るだけ）' }) ''
        Show 'Web予約 WEBYOYAKU_MAIL_SEND' ((& $get 'WEBYOYAKU_MAIL_SEND') -ne 'true') $(if ((& $get 'WEBYOYAKU_MAIL_SEND') -eq 'true') { 'true（メールを本当に送る）' } else { 'false（送らずにログだけ）' }) 'NASB は送らない決まり。false にして 2_困ったとき\設定だけ反映.bat'
        Show 'Web予約 WEBYOYAKU_BATCH_SCHEDULE' ((& $get 'WEBYOYAKU_BATCH_SCHEDULE') -ne 'true') $(if ((& $get 'WEBYOYAKU_BATCH_SCHEDULE') -eq 'true') { 'true（定時バッチが動く）' } else { 'false（定時バッチは動かさない）' }) 'NASB は定時バッチを動かさない決まり。false にして 2_困ったとき\設定だけ反映.bat'
    }
} else {
    Show '.env' $false 'なし' "docs\サーバー配置手順.md の「.env を作る」で $ENV_FILE を作る"
}

Write-Host ''
Write-Host '=== 3. Apache・PHP 8.5 の FastCGI・ポート・ファイアウォール ===' -ForegroundColor Cyan
Show 'httpd.exe' (Test-Path $HTTPD) $HTTPD 'server.config.ps1 の $APACHE_ROOT を直す'
foreach ($m in 'mod_proxy.so', 'mod_proxy_fcgi.so', 'mod_rewrite.so') {
    $so = Join-Path $APACHE_ROOT "modules\$m"
    Show $m (Test-Path $so) $so 'Apache 2.4 に標準で入っているもの。無ければ版を確かめる'
}
Show 'php-cgi.exe（PHP 8.5）' (Test-Path $PHP_CGI) $PHP_CGI 'PHP 8.5 の NTS の ZIP を展開する'
$task = Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
Show "タスク $TASK_NAME（FastCGI）" ($null -ne $task) $(if ($task) { "$($task.State)" } else { 'なし' }) '1_設定用\常駐登録.bat（管理者で実行）'
$fc = Get-NetTCPConnection -LocalPort $FCGI_PORT -State Listen -ErrorAction SilentlyContinue
$fcp = if ($fc) { (Get-Process -Id $fc[0].OwningProcess -ErrorAction SilentlyContinue).Path } else { '' }
Show "FastCGI 127.0.0.1:$FCGI_PORT" ($fc -and (Test-Path $PHP_CGI) -and $fcp -eq (Resolve-Path $PHP_CGI).Path) $(if (-not $fc) { '動いていない' } else { $fcp }) '1_設定用\常駐登録.bat（管理者で実行）'
Show 'Web 版の設定ファイル' (Test-Path $ACT_CONF) $ACT_CONF '1_設定用\Apache設定.bat（管理者で実行）'
$inc = (Test-Path $HTTPD_CONF) -and ((Get-Content $HTTPD_CONF) | Where-Object { $_.Trim() -eq $ACT_INCLUDE })
Show 'httpd.conf の Include' ([bool]$inc) $(if ($inc) { 'あり' } else { 'なし' }) '1_設定用\Apache設定.bat（管理者で実行）'
$used = Get-NetTCPConnection -LocalPort $PORT -State Listen -ErrorAction SilentlyContinue
$pn = if ($used) { (Get-Process -Id $used[0].OwningProcess -ErrorAction SilentlyContinue).ProcessName } else { '' }
Show "ポート $PORT" ($pn -eq 'httpd') $(if (-not $used) { '開いていない' } elseif ($pn -eq 'httpd') { 'Apache が待ち受け中' } else { "別のソフトが使用中（$pn）" }) '1_設定用\Apache設定.bat のあと Apache を再起動する'
# 動いている Apache が、いまの Web 版の設定（新しい公開フォルダ）を読んでいるか。設定を書き換えた後に再起動していなければ「まだ」
# 2026-12-03 置き場所を移したとき、Apache を再起動しないまま「すべて OK」と出た件の直し
$pend = Test-ApacheRestartPending
$pendMsg = if ($pend -eq $true) { 'まだ（設定を書き換えた後に再起動していない）' } elseif ($pend -eq $false) { '済み（今の設定で動いている）' } else { '分からない（管理者として実行すると確かめられます）' }
Show 'Apache の再起動' ($pend -ne $true) $pendMsg '1_設定用\Apache設定.bat（管理者で実行）→「Apache を再起動しますか？」に y'
$fw = Get-NetFirewallPortFilter -Protocol TCP -ErrorAction SilentlyContinue | Where-Object { $_.LocalPort -eq "$PORT" } | Get-NetFirewallRule -ErrorAction SilentlyContinue | Where-Object { $_.Direction -eq 'Inbound' -and $_.Enabled -eq 'True' -and $_.Action -eq 'Allow' }
Show "受信規則（$PORT）" ($null -ne $fw) $(if ($fw) { ($fw | Select-Object -First 1).DisplayName } else { 'なし' }) 'docs の 4章（ファイアウォール）'
Write-Host ''
# WordPress（/wp/。現行 Web予約の公開ページの写し）。2026-12-09 ふるやさん決定：最新版にしてそのまま NASB に載せる
#   載せていなければ「まだ」と出すだけ（要確認にしない）。載せていれば、既存の DB（wpdb）を見ていないか・メールの止めがあるかを見る
Write-Host '=== 3-2. WordPress（/wp/） ===' -ForegroundColor Cyan
$wpCfg = Join-Path $WP_DIR 'wp-config.php'
if (-not (Test-Path $wpCfg)) {
    Show 'WordPress' $true 'まだ（載せるときは 1_設定用\WordPressを載せる.bat）' ''
} else {
    $wpLines = Get-Content $wpCfg -Encoding UTF8
    $wpDb = ($wpLines | Where-Object { $_ -match "define\(\s*'DB_NAME'\s*,\s*'([^']*)'" } | Select-Object -First 1) -replace "^.*'DB_NAME'\s*,\s*'([^']*)'.*$", '$1'
    $wpPre = ($wpLines | Where-Object { $_ -match "^\s*\`$table_prefix\s*=\s*'([^']*)'" } | Select-Object -First 1) -replace "^.*=\s*'([^']*)'.*$", '$1'
    # 2026-12-09 ふるやさん決定：A＝wpdb の中の actwp_ の表（wpadmin）／B＝別の DB act_wp の wp_ の表。wpdb の wp_（今のサイトの表）は NG
    $wpOk = ($wpDb -eq 'wpdb' -and $wpPre -ceq 'actwp_') -or ($wpDb -ne '' -and $wpDb -ne 'wpdb' -and $wpPre -ceq 'wp_')
    Show 'WordPress の DB' $wpOk "$wpDb の $wpPre の表" 'wpdb なら接頭辞 actwp_、別の DB なら wp_ にする（今のサイトの wpdb の wp_ の表は使わない）。1_設定用\WordPressを載せる.bat をやり直す'
    $mu = Test-Path (Join-Path $WP_DIR 'wp-content\mu-plugins\act-nasb-test.php')
    Show 'WordPress メールの止め' $mu $(if ($mu) { 'あり（mu-plugins\act-nasb-test.php）' } else { 'なし（メールが送られる）' }) '1_設定用\WordPressを載せる.bat をやり直す'
    if (Test-Path $PHP) {
        $my = (& $PHP -r "echo extension_loaded('mysqli') ? 1 : 0;") -eq '1'
        Show 'WordPress PHP の mysqli' $my $(if ($my) { '有効' } else { '無効' }) "$(Split-Path $PHP)\php.ini の ;extension=mysqli の ; を消し、2_困ったとき\設定だけ反映.bat"
    }
    $al = (Test-Path $ACT_CONF) -and ((Get-Content $ACT_CONF) -match '^\s*Alias /wp ')
    Show 'WordPress Apache の /wp/' ([bool]$al) $(if ($al) { 'あり' } else { 'なし' }) '1_設定用\Apache設定.bat（管理者で実行）→ 再起動に y'
    if ($al) {
        # 2026-12-10：NASB の中から http://127.0.0.1:8081/wp/ を開くと Timeout になった（別の PC からは即表示・エラーログに記録なし）。
        #   127.0.0.1 ではなく WordPress 自身の住所（DB の siteurl → 無ければ server.config.ps1 の $WP_URL）で開く。
        #   リダイレクトは追わず、200・301・302 を OK にする。待つのは 20 秒まで
        $wpUrl = ''
        $phar = Join-Path $WP_PKG_DIR 'wp-cli.phar'
        if ((Test-Path $PHP) -and (Test-Path $phar)) {
            $o = @(& $PHP $phar "--path=$WP_DIR" '--skip-plugins' '--skip-themes' 'option' 'get' 'siteurl' 2>$null)
            if ($LASTEXITCODE -eq 0) { $wpUrl = (($o | ForEach-Object { "$_" }) | Where-Object { $_ -match '^https?://' } | Select-Object -Last 1) }
        }
        $wpFrom = 'WordPress の siteurl'
        if (-not $wpUrl) { $wpUrl = $WP_URL; $wpFrom = 'server.config.ps1 の $WP_URL' }
        $wpUrl = ([string]$wpUrl).Trim().TrimEnd('/') + '/'
        $wst = (Get-SiteStatus @($wpUrl) 20)[$wpUrl]
        $wOk = $wst -in @('200', '301', '302')
        $wHint = if ($wst -match 'Timeout') {
            "20 秒待っても返事がありませんでした。別の PC のブラウザで $wpUrl が開けるなら問題ありません（このサーバーの中から自分の住所を開くと遅いことがあります）。開けないときは $APACHE_ROOT\logs\act-kikan-error.log を確かめる"
        } else { "別の PC のブラウザで $wpUrl を開いて確かめる。開けないときは $APACHE_ROOT\logs\act-kikan-error.log を確かめる" }
        Show 'WordPress の応答' $wOk "$wst（$wpUrl。$wpFrom）" $wHint
    }
}

Write-Host ''
Write-Host '=== 4. 配信している版 ===' -ForegroundColor Cyan
$cur = $null
if (Test-Path $CURRENT) { $cur = (Get-Item $CURRENT).Target; if ($cur -is [array]) { $cur = $cur[0] } }
Show 'current' ($null -ne $cur) $(if ($cur) { Split-Path $cur -Leaf } else { 'なし' }) 'サーバー更新.bat を実行する'
if ($cur -and (Test-Path $PHP)) {
    Push-Location (Join-Path $CURRENT 'kikan\api')
    if ($DB_READY) { & $PHP artisan kikan:server-check } else { & $PHP artisan kikan:server-check --no-db }
    if ($LASTEXITCODE -ne 0) { $ng++ }
    Pop-Location
}

if ($pend -eq $true) { Write-ApacheRestartWarning }
Write-Host ''
if ($ng -eq 0) { Write-Host 'すべて OK です。' -ForegroundColor Green }
else { Write-Host "要確認が $ng 件あります。上の → の通りに直してから、もう一度実行してください。" -ForegroundColor Yellow }
