# ============================================================
#  本物データ（本番 DB のバックアップ）で Web 版を見るための道具（NASB 用）
#    3_本物データ\ の bat から呼ぶ。
#
#    -Mode load … 本番のバックアップ（pg_dump -Fc）を、別の DB（既定 act_kikan_honban）に入れる。
#                  架空データの act_kikan には触らない。入れたあと、構造が act_kikan と同じかを比べる。
#                  最後に「Web 版をこの DB に切り替えますか？」と聞く。
#    -Mode use  … Web 版（shared\.env）を本物データの DB に切り替える
#    -Mode back … Web 版を架空データ（act_kikan）に戻す。本物データの DB は消さない
#
#    ・本物データの DB は専用のユーザー（既定 act_honban）だけが繋げる。メンバーの PC が使う act_kikan ユーザーでは繋げない
#    ・act_honban のパスワードはこの道具が毎回作り直して shared\.env にだけ書く（人が覚えなくてよい。画面にも出さない）
#    ・shared\.env は書き換える前に shared\.env.bak_<日時> に写す
#    ・postgres のパスワードはこの画面で入力するだけ。ファイル・コマンドには書かない
#    ・バックアップは Web の公開フォルダ（C:\Apache24）の下に置かない（C:\act-kikan-dump\honban\）
#
#  2026-12-07 ふるやさん依頼「太田さんが本物データ（locala.backup）で検証したいので NASB に反映。
#    NASB に入れる、本物で見る方向で」（12/2 の「NASB は架空データのみ」を変更）
# ============================================================
# ※ PostgreSQL のポートは $PgPort（server.config.ps1 の $PORT＝Web 版の 8081 と名前がぶつかるため。PowerShell は大文字小文字を区別しない。2026-12-07 NASB で 8081 に繋ぎにいった件の直し）
param(
    [ValidateSet('load', 'use', 'back')][string]$Mode = 'load',
    [string]$Dump = '',
    [string]$DbHost = '127.0.0.1',
    [string]$PgPort = '5432',
    [string]$Db = 'act_kikan_honban',
    [string]$User = 'act_honban',
    [string]$KakuuDb = 'act_kikan',
    [string]$KakuuUser = 'act_kikan',
    [string]$Locale = 'Japanese_Japan.932',
    [string]$DumpDir = 'C:\act-kikan-dump\honban'
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

if ($Db -notmatch '^[a-z0-9_]+$' -or $User -notmatch '^[a-z0-9_]+$') { Fail 'DB 名・ユーザー名は英小文字・数字・_ だけにしてください' }
if ($Db -eq $KakuuDb) { Fail "本物データを架空データの DB（$KakuuDb）には入れません" }

$bin = @('C:\Program Files\PostgreSQL\18\bin', 'E:\PostgreSQL\18\bin') | Where-Object { Test-Path (Join-Path $_ 'pg_restore.exe') } | Select-Object -First 1
if (-not $bin) { Fail 'PostgreSQL 18 の bin（psql・pg_restore）が見つかりません' }
$psql = Join-Path $bin 'psql.exe'

function Q([string]$sql, [string]$dbname = 'postgres') {
    $env:PGCLIENTENCODING = if ([Text.Encoding]::Default.CodePage -eq 932) { 'SJIS' } else { 'UTF8' }
    try { $out = @(& $psql -h $DbHost -p $PgPort -U postgres -d $dbname -X -A -t -q -v ON_ERROR_STOP=1 -c $sql 2>&1) }
    finally { Remove-Item Env:PGCLIENTENCODING -ErrorAction SilentlyContinue }
    if ($LASTEXITCODE -ne 0) { Fail "SQL が失敗しました：$($out -join ' ')" }
    return ($out -join "`n").Trim()
}

# .env の DB の3行を書き換える（他の行はそのまま）。書き換える前に .env.bak_<日時> に写す
function Set-EnvDb([string]$dbname, [string]$user, [string]$pass) {
    if (-not (Test-Path $ENV_FILE)) { Fail ".env がありません：$ENV_FILE" }
    $bak = "$ENV_FILE.bak_$(Get-Date -Format 'yyyyMMdd_HHmmss')"
    Copy-Item $ENV_FILE $bak
    Write-Host "  .env を写しました：$(Split-Path $bak -Leaf)"
    $lines = [IO.File]::ReadAllLines($ENV_FILE)
    $map = @{ 'DB_DATABASE' = $dbname; 'DB_USERNAME' = $user; 'DB_PASSWORD' = ('"' + $pass + '"') }
    $seen = @{}
    $new = foreach ($l in $lines) {
        $k = ($l -split '=', 2)[0].Trim()
        if ($map.ContainsKey($k)) { $seen[$k] = $true; "$k=$($map[$k])" } else { $l }
    }
    foreach ($k in $map.Keys) { if (-not $seen[$k]) { $new += "$k=$($map[$k])" } }
    [IO.File]::WriteAllLines($ENV_FILE, [string[]]$new, (New-Object Text.UTF8Encoding $false))
}
function Get-EnvValue([string]$key, [string]$file = $ENV_FILE) {
    foreach ($l in [IO.File]::ReadAllLines($file)) {
        $kv = $l -split '=', 2
        if ($kv.Count -eq 2 -and $kv[0].Trim() -eq $key) { return $kv[1].Trim().Trim('"') }
    }
    return ''
}
function Apply-Env {
    # 設定だけ反映（.env を写して config:cache → DB 接続の確認 → PHP の常駐を起動し直す）
    & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'env_apply.ps1')
    if ($LASTEXITCODE -ne 0) { Fail '設定の反映で止まりました。上のメッセージを確かめてください（.env は .env.bak_<日時> に前のものがあります）' }
}
function New-Pass { -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 24 | ForEach-Object { [char]$_ }) }

# ---------- 架空データに戻す（postgres のパスワードは要らない） ----------
if ($Mode -eq 'back') {
    Step '架空データに戻す'
    if ((Get-EnvValue 'DB_DATABASE') -eq $KakuuDb) { Write-Host "もう架空データ（$KakuuDb）を使っています。何も変えません。"; exit 0 }
    # 架空データの時のパスワードは、本物に切り替えたときに写した .env.kakuu から取る
    $saved = Join-Path $SHARED '.env.kakuu'
    if (-not (Test-Path $saved)) { Fail "$saved がありません。shared\.env の DB_DATABASE・DB_USERNAME・DB_PASSWORD を act_kikan のものに手で戻し、2_困ったとき\設定だけ反映.bat を実行してください" }
    Set-EnvDb $KakuuDb $KakuuUser (Get-EnvValue 'DB_PASSWORD' $saved)
    Apply-Env
    Write-Log "db-switch kakuu ($KakuuDb)"
    Write-Host ''
    Write-Host "架空データ（$KakuuDb）に戻しました。本物データの DB（$Db）は残っています。" -ForegroundColor Green
    Write-Host '架空データのテスト用 ID（ログイン用_テスト.txt）でログインできます。'
    exit 0
}

# ---------- ここから postgres が要る ----------
$sec = Read-Host 'PostgreSQL の管理ユーザー（postgres）のパスワード' -AsSecureString
$bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
try {
    $env:PGPASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)

    if ($Mode -eq 'load') {
        Step '1. バックアップを確かめる'
        if (-not $Dump) {
            $cand = Get-ChildItem $DumpDir -File -ErrorAction SilentlyContinue | Where-Object { $_.Extension -in '.backup', '.dump' } | Sort-Object LastWriteTime -Descending | Select-Object -First 1
            if ($cand) { $Dump = $cand.FullName }
        }
        if (-not $Dump -or -not (Test-Path $Dump)) { Fail "バックアップが見つかりません。$DumpDir に locala.backup を置くか、-Dump で指定してください" }
        $Dump = (Resolve-Path $Dump).Path
        if ($Dump -like "$APACHE_ROOT*") { Fail "バックアップが Web の公開フォルダ（$APACHE_ROOT）の下にあります。$DumpDir に移してから実行してください" }
        if ((Split-Path $Dump -Leaf) -match 'kakuu') { Fail '架空データのダンプです。架空データは 2_困ったとき\DB入れ直し.bat で入れてください' }
        $list = @(& (Join-Path $bin 'pg_restore.exe') -l $Dump 2>&1)
        if ($LASTEXITCODE -ne 0) { Fail "バックアップを読めません（pg_dump -Fc の形か確かめてください）：$($list | Select-Object -First 3)" }
        $from = ($list | Where-Object { $_ -match 'dbname:|Dumped from database version|Archive created at' }) -join ' / '
        Write-Host "  $Dump（$([math]::Round((Get-Item $Dump).Length / 1MB, 1)) MB）"
        Write-Host "  $from"
        Write-Host "  テーブル $(@($list | Where-Object { $_ -match ' TABLE public ' }).Count) 個"

        Step '2. 専用のユーザーと DB を用意する'
        $who = Read-Host '記録用に、あなたの名前を入力してください'
        if ((Q "select count(*) from pg_roles where rolname = '$User'") -ne '1') {
            Q "create role $User login" | Out-Null
            Write-Host "  ユーザー $User を作りました（パスワードは Web 版に切り替えるときに作ります）"
        }
        $old = ''
        if ((Q "select count(*) from pg_database where datname = '$Db'") -eq '1') {
            $old = '{0}_old_{1}' -f $Db, (Get-Date -Format 'yyyyMMdd_HHmm')
            $conn = Q "select count(*) from pg_stat_activity where datname = '$Db'"
            Write-Host "  今の $Db は消さずに「$old」に名前を変えて残します（いま繋いでいる接続 $conn 件は切断）。" -ForegroundColor Yellow
            $ans = Read-Host "入れ直すなら、DB 名（$Db）を入力してください"
            if ($ans -ne $Db) { Write-Host 'やめました（何も変えていません）。'; exit 0 }
            Q "select pg_terminate_backend(pid) from pg_stat_activity where datname = '$Db' and pid <> pg_backend_pid()" | Out-Null
            Q "alter database $Db rename to $old" | Out-Null
            Write-Host "  残しました：$old"
        } else {
            if (-not (Confirm-Yes "$Db を新しく作って本物データを入れます。架空データの $KakuuDb には触りません。よろしいですか？（y/n）")) { Write-Host 'やめました（何も変えていません）。'; exit 0 }
        }
        & (Join-Path $bin 'createdb.exe') -h $DbHost -p $PgPort -U postgres -O $User -E UTF8 -l $Locale -T template0 $Db
        if ($LASTEXITCODE -ne 0) { Fail "$Db を作れませんでした" }
        # 専用のユーザーだけが繋げるようにする（メンバーの PC の act_kikan ユーザーでは繋げない）
        Q "revoke connect, temporary on database $Db from public" | Out-Null

        Step '3. 復元する（数分かかります）'
        # 元の DB のユーザー名・権限は持ち込まない。持ち主は $User
        # PG12 のバックアップには「CREATE SCHEMA public」が入っていて、新しい DB には public が最初からあるので失敗する。
        # 目次（pg_restore -l）から public スキーマとその COMMENT の行を外して入れる（2026-12-07 NASB で止まった件の直し）
        $tocFile = Join-Path $env:TEMP ("honban_toc_{0}.txt" -f (Get-Date -Format 'yyyyMMddHHmmss'))
        $toc = @(& (Join-Path $bin 'pg_restore.exe') -l $Dump) | Where-Object { $_ -notmatch ' SCHEMA - public | COMMENT - SCHEMA public ' }
        [IO.File]::WriteAllLines($tocFile, [string[]]$toc, (New-Object Text.UTF8Encoding $false))
        & (Join-Path $bin 'pg_restore.exe') -h $DbHost -p $PgPort -U postgres -d $Db --no-owner --no-privileges --role=$User --exit-on-error -L $tocFile $Dump
        $rc = $LASTEXITCODE
        Remove-Item $tocFile -ErrorAction SilentlyContinue
        $global:LASTEXITCODE = $rc
        if ($LASTEXITCODE -ne 0) { Fail "復元に失敗しました。上のメッセージを確かめてください（途中まで入った $Db が残っています。もう一度このbatを実行すると名前を変えて入れ直します）" }
        $stamp = Get-Date -Format 'yyyy-MM-dd HH:mm'
        $note = "本物データ $(Split-Path $Dump -Leaf) を $stamp に $who が入れた（閲覧・検証用。持ち出さない）"
        Q "comment on database $Db is '$($note.Replace("'", "''"))'" | Out-Null

        Step '4. 架空データ（act_kikan）と構造を比べる'
        $colSql = "select table_name || '.' || column_name || ' ' || data_type from information_schema.columns where table_schema = 'public' order by 1"
        $a = @((Q $colSql $KakuuDb) -split "`n" | Where-Object { $_ })
        $b = @((Q $colSql $Db) -split "`n" | Where-Object { $_ })
        $diff = @(Compare-Object $a $b | ForEach-Object { if ($_.SideIndicator -eq '<=') { "架空だけ  $($_.InputObject)" } else { "本物だけ  $($_.InputObject)" } })
        $tables = Q "select count(*) from pg_tables where schemaname = 'public'" $Db
        $rows = Q "select 'f_yoyakukyotu ' || (select count(*) from f_yoyakukyotu) || ' 件、m_kokyaku ' || (select count(*) from m_kokyaku) || ' 件、m_code ' || (select count(*) from m_code) || ' 件'" $Db
        $diffFile = Join-Path $BASE ("honban_構造比較_{0}.txt" -f (Get-Date -Format 'yyyyMMdd_HHmm'))
        if ($diff.Count -eq 0) {
            Write-Host "  列の構造は架空データと同じです（テーブル $tables 個。$rows）" -ForegroundColor Green
        } else {
            [IO.File]::WriteAllLines($diffFile, [string[]]$diff, (New-Object Text.UTF8Encoding $true))
            Write-Host "  違いが $($diff.Count) 件あります（$rows）。最初の 20 件：" -ForegroundColor Yellow
            $diff | Select-Object -First 20 | ForEach-Object { Write-Host "    $_" }
            Write-Host "  全部は $diffFile にあります。「架空だけ」の列を Web 版が使う画面はエラーになることがあります。" -ForegroundColor Yellow
        }
        Add-Content -Path (Join-Path $BASE 'db_reload.log') -Encoding UTF8 -Value ("{0}`t{1}`t{2}`t{3}`t{4}`told={5}`ttables={6}`tdiff={7}" -f $stamp, $who, $env:COMPUTERNAME, $Db, (Split-Path $Dump -Leaf), $old, $tables, $diff.Count)
        Write-Host ''
        Write-Host "入れました：$Db" -ForegroundColor Green
        if (-not (Confirm-Yes 'Web 版（8081）をこの本物データに切り替えますか？（y/n。n なら後で 本物データに切り替える.bat）')) {
            Write-Host 'Web 版は架空データのままです。'
            exit 0
        }
    }

    # ---------- 本物データに切り替える（load の続き、または use） ----------
    Step 'Web 版を本物データに切り替える'
    if ((Q "select count(*) from pg_database where datname = '$Db'") -ne '1') { Fail "$Db がありません。先に 本物データを入れる.bat を実行してください" }
    if ((Q "select count(*) from pg_roles where rolname = '$User'") -ne '1') { Fail "ユーザー $User がありません。先に 本物データを入れる.bat を実行してください" }
    # 架空データのときの .env を .env.kakuu に残す（戻すときに使う）。本物に切り替え済みのときは上書きしない
    $cur = Get-EnvValue 'DB_DATABASE'
    if ($cur -eq $KakuuDb) { Copy-Item $ENV_FILE (Join-Path $SHARED '.env.kakuu') -Force }
    # Web予約（WEB_DB_DATABASE がある）は、基幹を本物データにしても架空データの act_webyoyaku を読む。
    # WEB_DB_USERNAME が無いと基幹の DB_USERNAME（act_honban）で繋ぎにいって読めないので、架空データのユーザーを書いておく
    # （2026-12-09 本物データのとき Web予約の DB が読めなかった件の直し。1_設定用\Web予約の設定を足す.bat でも足せる）
    if ((Get-EnvValue 'WEB_DB_DATABASE') -ne '' -and (Get-EnvValue 'WEB_DB_USERNAME') -eq '') {
        $kakuuFile = Join-Path $SHARED '.env.kakuu'
        if ((Test-Path $kakuuFile) -and (Get-EnvValue 'DB_USERNAME' $kakuuFile) -eq $KakuuUser) {
            $webLines = @([IO.File]::ReadAllLines($ENV_FILE) | Where-Object { $_ -notmatch '^WEB_DB_(USERNAME|PASSWORD)=' })
            $webLines += "WEB_DB_USERNAME=$KakuuUser"
            $webLines += ('WEB_DB_PASSWORD="' + (Get-EnvValue 'DB_PASSWORD' $kakuuFile) + '"')
            [IO.File]::WriteAllLines($ENV_FILE, [string[]]$webLines, (New-Object Text.UTF8Encoding $false))
            Write-Host "  Web予約は架空データ（$KakuuUser）のまま繋ぐように WEB_DB_USERNAME・WEB_DB_PASSWORD を書きました"
        } else {
            Write-Host '  Web予約の DB に繋ぐユーザーが決まっていません。あとで 1_設定用\Web予約の設定を足す.bat を実行してください' -ForegroundColor Yellow
        }
    }
    $pass = New-Pass
    Q "alter role $User with login password '$pass'" | Out-Null
    Q "grant connect, temporary on database $Db to $User" | Out-Null
    Set-EnvDb $Db $User $pass
    $pass = $null
    Apply-Env
    Write-Log "db-switch honban ($Db)"
    Write-Host ''
    Write-Host "Web 版を本物データ（$Db）に切り替えました。" -ForegroundColor Green
    Write-Host '  ログインは現行システムと同じ ID・パスワードです（架空データのテスト用 ID は使えません）。'
    Write-Host '  画面から書き込むと、この本物データのコピーが変わります（本番の DB には影響しません）。'
    Write-Host '  戻すときは 3_本物データ\架空データに戻す.bat'
} finally {
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}
