# Server environment report (read-only). 2026-12-02 for Act kikan Web migration.
# Collects versions/resources/ports only. Does NOT change anything, does NOT output passwords or env secrets.
$ErrorActionPreference = 'SilentlyContinue'
$out = Join-Path $PSScriptRoot ("server_env_{0}_{1}.txt" -f $env:COMPUTERNAME, (Get-Date -Format 'yyyyMMdd_HHmm'))
function Show-Sec($t){ ""; "==================== $t ====================" }
function V($name, $cmd, $arg){
  $p = Get-Command $cmd -ErrorAction SilentlyContinue | Select-Object -First 1
  if($p){ $v = (& $p.Source $arg 2>&1 | Select-Object -First 1) ; "{0,-10}: {1}  ({2})" -f $name, $v, $p.Source } else { "{0,-10}: (not found in PATH)" -f $name }
}
& {
  Show-Sec "Collected"; Get-Date -Format 'yyyy/MM/dd HH:mm:ss'; "Computer: $env:COMPUTERNAME"
  Show-Sec "OS"
  $os = Get-CimInstance Win32_OperatingSystem
  "{0} {1} (Build {2}) {3}" -f $os.Caption, $os.Version, $os.BuildNumber, $os.OSArchitecture
  "LastBoot: $($os.LastBootUpTime)"
  "Memory total: {0:N1} GB / free: {1:N1} GB" -f ($os.TotalVisibleMemorySize/1MB), ($os.FreePhysicalMemory/1MB)
  Show-Sec "CPU"
  Get-CimInstance Win32_Processor | ForEach-Object { "{0}  cores={1} logical={2}" -f $_.Name, $_.NumberOfCores, $_.NumberOfLogicalProcessors }
  Show-Sec "Disks"
  Get-CimInstance Win32_LogicalDisk -Filter "DriveType=3" | ForEach-Object { "{0}  size={1:N0} GB  free={2:N0} GB  fs={3}" -f $_.DeviceID, ($_.Size/1GB), ($_.FreeSpace/1GB), $_.FileSystem }
  Show-Sec "Network (IPv4)"
  Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -ne '127.0.0.1' } | ForEach-Object { "{0}  {1}/{2}" -f $_.InterfaceAlias, $_.IPAddress, $_.PrefixLength }
  Show-Sec "Firewall profiles"
  Get-NetFirewallProfile | ForEach-Object { "{0}: Enabled={1}" -f $_.Name, $_.Enabled }
  Show-Sec "Tools in PATH"
  V 'php' 'php' '-v'; V 'psql' 'psql' '--version'; V 'pg_dump' 'pg_dump' '--version'
  V 'node' 'node' '--version'; V 'npm' 'npm.cmd' '--version'; V 'git' 'git' '--version'
  V 'composer' 'composer.bat' '--version'; V 'httpd' 'httpd' '-v'; V 'nginx' 'nginx' '-v'; V 'mysql' 'mysql' '--version'
  Show-Sec "Installed programs (filtered)"
  $keys = 'HKLM:\Software\Microsoft\Windows\CurrentVersion\Uninstall\*','HKLM:\Software\WOW6432Node\Microsoft\Windows\CurrentVersion\Uninstall\*'
  Get-ItemProperty $keys | Where-Object { $_.DisplayName -match 'PostgreSQL|PHP|XAMPP|Apache|nginx|IIS|Node|Git|Composer|MySQL|MariaDB|SQL Server|\.NET|Visual C\+\+|Npgsql|Excel|Office|LibreOffice|Java' } |
    Sort-Object DisplayName | ForEach-Object { "{0}  {1}  [{2}]" -f $_.DisplayName, $_.DisplayVersion, $_.InstallLocation } | Get-Unique
  Show-Sec "Common folders"
  'C:\xampp','D:\xampp','E:\xampp','C:\Program Files\PostgreSQL','D:\PostgreSQL','E:\PostgreSQL','C:\inetpub\wwwroot','C:\php','C:\Program Files\nodejs','C:\Program Files\Git' |
    ForEach-Object { if(Test-Path $_){ "exists : $_ -> " + ((Get-ChildItem $_ -Directory | Select-Object -ExpandProperty Name) -join ', ') } }
  Show-Sec "Services (related)"
  Get-CimInstance Win32_Service | Where-Object { $_.Name -match 'postgres|Apache|httpd|W3SVC|WAS|nginx|php|mysql|MSSQL|node|ssh' -or $_.DisplayName -match 'postgres|Apache|IIS|World Wide Web|nginx|MySQL|SQL Server' } |
    ForEach-Object { "{0,-28} {1,-8} {2,-9} {3}" -f $_.Name, $_.State, $_.StartMode, $_.PathName }
  Show-Sec "IIS feature"
  $w3 = Get-Service W3SVC; if($w3){ "W3SVC: $($w3.Status)" } else { "W3SVC: not installed" }
  Show-Sec "Listening ports"
  Get-NetTCPConnection -State Listen | Sort-Object LocalPort -Unique | ForEach-Object {
    $pn = (Get-Process -Id $_.OwningProcess).ProcessName
    $mark = if($_.LocalPort -in 80,443,3000,5173,5432,5433,8000,8080,3306,1433){'*'}else{' '}
    "{0} {1,-6} {2,-15} {3}" -f $mark, $_.LocalPort, $_.LocalAddress, $pn }
  Show-Sec "PostgreSQL config (no passwords)"
  Get-ChildItem 'C:\Program Files\PostgreSQL','D:\PostgreSQL','E:\PostgreSQL' -Directory | ForEach-Object {
    $conf = Join-Path $_.FullName 'data\postgresql.conf'
    if(Test-Path $conf){ "[$conf]"; Select-String -Path $conf -Pattern '^\s*(port|listen_addresses|password_encryption|lc_collate|lc_ctype|max_connections)\s*=' | ForEach-Object { '  ' + $_.Line.Trim() } } }
  Show-Sec "PHP extensions (php -m)"
  $php = Get-Command php -ErrorAction SilentlyContinue; if($php){ (& $php.Source -m) -join ', ' ; "ini: " + ((& $php.Source --ini) -join ' | ') }
  Show-Sec "PATH"
  $env:Path -split ';' | Where-Object { $_ }
} *>&1 | Out-File -FilePath $out -Encoding UTF8
Write-Host "Done: $out"
