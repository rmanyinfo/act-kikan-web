# ============================================================
#  WordPress（/wp/）の道具で共通に使う関数（server.config.ps1・common.ps1 の後に読み込む）
#    scripts\wp_setup.ps1（1_設定用\WordPressを載せる.bat）・scripts\wp_db_reload.ps1（2_困ったとき\WordPressDB入れ直し.bat）から使う。
#
#  MySQL の root のパスワードは、画面で入力したものを、子プロセス（mysql.exe）に渡す間だけ一時ファイル（%TEMP%）に置き、
#  終わったら必ず消す（コマンドの引数・ログ・このフォルダには残さない）。
#  2026-12-09 ふるやさん決定：WordPress は作り直さず、最新版にしてそのまま NASB に載せる（本番には上げない）
# ============================================================

# MySQL の道具（mysql.exe）がある bin を探す。NASB は MySQL Server 8.0（C:\Program Files\MySQL\MySQL Server 8.0）
function Find-MySqlBin([string]$given = '') {
    $cands = @($given, 'C:\Program Files\MySQL\MySQL Server 8.0\bin', 'C:\Program Files\MySQL\MySQL Server 8.4\bin') | Where-Object { $_ }
    foreach ($c in $cands) { if (Test-Path (Join-Path $c 'mysql.exe')) { return $c } }
    return $null
}

# root で繋ぐための一時ファイル（[client] の user・password）を作り、そのパスを返す。使い終わったら Remove-MyCnf で消す
function New-MyCnf([string]$user, [Security.SecureString]$sec, [string]$dbHost, [int]$port) {
    $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
    try { $pw = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
    # オプションファイルの書き方：値は " で囲み、\ と " は \ を付ける
    $q = $pw.Replace('\', '\\').Replace('"', '\"')
    $path = Join-Path $env:TEMP ("actwp_{0}.cnf" -f [Guid]::NewGuid().ToString('N'))
    $text = "[client]`r`nuser=$user`r`npassword=`"$q`"`r`nhost=$dbHost`r`nport=$port`r`ndefault-character-set=utf8mb4`r`n"
    [IO.File]::WriteAllText($path, $text, (New-Object Text.UTF8Encoding($false)))
    return $path
}
function Remove-MyCnf([string]$path) { if ($path -and (Test-Path $path)) { Remove-Item $path -Force -ErrorAction SilentlyContinue } }

# SQL を 1 つ動かして、結果（タブ区切り・見出しなし）を返す。失敗したら止める
function Invoke-MySql([string]$mysql, [string]$cnf, [string]$sql, [string]$db = '') {
    $a = @("--defaults-extra-file=$cnf", '-N', '-B', '-e', $sql)
    if ($db) { $a += $db }
    $global:LASTEXITCODE = 0
    # 警告（標準エラー）が出ても止まらないように、この中だけ Continue（成否は終了コードで見る）
    $ErrorActionPreference = "Continue"
    $out = @(& $mysql @a 2>&1)
    if ($LASTEXITCODE -ne 0) { Fail "MySQL のコマンドが失敗しました：$(($out | ForEach-Object { "$_" }) -join ' ')" }
    return (($out | ForEach-Object { "$_" }) -join "`n").Trim()
}

# SQL ファイルを流す（ダンプの取り込み・ユーザーの作成。パスワードの入った SQL をコマンドの引数に出さないため）
function Invoke-MySqlFile([string]$mysql, [string]$cnf, [string]$file, [string]$db = '') {
    $f = $file -replace '\\', '/'
    $a = @("--defaults-extra-file=$cnf", '-e', "source $f")
    if ($db) { $a += $db }
    $global:LASTEXITCODE = 0
    # 警告（標準エラー）が出ても止まらないように、この中だけ Continue（成否は終了コードで見る）
    $ErrorActionPreference = "Continue"
    $out = @(& $mysql @a 2>&1)
    if ($LASTEXITCODE -ne 0) { Fail "SQL ファイルの取り込みが失敗しました（$(Split-Path $file -Leaf)）：$(($out | ForEach-Object { "$_" }) -join ' ')" }
}

# wp-config.php から DB の設定（DB_NAME・DB_USER・DB_PASSWORD・DB_HOST）を読む。値は画面に出さない
function Read-WpConfig([string]$path) {
    $cfg = @{}
    foreach ($l in (Get-Content $path -Encoding UTF8)) {
        if ($l -match "^\s*define\(\s*'(DB_NAME|DB_USER|DB_PASSWORD|DB_HOST)'\s*,\s*'([^']*)'\s*\)") { $cfg[$Matches[1]] = $Matches[2] }
    }
    return $cfg
}

# 英数字だけの乱数の文字列（DB のパスワード・wp-config.php の鍵）。暗号用の乱数（RNGCryptoServiceProvider）を使う
function New-RandomText([int]$len, [string]$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789') {
    $rng = New-Object Security.Cryptography.RNGCryptoServiceProvider
    $buf = New-Object byte[] ($len * 2)
    $rng.GetBytes($buf)
    $sb = New-Object Text.StringBuilder
    for ($i = 0; $sb.Length -lt $len; $i++) {
        if ($i -ge $buf.Length) { $rng.GetBytes($buf); $i = 0 }
        # 偏りが出ないよう、文字数の倍数に入る値だけ使う
        if ($buf[$i] -lt (256 - (256 % $chars.Length))) { [void]$sb.Append($chars[$buf[$i] % $chars.Length]) }
    }
    return $sb.ToString()
}

# WP-CLI（wp-cli.phar）を Web 版の PHP 8.5 で動かす。プラグイン・テーマは読まない（DB の置き換えだけなので、古いプラグインのエラーで止まらないように）
function Invoke-WpCli([string]$php, [string]$phar, [string]$wpDir, [string[]]$wpArgs, [switch]$WithPlugins) {
    $a = @($phar, "--path=$wpDir")
    if (-not $WithPlugins) { $a += @('--skip-plugins', '--skip-themes') }
    $a += $wpArgs
    $global:LASTEXITCODE = 0
    # 警告（標準エラー）が出ても止まらないように、この中だけ Continue（成否は終了コードで見る）
    $ErrorActionPreference = "Continue"
    $out = @(& $php @a 2>&1)
    $text = (($out | ForEach-Object { "$_" }) -join "`n").Trim()
    if ($LASTEXITCODE -ne 0) { Fail "WP-CLI（wp $($wpArgs -join ' ')）が失敗しました：$text" }
    return $text
}
