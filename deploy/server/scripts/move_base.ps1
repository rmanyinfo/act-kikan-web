# ============================================================
#  Web 版一式の置き場所を移す（既定：今のフォルダ → C:\Apache24\htdocs_kikan）
#    1_設定用\置き場所を移す.bat から呼ぶ（今の置き場所 C:\act-kikan にある .bat を、管理者として実行）。元のフォルダは消さない。
#
#    1. 確認：管理者か、移す先が空か、移す先がどの DocumentRoot の中でもないか、今の版の Apache 設定のひな形が新しいか
#    2. PHP 8.5 の FastCGI（タスク）を止める
#    3. 一式を写す（robocopy。current のジャンクションは写さず、移す先で張り直す。ダンプ *.dump とログイン用の txt は写さない）
#    4. 移す先で current を張り直し、.env を写して設定を固め直す（config:cache は置き場所のパスを覚えるため）
#    5. 移す先の 常駐登録（タスクの php-cgi の場所を新しくする）→ Apache設定（Web 版の Apache 設定を新しい場所で作り直す）→ 初回確認
#
#  ダンプ（架空データの *.dump）は、Web の公開フォルダ（C:\Apache24）の下に置かないため、別の場所（既定 C:\act-kikan-dump）に写す。
#  戻し方は docs\サーバー配置手順.md の「置き場所を移す」と、最後に出るメッセージ。
#
#  2026-12-03 古屋さん決定「NASB の Web 版一式を Apache24 の下（htdocs_kikan）へ。ほかのサイトと同じ並びに」
# ============================================================
param(
    [string]$To = 'C:\Apache24\htdocs_kikan',
    [string]$DumpDir = 'C:\act-kikan-dump',
    [switch]$NoTask,     # 試験用：タスクの登録をしない
    [switch]$NoApache,   # 試験用：Apache の設定をしない
    [switch]$Yes         # 試験用：確認を聞かない
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$From = $BASE
Step '1. 確認'
$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin -and -not ($NoTask -and $NoApache)) { Fail '管理者として実行してください（1_設定用\置き場所を移す.bat を右クリック →「管理者として実行」）' }
$To = [IO.Path]::GetFullPath($To).TrimEnd('\')
if ($To -ieq $From.TrimEnd('\')) { Fail "移す先が今の場所と同じです：$To" }
if ((Test-Path $To) -and (Get-ChildItem $To -Force | Select-Object -First 1)) { Fail "移す先 $To にもう何か入っています。空のフォルダか、無い場所を指定してください（上書きしません）" }
$cur = Get-CurrentRelease
if (-not $cur) { Fail '配信している版（current）がありません。先に サーバー更新.bat を実行してください' }
$verName = Split-Path $cur -Leaf
# Apache 設定のひな形が新しいか（403 の直し＝旧式の Allow を含むか）。古いと、作り直した設定で 403 になる
$tpl = Join-Path $cur 'deploy\server\apache\httpd-act-kikan.conf.template'
if (-not (Test-Path $tpl) -or -not ((Get-Content $tpl -Raw) -match 'access_compat_module')) {
    Fail "配信中の版（$verName）の Apache 設定のひな形が古い版です。先に新しいリリース zip を incoming に置いて サーバー更新.bat を実行してください"
}
# 移す先が、既存のサイトの DocumentRoot の中に入らないこと（.env などが Web から見えないように）
$docRoots = @()
foreach ($cf in @($HTTPD_CONF) + @(Get-ChildItem (Join-Path $APACHE_ROOT 'conf\extra') -Filter '*.conf' -ErrorAction SilentlyContinue | ForEach-Object FullName)) {
    if (-not (Test-Path $cf)) { continue }
    foreach ($m in (Select-String -Path $cf -Pattern '^\s*(DocumentRoot|Alias|ScriptAlias)\s+(\S+\s+)?"?([A-Za-z]:[^"\s]*)"?' -AllMatches)) {
        foreach ($mm in $m.Matches) { $docRoots += ($mm.Groups[3].Value -replace '/', '\').TrimEnd('\') }
    }
}
foreach ($d in ($docRoots | Sort-Object -Unique)) {
    if (($To + '\').StartsWith($d + '\', [StringComparison]::OrdinalIgnoreCase)) { Fail "移す先 $To は、Apache の公開フォルダ $d の中です。.env などが Web から見えてしまうので、別の場所にしてください" }
}
Write-Host "今の置き場所：$From"
Write-Host "移す先　　　：$To"
Write-Host "配信中の版　：$verName"
Write-Host "ダンプの置き場所：$DumpDir（公開フォルダの外）"
Write-Host "Web から開ける範囲（server.config.ps1 の `$LAN）：$LAN"
Write-Host "既存の公開フォルダ（この中には入らないことを確かめた）：$(($docRoots | Sort-Object -Unique) -join ', ')"
if (-not ($Yes -or (Confirm-Yes '移しますか？（y で実行。元のフォルダは消しません）'))) { Write-Host 'やめました（何も変えていません）。'; exit 0 }

Step '2. PHP 8.5 の FastCGI を止める'
if (-not $NoTask) { Stop-Serve; Write-Host '止めました（Web 版は、5. が終わるまで開けません。既存のサイトは動いたまま）' }

Step '3. 一式を写す'
New-Item -ItemType Directory -Force $To | Out-Null
# /XJ：ジャンクション（current）は写さない。/XF：ダンプとログイン用の txt は公開フォルダの下に置かない
& robocopy $From $To /E /XJ /COPY:DAT /DCOPY:DAT /R:1 /W:1 /NFL /NDL /NP /XF '*.dump' 'ログイン用*.txt' | Out-Null
if ($LASTEXITCODE -ge 8) { Fail "写すのに失敗しました（robocopy $LASTEXITCODE）。元の $From はそのままです。2. で止めた FastCGI は、元の 1_設定用\常駐登録.bat で起動し直せます" }
$dumps = Get-ChildItem $From -Filter '*.dump' -File -ErrorAction SilentlyContinue
if ($dumps) {
    New-Item -ItemType Directory -Force $DumpDir | Out-Null
    $dumps | ForEach-Object { Copy-Item $_.FullName (Join-Path $DumpDir $_.Name) -Force }
    Write-Host "ダンプを $DumpDir に写しました：$(($dumps | ForEach-Object Name) -join ', ')"
}
Write-Host "写しました：$From → $To"

Step '4. current を張り直し、設定を固め直す'
$newRel = Join-Path $To "releases\$verName"
if (-not (Test-Path (Join-Path $newRel 'kikan\api\artisan'))) { Fail "移す先に版がありません：$newRel" }
cmd /c mklink /J "$To\current" "$newRel" | Out-Null
if (-not (Test-Path (Join-Path $To 'current\kikan\api\artisan'))) { Fail "current を張れませんでした：$To\current → $newRel" }
$api = Join-Path $To 'current\kikan\api'
Copy-Item (Join-Path $To 'shared\.env') (Join-Path $api '.env') -Force
Push-Location $api
try {
    & (Join-Path $To 'php\php.exe') artisan config:cache
    if ($LASTEXITCODE -ne 0) { Fail 'config:cache に失敗しました' }
} finally { Pop-Location }
Write-Log "move-base $From -> $To ($verName)"
Add-Content -Path (Join-Path $To 'log\server.log') -Encoding UTF8 -Value ("{0}`tmoved from {1}" -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $From) -ErrorAction SilentlyContinue

$apacheCode = 0
Step '5. 常駐登録 → Apache 設定 → 初回確認（移す先の道具で）'
if (-not $NoTask) {
    Write-Host '常駐登録：「登録し直しますか？」と聞かれたら y'
    & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $To 'register_task.ps1')
}
if (-not $NoApache) {
    Write-Host 'Apache 設定：Web 版の設定ファイルを新しい場所で作り直します（前の設定は控えます）。「再起動しますか？」と聞かれたら y'
    & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $To 'apache_setup.ps1')
    $apacheCode = $LASTEXITCODE
}
& powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $To 'check.ps1')

# Apache を再起動していなければ「移しました」とは出さない（2026-12-03 yy と打って再起動がやめになったのに「移しました」と出た件）
$pending = (-not $NoApache) -and ($apacheCode -ne 0 -or (Test-ApacheRestartPending) -eq $true)
if ($pending) {
    Write-Log "move-base: apache restart pending (apache_setup exit $apacheCode)"
    Write-Host ''
    Write-Host "一式は $To に写しましたが、まだ終わっていません。" -ForegroundColor Red
    Write-ApacheRestartWarning $To
    Write-Host '再起動のあと、初回確認.bat で「すべて OK」になれば移し終わりです。'
    exit 2
}

Write-Host ''
Write-Host "移しました。これからは $To の .bat を使ってください（元の $From は残してあります）。" -ForegroundColor Green
Write-Host "数日使って問題なければ、元の $From は名前を変えて（例：$From`_old）残すか、確かめてから手で消してください。"
Write-Host ''
Write-Host '戻すとき：' -ForegroundColor Yellow
Write-Host "  1. C:\Apache24\conf\extra\httpd-act-kikan.conf.bak_<日時>（Apache 設定が作った控え）を httpd-act-kikan.conf に写す → httpd -t → Apache を再起動"
Write-Host "  2. 元の $From\1_設定用\常駐登録.bat を管理者として実行（y）"
