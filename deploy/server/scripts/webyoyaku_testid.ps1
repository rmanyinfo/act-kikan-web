# ============================================================
#  Web予約（/yoyaku/）でログインを試すためのテスト用 ID を、架空データの DB（act_webyoyaku）に入れる
#    2_困ったとき\Web予約テストIDを入れる.bat から呼ぶ。何度実行してもよい（パスワードを入れ直すだけ）。
#    1. 確認：配信中の版で php artisan webyoyaku:test-id --check（繋がる DB が act_webyoyaku か・読めるか・暗号の鍵があるか）
#    2. 利用者の ID（既定 000009）・Web管理の ID（既定 actyoyaku。無ければ足す）・テスト用パスワードを聞く
#    3. php artisan webyoyaku:test-id で入れる（暗号は shared\.env の鍵で、このサーバーの PHP がする）
#       繋がっている DB が act_webyoyaku でなければ何も書かずに止まる（基幹の act_kikan・本物データの act_kikan_honban には書かない）
#  パスワード・暗号文・鍵はログに残さない（ログは ID だけ）。postgres のパスワードは要らない（act_webyoyaku の持ち主 act_kikan で書く）
#  2026-12-09 NASB の Web予約は架空データでパスワードが全部ダミーのため、ログインできる ID が無かった
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

Step '1. 確認'
if (-not (Test-Path $PHP)) { Fail "PHP が見つかりません：$PHP" }
$cur = Get-CurrentRelease
if (-not $cur) { Fail '配信している版がありません。先に サーバー更新.bat を実行してください' }
$api = Join-Path $cur 'kikan\api'
if (-not (Test-Path (Join-Path $api 'app\Console\Commands\WebYoyaku\WebYoyakuTestId.php'))) { Fail '配信中の版にテスト ID の道具がありません。新しい zip で サーバー更新.bat を実行してください' }
Push-Location $api
try {
    & $PHP artisan webyoyaku:test-id --check
    if ($LASTEXITCODE -ne 0) {
        Fail 'Web予約の DB を確かめられませんでした。1_設定用\Web予約の設定を足す.bat を実行し（「設定だけ反映」に y）、もう一度このbatを実行してください'
    }

    Step '2. 入れる ID とパスワード'
    $kokcd = ([string](Read-Host '利用者の ID（空のまま Enter で 000009）')).Trim(); if ($kokcd -eq '') { $kokcd = '000009' }
    $mid = ([string](Read-Host 'Web管理の ID（空のまま Enter で actyoyaku）')).Trim(); if ($mid -eq '') { $mid = 'actyoyaku' }
    $pass = ([string](Read-Host 'テスト用パスワード（ログイン用_テスト.txt の【Web予約（NASB）】。英字と数字を両方含む 6〜10 文字。利用者・Web管理の両方に入れます）')).Trim()
    if ($pass -eq '') { Fail 'パスワードが空なので止めました（何も書いていません）' }

    Step '3. 入れる'
    & $PHP artisan webyoyaku:test-id "--kokcd=$kokcd" "--mid=$mid" "--pass=$pass"
    $rc = $LASTEXITCODE
    $pass = $null
    if ($rc -ne 0) { Fail 'テスト ID を入れられませんでした（何も書いていません）。上のメッセージを確かめてください' }
} finally { Pop-Location }
Write-Log "webyoyaku-testid kokcd=$kokcd mid=$mid（パスワードは記録しない）"
Write-Host ''
Write-Host '入れました。http://（このサーバーの IP）:8081/yoyaku/ は利用者の ID、/yoyaku/manage/ は Web管理の ID と、入れたパスワードでログインできます。' -ForegroundColor Green
