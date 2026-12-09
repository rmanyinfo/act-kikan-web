# ============================================================
#  サーバー用の道具（bat・ps1）を、リリースの deploy\server から置き場所（$Base）へ写す
#    サーバー更新.bat（scripts\update.ps1 の 4.）から呼ぶ。
#    置き場所に scripts\ がまだ無いとき（古い置き方のまま）は、サーバー更新.bat が current の版のこれを直接呼ぶ。
#
#    ・server.config.ps1 はサーバーに合わせて書き換えているので上書きしない（無いときだけ写す）
#    ・apache\（Apache 設定のひな形）は current の版のものを使うので写さない（wordpress\ の WordPress 用のひな形も同じ。2026-12-09）
#    ・置き場所の一番上に残っている古い bat・ps1 のうち、新しい置き場所（サブフォルダ）に同じ名前があるものは
#      _to_delete\道具_<日時>\ へ移す（消さない。二重に残って古い方を使ってしまうのを防ぐ）
#    ・docs\batの場所一覧.md があれば、置き場所の一番上に写す
#
#  2026-12-03 ふるやさん依頼「bat の場所がわからなかったりする。フォルダ整理して」（NASB と PC の両方）
#    ふだん使う bat だけ上に残し、設定用は 1_設定用\、困ったとき用は 2_困ったとき\、ps1 は scripts\ にまとめた。
# ============================================================
param(
    [Parameter(Mandatory = $true)][string]$Base,   # 置き場所（例 C:\Apache24\htdocs_kikan）
    [string]$From = ''                             # 写す元の deploy\server（既定：この ps1 の1つ上）
)
$ErrorActionPreference = 'Stop'
if (-not $From) { $From = Split-Path -Parent $PSScriptRoot }
$Base = (Resolve-Path $Base).Path
$From = (Resolve-Path $From).Path
if ($Base -eq $From) { Write-Host '写す元と置き場所が同じなので、何もしません。'; return }

Write-Host ''
Write-Host '=== サーバー用の道具を新しい置き場所に写す ===' -ForegroundColor Cyan
Write-Host "  元：$From"
Write-Host "  先：$Base"

# 写すファイル（apache\ の中は除く。wordpress\ も同じく current の版のものを scripts\wp_setup.ps1 が使うので除く。2026-12-09）
$files = @(Get-ChildItem $From -File -Recurse | Where-Object {
    $rel = $_.FullName.Substring($From.Length).TrimStart('\')
    -not ($rel -like 'apache\*') -and -not ($rel -like 'wordpress\*')
})
$newNames = @{}
$copied = 0
foreach ($f in $files) {
    $rel = $f.FullName.Substring($From.Length).TrimStart('\')
    $to = Join-Path $Base $rel
    if ($rel -eq 'server.config.ps1' -and (Test-Path $to)) { continue }
    $dir = Split-Path -Parent $to
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir | Out-Null }
    Copy-Item $f.FullName $to -Force
    $copied++
    if ($rel.Contains('\')) { $newNames[$f.Name] = $rel }
}

# 一覧（docs\batの場所一覧.md。リリースの docs にあれば）
$list = Join-Path (Split-Path -Parent (Split-Path -Parent $From)) 'docs\batの場所一覧.md'
if (Test-Path $list) { Copy-Item $list (Join-Path $Base 'batの場所一覧.md') -Force; $copied++ }
Write-Host "写しました：$copied 個（server.config.ps1 は上書きしていません）"

# 一番上に残った古い bat・ps1（新しい置き場所に同じ名前があるものだけ）を _to_delete へ移す
# 開発用 PC の bat（サーバーでは使わない。前に手で写したものが一番上に残っていることがある）も移す。2026-12-03 NASB の直下に
# Apache開発設定.bat・画面ビルド.bat が残っていた（deploy\server に入ったことは無いので、最初の配置のときの手写しと思われる）
$pcOnly = @('1_APIを起動.bat', '2_画面を起動.bat', '画面ビルド.bat', '3_画面ビルド.bat', 'リリース作成.bat', '4_リリース作成.bat',
    'Apache開発設定.bat', 'Apache開発設定を戻す.bat', '架空データ作成.bat', 'pg18移行.bat', 'ryokin_dll比較.bat')
foreach ($n in $pcOnly) { if (-not $newNames.ContainsKey($n)) { $newNames[$n] = '（開発用 PC の bat。サーバーでは使わない）' } }
$old = @(Get-ChildItem $Base -File | Where-Object {
    ($_.Extension -eq '.bat' -or $_.Extension -eq '.ps1') -and $_.Name -ne 'server.config.ps1' -and $newNames.ContainsKey($_.Name)
})
if ($old.Count -gt 0) {
    $bin = Join-Path $Base ('_to_delete\道具_' + (Get-Date -Format 'yyyyMMdd_HHmmss'))
    New-Item -ItemType Directory -Path $bin -Force | Out-Null
    foreach ($o in $old) {
        Move-Item $o.FullName (Join-Path $bin $o.Name)
        Write-Host ("  古い置き場所の {0} → _to_delete（新しい置き場所：{1}）" -f $o.Name, $newNames[$o.Name])
    }
    Write-Host "古い bat・ps1 を $bin に移しました（消していません）。"
}

Write-Host ''
Write-Host 'ふだん使うのは一番上の サーバー更新.bat と 初回確認.bat です。' -ForegroundColor Green
Write-Host '  設定用 … 1_設定用\（Apache設定・常駐登録・置き場所を移す）'
Write-Host '  困ったとき … 2_困ったとき\（前の版に戻す・設定だけ反映・Apache設定を戻す・DB入れ直し）'
Write-Host '  くわしくは batの場所一覧.md'
