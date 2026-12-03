# PostgreSQL 15（5432）の DB を 18（5433）へ移す（kikan\1_設定用\pg18移行.bat から呼ばれる）
#
#   1) 15 と 18 の postgres のパスワードを聞く（画面に出さない・ファイルに書かない）
#   2) ロール（globals）を 15 から 18 へ写す。postgres の行は写さない（18 の postgres のパスワードを変えないため）
#      18 に act_app が既にあれば、写し終わっているので飛ばす
#   3) actdb2026・actdb2026_test・web_actdb2022 を 18 の pg_dump -Fc で取り、18 に同じ所有者・UTF8・Japanese_Japan.932 で作って pg_restore
#      18 に同じ名前の DB が既にあれば、その DB は何もしない（消さない・上書きしない）
#   4) 全テーブルの件数と「行のハッシュの合計」を 15 と 18 で比べ、結果を 作業\pg18\移行結果.txt に書く
#   5) 18 の act_app のパスワードが SCRAM でなければ、act_app のパスワードを聞いて SCRAM で設定する
#      （kikan\api\.env と同じパスワード。画面に出さない。コマンドの文字にも入れない）
#
# ・15 側は読むだけ（pg_dump・pg_dumpall・SELECT だけ）。何も変えない。
# ・ダンプファイルは 作業\pg18（Git に入らない）に置く。ロールの定義の一時ファイルは使ったらすぐ消す。
# ・-DryRun を付けると、DB に繋がずに流れだけを確かめる（psql などは呼ばず、決まった答えを返す）。
#
# 2026-12-02 古屋さん依頼「PostgreSQL 18.7 を並べて入れ、開発DBを 18 に移す」
# 2026-12-02 修正（3回目）：psql の結果が1行だと文字列になり [0] が1文字になっていた → 結果はいつも配列で受ける。
#   stderr（WARNING など）は結果に混ぜず、終了コードで判定する。標準入力へは BOM なしの UTF-8 で渡す。
param([switch]$DryRun)

$ErrorActionPreference = 'Continue'
[Console]::OutputEncoding = [Text.Encoding]::UTF8
$OutputEncoding = New-Object System.Text.UTF8Encoding($false)

$repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$bin = 'E:\PostgreSQL\18\bin'
$work = Join-Path $repo '作業\pg18'
$result = Join-Path $work $(if ($DryRun) { '移行結果_dryrun.txt' } else { '移行結果.txt' })
$dbs = @('actdb2026', 'actdb2026_test', 'web_actdb2022')
New-Item -ItemType Directory -Force $work | Out-Null
$log = New-Object System.Collections.Generic.List[string]
function Say([string]$m, [string]$color = '') { if ($color) { Write-Host $m -ForegroundColor $color } else { Write-Host $m }; $log.Add($m) }
function Save-Log { [IO.File]::WriteAllLines($result, $log, (New-Object Text.UTF8Encoding($true))) }
function Stop-WithMessage([string]$m) { Say ''; Say $m 'Red'; Save-Log; exit 1 }
function Read-Secret([string]$prompt) {
    if ($DryRun) { Write-Host "$prompt（DryRun：入力しない）"; return 'dummy' }
    $sec = Read-Host $prompt -AsSecureString
    $b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }
}
if (-not $DryRun) {
    foreach ($exe in 'psql.exe', 'pg_dump.exe', 'pg_dumpall.exe', 'pg_restore.exe', 'createdb.exe') {
        if (-not (Test-Path (Join-Path $bin $exe))) { Stop-WithMessage "見つかりません：$bin\$exe" }
    }
}
$psql = Join-Path $bin 'psql.exe'

# ── DryRun のときの psql の答え（1行の結果を必ず通す）
function DryAnswer([string]$port, [string]$sql) {
    if ($sql -match 'server_version') { if ($port -eq '5432') { return @('15.5') } else { return @('18.7') } }
    if ($sql -match 'from pg_database$') { return @('postgres') }
    if ($sql -match 'count\(\*\) from pg_roles') { return @('1') }
    if ($sql -match 'pg_encoding_to_char') { return @('postgres|UTF8|Japanese_Japan.932') }
    if ($sql -match 'query_to_xml') { return @('f_seikyu|10|12345') }
    if ($sql -match 'pg_authid') { return @('other') }
    return @()
}

# psql を実行して結果の行を返す（呼ぶ側は必ず @(Q …) で受ける：0行・1行でも配列になる）。stderr は結果に混ぜない（失敗は終了コードで判定し、例外にする）
function Q([string]$port, [string]$db, [string]$sql) {
    if ($DryRun) { return @(DryAnswer $port $sql) }
    $env:PGPASSWORD = $(if ($port -eq '5432') { $script:pw15 } else { $script:pw18 })
    $env:PGCLIENTENCODING = 'UTF8'
    try {
        $all = @(& $psql -h localhost -p $port -U postgres -d $db -X -A -t -q -v ON_ERROR_STOP=1 -c $sql 2>&1)
        $code = $LASTEXITCODE
    } finally { Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue }
    $out = @($all | Where-Object { $_ -isnot [System.Management.Automation.ErrorRecord] } | ForEach-Object { "$_" } | Where-Object { $_ -ne '' })
    $err = @($all | Where-Object { $_ -is [System.Management.Automation.ErrorRecord] } | ForEach-Object { "$_" })
    if ($code -ne 0) { throw ("psql が失敗しました（ポート $port）：" + ($err -join ' ')) }
    return $out
}

# pg_dump・createdb・pg_restore などを実行して終了コードを返す（DryRun では呼ばずに 0）
function Run([string]$pw, [string]$exe, [string[]]$argList, [string]$logFile = '') {
    if ($DryRun) { Write-Host "  （DryRun）$exe $($argList -join ' ')"; return 0 }
    $env:PGPASSWORD = $pw
    $env:PGCLIENTENCODING = 'UTF8'
    try {
        $o = @(& (Join-Path $bin $exe) @argList 2>&1)
        $code = $LASTEXITCODE
    } finally { Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue }
    if ($logFile -ne '') { ($o | ForEach-Object { "$_" }) | Out-File -FilePath $logFile -Encoding utf8 }
    elseif ($code -ne 0) { $o | ForEach-Object { Say "    $_" 'Yellow' } }
    return $code
}

$tmp = Join-Path $work 'globals.tmp'
try {
    Say '=== PostgreSQL 15（5432）→ 18（5433）の移行 ==='
    if ($DryRun) { Say '（DryRun：DB には繋がず、流れだけを確かめます）' 'Yellow' }
    Say "対象：$($dbs -join '、')（15 は読むだけ）"
    $script:pw15 = Read-Secret '15（ポート 5432）の postgres のパスワード（画面には出ません）'
    $script:pw18 = Read-Secret '18（ポート 5433）の postgres のパスワード（画面には出ません。15 と同じなら何も入れずに Enter）'
    if ($script:pw18 -eq '') { $script:pw18 = $script:pw15 }

    # ── 接続とバージョン
    Say ''
    Say '[1/5] 接続の確認'
    try { $v15 = @(Q '5432' 'postgres' 'show server_version')[0] } catch { Stop-WithMessage "15 に接続できません（パスワードを確かめてください）。$_" }
    try { $v18 = @(Q '5433' 'postgres' 'show server_version')[0] } catch { Stop-WithMessage "18 に接続できません（パスワードを確かめてください）。$_" }
    Say "  15：$v15　18：$v18"
    $have18 = @(Q '5433' 'postgres' 'select datname from pg_database')

    # ── ロール（globals）
    Say '[2/5] ロールを写す（postgres は写さない）'
    $hasApp = @(Q '5433' 'postgres' "select count(*) from pg_roles where rolname = 'act_app'")[0]
    if ($hasApp -ne '0') {
        Say '  ロール：18 に既にあるので飛ばします。'
    } else {
        # パスワードは環境変数で子のプロセスに渡す（コマンドの文字には入れない）。globals.tmp はハッシュを含むので、流したらすぐ消す
        if ($DryRun) {
            Say '  （DryRun）pg_dumpall --globals-only | findstr /V "ROLE postgres" → psql -f globals.tmp'
        } else {
            $env:PGPASSWORD = $script:pw15
            cmd /c """$bin\pg_dumpall.exe"" -h localhost -p 5432 -U postgres --globals-only --no-tablespaces | findstr /V /C:""ROLE postgres"" > ""$tmp""" 2>&1 | Out-Null
            Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
            if (-not (Test-Path $tmp) -or (Get-Item $tmp).Length -eq 0) { Stop-WithMessage 'ロールを 15 から取り出せませんでした。' }
            # 15 のパスワードが MD5 のため WARNING が出るが失敗ではない（act_app は [5/5] で SCRAM にする）
            $null = Run $script:pw18 'psql.exe' @('-h', 'localhost', '-p', '5433', '-U', 'postgres', '-d', 'postgres', '-X', '-q', '-f', $tmp) (Join-Path $work 'globals.log')
            Remove-Item $tmp -Force -ErrorAction SilentlyContinue
            $gErr = @(Get-Content (Join-Path $work 'globals.log') -Encoding utf8 | Where-Object { ($_ -match 'ERROR|エラー') -and ($_ -notmatch 'already exists|既に存在') })
            if ($gErr.Count -gt 0) { Say "  ロールでエラー：$($gErr -join ' / ')" 'Yellow' } else { Say '  ロール：OK' }
        }
    }

    # ── DB ごとに取り出して戻す
    Say '[3/5] DB を写す（1つ数分かかります）'
    foreach ($db in $dbs) {
        if ($have18 -contains $db) { Say "  $db：18 に既にあるので、何もしません（消しません）。" 'Yellow'; continue }
        $info = @(Q '5432' 'postgres' "select r.rolname || '|' || pg_encoding_to_char(d.encoding) || '|' || d.datcollate from pg_database d join pg_roles r on r.oid = d.datdba where d.datname = '$db'")
        if ($info.Count -eq 0) { Say "  $db：15 にないので飛ばします。" 'Yellow'; continue }
        $parts = ([string]$info[0]).Split('|')
        $owner = $parts[0]; $enc = $parts[1]; $coll = $parts[2]
        $file = Join-Path $work "$db.dump"
        Say "  $db：取り出し中…（所有者 $owner、$enc、$coll）"
        if ((Run $script:pw15 'pg_dump.exe' @('-h', 'localhost', '-p', '5432', '-U', 'postgres', '-Fc', '-f', $file, $db)) -ne 0) { Stop-WithMessage "$db の取り出しに失敗しました。" }
        if ((Run $script:pw18 'createdb.exe' @('-h', 'localhost', '-p', '5433', '-U', 'postgres', '-O', $owner, '-E', $enc, '-l', $coll, '-T', 'template0', $db)) -ne 0) { Stop-WithMessage "$db を 18 に作れませんでした。" }
        Say "  $db：戻し中…"
        $rc = Run $script:pw18 'pg_restore.exe' @('-h', 'localhost', '-p', '5433', '-U', 'postgres', '-d', $db, '-j', '4', $file) (Join-Path $work "$db.restore.log")
        if ($rc -ne 0) { Say "  $db：pg_restore が警告・エラーを出しました（$db.restore.log）。件数の比較で確かめます。" 'Yellow' }
        $null = Q '5433' $db 'analyze'
        Say "  $db：完了"
    }

    # ── 比べる
    Say '[4/5] 件数と行のハッシュの合計を比べる'
    $sql = "select t.table_name || '|' || (xpath('/row/c/text()', x))[1]::text || '|' || (xpath('/row/h/text()', x))[1]::text from information_schema.tables t, lateral query_to_xml(format('select count(*) as c, coalesce(sum(hashtext(z::text)::bigint), 0) as h from %I.%I z', t.table_schema, t.table_name), false, true, '') x where t.table_schema = 'public' and t.table_type = 'BASE TABLE' order by t.table_name"
    $allOk = $true
    foreach ($db in $dbs) {
        try {
            $a = @(Q '5432' $db $sql)
            $b = @(Q '5433' $db $sql)
        } catch { Say "  $db：比べられませんでした：$_" 'Red'; $allOk = $false; continue }
        $ma = @{}; foreach ($l in $a) { $ma[([string]$l).Split('|')[0]] = [string]$l }
        $mb = @{}; foreach ($l in $b) { $mb[([string]$l).Split('|')[0]] = [string]$l }
        $ng = @(); [long]$rows = 0
        foreach ($k in $ma.Keys) {
            $rows += [long]($ma[$k].Split('|')[1])
            if (-not $mb.ContainsKey($k)) { $ng += "$k（18 にない）" } elseif ($ma[$k] -ne $mb[$k]) { $ng += "$k（15 $($ma[$k].Split('|')[1]) 行／18 $($mb[$k].Split('|')[1]) 行）" }
        }
        foreach ($k in $mb.Keys) { if (-not $ma.ContainsKey($k)) { $ng += "$k（15 にない）" } }
        if ($ma.Count -eq 0) { Say "  $db：テーブルがありません" 'Red'; $allOk = $false }
        elseif ($ng.Count -eq 0) { Say "  $db：一致（テーブル $($ma.Count)、合計 $rows 行）" 'Green' }
        else { $allOk = $false; Say "  $db：不一致 $($ng.Count) 件：$($ng -join '、')" 'Red' }
    }

    # ── act_app のパスワード
    Say '[5/5] act_app のパスワードの形を確かめる'
    $kind = @(Q '5433' 'postgres' "select case when rolpassword is null then 'none' when rolpassword like 'SCRAM-SHA-256%' then 'scram' else 'other' end from pg_authid where rolname = 'act_app'")
    if ($kind.Count -eq 0) {
        Say '  act_app：18 にありません。' 'Red'; $allOk = $false
    } elseif ([string]$kind[0] -eq 'scram') {
        Say '  act_app：SCRAM で設定済みです。'
    } else {
        Say '  act_app：18 では使えない形（MD5 など）なので、パスワードを SCRAM で設定します（kikan\api\.env と同じもの）。'
        $pwa = Read-Secret 'act_app のパスワード（画面には出ません）'
        if ($DryRun) {
            Say '  （DryRun）psql の標準入力で ALTER ROLE act_app PASSWORD … を流す'
        } else {
            $env:PGPASSWORD = $script:pw18
            $null = @("SET password_encryption = 'scram-sha-256';`nALTER ROLE act_app PASSWORD '$($pwa.Replace("'", "''"))';" | & $psql -h localhost -p 5433 -U postgres -d postgres -X -q -v ON_ERROR_STOP=1 2>&1)
            $rc = $LASTEXITCODE
            Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
            if ($rc -ne 0) { Say '  act_app のパスワードを設定できませんでした。' 'Red'; $allOk = $false }
            else {
                $k2 = @(Q '5433' 'postgres' "select case when rolpassword like 'SCRAM-SHA-256%' then 'scram' else 'other' end from pg_authid where rolname = 'act_app'")
                if ($k2.Count -gt 0 -and [string]$k2[0] -eq 'scram') { Say '  act_app：SCRAM で設定しました。' } else { Say '  act_app：設定を確かめられませんでした。' 'Red'; $allOk = $false }
            }
        }
        $pwa = $null
    }

    Say ''
    if ($allOk) { Say '結果：一致（移行できました）' 'Green' } else { Say '結果：不一致または失敗があります（上を見てください）' 'Red' }
    Say "結果のファイル：$result"
} catch {
    Say "止まりました：$_" 'Red'
} finally {
    $script:pw15 = $null; $script:pw18 = $null
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    Remove-Item $tmp -Force -ErrorAction SilentlyContinue
    Save-Log
}
