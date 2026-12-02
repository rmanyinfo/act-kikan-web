# ============================================================
#  この PC の XAMPP の Apache から Web 版（開発用）の設定を外す
#    kikan\Apache開発設定を戻す.bat から呼ぶ。何も消さない（今の httpd.conf も控える）。
#    httpd.conf から Include の行（とその上のコメント）だけを外し、httpd -t で確かめる。
#    conf\extra\httpd-act-kikan-dev.conf は残す（Include が無ければ読まれない）。
#  2026-12-03 古屋さん依頼「Apache で動かす形に変えて環境を整える」
# ============================================================
param([string]$ApacheRoot = 'E:\xampp\apache')
$ErrorActionPreference = 'Stop'
function Fail([string]$m) { Write-Host ''; Write-Host "[止めました] $m" -ForegroundColor Red; exit 1 }

$httpd = Join-Path $ApacheRoot 'bin\httpd.exe'
$conf = Join-Path $ApacheRoot 'conf\httpd.conf'
$include = 'Include conf/extra/httpd-act-kikan-dev.conf'
if (-not (Test-Path $conf)) { Fail "httpd.conf が見つかりません：$conf" }

$lines = Get-Content $conf
if (-not ($lines | Where-Object { $_.Trim() -eq $include })) { Write-Host 'Web 版（開発用）の Include は入っていません。何もしません。'; exit 0 }
$stamp = Get-Date -Format 'yyyyMMdd_HHmm'
Copy-Item $conf "$conf.before_restore_$stamp"
Write-Host "今の httpd.conf を控えました：$conf.before_restore_$stamp"
$out = New-Object Collections.Generic.List[string]
foreach ($l in $lines) {
    if ($l.Trim() -eq $include) { continue }
    if ($l -like '# Act kikan Web dev (added by apache_dev_setup.ps1*') { continue }
    $out.Add($l)
}
[IO.File]::WriteAllLines($conf, $out, [Text.Encoding]::Default)   # 元の httpd.conf と同じ文字コード（ANSI）
$t = (cmd /c "`"$httpd`" -t 2>&1" | Out-String).Trim()
Write-Host $t
if ($t -notmatch 'Syntax OK') {
    Copy-Item "$conf.before_restore_$stamp" $conf -Force
    Fail '構文の確認で失敗したので、元に戻しました。上のメッセージを確かめてください'
}
Write-Host ''
Write-Host '外しました。XAMPP のコントロールパネルで Apache を Stop → Start してください。' -ForegroundColor Green
