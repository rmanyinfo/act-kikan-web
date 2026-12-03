# 架空データ版の DB を作る（kikan\1_設定用\架空データ作成.bat から呼ばれる。ふるやさんの PC の PostgreSQL 18（5433）で動かす）
#
#   1) 18 の postgres のパスワードを聞く（画面に出さない・ファイルに書かない。子プロセスに渡す間だけ環境変数に置く）
#   2) actdb2026 → actdb2026_kakuu、web_actdb2022 → web_actdb2022_kakuu を写す
#        pg_dump の出力をそのまま pg_restore に流す（本物のデータのダンプファイルを作らない）
#        持ち主は act_app（Laravel の .env のユーザーで置き換えができるように）。元の DB は読むだけ
#        既に _kakuu があれば、消さずに _kakuu_old_<日時> に名前を変えて残す（聞いてから）
#   3) テスト用のログインパスワードを作り、作業\架空データ\ログイン用_テスト.txt に書く（チャット・Git には出さない）
#   4) php artisan kikan:kakuu-make で置き換える（形の確認が NG なら元に戻り、DB の名前を _wip_ に変えて止まる）
#   5) php artisan kikan:kakuu-check で置換漏れを調べる（結果は 作業\架空データ\置換漏れチェック_<日時>.txt）
#   6) 配布用のダンプ（pg_dump -Fc）を 作業\架空データ\ に作る
#
# 2026-12-02 古屋さん依頼「架空データ化を計画だけでなく実行まで（ローカル18で）」
$ErrorActionPreference = 'Continue'
[Console]::OutputEncoding = [Text.Encoding]::UTF8

$repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$bin = 'E:\PostgreSQL\18\bin'
$port = '5433'
$out = 'E:\03_アクト\☆20261126基幹Web移行資料\作業\架空データ'
$api = Join-Path $repo 'kikan\api'
. (Join-Path $repo 'kikan\scripts\config.ps1')   # $PHP
$stamp = Get-Date -Format 'yyyyMMdd_HHmm'
$pairs = @(@('actdb2026', 'actdb2026_kakuu'), @('web_actdb2022', 'web_actdb2022_kakuu'))

function Say([string]$m, [string]$color = 'Gray') { Write-Host $m -ForegroundColor $color }
function Stop-WithMessage([string]$m) { Say ''; Say "[止めました] $m" 'Red'; Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue; exit 1 }
foreach ($exe in 'psql.exe', 'pg_dump.exe', 'pg_restore.exe', 'createdb.exe') { if (-not (Test-Path (Join-Path $bin $exe))) { Stop-WithMessage "見つかりません：$bin\$exe" } }
if (-not $PHP) { Stop-WithMessage 'PHP が見つかりません（kikan\scripts\config.ps1）' }
$psql = Join-Path $bin 'psql.exe'
function Q([string]$sql, [string]$db = 'postgres') {
    $r = @(& $psql -h localhost -p $port -U postgres -d $db -X -A -t -q -v ON_ERROR_STOP=1 -c $sql 2>$null)
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage "SQL が失敗しました：$sql" }
    return , $r
}
New-Item -ItemType Directory -Force $out | Out-Null

Say '=== 架空データ版の DB を作ります（元の DB は読むだけ） ===' 'Cyan'
$sec = Read-Host 'PostgreSQL 18 の postgres のパスワード' -AsSecureString
$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
try { $env:PGPASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }
try {
    $v = (Q 'show server_version')[0]
    Say "接続しました：PostgreSQL $v（ポート $port）"

    # ── 既に架空データ版があるとき：置き換え済みのものでチェックとダンプだけ行うか、作り直すかを聞く（2026-12-02 追加）
    $reuse = $false
    if ((Q "select count(*) from pg_database where datname in ('actdb2026_kakuu', 'web_actdb2022_kakuu')")[0] -eq '2') {
        Say 'actdb2026_kakuu・web_actdb2022_kakuu が既にあります。'
        $ans = Read-Host 'c＝作り直さずにチェックとダンプだけ行う（おすすめ）／ r＝作り直す（今のものは _old_ に名前を変えて残す）／ それ以外＝やめる'
        if ($ans -eq 'c') { $reuse = $true } elseif ($ans -ne 'r') { Stop-WithMessage 'やめました' }
    }
    if (-not $reuse) {
    # ── 2) 写す
    foreach ($p in $pairs) {
        $src = $p[0]; $dst = $p[1]
        if ((Q "select count(*) from pg_database where datname = '$dst'")[0] -eq '1') {
            $old = "${dst}_old_$stamp"
            $ans = Read-Host "$dst が既にあります。消さずに $old に名前を変えて、作り直しますか？（y で実行）"
            if ($ans -ne 'y') { Stop-WithMessage 'やめました' }
            Q "select pg_terminate_backend(pid) from pg_stat_activity where datname = '$dst' and pid <> pg_backend_pid()" | Out-Null
            Q "alter database $dst rename to $old" | Out-Null
            Say "  残しました：$old"
        }
        $coll = (Q "select datcollate from pg_database where datname = '$src'")[0]
        Say "写しています：$src → $dst（$coll。数分かかります）"
        & (Join-Path $bin 'createdb.exe') -h localhost -p $port -U postgres -O act_app -E UTF8 -l $coll -T template0 $dst
        if ($LASTEXITCODE -ne 0) { Stop-WithMessage "$dst を作れませんでした" }
        # ダンプファイルを作らず、そのまま流し込む
        cmd /c "`"$bin\pg_dump.exe`" -h localhost -p $port -U postgres -Fc $src | `"$bin\pg_restore.exe`" -h localhost -p $port -U postgres -d $dst --no-owner --no-privileges --role=act_app --exit-on-error"
        if ($LASTEXITCODE -ne 0) {
            Q "alter database $dst rename to ${dst}_wip_$stamp" | Out-Null
            Stop-WithMessage "写すのに失敗しました。途中の DB は ${dst}_wip_$stamp に名前を変えました（中身は本物のデータの写しなので、確かめてから消してください）"
        }
        $n1 = (Q "select count(*) from pg_tables where schemaname = 'public'" $src)[0]
        $n2 = (Q "select count(*) from pg_tables where schemaname = 'public'" $dst)[0]
        Say "  表の数：$src $n1 / $dst $n2"
    }

    # ── 3) テスト用のログインパスワード（英数字 12 文字。紛らわしい文字は使わない）
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'.ToCharArray()
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $bytes = New-Object byte[] 12; $rng.GetBytes($bytes)
    $pw = -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
    # Q は配列を1つに包んで返すので @() で包まない（包むと「System.Object[]」と書かれていた。2026-12-02 直し）
    $ids = Q "select btrim(cd) from m_code where cdsyu = 'OPECD' and coalesce(btrim(pass), '') <> '' order by cd limit 3" 'actdb2026_kakuu'
    $txt = Join-Path $out 'ログイン用_テスト.txt'
    @(
        $pw,
        '',
        '↑1行目が、架空データ版（actdb2026_kakuu・act_kikan）のログイン用パスワードです（全オペレーター共通）。',
        "オペレーターID の例：$($ids -join ' / ')（m_code の OPECD の cd。名前は架空）",
        "作成：$(Get-Date -Format 'yyyy-MM-dd HH:mm')",
        'このファイルはチャット・メール・Git に貼らないでください。太田さん・メンバーには口頭か、このファイルを社内で直接渡してください。'
    ) | Set-Content $txt -Encoding UTF8
    $pw = $null
    Say "ログイン用のパスワードを書きました：$txt"

    # ── 4) 置き換え
    Say ''
    Say '=== 置き換え（kikan:kakuu-make） ===' 'Cyan'
    Push-Location $api
    & $PHP artisan kikan:kakuu-make --db=actdb2026_kakuu --web=web_actdb2022_kakuu "--oppass-file=$txt"
    $mk = $LASTEXITCODE
    Pop-Location
    if ($mk -ne 0) {
        foreach ($p in $pairs) { Q "select pg_terminate_backend(pid) from pg_stat_activity where datname = '$($p[1])' and pid <> pg_backend_pid()" | Out-Null; Q "alter database $($p[1]) rename to $($p[1])_wip_$stamp" | Out-Null }
        Stop-WithMessage "置き換えに失敗しました。DB は *_wip_$stamp に名前を変えました（本物のデータの写しのままなので、配らずに確かめてから消してください）"
    }

    } else {
        Say '作り直さずに、今の actdb2026_kakuu・web_actdb2022_kakuu でチェックとダンプを行います（ログイン用_テスト.txt はそのまま）'
    }

    # ── 5) 置換漏れチェック
    Say ''
    Say '=== 置換漏れチェック（kikan:kakuu-check） ===' 'Cyan'
    $chk = Join-Path $out "置換漏れチェック_$stamp.txt"
    Push-Location $api
    # 元の web_actdb2022 は act_app では読めないので、このチェックの間だけ postgres で繋ぐ（環境変数は .env より優先される。終わったら消す）
    $env:DB_USERNAME = 'postgres'; $env:DB_PASSWORD = $env:PGPASSWORD
    try {
        & $PHP artisan kikan:kakuu-check --src=actdb2026 --dst=actdb2026_kakuu --src-web=web_actdb2022 --dst-web=web_actdb2022_kakuu 2>&1 | Tee-Object -FilePath $chk
        $ck = $LASTEXITCODE
    } finally { Remove-Item Env:DB_USERNAME, Env:DB_PASSWORD -ErrorAction SilentlyContinue }
    Pop-Location
    if ($ck -ne 0) { Stop-WithMessage "置換漏れチェックで NG がありました（$chk）。配布用のダンプは作りません" }

    # ── 6) 配布用ダンプ
    Say ''
    Say '=== 配布用のダンプ ===' 'Cyan'
    foreach ($p in $pairs) {
        $f = Join-Path $out ("{0}_{1}.dump" -f $p[1], (Get-Date -Format 'yyyyMMdd'))
        & (Join-Path $bin 'pg_dump.exe') -h localhost -p $port -U postgres -Fc --no-owner --no-privileges -f $f $p[1]
        if ($LASTEXITCODE -ne 0) { Stop-WithMessage "ダンプに失敗しました：$($p[1])" }
        Say ("  {0}（{1} MB）" -f $f, [math]::Round((Get-Item $f).Length / 1MB, 1))
    }
    Say ''
    Say "できました。結果は $out にあります。" 'Green'
} finally {
    Remove-Item Env:PGPASSWORD, Env:DB_USERNAME, Env:DB_PASSWORD -ErrorAction SilentlyContinue
}
