# Apache environment report (read-only). 2026-12-02 for Act kikan Web migration (Apache VirtualHost plan).
# Reads httpd.conf and the files it includes, and lists directives related to PHP / ports / VirtualHosts.
# Does NOT change anything. Does not print passwords (httpd.conf normally has none; lines with "pass" are masked).
param([string]$ApacheRoot = 'C:\Apache24')
$ErrorActionPreference = 'SilentlyContinue'
$out = Join-Path $PSScriptRoot ("apache_env_{0}_{1}.txt" -f $env:COMPUTERNAME, (Get-Date -Format 'yyyyMMdd_HHmm'))
function Show-Sec($t){ ""; "==================== $t ====================" }
$httpd = Join-Path $ApacheRoot 'bin\httpd.exe'
$conf = Join-Path $ApacheRoot 'conf\httpd.conf'
$pattern = '^\s*(ServerRoot|Define|Listen|LoadModule|PHPIniDir|Include|IncludeOptional|<VirtualHost|</VirtualHost|DocumentRoot|ServerName|ServerAlias|AddHandler|SetHandler|AddType|<FilesMatch|FcgidWrapper|FcgidInitialEnv|FcgidIOTimeout|DirectoryIndex|SSLEngine|<Directory |AllowOverride|Require )'
function Get-Files([string]$file, [System.Collections.Generic.HashSet[string]]$seen) {
  if (-not (Test-Path $file) -or -not $seen.Add((Resolve-Path $file).Path)) { return }
  $file
  foreach ($l in Get-Content $file) {
    if ($l -match '^\s*(Include|IncludeOptional)\s+"?([^"\s]+)"?') {
      $p = $Matches[2] -replace '\$\{SRVROOT\}', $ApacheRoot -replace '/', '\'
      if (-not [IO.Path]::IsPathRooted($p)) { $p = Join-Path $ApacheRoot $p }
      foreach ($f in (Get-ChildItem $p -File)) { Get-Files $f.FullName $seen }
    }
  }
}
& {
  Show-Sec "Collected"; Get-Date -Format 'yyyy/MM/dd HH:mm:ss'; "Computer: $env:COMPUTERNAME"; "ApacheRoot: $ApacheRoot"
  Show-Sec "httpd -v / -V"
  if (Test-Path $httpd) { & $httpd -v 2>&1; & $httpd -V 2>&1 | Select-String 'Architecture|Server MPM|ARCH|SERVER_CONFIG_FILE|HTTPD_ROOT' } else { "httpd.exe not found: $httpd" }
  Show-Sec "httpd -M (loaded modules)"
  if (Test-Path $httpd) { & $httpd -M 2>&1 }
  Show-Sec "httpd -S (virtual hosts)"
  if (Test-Path $httpd) { & $httpd -S 2>&1 }
  Show-Sec "Service"
  Get-CimInstance Win32_Service | Where-Object { $_.Name -match 'Apache' -or $_.PathName -match 'httpd' } | ForEach-Object { "{0} | {1} | {2} | account={3} | {4}" -f $_.Name, $_.State, $_.StartMode, $_.StartName, $_.PathName }
  Show-Sec "Config files (httpd.conf and included)"
  $files = @(Get-Files $conf (New-Object 'System.Collections.Generic.HashSet[string]'))
  $files
  foreach ($f in $files) {
    Show-Sec "Directives: $f"
    $n = 0
    foreach ($l in Get-Content $f) { $n++; if ($l -match $pattern) { $t = $l.TrimEnd(); if ($t -match '(?i)pass') { $t = '(masked: contains pass)' }; "{0,5}: {1}" -f $n, $t } }
  }
  Show-Sec "Modules folder (fcgid / rewrite / php)"
  Get-ChildItem (Join-Path $ApacheRoot 'modules') -File | Where-Object { $_.Name -match 'fcgid|rewrite|php|proxy_fcgi' } | ForEach-Object { "{0}  {1:N0} bytes  {2}" -f $_.Name, $_.Length, $_.LastWriteTime }
  Show-Sec "htdocs folders"
  Get-ChildItem $ApacheRoot -Directory | Where-Object { $_.Name -like 'htdocs*' } | ForEach-Object { $_.FullName }
  Show-Sec "PHP folders on C:\ (php*)"
  Get-ChildItem 'C:\' -Directory | Where-Object { $_.Name -like 'php*' } | ForEach-Object {
    $dir = $_.FullName
    "[$dir]"
    Get-ChildItem $dir -File | Where-Object { $_.Name -match '^php.*\.(exe|dll)$|^php\.ini$' } | ForEach-Object { "  " + $_.Name }
    $exe = Join-Path $dir 'php.exe'
    if (Test-Path $exe) { "  version: " + ((& $exe -r 'echo PHP_VERSION, (PHP_ZTS ? " TS" : " NTS");') 2>&1) }
  }
  Show-Sec "Listening ports 80/443/8080/8081"
  Get-NetTCPConnection -State Listen | Where-Object { $_.LocalPort -in 80,443,8080,8081 } | ForEach-Object { "{0} {1} {2}" -f $_.LocalPort, $_.LocalAddress, (Get-Process -Id $_.OwningProcess).ProcessName }
} *>&1 | Out-File -FilePath $out -Encoding UTF8
Write-Host "Done: $out"