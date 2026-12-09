# ============================================================
#  WordPress（/wp/）の DB（act_wp）を、現行の WordPress の DB から作り直す
#    2_困ったとき\WordPressDB入れ直し.bat から呼ぶ。1_設定用\WordPressを載せる.bat（wp_setup.ps1）の中からも呼ぶ。
#
#    1. 確認：wp_site\wp-config.php（DB 名・ユーザー・パスワード）・mysql.exe・WP-CLI・PHP の mysqli
#    2. 入れるもの：1＝今の wpdb から写しを取る（mysqldump。wpdb は読むだけ）／2＝ダンプのファイル（C:\act-kikan-dump\wp_*.sql）
#       ダンプに USE・CREATE DATABASE・DROP DATABASE があれば止める（別の DB に入ってしまうのを防ぐ）
#    3. 今の act_wp にテーブルがあれば、消さずに act_wp_old_<日時> へ移して残す（DB 名を入力したときだけ進む）
#    4. act_wp・専用ユーザー act_wp を作り（あれば使う）、パスワードを wp-config.php と同じにして、act_wp にだけ権限を付ける
#    5. ダンプを act_wp に入れる
#    6. WP-CLI で：URL を置き換える（https://localhost/wp → http://192.168.12.12:8081/wp。シリアライズされた値も正しく直る）・
#       現行のフォルダ（C:\Apache24\htdocs_ssl\wp）を指す値を wp_site に置き換える・DB を 7.x の形に更新（core update-db）・
#       検索エンジンに載せない・パーマリンクの作り直し・一時データ（transient）の削除
#
#  既存のサイト（htdocs_ssl\wp）が使っている DB（wpdb）には書かない（読むだけ）。MySQL の再起動もしない。
#  root のパスワードは画面で入力するだけ（ファイル・コマンドの引数・ログには残さない。wp_common.ps1 の New-MyCnf）。
#  2026-12-09 ふるやさん決定：WordPress は作り直さず、最新版にしてそのまま NASB に載せる（本番には上げない）
# ============================================================
param(
    [string]$Dump = '',                              # ダンプのファイル（省略すると画面で選ぶ）
    [switch]$FromWpdb,                               # 聞かずに、今の wpdb から写しを取って入れる
    [string]$SourceDb = 'wpdb',                      # 現行の WordPress の DB（読むだけ）
    [string]$SiteUrl = '',                           # この写しの URL（省略すると画面で聞く。既定 http://192.168.12.12:8081/wp）
    [string]$OldPath = 'C:\Apache24\htdocs_ssl\wp',  # 現行の WordPress のフォルダ（DB の中のこのパスを wp_site に置き換える）
    [string]$MysqlBin = '',                          # mysql.exe のある bin（省略すると探す）
    [string]$MysqlHost = '127.0.0.1',
    [int]$MysqlPort = 3306,
    [string]$DumpDir = 'C:\act-kikan-dump',          # ダンプの置き場所（Web の公開フォルダ C:\Apache24 の外）
    [string]$Who = '',                               # 記録用の名前（wp_setup.ps1 から渡す）
    [Security.SecureString]$RootPassword = $null     # MySQL の root のパスワード（wp_setup.ps1 から渡す。省略すると画面で聞く）
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"
. "$PSScriptRoot\wp_common.ps1"

Step 'WordPress の DB の入れ直し 1. 確認'
$wpConfig = Join-Path $WP_DIR 'wp-config.php'
if (-not (Test-Path $wpConfig)) { Fail "WordPress がまだ置かれていません（$wpConfig）。先に 1_設定用\WordPressを載せる.bat を実行してください" }
$cfg = Read-WpConfig $wpConfig
$Db = $cfg['DB_NAME']; $DbUser = $cfg['DB_USER']; $DbPass = $cfg['DB_PASSWORD']
if (-not $Db -or -not $DbUser -or -not $DbPass) { Fail "wp-config.php に DB_NAME・DB_USER・DB_PASSWORD がありません（$wpConfig）" }
if ($Db -notmatch '^[a-z0-9_]+$' -or $DbUser -notmatch '^[a-z0-9_]+$' -or $SourceDb -notmatch '^[a-z0-9_]+$') { Fail 'DB 名・ユーザー名は英小文字・数字・_ だけにしてください' }
# 既存のサイトの DB には絶対に入れない
if ($Db -eq $SourceDb -or $Db -eq 'wpdb') { Fail "wp-config.php の DB_NAME が既存のサイトの DB（$Db）になっています。この写し専用の DB（act_wp）にしてください" }
$bin = Find-MySqlBin $MysqlBin
if (-not $bin) { Fail 'MySQL の bin（mysql.exe）が見つかりません。-MysqlBin で指定してください' }
$mysql = Join-Path $bin 'mysql.exe'
$mysqldump = Join-Path $bin 'mysqldump.exe'
$phar = Join-Path $WP_PKG_DIR 'wp-cli.phar'
if (-not (Test-Path $phar)) { Fail "WP-CLI（wp-cli.phar）がありません：$phar（作業\WordPress_NASB用 の中身を $WP_PKG_DIR に写す）" }
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP" }
if ((& $PHP -r "echo extension_loaded('mysqli') ? 1 : 0;") -ne '1') { Fail "PHP の mysqli が無効です。1_設定用\WordPressを載せる.bat で有効にするか、$(Split-Path $PHP)\php.ini の ;extension=mysqli の ; を消してください" }
Write-Host "作り直す DB：$Db（ユーザー $DbUser。既存のサイトの $SourceDb には書きません）"
Write-Host "MySQL　　　：$bin（${MysqlHost}:$MysqlPort）"
Write-Host "WordPress　：$WP_DIR"

Step '2. 入れるもの'
if (-not (Test-Path $DumpDir)) { New-Item -ItemType Directory $DumpDir | Out-Null }
$useWpdb = [bool]$FromWpdb
if (-not $Dump -and -not $useWpdb) {
    $file = Get-ChildItem $DumpDir -Filter 'wp_*.sql' -ErrorAction SilentlyContinue | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    Write-Host "  1 = 今の $SourceDb から写しを取って入れる（$SourceDb は読むだけ。おすすめ）"
    if ($file) { Write-Host "  2 = ファイル $($file.FullName)（$($file.LastWriteTime.ToString('yyyy-MM-dd HH:mm'))）" }
    $ans = ([string](Read-Host '番号を入力してください（Enter で 1）')).Trim()
    if ($ans -eq '' -or $ans -eq '1' -or $ans -eq '１') { $useWpdb = $true }
    elseif (($ans -eq '2' -or $ans -eq '２') -and $file) { $Dump = $file.FullName }
    else { Write-Host 'やめました（何も変えていません）。'; exit 0 }
}
if (-not $SiteUrl) {
    $def = 'http://192.168.12.12:8081/wp'
    $SiteUrl = ([string](Read-Host "この写しの URL（Enter で $def）")).Trim()
    if (-not $SiteUrl) { $SiteUrl = $def }
}
$SiteUrl = $SiteUrl.TrimEnd('/')
if ($SiteUrl -notmatch '^https?://[^/]+/wp$') { Fail "URL は http://（IP）:8081/wp の形にしてください（入力：$SiteUrl）" }
if (-not $Who) { $Who = Read-Host '記録用に、あなたの名前を入力してください' }
if (-not $RootPassword) { $RootPassword = Read-Host 'MySQL の管理ユーザー（root）のパスワード' -AsSecureString }

$cnf = ''
$tmpSql = ''
try {
    $cnf = New-MyCnf 'root' $RootPassword $MysqlHost $MysqlPort
    $ver = Invoke-MySql $mysql $cnf 'select version()'
    Write-Host "MySQL に繋がりました（$ver）"

    if ($useWpdb) {
        if ((Invoke-MySql $mysql $cnf "select count(*) from information_schema.schemata where schema_name = '$SourceDb'") -ne '1') { Fail "現行の DB（$SourceDb）がありません" }
        $Dump = Join-Path $DumpDir ('wp_{0}_{1}.sql' -f $SourceDb, (Get-Date -Format 'yyyyMMdd_HHmmss'))
        Write-Host "現行の $SourceDb の写しを取ります（読むだけ）：$Dump"
        # --single-transaction：InnoDB を止めずに一貫した写しを取る（既存のサイトは動いたまま）。--databases は付けない（USE が入らないように）
        $a = @("--defaults-extra-file=$cnf", '--single-transaction', '--skip-lock-tables', '--no-tablespaces', "--result-file=$Dump", $SourceDb)
        # MySQL 8 の mysqldump は GTID の行を入れることがあるので外す（MariaDB の mysqldump には無いオプション）
        if ((& $mysqldump --help | Out-String) -match 'set-gtid-purged') { $a = @($a[0], '--set-gtid-purged=OFF') + $a[1..($a.Count - 1)] }
        $global:LASTEXITCODE = 0
        $ErrorActionPreference = 'Continue'
        $o = @(& $mysqldump @a 2>&1)
        $ErrorActionPreference = 'Stop'
        if ($LASTEXITCODE -ne 0) { Fail "写しが取れませんでした：$(($o | ForEach-Object { "$_" }) -join ' ')" }
    }
    if (-not (Test-Path $Dump)) { Fail "ダンプがありません：$Dump" }
    # 別の DB に入ってしまう行（USE・CREATE/DROP DATABASE）があれば止める。WordPress のダンプか（wp_options があるか）も見る
    $bad = Select-String -Path $Dump -Pattern '^\s*(USE\s|CREATE\s+DATABASE|DROP\s+DATABASE)' -CaseSensitive:$false | Select-Object -First 1
    if ($bad) { Fail "ダンプに別の DB を指す行があります（$($bad.LineNumber) 行目）。--databases を付けずに取ったダンプを使ってください" }
    if (-not (Select-String -Path $Dump -Pattern 'CREATE TABLE `wp_options`' -SimpleMatch -Quiet)) { Fail 'WordPress のダンプではありません（wp_options がありません）' }
    Write-Host "ダンプ：$Dump（$([math]::Round((Get-Item $Dump).Length / 1MB, 1)) MB）"

    Step '3. 今の DB を残す'
    $exists = (Invoke-MySql $mysql $cnf "select count(*) from information_schema.schemata where schema_name = '$Db'") -eq '1'
    $old = ''
    $tables = @()
    if ($exists) { $tables = @((Invoke-MySql $mysql $cnf "select table_name from information_schema.tables where table_schema = '$Db'") -split "`n" | Where-Object { $_ }) }
    if ($tables.Count -gt 0) {
        $old = '{0}_old_{1}' -f $Db, (Get-Date -Format 'yyyyMMdd_HHmmss')
        Write-Host "今の $Db（テーブル $($tables.Count) 個）は消さずに「$old」に移して残します。" -ForegroundColor Yellow
        $ans = Read-Host "作り直すなら、DB 名（$Db）を入力してください"
        if ($ans -ne $Db) { Write-Host 'やめました（何も変えていません）。'; exit 0 }
        Invoke-MySql $mysql $cnf "create database ``$old`` character set utf8mb4 collate utf8mb4_unicode_ci" | Out-Null
        # RENAME TABLE はテーブルを別の DB へ移すだけ（中身はそのまま。すぐ終わる）
        $pairs = ($tables | ForEach-Object { "``$Db``.``$_`` to ``$old``.``$_``" }) -join ', '
        Invoke-MySql $mysql $cnf "rename table $pairs" | Out-Null
        Write-Host "残しました：$old"
    } elseif (-not $exists) {
        if (-not (Confirm-Yes "$Db を新しく作ります。よろしいですか？（y で実行）")) { Write-Host 'やめました（何も変えていません）。'; exit 0 }
    }

    Step '4. DB とユーザー'
    # パスワードの入った SQL はコマンドの引数に出さず、一時ファイルにして流す（終わったら消す）
    $tmpSql = Join-Path $env:TEMP ("actwp_{0}.sql" -f [Guid]::NewGuid().ToString('N'))
    $sql = @(
        "create database if not exists ``$Db`` character set utf8mb4 collate utf8mb4_unicode_ci;"
        # PHP が 127.0.0.1 で繋いだとき、MySQL から見た接続元が localhost か 127.0.0.1 かは設定で変わるので、両方作る
        "create user if not exists '$DbUser'@'localhost' identified by '$DbPass';"
        "create user if not exists '$DbUser'@'127.0.0.1' identified by '$DbPass';"
        "alter user '$DbUser'@'localhost' identified by '$DbPass';"
        "alter user '$DbUser'@'127.0.0.1' identified by '$DbPass';"
        # この写しの DB にだけ権限を付ける（wpdb など、ほかの DB は見えない）
        "grant all privileges on ``$Db``.* to '$DbUser'@'localhost';"
        "grant all privileges on ``$Db``.* to '$DbUser'@'127.0.0.1';"
    ) -join "`r`n"
    [IO.File]::WriteAllText($tmpSql, $sql, (New-Object Text.UTF8Encoding($false)))
    Invoke-MySqlFile $mysql $cnf $tmpSql
    Remove-Item $tmpSql -Force; $tmpSql = ''
    Write-Host "DB $Db・ユーザー $DbUser（パスワードは wp-config.php と同じ。画面には出しません）"

    Step '5. ダンプを入れる'
    Invoke-MySqlFile $mysql $cnf $Dump $Db
    $n = Invoke-MySql $mysql $cnf "select count(*) from information_schema.tables where table_schema = '$Db'"
    Write-Host "入れました（テーブル $n 個）"

    Step '6. URL・フォルダの置き換えと、DB の更新（WP-CLI）'
    $from = Invoke-WpCli $PHP $phar $WP_DIR @('option', 'get', 'siteurl')
    $from = ($from -split "`n" | Select-Object -Last 1).Trim().TrimEnd('/')
    Write-Host "  元の URL：$from → $SiteUrl"
    # http と https の両方（本文に古い書き方が残っていることがある）。--all-tables-with-prefix で wp_ の表を全部
    $pairs = [ordered]@{}
    $pairs[$from] = $SiteUrl
    if ($from -like 'https://*') { $pairs['http://' + $from.Substring(8)] = $SiteUrl }
    elseif ($from -like 'http://*') { $pairs['https://' + $from.Substring(7)] = $SiteUrl }
    # 現行のフォルダを指す値（UpdraftPlus・All-in-One WP Migration のバックアップの場所など）を、この写しのフォルダに
    $pairs[$OldPath] = $WP_DIR
    foreach ($k in $pairs.Keys) {
        if ($k -eq $pairs[$k]) { continue }
        $r = Invoke-WpCli $PHP $phar $WP_DIR @('search-replace', $k, $pairs[$k], '--all-tables-with-prefix', '--precise', '--report-changed-only', '--format=count')
        Write-Host ("  置き換え {0} 件：{1}" -f ($r -split "`n" | Select-Object -Last 1), $k)
    }
    $v = Invoke-WpCli $PHP $phar $WP_DIR @('core', 'update-db')
    Write-Host "  DB の更新：$(($v -split "`n" | Select-Object -Last 1))"
    # 検索エンジンに載せない（mu-plugin でも止めているが、DB の値も合わせる）
    Invoke-WpCli $PHP $phar $WP_DIR @('option', 'update', 'blog_public', '0') | Out-Null
    # パーマリンク（/wp/room_404 など）の規則を作り直す。.htaccess は wp_setup.ps1 が置いたものをそのまま使う
    Invoke-WpCli $PHP $phar $WP_DIR @('rewrite', 'flush') | Out-Null
    # 前の場所で取った更新の確認・外部の情報の一時データを消す（外へ取りに行かないので、古いまま残らないように）
    Invoke-WpCli $PHP $phar $WP_DIR @('transient', 'delete', '--all') | Out-Null
    $homeUrl = Invoke-WpCli $PHP $phar $WP_DIR @('option', 'get', 'home')
    $homeUrl = ($homeUrl -split "`n" | Select-Object -Last 1).Trim()
    if ($homeUrl.TrimEnd('/') -ne $SiteUrl) { Fail "置き換えた後の home が $homeUrl です（$SiteUrl のはず）" }

    $stamp = Get-Date -Format 'yyyy-MM-dd HH:mm'
    Add-Content -Path (Join-Path $BASE 'wp_db_reload.log') -Encoding UTF8 -Value ("{0}`t{1}`t{2}`t{3}`t{4}`told={5}`turl={6}" -f $stamp, $Who, $env:COMPUTERNAME, $Db, (Split-Path $Dump -Leaf), $old, $SiteUrl)
    Write-Host ''
    Write-Host "入れ直しました：$Db（URL $SiteUrl）" -ForegroundColor Green
    if ($old) { Write-Host "前のテーブルは $old に残っています（要らなくなったら、確かめてから手で消す）。" }
    Write-Host 'Apache・PHP の再起動は要りません。ブラウザで開き直してください。'
} finally {
    Remove-MyCnf $cnf
    if ($tmpSql -and (Test-Path $tmpSql)) { Remove-Item $tmpSql -Force -ErrorAction SilentlyContinue }
}
