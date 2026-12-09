# ============================================================
#  Web予約（/yoyaku/）の設定を shared\.env に足す
#    1_設定用\Web予約の設定を足す.bat から呼ぶ。何度実行してもよい（もう書いてある項目はそのまま。下の「決まり」だけは直す）。
#    1. 確認（shared\.env があるか）→ .env を shared\.env.bak_<日時> に控える（消さない）
#    2. 無い項目だけ、最後に足す：
#         WEB_DB_DATABASE=act_webyoyaku … Web予約の DB（架空データ。2_困ったとき\Web予約DB入れ直し.bat で入れる）
#                                         接続先は書かない（基幹の DB_HOST・DB_PORT と同じ）
#         WEB_DB_USERNAME=act_kikan・WEB_DB_PASSWORD … act_webyoyaku の持ち主。基幹が本物データ（act_honban）でも Web予約は
#                                         架空データを読むので別に書く。パスワードは DB_PASSWORD か shared\.env.kakuu から写す（無ければ入力）
#                                         2026-12-09 本物データのとき Web予約の DB が読めなかった件の直し
#         WEBYOYAKU_ALLOW_WRITE=true     … 架空データなので画面から書き込める（基幹の KIKAN_ALLOW_WRITE と同じ考え。仮決め）
#         WEBYOYAKU_MAIL_SEND=false      … メールは送らずにログだけ（決まり）
#         WEBYOYAKU_BATCH_SCHEDULE=false … 定時バッチは動かさない（決まり。手で --dry-run はしてよい）
#         WEBYOYAKU_CRYPT_KEY・_IV       … パスワードの暗号の鍵。この画面で入力（画面に出さない）。空のまま Enter で後回し
#    3. 決まり：WEBYOYAKU_MAIL_SEND・WEBYOYAKU_BATCH_SCHEDULE が true なら false に直す（NASB はテストサーバー）
#    4. 「設定だけ反映もしますか？」→ y で 2_困ったとき\設定だけ反映.bat と同じこと（.env を写して config:cache・FastCGI の起動し直し）
#
#  server.config.ps1 は書き換えない。鍵の値はこのファイル・ログ・画面に出さない（shared\.env にだけ書く）。
#  2026-12-09 NASB（テストサーバー）に Web予約を載せる準備（ふるやさん：本番には上げない、NASB はテストサーバー）
# ============================================================
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\server.config.ps1"
. "$PSScriptRoot\common.ps1"

Step '1. 確認'
if (-not (Test-Path $ENV_FILE)) { Fail ".env がありません：$ENV_FILE（docs\サーバー配置手順.md の「.env を作る」）" }
# .env の文字コードはそのまま保つ（メモ帳で作ると Shift_JIS のことがある。UTF-8 として読めなければ Shift_JIS として読み書きする）
$raw = [IO.File]::ReadAllBytes($ENV_FILE)
$hasBom = $raw.Length -ge 3 -and $raw[0] -eq 0xEF -and $raw[1] -eq 0xBB -and $raw[2] -eq 0xBF
try { $text = (New-Object Text.UTF8Encoding($false, $true)).GetString($raw); $enc = New-Object Text.UTF8Encoding($hasBom) }
catch { $enc = [Text.Encoding]::GetEncoding(932); $text = $enc.GetString($raw) }
if ($hasBom) { $text = $text.TrimStart([char]0xFEFF) }
$lines = [System.Collections.Generic.List[string]]::new()
foreach ($l in ($text -split "\r?\n")) { $lines.Add($l) }
while ($lines.Count -gt 0 -and $lines[$lines.Count - 1] -eq '') { $lines.RemoveAt($lines.Count - 1) }
function Get-Val([string]$k) {
    foreach ($l in $lines) { if ($l -match "^$k=(.*)$") { return $Matches[1].Trim().Trim('"') } }
    return $null
}
$bak = "$ENV_FILE.bak_$(Get-Date -Format 'yyyyMMdd_HHmmss')"
Copy-Item $ENV_FILE $bak
Write-Host "控え：$bak"

Step '2. 無い項目を足す'
$add = [System.Collections.Generic.List[string]]::new()
$defaults = [ordered]@{
    'WEB_DB_DATABASE'          = 'act_webyoyaku'
    'WEBYOYAKU_ALLOW_WRITE'    = 'true'
    'WEBYOYAKU_MAIL_SEND'      = 'false'
    'WEBYOYAKU_BATCH_SCHEDULE' = 'false'
}
foreach ($k in $defaults.Keys) {
    if ($null -eq (Get-Val $k)) { $add.Add("$k=$($defaults[$k])"); Write-Host "  足す：$k=$($defaults[$k])" }
    else { Write-Host "  そのまま：$k=$(Get-Val $k)" }
}
# 暗号の鍵（現行の Web予約と同じ値。ふるやさんの PC の kikan\api\.env にある。画面に出さずに入力）
foreach ($k in 'WEBYOYAKU_CRYPT_KEY', 'WEBYOYAKU_CRYPT_IV') {
    $v = Get-Val $k
    if ($null -ne $v -and $v -ne '') { Write-Host "  そのまま：$k（設定あり。値は出しません）"; continue }
    $sec = Read-Host "  $k を入力してください（画面には出ません。空のまま Enter で後回し）" -AsSecureString
    $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
    try { $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
    if ($null -eq $v) {
        $add.Add("$k=$plain")
    } else {
        # 「KEY=」だけの行があれば、そこに書く
        for ($i = 0; $i -lt $lines.Count; $i++) { if ($lines[$i] -match "^$k=") { $lines[$i] = "$k=$plain" } }
    }
    Write-Host $(if ($plain -eq '') { "  $k：後回し（空。ログインはできません）" } else { "  $k：書きました（値は出しません）" })
    $plain = $null
}
# Web予約の DB に繋ぐユーザー（act_webyoyaku の持ち主 act_kikan）。基幹が本物データ（DB_USERNAME=act_honban）のときも
# Web予約は架空データの act_webyoyaku を読むので、基幹の DB_* とは別に書く（2026-12-09 本物データのときに読めなかった件の直し）
#   パスワードは、基幹が架空データなら DB_PASSWORD、本物データなら shared\.env.kakuu（切り替えたときの控え）の DB_PASSWORD から写す
$webUser = Get-Val 'WEB_DB_USERNAME'; $webPass = Get-Val 'WEB_DB_PASSWORD'
if ([string]::IsNullOrEmpty($webUser) -or $null -eq $webPass) {
    $pw = $null
    if ((Get-Val 'DB_USERNAME') -eq 'act_kikan') { $pw = Get-Val 'DB_PASSWORD'; $from = 'DB_PASSWORD' }
    else {
        $kakuu = Join-Path $SHARED '.env.kakuu'
        if (Test-Path $kakuu) {
            $ku = $null; $kp = $null
            foreach ($l in [IO.File]::ReadAllLines($kakuu)) {
                if ($l -match '^DB_USERNAME=(.*)$') { $ku = $Matches[1].Trim().Trim('"') }
                if ($l -match '^DB_PASSWORD=(.*)$') { $kp = $Matches[1].Trim().Trim('"') }
            }
            if ($ku -eq 'act_kikan' -and $null -ne $kp) { $pw = $kp; $from = '.env.kakuu' }
        }
    }
    if ($null -eq $pw) {
        $sec = Read-Host '  act_kikan（架空データの DB のユーザー）のパスワードを入力してください（画面には出ません）' -AsSecureString
        $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
        try { $pw = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
        $from = '入力'
    }
    foreach ($kv in @(@('WEB_DB_USERNAME', 'act_kikan'), @('WEB_DB_PASSWORD', ('"' + $pw + '"')))) {
        $done = $false
        for ($i = 0; $i -lt $lines.Count; $i++) { if ($lines[$i] -match "^$($kv[0])=") { $lines[$i] = "$($kv[0])=$($kv[1])"; $done = $true } }
        if (-not $done) { $add.Add("$($kv[0])=$($kv[1])") }
    }
    Write-Host "  足す：WEB_DB_USERNAME=act_kikan・WEB_DB_PASSWORD（$from から。値は出しません）"
    $pw = $null
} else {
    Write-Host "  そのまま：WEB_DB_USERNAME=$webUser・WEB_DB_PASSWORD（設定あり。値は出しません）"
}

if ($add.Count -gt 0) {
    $lines.Add('')
    $lines.Add('# ── Web予約（http://このサーバー:8081/yoyaku/）。2026-12-09 1_設定用\Web予約の設定を足す.bat が足した')
    $lines.Add('#    DB は架空データ（2_困ったとき\Web予約DB入れ直し.bat）。ユーザーは act_kikan（基幹が本物データのときも架空データを読む）')
    $lines.Add('#    NASB はテストサーバー：メールは送らない（ログだけ）・定時バッチは動かさない（どちらも false のまま）')
    foreach ($a in $add) { $lines.Add($a) }
}

Step '3. NASB の決まり（メールは送らない・定時バッチは動かさない）'
foreach ($k in 'WEBYOYAKU_MAIL_SEND', 'WEBYOYAKU_BATCH_SCHEDULE') {
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match "^$k=\s*`"?true`"?\s*$") {
            $lines[$i] = "$k=false"
            Write-Host "  $k が true だったので false に直しました（NASB はテストサーバー）" -ForegroundColor Yellow
        }
    }
}
# 元と同じ文字コードで書く（Laravel が読む .env の形のまま）
[IO.File]::WriteAllText($ENV_FILE, (($lines -join "`r`n") + "`r`n"), $enc)
Write-Log 'env-webyoyaku（Web予約の設定を shared\.env に足した。値は記録しない）'
Write-Host '書きました。' -ForegroundColor Green

if (Confirm-Yes '設定だけ反映（.env を写して設定を固め直し、FastCGI を起動し直す）もしますか？（y で実行）') {
    & "$PSScriptRoot\env_apply.ps1"
} else {
    Write-Host 'あとで 2_困ったとき\設定だけ反映.bat を実行してください（それまでは前の設定のまま動きます）。'
}
