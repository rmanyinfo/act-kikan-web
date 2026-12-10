# ============================================================
#  社内サーバー用の道具で共通に使う関数（server.config.ps1 の後に読み込む）
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
# ============================================================

# WordPress（/wp/。現行 Web予約の公開ページの写し）の置き場所と、その材料の置き場所
#   server.config.ps1 はサーバー更新で上書きしないので、既定はここに書く（server.config.ps1 に書けばそちらが優先）
#   リリース（current）の外に置くので、サーバー更新では消えない。2026-12-09 ふるやさん決定：WordPress は最新版にしてそのまま NASB に載せる
if (-not $WP_DIR) { $WP_DIR = Join-Path $BASE 'wp_site' }
if (-not $WP_PKG_DIR) { $WP_PKG_DIR = 'C:\act-kikan-dump\wordpress' }   # WordPress の zip・wp-cli.phar（公開フォルダ C:\Apache24 の外）
# WordPress の写しの住所（初回確認の「WordPress の応答」で使う。DB の siteurl が読めないときの予備。server.config.ps1 に書けばそちらが優先）
#   2026-12-10：NASB の中から 127.0.0.1 で開くと Timeout になった（別の PC からは開ける）ので、WordPress 自身の住所で開くようにした
if (-not $WP_URL) { $WP_URL = "http://192.168.12.12:$PORT/wp/" }

function Step([string]$title) { Write-Host ''; Write-Host "=== $title ===" -ForegroundColor Cyan }

function Fail([string]$msg) {
    Write-Host ''
    Write-Host "[止めました] $msg" -ForegroundColor Red
    Write-Host '  上のメッセージを確かめてください。配信中の版はそのままです（何も消していません）。'
    exit 1
}

# y/n を聞く。前後の空白を除き、y で始まれば「する」（y・yes・yy・Y・全角ｙ も）、空か n で始まれば「しない」、それ以外は聞き直す
# 2026-12-03 NASB で「Apache を再起動しますか？」に yy と打ち、再起動がやめになった件の直し（ふるやさん）
function Confirm-Yes([string]$prompt) {
    while ($true) {
        $a = ([string](Read-Host $prompt)).Trim().ToLower()
        if ($a -match '^[yｙ]') { return $true }
        if ($a -eq '' -or $a -match '^[nｎ]') { return $false }
        Write-Host '  y（する）か n（しない）で答えてください。' -ForegroundColor Yellow
    }
}

# Apache の再起動がまだか：Web 版の設定（httpd-act-kikan.conf・httpd.conf）が、動いている Apache（httpd）の起動より後に書き換えられていれば「まだ」
#   Windows の httpd -k restart は子プロセスを起こし直すので、httpd の一番新しい起動時刻と比べる。
#   戻り値：$true＝まだ／$false＝済み／$null＝分からない（httpd の起動時刻が読めない：管理者でないときなど）
#   2026-12-03 置き場所を移したあと Apache を再起動しないまま「すべて OK」と出た件の直し
function Test-ApacheRestartPending {
    $confs = @($ACT_CONF, $HTTPD_CONF) | Where-Object { $_ -and (Test-Path $_) }
    if (-not $confs) { return $null }
    $procs = @(Get-Process httpd -ErrorAction SilentlyContinue)
    if ($procs.Count -eq 0) { return $true }
    $starts = @($procs | ForEach-Object { try { $_.StartTime } catch { $null } } | Where-Object { $_ })
    if ($starts.Count -eq 0) { return $null }
    $started = ($starts | Sort-Object -Descending)[0]
    $written = (@($confs | ForEach-Object { (Get-Item $_).LastWriteTime }) | Sort-Object -Descending)[0]
    return ($written -gt $started)
}

# 2026-12-03 bat のフォルダ整理で Apache設定.bat は 1_設定用\ に移った（既定は置き場所 $BASE）
function Write-ApacheRestartWarning([string]$dir = $BASE) {
    Write-Host ''
    Write-Host '############################################################' -ForegroundColor Red
    Write-Host '  Apache の再起動がまだです。Web 版は新しい設定でまだ動いていません。' -ForegroundColor Red
    Write-Host "  $dir\1_設定用\Apache設定.bat を右クリック →「管理者として実行」し、" -ForegroundColor Red
    Write-Host '  「Apache を再起動しますか？」に y と答えてください（既存のサイトも数秒止まります）。' -ForegroundColor Red
    Write-Host '############################################################' -ForegroundColor Red
}

# 外部コマンドを動かし、失敗（終了コード 0 以外）なら止める
function Run([string]$what, [scriptblock]$cmd) {
    $global:LASTEXITCODE = 0
    & $cmd
    if ($LASTEXITCODE -ne 0) { Fail "$what が失敗しました（終了コード $LASTEXITCODE）" }
}

function Write-Log([string]$msg) {
    if (-not (Test-Path $LOG_DIR)) { New-Item -ItemType Directory $LOG_DIR | Out-Null }
    $line = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + "`t" + $env:USERNAME + "`t" + $msg
    Add-Content -Path (Join-Path $LOG_DIR 'deploy.log') -Value $line -Encoding UTF8
}

# いま配信している版のフォルダ（current ジャンクションの行き先）。無ければ $null
function Get-CurrentRelease {
    if (-not (Test-Path $CURRENT)) { return $null }
    $t = (Get-Item $CURRENT).Target
    if ($t -is [array]) { $t = $t[0] }
    return $t
}

# current ジャンクションを付け替える（ジャンクションだけを外す。行き先のフォルダは消えない）
function Set-CurrentRelease([string]$dir) {
    if (Test-Path $CURRENT) {
        $item = Get-Item $CURRENT -Force
        if (-not ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { Fail "$CURRENT がジャンクションではありません。中身を確かめてください（上書きしません）" }
        cmd /c rmdir "$CURRENT" | Out-Null
    }
    cmd /c mklink /J "$CURRENT" "$dir" | Out-Null
    if (-not (Test-Path (Join-Path $CURRENT 'kikan\api\artisan'))) { Fail "切り替えに失敗しました：$CURRENT → $dir" }
}

# この Web 版の PHP（$PHP・$PHP_CGI）で動いているものだけを止める。既存の Apache が使う C:\php のものは止めない
function Stop-Serve {
    $task = Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
    if ($task) { Stop-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue }
    $paths = @($PHP, $PHP_CGI) | Where-Object { Test-Path $_ } | ForEach-Object { (Resolve-Path $_).Path }
    # 2026-12-04 NASB で「止めます：php-cgi（プロセス 932）」のあと Stop-Process が「見つからない」で止まった。
    #   タスクを止めると、その子の php-cgi も少し遅れて終わるので、一覧を取ってから止めるまでの間に消えていることがある。
    #   止める前にまだあるかを確かめ、もう無ければ「すでに止まっています」と出して続ける。止めたあと本当に止まったかも確かめる
    Start-Sleep -Seconds 1
    $list = @(Get-Process php, php-cgi -ErrorAction SilentlyContinue | Where-Object { $paths -contains $_.Path })
    foreach ($p in $list) {
        $id = $p.Id; $nm = $p.ProcessName
        if (-not (Get-Process -Id $id -ErrorAction SilentlyContinue)) { Write-Host "  $nm（プロセス $id）はすでに止まっています"; continue }
        Write-Host "  止めます：$nm（プロセス $id）"
        try { Stop-Process -Id $id -Force -ErrorAction Stop }
        catch {
            if (-not (Get-Process -Id $id -ErrorAction SilentlyContinue)) { Write-Host "  $nm（プロセス $id）はすでに止まっています"; continue }
            throw
        }
    }
    $left = $null
    for ($i = 0; $i -lt 10; $i++) {
        $left = @(Get-Process php, php-cgi -ErrorAction SilentlyContinue | Where-Object { $paths -contains $_.Path })
        if ($left.Count -eq 0) { break }
        Start-Sleep -Milliseconds 500
    }
    if ($left.Count -gt 0) { Fail "Web 版の PHP が止まりません（プロセス $($left.Id -join ', ')）。タスクマネージャーで確かめてください（C:\php のものは止めません）" }
}

# 配信の再起動：PHP 8.5 の FastCGI（タスク）だけを起動し直す。Apache は再起動しない（既存のサイトを止めないため）
function Restart-Serve {
    $task = Get-ScheduledTask -TaskName $TASK_NAME -ErrorAction SilentlyContinue
    if (-not $task) {
        Write-Host "タスク $TASK_NAME が登録されていません。1_設定用\常駐登録.bat（管理者で実行）で登録してください。" -ForegroundColor Yellow
        return
    }
    Stop-Serve
    Start-Sleep -Seconds 2
    Start-ScheduledTask -TaskName $TASK_NAME
    Start-Sleep -Seconds 3
    $p = if ($SERVE_MODE -eq 'apache') { $FCGI_PORT } else { $PORT }
    # 2026-12-04 起動し直したあと、待ち受けが始まるまで最大 15 秒待って確かめる（すぐには開かないことがある）
    $ok = $false
    for ($i = 0; $i -lt 15; $i++) {
        if (Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue) { $ok = $true; break }
        Start-Sleep -Seconds 1
    }
    if ($ok) { Write-Host "タスク $TASK_NAME を起動し直しました（ポート $p で待ち受け中。Apache は再起動していません）" }
    else { Write-Host "タスク $TASK_NAME を起動しましたが、ポート $p がまだ開いていません。タスクスケジューラの「ActKikanWeb」の履歴を確かめてください（右クリック →「実行」でも起動できます）。" -ForegroundColor Yellow }
}

# 既存のサイトの応答（Apache の再起動の前後で比べる）。名前のサイトは 127.0.0.1 に Host を付けて聞く。証明書は見ない（応答だけ確かめる）
#   $timeoutSec：待つ秒数（既定 10 秒。WordPress は初回の表示が遅いことがあるので長めに渡す）
function Get-SiteStatus([string[]]$urls, [int]$timeoutSec = 10) {
    [Net.ServicePointManager]::ServerCertificateValidationCallback = { $true }
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12 -bor [Net.SecurityProtocolType]::Tls11 -bor [Net.SecurityProtocolType]::Tls
    $out = [ordered]@{}
    foreach ($u in $urls) {
        $uri = [Uri]$u
        $ip = if ($uri.HostNameType -eq 'IPv4') { $uri.Host } else { '127.0.0.1' }
        $req = [Net.HttpWebRequest]::Create("$($uri.Scheme)://${ip}:$($uri.Port)$($uri.PathAndQuery)")
        $req.Host = $uri.Host
        $req.Timeout = $timeoutSec * 1000
        $req.ReadWriteTimeout = $timeoutSec * 1000
        $req.AllowAutoRedirect = $false
        try { $r = $req.GetResponse(); $out[$u] = [string][int]$r.StatusCode; $r.Close() }
        catch [Net.WebException] { $out[$u] = if ($_.Exception.Response) { [string][int]$_.Exception.Response.StatusCode } else { "エラー：$($_.Exception.Status)" } }
    }
    return $out
}