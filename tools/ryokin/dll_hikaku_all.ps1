# 現行の使用料計算 DLL と Web 版の比較を、1回で全部行う（kikan\3_確認用\ryokin_dll比較.bat から呼ばれる）
#
#   1) 接続先を聞く（サーバ・ポート・ユーザーは kikan\api\.env の値を既定にする。パスワードは画面に出さずに聞く）
#   2) 作業フォルダ（<リポジトリ>\作業\dll比較）に、入力 cases.csv を作る（Web 側 php artisan ryokin:dll-cases）
#   3) 現行 DLL（32bit 用）を 32bit の Windows PowerShell 5.1 で呼んで dll_out.csv を作る
#   4) Web 版で同じ入力を計算して比べ、結果を 比較結果.txt に書いて「一致／不一致」を表示する
#
# ・パスワードは画面に出さない・ファイルに書かない。この処理の間だけ環境変数に置き、最後に消す。
# ・.env からは DB_HOST・DB_PORT・DB_USERNAME だけを読む（パスワードの行は読まない）。
# ・DB は読むだけ。
# 2026-12-02 古屋さん依頼「DLL比較の手順を1本に」
$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = [Text.Encoding]::UTF8
$OutputEncoding = [Text.Encoding]::UTF8

$repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$api = Join-Path $repo 'kikan\api'
$php = 'E:\xampp\php\php.exe'
$actDir = 'E:\03_アクト\☆20261126基幹Web移行資料\作業\現行実行環境\act2026実行'
$work = Join-Path $repo '作業\dll比較'
$cases = Join-Path $work 'cases.csv'
$dllOut = Join-Path $work 'dll_out.csv'
$result = Join-Path $work '比較結果.txt'
$ps32 = Join-Path $env:SystemRoot 'SysWOW64\WindowsPowerShell\v1.0\powershell.exe'
if (-not (Test-Path $ps32)) { $ps32 = Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe' }

function Stop-WithMessage([string]$m) { Write-Host ''; Write-Host $m -ForegroundColor Red; exit 1 }
if (-not (Test-Path $php)) { Stop-WithMessage "PHP が見つかりません：$php" }
if (-not (Test-Path (Join-Path $actDir 'Act.Yoyaku.SubModule.dll'))) { Stop-WithMessage "現行の DLL が見つかりません：$actDir" }
New-Item -ItemType Directory -Force $work | Out-Null

# .env から接続先の既定（パスワード以外）
$def = @{ DB_HOST = 'localhost'; DB_PORT = '5432'; DB_USERNAME = '' }
foreach ($line in Get-Content (Join-Path $api '.env') -Encoding UTF8) {
    if ($line -match '^(DB_HOST|DB_PORT|DB_USERNAME)=(.*)$') { $def[$Matches[1]] = $Matches[2].Trim().Trim('"') }
}

Write-Host '=== 現行の使用料計算 DLL と Web 版の比較 ==='
Write-Host '何も入れずに Enter を押すと [ ] の中の値を使います。'
$h = Read-Host "サーバ [$($def.DB_HOST)]"; if ($h -eq '') { $h = $def.DB_HOST }
$p = Read-Host "ポート [$($def.DB_PORT)]"; if ($p -eq '') { $p = $def.DB_PORT }
$u = Read-Host "ユーザー [$($def.DB_USERNAME)]"; if ($u -eq '') { $u = $def.DB_USERNAME }
$d = Read-Host 'データベース [actdb2026_test]（読むだけ。テスト用をおすすめ）'; if ($d -eq '') { $d = 'actdb2026_test' }
$sec = Read-Host 'パスワード（画面には出ません）' -AsSecureString
$bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
try {
    $pw = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)
    # 現行の clsDbs.connInfoStrCreate と同じ形
    $env:KIKAN_PG_CONN = "Server=$h; Port=$p; User Id=$u; Password=$pw; Database=$d;"
    $pw = $null
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}

try {
    Write-Host ''
    Write-Host '[1/3] 入力を作っています…'
    Push-Location $api
    & $php artisan ryokin:dll-cases "--out=$cases"
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage '入力を作れませんでした。' }

    Write-Host '[2/3] 現行の DLL で計算しています（32bit）…'
    & $ps32 -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'dll_compare.ps1') -ActDir $actDir -Cases $cases -Out $dllOut
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $dllOut)) { Stop-WithMessage '現行の DLL で計算できませんでした。' }
    $dllRows = Import-Csv $dllOut -Encoding UTF8
    $retNg = @($dllRows | Where-Object { $_.RET -ne '0' }).Count
    if ($dllRows.Count -gt 0 -and $retNg -eq $dllRows.Count) {
        Stop-WithMessage '現行の DLL がすべて計算エラーでした。接続先（サーバ・ユーザー・パスワード・データベース）を確かめてください。'
    }

    Write-Host '[3/3] Web 版で計算して比べています…'
    $lines = & $php artisan ryokin:dll-cases "--out=$cases" "--compare=$dllOut" 2>&1 | ForEach-Object { "$_" }
    Pop-Location
    $header = @(
        "比較日時：$(Get-Date -Format 'yyyy/MM/dd HH:mm')",
        "接続先：$h / $d（ユーザー $u）",
        "入力：$cases",
        "現行 DLL の結果：$dllOut（うち DLL が計算エラーの件数 $retNg）",
        ''
    )
    [IO.File]::WriteAllLines($result, [string[]]($header + $lines), (New-Object Text.UTF8Encoding $true))

    $summary = $lines | Where-Object { $_ -match '一致 (\d+)、不一致 (\d+)' } | Select-Object -First 1
    Write-Host ''
    if ($summary -match '一致 (\d+)、不一致 (\d+)') {
        $color = if ([int]$Matches[2] -eq 0) { 'Green' } else { 'Yellow' }
        Write-Host ("結果：一致 {0} 件／不一致 {1} 件" -f $Matches[1], $Matches[2]) -ForegroundColor $color
    } else {
        Write-Host '結果を読み取れませんでした。比較結果のファイルを見てください。' -ForegroundColor Yellow
    }
    Write-Host "結果のファイル：$result"
} finally {
    Remove-Item Env:\KIKAN_PG_CONN -ErrorAction SilentlyContinue
}