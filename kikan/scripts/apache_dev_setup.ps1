# ============================================================
#  この PC の XAMPP の Apache に Web 版（開発用、ポート 8081）を足す
#    kikan\1_設定用\Apache開発設定.bat から呼ぶ。何も消さない。
#    1. 確認：httpd.exe・mod_php があるか、8081 が空いているか（もう足してあれば、作り直すだけ）
#    2. httpd.conf と conf\extra を日付付きで控える
#    3. conf\extra\httpd-act-kikan-dev.conf を作る（テンプレートから）
#    4. httpd.conf の最後に Include を 1 行足す（ほかの行は変えない）
#    5. httpd -t で構文を確かめる。だめなら httpd.conf を控えから戻して止まる
#    Apache の再起動はしない（XAMPP のコントロールパネルで Stop → Start してもらう）
#  戻すとき：kikan\2_困ったとき\Apache開発設定を戻す.bat
#  2026-12-03 古屋さん依頼「Apache で動かす形に変えて環境を整える（NASB と同じ構成に寄せる）」
# ============================================================
param(
    [string]$ApacheRoot = 'E:\xampp\apache',
    [int]$Port = 8081
)
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\config.ps1"
function Fail([string]$m) { Write-Host ''; Write-Host "[止めました] $m" -ForegroundColor Red; exit 1 }
function Step([string]$t) { Write-Host ''; Write-Host "=== $t ===" -ForegroundColor Cyan }

$httpd = Join-Path $ApacheRoot 'bin\httpd.exe'
$conf = Join-Path $ApacheRoot 'conf\httpd.conf'
$extra = Join-Path $ApacheRoot 'conf\extra'
$actConf = Join-Path $extra 'httpd-act-kikan-dev.conf'
$include = 'Include conf/extra/httpd-act-kikan-dev.conf'
$public = Join-Path $API_DIR 'public'
$tpl = Join-Path $PSScriptRoot 'apache\httpd-act-kikan-dev.conf.template'

Step '1. 確認'
if (-not (Test-Path $httpd)) { Fail "httpd.exe が見つかりません：$httpd（-ApacheRoot で場所を指定してください）" }
if (-not (Test-Path $conf)) { Fail "httpd.conf が見つかりません：$conf" }
$mods = (cmd /c "`"$httpd`" -M 2>&1" | Out-String)
if ($mods -notmatch 'php_module') { Fail 'Apache に PHP（mod_php）が読み込まれていません。XAMPP の httpd-xampp.conf を確かめてください' }
$already = (Get-Content $conf) | Where-Object { $_.Trim() -eq $include }
if ((Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) -and -not $already) {
    Fail "ポート $Port はほかのソフトが使っています。-Port で別の番号を指定してください"
}
if (-not (Test-Path (Join-Path $public 'index.php'))) { Fail "公開するフォルダがありません：$public" }
Write-Host "Apache：$ApacheRoot"
Write-Host "公開するフォルダ：$public（ポート $Port、この PC だけ）"
if (-not (Test-Path (Join-Path $public 'spa.html'))) { Write-Host '[注意] 画面がまだビルドされていません（spa.html が無い）。あとで kikan\3_画面ビルド.bat を実行してください' -ForegroundColor Yellow }

$stamp = Get-Date -Format 'yyyyMMdd_HHmm'
Step '2. httpd.conf と conf\extra を控える'
$bak = "$conf.bak_act-kikan-dev_$stamp"
Copy-Item $conf $bak
Copy-Item $extra "$extra.bak_act-kikan-dev_$stamp" -Recurse
Write-Host "控えました：$bak"
Write-Host "控えました：$extra.bak_act-kikan-dev_$stamp"

Step '3. Web 版の設定ファイルを作る'
$fw = { param($p) $p -replace '\\', '/' }
$text = (Get-Content $tpl -Raw).Replace('{{PORT}}', [string]$Port).Replace('{{PUBLIC}}', (& $fw $public)).Replace('{{DATE}}', (Get-Date -Format 'yyyy-MM-dd HH:mm'))
# 日本語のフォルダ名（03_アクト）を含むので UTF-8（BOM なし）で書く（Apache は設定の中のパスを UTF-8 として読む。2026-12-03 確認）
[IO.File]::WriteAllText($actConf, $text, (New-Object Text.UTF8Encoding $false))
Write-Host "作りました：$actConf"

Step '4. httpd.conf に Include を 1 行足す'
if ($already) { Write-Host 'もう入っています（足しません）' }
else {
    Add-Content -Path $conf -Encoding ASCII -Value @('', "# Act kikan Web dev (added by apache_dev_setup.ps1 on $stamp. To undo: kikan\Apache-dev-restore / remove this line)", $include)
    Write-Host "足しました：$include"
}

Step '5. 構文の確認（httpd -t）'
$out = (cmd /c "`"$httpd`" -t 2>&1" | Out-String).Trim()
Write-Host $out
if ($out -notmatch 'Syntax OK') {
    Copy-Item $bak $conf -Force
    Fail "構文の確認で失敗したので、httpd.conf を控え（$bak）から戻しました。上のメッセージを確かめてください"
}

Write-Host ''
Write-Host '設定しました。XAMPP のコントロールパネルで Apache を Stop → Start してください。' -ForegroundColor Green
Write-Host "そのあと http://127.0.0.1:$Port/ を開きます（画面は kikan\3_画面ビルド.bat でビルドしたものが出ます）。"
Write-Host 'ほかのサイト（80・443）の設定は変えていません。'
