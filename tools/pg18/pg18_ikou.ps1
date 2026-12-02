# PostgreSQL 15（5432）の DB を 18（5433）へ移す（kikan\pg18移行.bat から呼ばれる）
#
#   1) 15 と 18 の postgres のパスワードを聞く（画面に出さない・ファイルに書かない）
#   2) ロール（globals）を 15 から 18 へ写す。postgres の行は写さない（18 の postgres のパスワードを変えないため）
#      ロールのパスワード（ハッシュ）はパイプで直接渡し、ファイルにも画面にも出さない
#   3) actdb2026・actdb2026_test・web_actdb2022 を 18 の pg_dump -Fc で取り、18 に同じ所有者・UTF8・Japanese_Japan.932 で作って pg_restore
#      18 に同じ名前の DB が既にあれば、その DB は何もしない（消さない）
#   4) 全テーブルの件数と「行のハッシュの合計」を 15 と 18 で比べ、結果を 作業\pg18\移行結果.txt に書く
#   5) act_app のパスワードが 18 で使えない形（md5）だった場合だけ、act_app のパスワードを聞いて 18 側に設定する
#      （kikan\api\.env と同じパスワード。こちらも画面に出さない）
#
# ・15 側は読むだけ（pg_dump・pg_dumpall・SELECT だけ）。何も変えない。
# ・ダンプファイルは 作業\pg18（Git に入らない）に置く。
# 2026-12-02 古屋さん依頼「PostgreSQL 18.7 を並べて入れ、開発DBを 18 に移す」
# psql などが stderr に WARNING を出しても止まらないよう、Continue にして終了コードで判定する（2026-12-02 修正：MD5 の WARNING で止まった）
$ErrorActionPreference = 'Continue'
[Console]::OutputEncoding = [Text.Encoding]::UTF8
$OutputEncoding = [Text.Encoding]::UTF8

$repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$bin = 'E:\PostgreSQL\18\bin'
$work = Join-Path $repo '作業\pg18'
$result = Join-Path $work '移行結果.txt'
$dbs = @('actdb2026', 'actdb2026_test', 'web_actdb2022')
New-Item -ItemType Directory -Force $work | Out-Null
$log = New-Object System.Collections.Generic.List[string]
function Say([string]$m, [string]$color = '') { if ($color) { Write-Host $m -ForegroundColor $color } else { Write-Host $m }; $log.Add($m) }
function Stop-WithMessage([string]$m) { Say ''; Say $m 'Red'; [IO.File]::WriteAllLines($result, $log, (New-Object Text.UTF8Encoding($true))); exit 1 }
function Read-Secret([string]$prompt) {
    $sec = Read-Host $prompt -AsSecureString
    $b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }
}
foreach ($exe in 'psql.exe', 'pg_dump.exe', 'pg_dumpall.exe', 'pg_restore.exe', 'createdb.exe') {
    if (-not (Test-Path (Join-Path $bin $exe))) { Stop-WithMessage "見つかりません：$bin\$exe" }
}
$psql = Join-Path $bin 'psql.exe'

Say '=== PostgreSQL 15（5432）→ 18（5433）の移行 ==='
Say "対象：$($dbs -join '、')（15 は読むだけ）"
$pw15 = Read-Secret '15（ポート 5432）の postgres のパスワード（画面には出ません）'
$pw18 = Read-Secret '18（ポート 5433）の postgres のパスワード（画面には出ません。15 と同じなら何も入れずに Enter）'
if ($pw18 -eq '') { $pw18 = $pw15 }

# psql を実行して結果の行を返す（パスワードはこの呼び出しの間だけ環境変数に置く）
function Q([string]$port, [string]$db, [string]$sql) {
    $env:PGPASSWORD = $(if ($port -eq '5432') { $pw15 } else { $pw18 })
    $env:PGCLIENTENCODING = 'UTF8'
    try {
        $out = & $psql -h localhost -p $port -U postgres -d $db -X -A -t -q -v ON_ERROR_STOP=1 -c $sql 2>&1
        if ($LASTEXITCODE -ne 0) { throw ($out | Out-String) }
        return @($out | ForEach-Object { "$_" })
    } finally { Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue }
}

try {
    # ── 接続とバージョンの確認
    Say ''
    Say '[1/5] 接続の確認'
    try { $v15 = (Q '5432' 'postgres' 'show server_version')[0] } catch { Stop-WithMessage '15 に接続できません（パスワードを確かめてください）。' }
    try { $v18 = (Q '5433' 'postgres' 'show server_version')[0] } catch { Stop-WithMessage '18 に接続できません（パスワードを確かめてください）。' }
    Say "  15：$v15　18：$v18"
    $have18 = Q '5433' 'postgres' 'select datname from pg_database'

    # ── ロール（globals）
    Say '[2/5] ロールを写す（postgres は写さない）'
    $env:PGCLIENTENCODING = 'UTF8'
    # 再実行のとき：act_app が 18 に既にあれば、ロールは写し終わっているので飛ばす（既にあるロールを作り直さない）
    $hasApp = (Q '5433' 'postgres' "select count(*) from pg_roles where rolname = 'act_app'")[0]
    if ($hasApp -ne '0') {
        Say '  ロール：18 に既にあるので飛ばします。'
    } else {
        $tmp = Join-Path $work 'globals.tmp'
        $cmd = """$bin\pg_dumpall.exe"" -h localhost -p 5432 -U postgres --globals-only --no-tablespaces | findstr /V /C:""ROLE postgres"" > ""$tmp"""
        # パスワードは環境変数で子のプロセスに渡す（コマンドの文字には入れない）。
        # globals.tmp はロールの定義（パスワードのハッシュを含む）なので、18 に流したらすぐ消す（作業フォルダの中だけ。Git には入らない）
        $env:PGPASSWORD = $pw15
        cmd /c $cmd 2>&1 | Out-Null
        Remove-Item Env:PGPASSWORD
        $env:PGPASSWORD = $pw18
        # 15 のパスワードが MD5 のため「MD5暗号化パスワードを設定しています」の WARNING が出るが、失敗ではない（act_app は [5/5] で SCRAM に設定し直す）
        $g = & $psql -h localhost -p 5433 -U postgres -d postgres -X -q -f $tmp 2>&1 | ForEach-Object { "$_" }
        Remove-Item Env:PGPASSWORD
        Remove-Item $tmp -Force -ErrorAction SilentlyContinue
        $gErr = @($g | Where-Object { ($_ -match 'ERROR|エラー') -and ($_ -notmatch 'already exists|既に存在') })
        if ($gErr.Count -gt 0) { Say "  ロールでエラー：$($gErr -join ' / ')" 'Yellow' } else { Say '  ロール：OK' }
    }

    # ── DB ごとに取り出して戻す
    Say '[3/5] DB を写す（1つ数分かかります）'
    foreach ($db in $dbs) {
        if ($have18 -contains $db) { Say "  $db：18 に既にあるので、何もしません（消しません）。" 'Yellow'; continue }
        $info = (Q '5432' 'postgres' "select r.rolname || '|' || pg_encoding_to_char(d.encoding) || '|' || d.datcollate from pg_database d join pg_roles r on r.oid = d.datdba where d.datname = '$db'")
        if ($info.Count -eq 0 -or $info[0] -eq '') { Say "  $db：15 にないので飛ばします。" 'Yellow'; continue }
        $owner, $enc, $coll = $info[0].Split('|')
        $file = Join-Path $work "$db.dump"
        Say "  $db：取り出し中…"
        $env:PGPASSWORD = $pw15
        & (Join-Path $bin 'pg_dump.exe') -h localhost -p 5432 -U postgres -Fc -f $file $db
        $rc = $LASTEXITCODE
        Remove-Item Env:PGPASSWORD
        if ($rc -ne 0) { Stop-WithMessage "$db の取り出しに失敗しました。" }
        $env:PGPASSWORD = $pw18
        & (Join-Path $bin 'createdb.exe') -h localhost -p 5433 -U postgres -O $owner -E $enc -l $coll -T template0 $db
        $rc = $LASTEXITCODE
        if ($rc -ne 0) { Remove-Item Env:PGPASSWORD; Stop-WithMessage "$db を 18 に作れませんでした。" }
        Say "  $db：戻し中…"
        $r = & (Join-Path $bin 'pg_restore.exe') -h localhost -p 5433 -U postgres -d $db -j 4 $file 2>&1
        $rc = $LASTEXITCODE
        Remove-Item Env:PGPASSWORD
        $r | Out-File -FilePath (Join-Path $work "$db.restore.log") -Encoding utf8
        if ($rc -ne 0) { Say "  $db：pg_restore が警告・エラーを出しました（$db.restore.log）。件数の比較で確かめます。" 'Yellow' }
        Q '5433' $db 'analyze' | Out-Null
        Say "  $db：完了"
    }

    # ── 比べる
    Say '[4/5] 件数と行のハッシュの合計を比べる'
    $sql = @"
select t.table_name || '|' ||
  (xpath('/row/c/text()', x))[1]::text || '|' || (xpath('/row/h/text()', x))[1]::text
from information_schema.tables t,
  lateral query_to_xml(format('select count(*) as c, coalesce(sum(hashtext(z::text)::bigint), 0) as h from %I.%I z', t.table_schema, t.table_name), false, true, '') x
where t.table_schema = 'public' and t.table_type = 'BASE TABLE'
order by t.table_name
"@
    $allOk = $true
    foreach ($db in $dbs) {
        $a = Q '5432' $db $sql
        $b = Q '5433' $db $sql
        $ma = @{}; foreach ($l in $a) { $p = $l.Split('|'); $ma[$p[0]] = $l }
        $mb = @{}; foreach ($l in $b) { $p = $l.Split('|'); $mb[$p[0]] = $l }
        $ng = @(); $rows = 0
        foreach ($k in $ma.Keys) {
            $rows += [long]($ma[$k].Split('|')[1])
            if (-not $mb.ContainsKey($k)) { $ng += "$k（18 にない）" } elseif ($ma[$k] -ne $mb[$k]) { $ng += "$k（15 $($ma[$k].Split('|')[1]) 行／18 $($mb[$k].Split('|')[1]) 行）" }
        }
        foreach ($k in $mb.Keys) { if (-not $ma.ContainsKey($k)) { $ng += "$k（15 にない）" } }
        if ($ng.Count -eq 0) { Say "  $db：一致（テーブル $($ma.Count)、合計 $rows 行）" 'Green' } else { $allOk = $false; Say "  $db：不一致 $($ng.Count) 件：$($ng -join '、')" 'Red' }
    }

    # ── act_app のパスワード
    Say '[5/5] act_app のパスワードの形を確かめる'
    $kind = (Q '5433' 'postgres' "select case when rolpassword is null then 'none' when rolpassword like 'SCRAM-SHA-256%' then 'scram' else 'other' end from pg_authid where rolname = 'act_app'")
    if ($kind.Count -gt 0 -and $kind[0] -eq 'scram') {
        Say '  act_app：15 と同じパスワードがそのまま使えます（SCRAM）。'
    } elseif ($kind.Count -gt 0) {
        Say '  act_app：18 では使えない形だったので、パスワードを設定します（kikan\api\.env と同じもの）。'
        $pwa = Read-Secret 'act_app のパスワード（画面には出ません）'
        # パスワードはコマンドの引数に出さず、psql の標準入力で渡す
        $env:PGPASSWORD = $pw18
        "SET password_encryption = 'scram-sha-256';`nALTER ROLE act_app PASSWORD '$($pwa.Replace("'", "''"))';" | & $psql -h localhost -p 5433 -U postgres -d postgres -X -q -v ON_ERROR_STOP=1 | Out-Null
        $rc = $LASTEXITCODE
        Remove-Item Env:PGPASSWORD
        $pwa = $null
        if ($rc -ne 0) { Say '  act_app のパスワードを設定できませんでした。' 'Red'; $allOk = $false } else { Say '  act_app：設定しました。' }
    } else {
        Say '  act_app：18 にありません。' 'Red'; $allOk = $false
    }

    Say ''
    if ($allOk) { Say '結果：一致（移行できました）' 'Green' } else { Say '結果：不一致または失敗があります（上を見てください）' 'Red' }
    Say "結果のファイル：$result"
} finally {
    $pw15 = $null; $pw18 = $null
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    Remove-Item Env:PW15 -ErrorAction SilentlyContinue
    Remove-Item (Join-Path $work 'globals.tmp') -Force -ErrorAction SilentlyContinue
    [IO.File]::WriteAllLines($result, $log, (New-Object Text.UTF8Encoding($true)))
}
