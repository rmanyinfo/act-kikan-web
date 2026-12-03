# ============================================================
#  社内サーバーの更新（incoming に置いたリリース zip を展開して、配信する版を切り替える）
#    サーバー更新.bat から呼ぶ。途中で失敗したらそこで止まる（配信中の版はそのまま）。何も消さない。
#
#    -Zip <パス>  … 使う zip を指定する（省略すると incoming の一番新しい zip）
#    -NoRestart   … 最後に配信を再起動しない
#
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
#    NASB 向けに作り直し：サーバーでは git・composer・npm を使わない。ビルド済みの zip を展開するだけ。
# ============================================================
param(
    [string]$Zip = '',
    [switch]$NoRestart
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

Step '0. 確認'
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP（docs\サーバー配置手順.md の「PHP を置く」）" }
if (-not (Test-Path $ENV_FILE)) { Fail ".env がありません：$ENV_FILE（docs\サーバー配置手順.md の「.env を作る」）" }
foreach ($d in @($INCOMING, $RELEASES, $LOG_DIR)) { if (-not (Test-Path $d)) { New-Item -ItemType Directory $d | Out-Null } }

if (-not $Zip) {
    $z = Get-ChildItem $INCOMING -Filter 'act-kikan-web_*.zip' | Sort-Object Name -Descending | Select-Object -First 1
    if (-not $z) { Fail "リリース zip がありません。ふるやさんの PC の kikan\4_リリース作成.bat で作った zip を $INCOMING に置いてください" }
    $Zip = $z.FullName
}
$name = [IO.Path]::GetFileNameWithoutExtension($Zip)
$dest = Join-Path $RELEASES $name
Write-Host "使う zip：$Zip"
if (Test-Path $dest) {
    # 2026-12-03 NASB で、入れ終わった zip が incoming に残っていて2回目に「展開済み」で止まり、困ったように見えたので言い方を変えた
    #   配信中の版なら：何もしなくて大丈夫と出し、道具の並べ直しだけ行って正常に終わる
    #   配信中でない（前の版に戻したあと等）なら：その版に戻す方法を案内して止める（展開し直しはしない）
    $cur = Get-CurrentRelease
    if ($cur -and ((Split-Path $cur -Leaf) -eq $name)) {
        Write-Host ''
        Write-Host "この zip（$name）はもう入っていて、いま配信している版です。何もしなくて大丈夫です。" -ForegroundColor Green
        Write-Host '（新しい版を入れるときは、新しい zip を incoming に置いてから、もう一度 サーバー更新.bat）'
        & (Join-Path $dest 'deploy\server\scripts\sync_tools.ps1') -Base $BASE -From (Join-Path $dest 'deploy\server')
        exit 0
    }
    Fail "この zip（$name）は前に入れたことがあります（展開済み：$dest）。いま配信しているのは $(if ($cur) { Split-Path $cur -Leaf } else { 'なし' }) です。この版に戻すときは 2_困ったとき\前の版に戻す.bat を使ってください。新しい版を入れるときは、新しい zip を incoming に置いてください"
}

Step '1. zip を展開する'
Add-Type -AssemblyName System.IO.Compression.FileSystem
# 日本語のファイル名があるので UTF-8 として読む
[IO.Compression.ZipFile]::ExtractToDirectory($Zip, $dest, [Text.Encoding]::UTF8)
$api = Join-Path $dest 'kikan\api'
foreach ($f in @('public\spa.html', 'public\index.php', 'vendor\autoload.php', 'artisan')) {
    if (-not (Test-Path (Join-Path $api $f))) { Fail "zip の中身が足りません：kikan\api\$f（リリース作成.bat で作り直してください）" }
}
if (Test-Path (Join-Path $dest 'VERSION.txt')) { Get-Content (Join-Path $dest 'VERSION.txt') -Encoding UTF8 | ForEach-Object { Write-Host "  $_" } }

Step '2. .env を写して設定を固める'
Copy-Item $ENV_FILE (Join-Path $api '.env')
Push-Location $api
try {
    Run 'config:cache' { & $PHP artisan config:cache }
    if ($DB_READY) { Run 'kikan:server-check' { & $PHP artisan kikan:server-check } }
    else { Run 'kikan:server-check' { & $PHP artisan kikan:server-check --no-db } }
} finally { Pop-Location }

Step '3. 配信する版を切り替える'
$prev = Get-CurrentRelease
Set-CurrentRelease $dest
Write-Host "切り替えました：$(Split-Path $dest -Leaf)（前の版：$(if ($prev) { Split-Path $prev -Leaf } else { 'なし' })）"
Write-Log "update $name (prev: $prev)"

Step '4. サーバー用の道具を新しい版のものにする'
# 新しい版の scripts\sync_tools.ps1 で写す（server.config.ps1 は上書きしない。サブフォルダ 1_設定用\・2_困ったとき\・scripts\ ごと写し、
# 一番上に残った古い bat・ps1 は _to_delete へ移す）。2026-12-03 bat のフォルダ整理
& (Join-Path $dest 'deploy\server\scripts\sync_tools.ps1') -Base $BASE -From (Join-Path $dest 'deploy\server')

if (-not $NoRestart) {
    Step '5. 配信の再起動'
    Restart-Serve
}

Write-Host ''
Write-Host "更新が終わりました。ブラウザで http://（このサーバーの IP）:$PORT/ を開き、右下のビルド日時が新しいことを確かめてください。" -ForegroundColor Green
