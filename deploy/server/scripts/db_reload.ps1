# ============================================================
#  共用 DB（架空データ版。既定 act_kikan）を、架空データ版のダンプから作り直す
#    2_困ったとき\DB入れ直し.bat から呼ぶ。NASB の上でも、ふるやさんの PC から（-DbHost に NASB の IP）でも動く。
#
#    ・今の DB は消さない。<DB名>_old_<日時> に名前を変えて残す（要らなくなったら、確かめてから手で消す）
#    ・作り直す前に必ず確認する（DB 名を入力したときだけ進む）
#    ・DB に繋いでいる人（Web 版・メンバー）は切断される
#    ・誰が・いつ・どのダンプで入れ直したかを、DB のコメントと db_reload.log に残す
#    ・管理ユーザー（postgres）のパスワードはこの画面で入力するだけ。ファイル・コマンドには書かない
#
#    -Dump <ダンプ>   … 架空データ版のダンプ（pg_dump -Fc。actdb2026_kakuu_YYYYMMDD.dump）
#    -DbHost / -Port  … 既定 127.0.0.1 / 5432（NASB の上で動かすとき）
#    -Db / -Owner     … 既定 act_kikan / act_kikan（共用 DB とその持ち主のユーザー）
#
#    -Web             … Web予約の DB（架空データ版 web_actdb2022_kakuu_YYYYMMDD.dump）を入れる。既定の DB 名は act_webyoyaku
#                       （2_困ったとき\Web予約DB入れ直し.bat。持ち主は基幹と同じ act_kikan なので、.env は WEB_DB_DATABASE だけ足せばよい）
#                       2026-12-09 NASB（テストサーバー）に Web予約を載せる準備（ふるやさん：本番には上げない、NASB はテストサーバー）
#
#  本物のデータのダンプ（actdb2026・web_actdb2022 のもの）は使わない。ファイル名に kakuu が入っていないと止める。
#  2026-12-02 古屋さん依頼「NASB に共用の DB を1つ（架空データ）。入れ直し bat は共用 DB を作り直す1本」
# ============================================================
param(
    [string]$Dump = '',
    [string]$DbHost = '127.0.0.1',
    [string]$Port = '5432',
    [string]$Db = 'act_kikan',
    [string]$Owner = 'act_kikan',
    [string]$Locale = 'Japanese_Japan.932',
    [string]$DumpDir = 'C:\act-kikan-dump',  # ダンプの置き場所（Web の公開フォルダ C:\Apache24 の外。2026-12-03）
    [switch]$Web                             # Web予約の DB を入れる（2026-12-09）
)
$ErrorActionPreference = 'Stop'
# 置き場所（この ps1 は scripts\ にあるので1つ上。2026-12-03 bat のフォルダ整理）
$BASE = Split-Path -Parent $PSScriptRoot
function Fail([string]$msg) { Write-Host ''; Write-Host "[止めました] $msg" -ForegroundColor Red; exit 1 }

# PostgreSQL の道具（18 を探す）
$bin = @('C:\Program Files\PostgreSQL\18\bin', 'E:\PostgreSQL\18\bin') | Where-Object { Test-Path (Join-Path $_ 'pg_restore.exe') } | Select-Object -First 1
if (-not $bin) { Fail 'PostgreSQL 18 の bin（psql・pg_restore）が見つかりません' }
$psql = Join-Path $bin 'psql.exe'

# Web予約の DB のときの既定（DB 名を指定していなければ act_webyoyaku。基幹の act_kikan には入れない）
if ($Web -and -not $PSBoundParameters.ContainsKey('Db')) { $Db = 'act_webyoyaku' }
if ($Web -and $Db -in @('act_kikan', 'act_kikan_honban')) { Fail "Web予約の DB を基幹の DB（$Db）に入れることはできません" }
if (-not $Web -and $Db -like '*webyoyaku*') { Fail "$Db は Web予約の DB です。2_困ったとき\Web予約DB入れ直し.bat を使ってください" }

if (-not $Dump -and $Web) {
    $cand = Get-ChildItem $DumpDir, $BASE, (Join-Path $BASE 'incoming') -Filter 'web_actdb2022_kakuu_*.dump' -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
    if ($cand) { $Dump = $cand.FullName }
}
if (-not $Dump -and -not $Web) {
    # 基幹の DB（actdb2026_kakuu_*.dump）だけを候補にする。Web 予約の DB（web_actdb2022_kakuu_*.dump）は名前の順で先に来て
    # 間違って選ばれていた（2026-12-02 NASB で m_code が無い DB ができた）ので外す
    $cand = Get-ChildItem $DumpDir, $BASE, (Join-Path $BASE 'incoming') -Filter 'actdb2026_kakuu_*.dump' -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
    if ($cand) { $Dump = $cand.FullName }
}
$want = if ($Web) { 'web_actdb2022_kakuu_*.dump' } else { 'actdb2026_kakuu_*.dump' }
if (-not $Dump -or -not (Test-Path $Dump)) { Fail "ダンプが見つかりません。-Dump で指定するか、$DumpDir に $want を置いてください" }
if ((Split-Path $Dump -Leaf) -notmatch 'kakuu') { Fail '架空データ版のダンプ（ファイル名に kakuu が入っているもの）だけを使えます' }
if (-not $Web -and (Split-Path $Dump -Leaf) -like 'web_*') { Fail 'Web 予約の DB のダンプ（web_…）です。基幹の DB のダンプ（actdb2026_kakuu_….dump）を指定してください' }
if ($Web -and (Split-Path $Dump -Leaf) -notlike 'web_*') { Fail '基幹の DB のダンプです。Web予約の DB のダンプ（web_actdb2022_kakuu_….dump）を指定してください' }
if ($Db -notmatch '^[a-z0-9_]+$' -or $Owner -notmatch '^[a-z0-9_]+$') { Fail 'DB 名・ユーザー名は英小文字・数字・_ だけにしてください' }

Write-Host ''
Write-Host "ダンプ　：$Dump（$([math]::Round((Get-Item $Dump).Length / 1MB, 1)) MB）"
Write-Host "接続先　：${DbHost}:$Port"
Write-Host "作り直す：$Db（持ち主 $Owner）"
$who = Read-Host '記録用に、あなたの名前を入力してください'
$sec = Read-Host 'PostgreSQL の管理ユーザー（postgres）のパスワード' -AsSecureString
$bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)

function Q([string]$sql, [string]$dbname = 'postgres') {
    # 日本語の入った SQL（DB のコメント）は、Windows が psql に Shift_JIS で渡すので、その旨を psql に伝える
    # （2026-12-02 NASB で「符号化方式 UTF8 に対する不正なバイト列」で止まったため）
    $env:PGCLIENTENCODING = if ([Text.Encoding]::Default.CodePage -eq 932) { 'SJIS' } else { 'UTF8' }
    try { $out = @(& $psql -h $DbHost -p $Port -U postgres -d $dbname -X -A -t -q -v ON_ERROR_STOP=1 -c $sql 2>&1) }
    finally { Remove-Item Env:PGCLIENTENCODING -ErrorAction SilentlyContinue }
    if ($LASTEXITCODE -ne 0) { Fail "SQL が失敗しました：$($out -join ' ')" }
    return ($out -join "`n").Trim()
}

try {
    # パスワードは子プロセス（psql など）に渡す間だけ環境変数に置き、最後に必ず消す
    $env:PGPASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)

    if ((Q "select count(*) from pg_roles where rolname = '$Owner'") -ne '1') {
        Fail "ユーザー $Owner がありません。docs\サーバー配置手順.md の「DB を用意する」で先に作ってください"
    }
    $exists = (Q "select count(*) from pg_database where datname = '$Db'") -eq '1'
    $old = ''
    if ($exists) {
        $conn = Q "select count(*) from pg_stat_activity where datname = '$Db'"
        $old = '{0}_old_{1}' -f $Db, (Get-Date -Format 'yyyyMMdd_HHmm')
        Write-Host ''
        Write-Host "今の $Db は消さずに「$old」に名前を変えて残します。いま繋いでいる接続 $conn 件は切断されます。" -ForegroundColor Yellow
        $ans = Read-Host "作り直すなら、DB 名（$Db）を入力してください"
        if ($ans -ne $Db) { Write-Host 'やめました（何も変えていません）。'; exit 0 }
        # 繋いでいる人を切って、名前を変える
        Q "select pg_terminate_backend(pid) from pg_stat_activity where datname = '$Db' and pid <> pg_backend_pid()" | Out-Null
        Q "alter database $Db rename to $old" | Out-Null
        Write-Host "残しました：$old"
    } else {
        $ans = ([string](Read-Host "$Db を新しく作ります。よろしいですか？（y で実行）")).Trim().ToLower()
        # y で始まれば y（yy・yes も）。2026-12-03 yy の件の直し
        if ($ans -notmatch '^[yｙ]') { Write-Host 'やめました（何も変えていません）。'; exit 0 }
    }

    Write-Host "作っています：$Db"
    & (Join-Path $bin 'createdb.exe') -h $DbHost -p $Port -U postgres -O $Owner -E UTF8 -l $Locale -T template0 $Db
    if ($LASTEXITCODE -ne 0) { Fail "$Db を作れませんでした（$old に残した DB はそのままです。名前を戻すときは alter database $old rename to $Db）" }
    Write-Host '復元しています（数分かかります）'
    # 持ち主を $Owner にして入れる（元の DB のユーザー名・権限は持ち込まない）
    & (Join-Path $bin 'pg_restore.exe') -h $DbHost -p $Port -U postgres -d $Db --no-owner --no-privileges --role=$Owner --exit-on-error $Dump
    if ($LASTEXITCODE -ne 0) { Fail '復元に失敗しました。上のメッセージを確かめてください' }

    $stamp = Get-Date -Format 'yyyy-MM-dd HH:mm'
    $note = "架空データ版 $(Split-Path $Dump -Leaf) を $stamp に $who が入れ直し"
    Q "comment on database $Db is '$($note.Replace("'", "''"))'" | Out-Null
    $tables = Q "select count(*) from pg_tables where schemaname = 'public'" $Db
    # 中身の確かめ：基幹は m_code、Web予約は会員（web_kokyaku）の行数
    $checkTable = if ($Web) { 'web_kokyaku' } else { 'm_code' }
    $codes = Q "select count(*) from $checkTable" $Db
    Add-Content -Path (Join-Path $BASE 'db_reload.log') -Encoding UTF8 -Value ("{0}`t{1}`t{2}`t{3}`t{4}`told={5}`ttables={6}" -f $stamp, $who, $env:COMPUTERNAME, $Db, (Split-Path $Dump -Leaf), $old, $tables)
    Write-Host ''
    Write-Host "入れ直しました：$Db（テーブル $tables、$checkTable $codes 行）" -ForegroundColor Green
    if ($old) { Write-Host "前の DB は $old に残っています。" }
    Write-Host 'Web 版は次の画面操作から新しい DB を使います（再起動は要りません）。'
} finally {
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}
