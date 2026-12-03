# ============================================================
#  配信する版を前の版に戻す（releases に残っている版に current を付け替えるだけ。何も消さない）
#    2_困ったとき\前の版に戻す.bat から呼ぶ。
#    -To <版の名前>  … 戻す先を指定する（省略すると、いまの版の1つ前）
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================
param([string]$To = '')
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

$all = @(Get-ChildItem $RELEASES -Directory | Sort-Object Name)
if ($all.Count -eq 0) { Fail "版がありません：$RELEASES" }
$cur = Get-CurrentRelease
Write-Host '残っている版（* がいま配信している版）：'
foreach ($r in $all) { Write-Host ("  {0} {1}" -f $(if ($cur -and ($r.FullName -eq $cur)) { '*' } else { ' ' }), $r.Name) }

if ($To) {
    $target = $all | Where-Object { $_.Name -eq $To } | Select-Object -First 1
    if (-not $target) { Fail "その版はありません：$To" }
} else {
    $idx = -1
    for ($i = 0; $i -lt $all.Count; $i++) { if ($cur -and $all[$i].FullName -eq $cur) { $idx = $i } }
    if ($idx -le 0) { Fail 'いまの版より前の版がありません' }
    $target = $all[$idx - 1]
}
if (-not (Confirm-Yes "「$($target.Name)」に戻します。よろしいですか？（y で実行）")) { Write-Host 'やめました。'; exit 0 }

# その版の .env を最新の shared\.env にそろえてから戻す（DB の設定を変えていることがあるため）
$api = Join-Path $target.FullName 'kikan\api'
Copy-Item $ENV_FILE (Join-Path $api '.env')
Push-Location $api
try { Run 'config:cache' { & $PHP artisan config:cache } } finally { Pop-Location }

Set-CurrentRelease $target.FullName
Write-Log "rollback to $($target.Name) (from: $cur)"
Restart-Serve
Write-Host "戻しました：$($target.Name)" -ForegroundColor Green
