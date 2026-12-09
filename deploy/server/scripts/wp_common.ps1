# ============================================================
#  WordPress（/wp/）の道具で共通に使う関数（server.config.ps1・common.ps1 の後に読み込む）
#    scripts\wp_setup.ps1（1_設定用\WordPressを載せる.bat）・scripts\wp_db_reload.ps1（2_困ったとき\WordPressDB入れ直し.bat）から使う。
#
#  MySQL のパスワード（root、または wpadmin）は、画面で入力したものを、子プロセス（mysql.exe）に渡す間だけ一時ファイル（%TEMP%）に置き、
#  終わったら必ず消す（コマンドの引数・ログ・このフォルダには残さない）。
#  2026-12-09 ふるやさん決定：WordPress は作り直さず、最新版にしてそのまま NASB に載せる（本番には上げない）
# ============================================================

# MySQL の道具（mysql.exe）がある bin を探す。NASB は MySQL Server 8.0（C:\Program Files\MySQL\MySQL Server 8.0）
function Find-MySqlBin([string]$given = '') {
    $cands = @($given, 'C:\Program Files\MySQL\MySQL Server 8.0\bin', 'C:\Program Files\MySQL\MySQL Server 8.4\bin') | Where-Object { $_ }
    foreach ($c in $cands) { if (Test-Path (Join-Path $c 'mysql.exe')) { return $c } }
    return $null
}

# root（または wpadmin）で繋ぐための一時ファイル（[client] の user・password）を作り、そのパスを返す。使い終わったら Remove-MyCnf で消す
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

# wp-config.php から DB の設定（DB_NAME・DB_USER・DB_PASSWORD・DB_HOST）と表の接頭辞（TABLE_PREFIX）を読む。値は画面に出さない
#   ' でも " でも囲めるようにし、\' \" \\ を元の文字に戻す（パスワードに ' や \ が入っていても読めるように）
function Read-WpConfig([string]$path) {
    $cfg = @{}
    foreach ($l in (Get-Content $path -Encoding UTF8)) {
        if ($l -match "^\s*define\(\s*['`"](DB_NAME|DB_USER|DB_PASSWORD|DB_HOST)['`"]\s*,\s*(?:'((?:[^'\\]|\\.)*)'|`"((?:[^`"\\]|\\.)*)`")\s*\)") {
            $v = if ($Matches.ContainsKey(2)) { $Matches[2] } else { $Matches[3] }
            $cfg[$Matches[1]] = [regex]::Replace([string]$v, '\\(.)', '$1')
        }
        elseif ($l -match "^\s*\`$table_prefix\s*=\s*['`"]([A-Za-z0-9_]+)['`"]") { $cfg['TABLE_PREFIX'] = $Matches[1] }
    }
    return $cfg
}

# PHP の ' で囲む文字列に入れるための書き方（\ と ' に \ を付ける）。wp-config.php にパスワードを書くときに使う
function ConvertTo-PhpSingleQuoted([string]$s) { return $s.Replace('\', '\\').Replace("'", "\'") }

# SecureString を普通の文字列に戻す（wp-config.php に書くときだけ使う。画面・ログには出さない）
function ConvertFrom-Secure([Security.SecureString]$sec) {
    $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
}

# 表の名前の一覧（接頭辞で選ぶ。LIKE の _ は 1 文字の意味なので \_ にし、PowerShell 側でも大文字小文字を区別して確かめ直す）
function Get-PrefixTables([string]$mysql, [string]$cnf, [string]$db, [string]$prefix) {
    $like = $prefix.Replace('_', '\_')
    $out = Invoke-MySql $mysql $cnf "select table_name from information_schema.tables where table_schema = '$db' and table_name like '$like%' order by table_name"
    return @(($out -split "`n") | ForEach-Object { $_.Trim() } | Where-Object { $_ -and $_.StartsWith($prefix, [StringComparison]::Ordinal) })
}

# 表ごとの行数とチェックサム（CHECKSUM TABLE。読むだけ）。前後で比べて、表が変わっていないことを確かめるのに使う
function Get-TableSums([string]$mysql, [string]$cnf, [string]$db, [string[]]$tables) {
    $r = [ordered]@{}
    foreach ($t in $tables) {
        $cnt = Invoke-MySql $mysql $cnf "select count(*) from ``$db``.``$t``"
        $sum = ((Invoke-MySql $mysql $cnf "checksum table ``$db``.``$t``") -split "`t" | Select-Object -Last 1)
        $r[$t] = "$cnt/$sum"
    }
    return $r
}

# ダンプの表の名前を wp_ → actwp_ に変えた写しを作る（wpdb の中に別の接頭辞で入れるとき）。
#   変えるのは「文の頭の表の名前」だけ（DROP TABLE IF EXISTS・CREATE TABLE・INSERT INTO・LOCK TABLES・ALTER TABLE）。中身（本文など）は変えない。
#   文の頭が上のどれかで、表の名前が $from で始まらないもの、それ以外の DB を変える文（VIEW・TRIGGER・USE・DATABASE など）があれば止める。
#   変えた後は、どの文も $to で始まる表しか触らないことを確かめる（wp_ の表には何もしないダンプになる）
function Convert-WpDumpPrefix([string]$src, [string]$dst, [string]$from, [string]$to) {
    $head = '^(\s*(?:/\*!\d+\s+)?)(DROP\s+TABLE\s+IF\s+EXISTS|DROP\s+TABLE|CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|LOCK\s+TABLES|ALTER\s+TABLE)\s+`([^`]+)`'
    # 表・DB を変える文の頭（上の形にならないものは止める）
    $risky = '^\s*(?:/\*!\d+\s+)?(?:DROP|CREATE|INSERT|REPLACE|ALTER|RENAME|TRUNCATE|DELETE|UPDATE|LOCK\s+TABLES|USE|GRANT|REVOKE)\b'
    $enc = New-Object Text.UTF8Encoding($false)
    $rd = New-Object IO.StreamReader($src, $enc)
    $wr = New-Object IO.StreamWriter($dst, $false, $enc)
    $n = 0; $tables = @{}
    try {
        while ($null -ne ($line = $rd.ReadLine())) {
            $n++
            $m = [regex]::Match($line, $head, 'IgnoreCase')
            if ($m.Success) {
                $t = $m.Groups[3].Value
                if (-not $t.StartsWith($from, [StringComparison]::Ordinal)) { Fail "ダンプの $n 行目の表「$t」が $from で始まりません（WordPress の $from の表だけのダンプを使ってください）" }
                $nt = $to + $t.Substring($from.Length)
                $line = $m.Groups[1].Value + $m.Groups[2].Value + ' `' + $nt + '`' + $line.Substring($m.Length)
                $tables[$nt] = $true
            } elseif ($line -match $risky) {
                Fail "ダンプの $n 行目に、表の名前を変えられない文があります：$($line.Substring(0, [Math]::Min(80, $line.Length)))"
            }
            # 外部キー（REFERENCES `wp_...`）も変える（WordPress には普通は無い）
            if ($line -match 'REFERENCES\s+`') { $line = [regex]::Replace($line, 'REFERENCES\s+`' + [regex]::Escape($from), 'REFERENCES `' + $to) }
            $wr.WriteLine($line)
        }
    } finally { $rd.Close(); $wr.Close() }
    if ($tables.Count -eq 0) { Fail 'ダンプに表がありません' }
    # 変えた後の確かめ：表を触る文は全部 $to の表だけ
    $n = 0
    foreach ($line in [IO.File]::ReadLines($dst, $enc)) {
        $n++
        $m = [regex]::Match($line, $head, 'IgnoreCase')
        if ($m.Success -and -not $m.Groups[3].Value.StartsWith($to, [StringComparison]::Ordinal)) { Fail "変えた後のダンプの $n 行目が $to 以外の表を触ります（取り込みません）" }
    }
    return @($tables.Keys | Sort-Object)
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
