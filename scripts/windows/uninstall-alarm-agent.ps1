param(
    [string]$TaskName = "ControlTareas-AlarmAgent"
)

$ErrorActionPreference = "SilentlyContinue"

Stop-ScheduledTask -TaskName $TaskName
Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false

Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" |
    Where-Object { $_.CommandLine -like "*notifications:desktop-daemon*" } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force }

Write-Host "Proceso en segundo plano '$TaskName' detenido y desinstalado." -ForegroundColor Yellow
