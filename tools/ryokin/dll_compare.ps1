# 現行の使用料計算 DLL（Act.Yoyaku.SubModule.dll）を直接呼んで、結果を CSV に書く（docs/解析/料金計算.md 6-2）
#
# 使い方（ふるやさんが実行。DB は読むだけ。actdb2026_test に向けることをおすすめ）：
#   1) 接続文字列を環境変数に入れる（この画面にだけ。ファイルには書かない）
#        $env:KIKAN_PG_CONN = 'Server=…;Port=…;Database=actdb2026_test;User Id=…;Password=…;'
#   2) 入力を作る（Web 側）
#        php artisan ryokin:dll-cases --out=C:\work\cases.csv
#   3) この スクリプトを Windows PowerShell（5.1）で実行
#        powershell -ExecutionPolicy Bypass -File tools\ryokin\dll_compare.ps1 -ActDir "…\act2026実行" -Cases C:\work\cases.csv -Out C:\work\dll_out.csv
#   4) 比べる（Web 側。同じ DB の内容で）
#        php artisan ryokin:dll-cases --out=C:\work\cases.csv --compare=C:\work\dll_out.csv
#
# ・接続文字列は表示しない・ファイルに書かない。
# ・DLL はモジュールの共有変数を持つため、1つのプロセスで続けて呼ぶ（現行の画面と同じ状態）。
# 2026-12-02 古屋さん依頼「料金計算：現行と同じ結果になるかの検証」
param(
    [Parameter(Mandatory = $true)][string]$ActDir,
    [Parameter(Mandatory = $true)][string]$Cases,
    [Parameter(Mandatory = $true)][string]$Out
)
$ErrorActionPreference = 'Stop'
$conn = $env:KIKAN_PG_CONN
if ([string]::IsNullOrEmpty($conn)) { Write-Host '環境変数 KIKAN_PG_CONN に接続文字列を入れてください。'; exit 1 }

# 同じフォルダの DLL は LoadFrom で読むと自動で見つかる（AssemblyResolve を使うと再帰して止まるため使わない）
[Environment]::CurrentDirectory = $ActDir
# 先に接続できるか確かめる（現行の DLL は DB に接続できないと画面にエラーのダイアログを出して止まるため）
[void][System.Reflection.Assembly]::LoadFrom((Join-Path $ActDir 'Npgsql.dll'))
try {
    $test = New-Object Npgsql.NpgsqlConnection($conn)
    $test.Open()
    $test.Close()
} catch {
    Write-Host 'データベースに接続できませんでした。サーバ・ポート・ユーザー・パスワード・データベースを確かめてください。'
    exit 2
}
$asm = [System.Reflection.Assembly]::LoadFrom((Join-Path $ActDir 'Act.Yoyaku.SubModule.dll'))
$type = $asm.GetType('Act.Yoyaku.SubModule.ModuleSiyouryoCalc', $true)
$main = $type.GetMethod('MAIN_SEC')

$outCols = 'RET','OUTKJTAI1','OUTKJTAI2','OUTKJTAI3','OUTENCHOB','OUTENCHOA','OUTSKHRYO','OUTAKHRYO','OUTPKHRYO','OUTNKHRYO','OUTSKJRYO','OUTAKJRYO','OUTPKJRYO','OUTNKJRYO','OUTSCHORYO','OUTGOKEI','OUTATANKA','OUTPTANKA','OUTNTANKA','OUTZTANKA','OUTJJTAI','OUTRJTAI1','OUTRJTAI2','OUTHJTAI1','OUTHJTAI2','OUTTJTAI','OUTSJTAI','OUTKRITU','OUTZRITU','OUTHRITU','OUTRIHATRIT','OUTENRYO'
$strCols = 'indankai','insisecd','inheyacd','injtai1','injtai2'

$rows = Import-Csv $Cases -Encoding UTF8
$result = New-Object System.Collections.Generic.List[object]
foreach ($r in $rows) {
    $args = New-Object object[] 31
    $args[0] = $conn
    $i = 1
    foreach ($k in 'indankai','insisecd','inheyacd','insiyoymd','insyukbn','injtai1','injtai2','instat','inendt','injstat','injendt','inrstat1','inrendt1','inrstat2','inrendt2','inhstat1','inhendt1','inhstat2','inhendt2','intstat','intendt','insstat','insendt','innyujou','ingenmri','ineiri','inhukugo','insyukud','inkeitai','intandok') {
        if ($strCols -contains $k) { $args[$i] = [string]$r.$k } else { $args[$i] = [int]$r.$k }
        $i++
    }
    [void]$main.Invoke($null, $args)
    $o = [ordered]@{ case = $r.case }
    foreach ($c in $outCols) {
        $f = $type.GetField($c)
        $v = $f.GetValue($null)
        $o[$c] = if ($v -is [double]) { $v.ToString('R', [Globalization.CultureInfo]::InvariantCulture) } else { [string]$v }
    }
    $result.Add([pscustomobject]$o)
}
$result | Export-Csv $Out -NoTypeInformation -Encoding UTF8
Write-Host ("{0} 件を計算して {1} に書きました。" -f $result.Count, $Out)