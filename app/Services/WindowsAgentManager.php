<?php

declare(strict_types=1);

namespace App\Services;

readonly class WindowsAgentManager
{
    private const string TASK_NAME = 'ControlTareas-AlarmAgent';

    public function __construct(
        private WindowsDesktopNotifier $desktopNotifier,
        private WindowsPowerShell $powerShell,
    ) {}

    /**
     * @return array{supported: bool, installed: bool, running: bool}
     */
    public function status(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [
                'supported' => false,
                'installed' => false,
                'running' => false,
            ];
        }

        $checkScript = <<<'PS'
$ErrorActionPreference = 'SilentlyContinue'
$task = Get-ScheduledTask -TaskName 'ControlTareas-AlarmAgent'
$installed = [bool]$task
$proc = Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" | Where-Object { $_.CommandLine -like '*notifications:desktop-daemon*' }
$running = [bool]$proc
Write-Output ("{0}|{1}" -f ($installed -as [int]), ($running -as [int]))
PS;

        $encoded = base64_encode(mb_convert_encoding($checkScript, 'UTF-16LE', 'UTF-8'));

        $result = $this->powerShell->run([
            '-NoProfile',
            '-NonInteractive',
            '-WindowStyle',
            'Hidden',
            '-EncodedCommand',
            $encoded,
        ], 15);

        $output = $this->powerShell->cleanOutput($result->output());
        [$installedFlag, $runningFlag] = array_pad(explode('|', $output), 2, '0');

        return [
            'supported' => true,
            'installed' => $installedFlag === '1',
            'running' => $runningFlag === '1',
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function installAndStart(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [
                'ok' => false,
                'message' => 'El agente de escritorio automático solo está disponible en Windows.',
            ];
        }

        $scriptPath = base_path('scripts/windows/install-alarm-agent.ps1');

        $result = $this->powerShell->run([
            '-NoProfile',
            '-NonInteractive',
            '-ExecutionPolicy',
            'Bypass',
            '-WindowStyle',
            'Hidden',
            '-File',
            $scriptPath,
            '-TaskName',
            self::TASK_NAME,
        ], 25);

        if (! $result->successful()) {
            $detail = $this->powerShell->cleanOutput($result->errorOutput() ?: $result->output());

            return [
                'ok' => false,
                'message' => 'No se pudo activar el agente en Windows: '.$detail,
            ];
        }

        return [
            'ok' => true,
            'message' => 'Agente de notificaciones de Windows activado. Recibirás alertas incluso con el navegador cerrado.',
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function uninstallAndStop(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [
                'ok' => false,
                'message' => 'El agente de escritorio automático solo está disponible en Windows.',
            ];
        }

        $scriptPath = base_path('scripts/windows/uninstall-alarm-agent.ps1');

        $result = $this->powerShell->run([
            '-NoProfile',
            '-NonInteractive',
            '-ExecutionPolicy',
            'Bypass',
            '-WindowStyle',
            'Hidden',
            '-File',
            $scriptPath,
            '-TaskName',
            self::TASK_NAME,
        ], 25);

        if (! $result->successful()) {
            $detail = $this->powerShell->cleanOutput($result->errorOutput() ?: $result->output());

            return [
                'ok' => false,
                'message' => $detail !== ''
                    ? 'No se pudo desactivar el agente en Windows: '.$detail
                    : 'No se pudo desactivar el agente en Windows.',
            ];
        }

        return [
            'ok' => true,
            'message' => 'Agente de notificaciones en segundo plano desactivado correctamente.',
        ];
    }

    public function sendDesktopTest(string $appName): bool
    {
        return $this->desktopNotifier->send(
            "Alarma activa — {$appName}",
            'Prueba exitosa: el sistema operativo emitirá estas notificaciones y alarma de 5 segundos para tus tareas.',
            'task_started',
            true,
        );
    }
}
