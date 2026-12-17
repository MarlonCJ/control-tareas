param(
    [string]$TaskName = "ControlTareas-AlarmAgent"
)

$ErrorActionPreference = "Stop"

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$VbsPath = Join-Path $ScriptDir "run-alarm-agent.vbs"

if (-not (Test-Path $VbsPath)) {
    throw "No se encontro el archivo lanzador: $VbsPath"
}

$Existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
if ($Existing) {
    Stop-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
}

$CurrentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
if ([string]::IsNullOrWhiteSpace($CurrentUser)) {
    $CurrentUser = $env:USERNAME
}

$Action = New-ScheduledTaskAction -Execute "wscript.exe" -Argument "`"$VbsPath`""
$Trigger = New-ScheduledTaskTrigger -AtLogOn -User $CurrentUser
$Settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -MultipleInstances IgnoreNew `
    -ExecutionTimeLimit (New-TimeSpan -Days 365) `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1)

Register-ScheduledTask `
    -TaskName $TaskName `
    -Action $Action `
    -Trigger $Trigger `
    -Settings $Settings `
    -Description "Agente en segundo plano de Control Tareas para notificaciones nativas de Windows y alarmas de 5 segundos." | Out-Null

Start-ScheduledTask -TaskName $TaskName

Write-Host "Proceso en segundo plano '$TaskName' instalado e iniciado correctamente." -ForegroundColor Green
Write-Host "Las notificaciones de Windows se dispararan automaticamente incluso con el navegador cerrado." -ForegroundColor Cyan
