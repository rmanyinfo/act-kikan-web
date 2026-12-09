# ============================================================
#  WordPress（現行 Web予約の公開ページ）を、Web 版と同じ 8081 の /wp/ に載せる（社内テストサーバー NASB だけ。本番には上げない）
#    1_設定用\WordPressを載せる.bat から呼ぶ。管理者で実行する（Apache の設定・php.ini を変えるため）。
#
#    1. 確認：WordPress の zip・wp-cli.phar（C:\act-kikan-dump\wordpress）・現行の wp-content（C:\Apache24\htdocs_ssl\wp。読むだけ）
#       DB の入れ方を選ぶ（2026-12-09 ふるやさん決定：root のパスワードが分からないので A を既定にする）
#         A（既定）. wpdb の中に actwp_ の表で入れる：今のサイトと同じユーザー wpadmin（wpdb にだけ権限がある）で繋ぐ。root は要らない。
#                    今のサイトの wp_ の表は読むだけ。wpadmin のパスワードはここで入力（Enter で今のサイトの wp-config.php と同じもの）し、
#                    その場で繋がるか確かめる。パスワードが平文で残るのは wp_site\wp-config.php だけ
#         B. root で別の DB act_wp を作る（root のパスワードが要る）
#    2. PHP 8.5（Web 版専用 htdocs_kikan\php）の mysqli を有効にする（php.ini は php.ini.bak_<日時> に控える）
#    3. ファイルを置く：htdocs_kikan\wp_site（リリースの外なので、サーバー更新では消えない）
#         本体 … zip の最新版（7.x 日本語版）
#         wp-content … 現行の htdocs_ssl\wp\wp-content を写す（テーマ act・プラグイン・uploads。バックアップのフォルダは写さない）
#                       現行のフォルダが無いときだけ、zip（wp-content_*.zip。ふるやさんの PC の写し）から
#         wp-config.php … A：DB wpdb・wpadmin・接頭辞 actwp_／B：DB act_wp・専用ユーザー・接頭辞 wp_。乱数の鍵。
#                          メール・自動更新・外部への通信・WP-Cron を止める
#         mu-plugins\act-nasb-test.php … メールを送らない・自動更新しない・外へ知らせない（外せないプラグイン）
#         .htaccess（/wp/ のパーマリンク）・.user.ini（現行の php_value と同じ値）
#       前の wp_site があれば、消さずに wp_site_old_<日時> に名前を変えて残す
#    4. DB：scripts\wp_db_reload.ps1（2_困ったとき\WordPressDB入れ直し.bat と同じ）で、wpdb の wp_ の表の写しを
#       A は wpdb の actwp_ の表に・B は act_wp に入れて URL を置き換える
#    5. PHP 8.5 の FastCGI（タスク）を起動し直す（mysqli を読み込むため。Web 版も数秒止まる。Apache は再起動しない）
#    6. Apache に /wp/ を足す：1_設定用\Apache設定.bat と同じ（scripts\apache_setup.ps1）。
#       httpd.conf・conf\extra を控え → httpd-act-kikan.conf を作り直す（/wp/ の Alias が入る）→ httpd -t →
#       「Apache を再起動しますか？」→ y で再起動（既存のサイトも数秒止まる）→ 既存のサイトの応答を前後で比べる
#       もう /wp/ が入っていれば、ここは飛ばす（Apache を再起動しない）
#    7. /wp/・部屋のページ・ログイン画面の応答を確かめる
#
#  既存のサイト（80/443、htdocs_ssl・htdocs_kanri・htdocs_responsive）・既存の DB（wpdb）の wp_ の表・C:\php は変えない（読むだけ）。
#  2026-12-09 ふるやさん決定：WordPress は作り直さず、最新版にしてそのまま NASB に載せる（本番には上げない）
# ============================================================
param(
    [string]$SourceWp = 'C:\Apache24\htdocs_ssl\wp',  # 現行の WordPress（wp-content を写す。読むだけ）
    [string]$SiteUrl = '',                             # この写しの URL（省略すると画面で聞く。既定 http://192.168.12.12:8081/wp）
    [string]$MysqlBin = '',
    [string]$MysqlHost = '127.0.0.1',
    [int]$MysqlPort = 3306,
    [string]$Dump = '',                                # wp_db_reload.ps1 に渡す（省略すると画面で選ぶ）
    [ValidateSet('', 'wpdb', 'root')]
    [string]$Mode = '',                                # DB の入れ方：wpdb（A。wpdb に actwp_ の表）／root（B。act_wp）。省略すると画面で選ぶ
    [string]$SourceDb = 'wpdb',                        # 今のサイトの DB（wp_ の表は読むだけ）
    [string]$DumpDir = '',                             # wp_db_reload.ps1 に渡すダンプの置き場所（省略すると C:\act-kikan-dump）
    [switch]$SkipApache                                # Apache の設定をしない（ふるやさんの PC で試すとき）
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"
. "$PSScriptRoot\wp_common.ps1"
Add-Type -AssemblyName System.IO.Compression.FileSystem

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin -and -not $SkipApache) { Fail '管理者として実行してください（1_設定用\WordPressを載せる.bat を右クリック →「管理者として実行」）' }

Step '1. 確認'
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP" }
$tplDir = Join-Path $CURRENT 'deploy\server\wordpress'
if (-not (Test-Path (Join-Path $tplDir 'wp-config.php.template'))) { Fail "配信している版に WordPress のひな形がありません（$tplDir）。新しいリリース zip を入れて サーバー更新.bat を実行してください" }
$zip = Get-ChildItem $WP_PKG_DIR -Filter 'wordpress-*.zip' -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
if (-not $zip) { Fail "WordPress の zip（wordpress-*.zip）がありません：$WP_PKG_DIR（作業\WordPress_NASB用 の中身を写す）" }
if (-not (Test-Path (Join-Path $WP_PKG_DIR 'wp-cli.phar'))) { Fail "WP-CLI（wp-cli.phar）がありません：$WP_PKG_DIR" }
$srcContent = Join-Path $SourceWp 'wp-content'
$fallback = Get-ChildItem $WP_PKG_DIR -Filter 'wp-content_*.zip' -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
if (Test-Path (Join-Path $srcContent 'themes\act')) { $from = "現行のサイト $srcContent（読むだけ）" }
elseif ($fallback) { $srcContent = ''; $from = "$($fallback.Name)（現行のフォルダが無いため、ふるやさんの PC の写し）" }
else { Fail "現行の wp-content（$srcContent）が無く、代わりの wp-content_*.zip も $WP_PKG_DIR にありません" }
if (-not (Find-MySqlBin $MysqlBin)) { Fail 'MySQL の bin（mysql.exe）が見つかりません。-MysqlBin で指定してください' }
Write-Host "本体　　　：$($zip.Name)"
Write-Host "wp-content：$from"
Write-Host "置く場所　：$WP_DIR（/wp/）"

# DB の入れ方（A＝wpdb に actwp_ の表／B＝root で act_wp）
if (-not $Mode) {
    Write-Host ''
    Write-Host "DB の入れ方を選んでください："
    Write-Host "  1 = $SourceDb の中に actwp_ で始まる表で入れる（今のサイトと同じユーザー wpadmin。root は要らない。おすすめ）"
    Write-Host "      今のサイトの wp_ の表は読むだけ。やり直すときは actwp_ の表だけを入れ替える"
    Write-Host "  2 = root で別の DB act_wp を作って入れる（MySQL の root のパスワードが要る）"
    $ans = ([string](Read-Host '番号を入力してください（Enter で 1）')).Trim()
    if ($ans -eq '' -or $ans -eq '1' -or $ans -eq '１') { $Mode = 'wpdb' }
    elseif ($ans -eq '2' -or $ans -eq '２') { $Mode = 'root' }
    else { Write-Host 'やめました（何も変えていません）。'; exit 0 }
}
$rootPw = $null
if ($Mode -eq 'wpdb') {
    # 今のサイトの wp-config.php（読むだけ）から、ユーザー名・繋ぐ先・パスワードの既定を取る（画面には出さない）
    $cur = @{}
    $curCfg = Join-Path $SourceWp 'wp-config.php'
    if (Test-Path $curCfg) { $cur = Read-WpConfig $curCfg }
    $useCur = ($cur['DB_NAME'] -eq $SourceDb -and $cur['DB_USER'])
    $defUser = if ($useCur) { $cur['DB_USER'] } else { 'wpadmin' }
    $dbHostCfg = if ($useCur -and $cur['DB_HOST']) { $cur['DB_HOST'] } else { 'localhost' }
    $u = ([string](Read-Host "$SourceDb に繋ぐユーザー（Enter で $defUser）")).Trim()
    $wpUser = if ($u) { $u } else { $defUser }
    if ($wpUser -notmatch '^[A-Za-z0-9_]+$') { Fail 'ユーザー名は英数字・_ だけにしてください' }
    $msg = if ($useCur -and $wpUser -eq $cur['DB_USER'] -and $cur['DB_PASSWORD']) { "$wpUser のパスワード（Enter で今のサイトの wp-config.php と同じもの）" } else { "$wpUser のパスワード" }
    $sec = Read-Host $msg -AsSecureString
    $wpPass = ConvertFrom-Secure $sec
    if (-not $wpPass) {
        if ($useCur -and $wpUser -eq $cur['DB_USER'] -and $cur['DB_PASSWORD']) { $wpPass = $cur['DB_PASSWORD'] } else { Fail 'パスワードが空です' }
    }
    # その場で繋がるか・wpdb の wp_options が見えるかを確かめる（ファイルを置く前に）
    $h = $dbHostCfg; $p = $MysqlPort
    if ($h -match '^(.+):(\d+)$') { $h = $Matches[1]; $p = [int]$Matches[2] }
    $s2 = New-Object Security.SecureString
    foreach ($c in $wpPass.ToCharArray()) { $s2.AppendChar($c) }
    $tcnf = New-MyCnf $wpUser $s2 $h $p
    try {
        $mysqlExe = Join-Path (Find-MySqlBin $MysqlBin) 'mysql.exe'
        $global:LASTEXITCODE = 0
        $ErrorActionPreference = 'Continue'
        $o = @(& $mysqlExe "--defaults-extra-file=$tcnf" -N -B -e "select count(*) from information_schema.tables where table_schema = '$SourceDb' and table_name = 'wp_options'" 2>&1)
        $ErrorActionPreference = 'Stop'
        $txt = (($o | ForEach-Object { "$_" }) -join ' ').Trim()
        if ($LASTEXITCODE -ne 0) { Fail "$wpUser で MySQL に繋げませんでした（パスワード・ユーザー名を確かめてください。何も変えていません）：$txt" }
        if ($txt -ne '1') { Fail "$wpUser から $SourceDb の wp_options が見えません（何も変えていません）" }
    } finally { Remove-MyCnf $tcnf }
    Write-Host "$wpUser で $SourceDb に繋がりました"
    Write-Host "DB　　　　：$SourceDb の中に actwp_ の表で入れる（ユーザー $wpUser。今のサイトの wp_ の表は読むだけ）"
} else {
    Write-Host "DB　　　　：act_wp（新しく作る。既存のサイトの $SourceDb は読むだけ。root のパスワードが要る）"
}
if (-not (Confirm-Yes 'WordPress を載せますか？（y で実行）')) { Write-Host 'やめました（何も変えていません）。'; exit 0 }
$who = Read-Host '記録用に、あなたの名前を入力してください'
if ($Mode -eq 'root') { $rootPw = Read-Host 'MySQL の管理ユーザー（root）のパスワード' -AsSecureString }
$stamp = Get-Date -Format 'yyyyMMdd_HHmmss'

Step '2. PHP の mysqli'
$phpIni = Join-Path (Split-Path $PHP) 'php.ini'
$iniChanged = $false
if ((& $PHP -r "echo extension_loaded('mysqli') ? 1 : 0;") -eq '1') {
    Write-Host 'mysqli はもう有効です（php.ini は変えません）'
} else {
    if (-not (Test-Path $phpIni)) { Fail "php.ini がありません：$phpIni" }
    Copy-Item $phpIni "$phpIni.bak_$stamp"
    $ini = [IO.File]::ReadAllText($phpIni)
    # ;extension=mysqli（古い書き方 ;extension=php_mysqli.dll も）の ; を消す。行が無ければ最後に足す
    $re = '(?m)^[ \t]*;[ \t]*(extension[ \t]*=[ \t]*(php_)?mysqli(\.dll)?)[ \t]*$'
    if ($ini -match $re) { $ini = [regex]::Replace($ini, $re, '$1', 1) }
    else { $ini = $ini.TrimEnd() + "`r`n; 2026-12-09 WordPress（/wp/）のために足した`r`nextension=mysqli`r`n" }
    [IO.File]::WriteAllText($phpIni, $ini, (New-Object Text.UTF8Encoding($false)))
    if ((& $PHP -r "echo extension_loaded('mysqli') ? 1 : 0;") -ne '1') {
        Copy-Item "$phpIni.bak_$stamp" $phpIni -Force
        Fail "mysqli を有効にできませんでした（php.ini は控えから戻しました）。$(Split-Path $PHP)\ext\php_mysqli.dll があるか確かめてください"
    }
    $iniChanged = $true
    Write-Host "mysqli を有効にしました（控え：$phpIni.bak_$stamp）"
}

Step '3. ファイルを置く'
$tmp = Join-Path $BASE "_wp_tmp_$stamp"
New-Item -ItemType Directory $tmp | Out-Null
try {
    Write-Host "展開しています：$($zip.Name)"
    [IO.Compression.ZipFile]::ExtractToDirectory($zip.FullName, $tmp)
    $core = Join-Path $tmp 'wordpress'
    if (-not (Test-Path (Join-Path $core 'wp-includes\version.php'))) { Fail "zip の中に wordpress\wp-includes\version.php がありません（$($zip.Name)）" }
    # 本体の日本語の翻訳（wp-content\languages の直下）は、現行の古いもので上書きされないように取っておく
    $coreLang = Join-Path $tmp 'core_languages'
    New-Item -ItemType Directory $coreLang | Out-Null
    Get-ChildItem (Join-Path $core 'wp-content\languages') -File -ErrorAction SilentlyContinue | Copy-Item -Destination $coreLang

    if (Test-Path $WP_DIR) {
        $oldDir = "${WP_DIR}_old_$stamp"
        Rename-Item $WP_DIR (Split-Path $oldDir -Leaf)
        Write-Host "前の WordPress は消さずに残しました：$oldDir"
    }
    Move-Item $core $WP_DIR

    # 現行の wp-content を写す（読むだけ）。バックアップ（DB の写しが入っている）・キャッシュ・更新の作業用は写さない
    $xd = @('ai1wm-backups', 'updraft', 'cache', 'upgrade', 'upgrade-temp-backup', 'backups', 'backup-db')
    $dst = Join-Path $WP_DIR 'wp-content'
    if ($srcContent) {
        Write-Host "写しています：$srcContent → $dst"
        $global:LASTEXITCODE = 0
        robocopy $srcContent $dst /E /R:1 /W:1 /NFL /NDL /NP /NJH /XD @xd /XF debug.log | Out-Null
        if ($LASTEXITCODE -ge 8) { Fail "wp-content を写せませんでした（robocopy $LASTEXITCODE）" }
    } else {
        $fx = Join-Path $tmp 'wp-content_zip'
        [IO.Compression.ZipFile]::ExtractToDirectory($fallback.FullName, $fx)
        $inner = if (Test-Path (Join-Path $fx 'wp-content')) { Join-Path $fx 'wp-content' } else { $fx }
        $global:LASTEXITCODE = 0
        robocopy $inner $dst /E /R:1 /W:1 /NFL /NDL /NP /NJH /XD @xd /XF debug.log | Out-Null
        if ($LASTEXITCODE -ge 8) { Fail "wp-content を写せませんでした（robocopy $LASTEXITCODE）" }
    }
    # 本体の翻訳を最新版のものに戻す（プラグイン・テーマの翻訳 languages\plugins・themes は現行のまま）
    Get-ChildItem $coreLang -File | Copy-Item -Destination (Join-Path $dst 'languages') -Force
    if (-not (Test-Path (Join-Path $dst 'themes\act'))) { Fail "テーマ act がありません（$dst\themes\act）" }

    # NASB 用の止め（mu-plugin）
    $mu = Join-Path $dst 'mu-plugins'
    if (-not (Test-Path $mu)) { New-Item -ItemType Directory $mu | Out-Null }
    Copy-Item (Join-Path $tplDir 'mu-plugins\act-nasb-test.php') $mu -Force

    # .htaccess・.user.ini（ひな形のまま）
    Copy-Item (Join-Path $tplDir 'htaccess.template') (Join-Path $WP_DIR '.htaccess') -Force
    Copy-Item (Join-Path $tplDir 'user.ini.template') (Join-Path $WP_DIR '.user.ini') -Force

    # wp-config.php（DB のパスワード・鍵はこのサーバーで作る乱数。画面には出さない）
    $keyChars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!#$%&()*+,-./:;<=>?@[]^_{|}~'
    $text = [IO.File]::ReadAllText((Join-Path $tplDir 'wp-config.php.template'))
    $text = $text.Replace('{{DATE}}', (Get-Date -Format 'yyyy-MM-dd HH:mm'))
    for ($i = 1; $i -le 8; $i++) { $text = $text.Replace("{{KEY$i}}", (New-RandomText 64 $keyChars)) }
    if ($Mode -eq 'wpdb') {
        # A：今のサイトと同じ DB・ユーザー。表は actwp_（今のサイトの wp_ とは別）。パスワードは入力したもの（ここにだけ平文で残る）
        $text = $text.Replace('{{DB_NAME}}', $SourceDb).Replace('{{DB_USER}}', $wpUser).Replace('{{DB_HOST}}', $dbHostCfg).
            Replace('{{TABLE_PREFIX}}', 'actwp_').Replace('{{DB_PASSWORD}}', (ConvertTo-PhpSingleQuoted $wpPass))
    } else {
        # B：この写し専用の DB act_wp・ユーザー act_wp（パスワードは乱数）
        $text = $text.Replace('{{DB_NAME}}', 'act_wp').Replace('{{DB_USER}}', 'act_wp').Replace('{{DB_HOST}}', "${MysqlHost}:$MysqlPort").
            Replace('{{TABLE_PREFIX}}', 'wp_').Replace('{{DB_PASSWORD}}', (New-RandomText 32))
    }
    $wpPass = $null
    [IO.File]::WriteAllText((Join-Path $WP_DIR 'wp-config.php'), $text, (New-Object Text.UTF8Encoding($false)))
    $ver = (Select-String -Path (Join-Path $WP_DIR 'wp-includes\version.php') -Pattern "^\`$wp_version = '([^']+)'").Matches[0].Groups[1].Value
    Write-Host "置きました：WordPress $ver（$WP_DIR）"
} finally {
    if (Test-Path $tmp) { Remove-Item $tmp -Recurse -Force -ErrorAction SilentlyContinue }
}

Step '4. DB'
$a = @{ MysqlHost = $MysqlHost; MysqlPort = $MysqlPort; Who = $who; SourceDb = $SourceDb }
if ($rootPw) { $a.RootPassword = $rootPw }
if ($MysqlBin) { $a.MysqlBin = $MysqlBin }
if ($SiteUrl) { $a.SiteUrl = $SiteUrl }
if ($Dump) { $a.Dump = $Dump }
if ($DumpDir) { $a.DumpDir = $DumpDir }
$global:LASTEXITCODE = 0
& "$PSScriptRoot\wp_db_reload.ps1" @a
if ($LASTEXITCODE -ne 0) { Fail 'DB を入れられませんでした。上のメッセージを確かめ、2_困ったとき\WordPressDB入れ直し.bat でやり直してください（ファイルは置いたままです）' }
# 入れた URL（画面で入力したもの）を DB から読み直す。WordPress の表が無ければ、DB 入れ直しを途中でやめたということ
$homeUrl = Invoke-WpCli $PHP (Join-Path $WP_PKG_DIR 'wp-cli.phar') $WP_DIR @('option', 'get', 'home')
$SiteUrl = (($homeUrl -split "`n") | Select-Object -Last 1).Trim()

Step '5. PHP 8.5 の FastCGI'
if ($iniChanged) { Restart-Serve } else { Write-Host 'php.ini を変えていないので、起動し直しません' }

Step '6. Apache に /wp/ を足す'
if ($SkipApache) {
    Write-Host '飛ばしました（-SkipApache）'
} elseif ((Test-Path $ACT_CONF) -and ((Get-Content $ACT_CONF) -match '^\s*Alias /wp ')) {
    Write-Host "もう入っています（$ACT_CONF に /wp/ あり。Apache は再起動しません）"
} else {
    $global:LASTEXITCODE = 0
    & "$PSScriptRoot\apache_setup.ps1"
    if ($LASTEXITCODE -eq 2) { Write-Host 'Apache を再起動していないので、まだ /wp/ は開けません。1_設定用\Apache設定.bat（管理者で実行）で再起動してください。' -ForegroundColor Yellow }
    elseif ($LASTEXITCODE -ne 0) { Fail 'Apache の設定で止まりました。上のメッセージを確かめてください（戻すときは 2_困ったとき\Apache設定を戻す.bat）' }
}

Step '7. 応答の確認'
$base = ([string]$SiteUrl).TrimEnd('/')
$urls = @("$base/", "$base/room_404/", "$base/wp-login.php")
$st = Get-SiteStatus $urls
foreach ($u in $urls) {
    $ok = $st[$u] -eq '200'
    Write-Host ("  [{0}] {1} → {2}" -f $(if ($ok) { 'OK    ' } else { '要確認' }), $u, $st[$u]) -ForegroundColor $(if ($ok) { 'Gray' } else { 'Yellow' })
}
if (($urls | Where-Object { $st[$_] -ne '200' }).Count -gt 0) {
    Write-Host '  200 でないものは、ブラウザで開いて確かめてください（301 は WordPress が自分の URL に送り直しているだけのことがあります。' -ForegroundColor Yellow
    Write-Host "  開けないときは $APACHE_ROOT\logs\act-kikan-error.log と 初回確認.bat の「3-2. WordPress」）" -ForegroundColor Yellow
}
Write-Log "wp setup: WordPress $ver at $WP_DIR, url $base, by $who"
Write-Host ''
Write-Host "終わりました。別の PC のブラウザで $base/ を開いてください（管理画面は $base/wp-admin/。ID・パスワードは今のサイトと同じ）。" -ForegroundColor Green
