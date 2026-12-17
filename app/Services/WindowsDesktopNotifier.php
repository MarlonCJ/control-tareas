<?php

declare(strict_types=1);

namespace App\Services;

readonly class WindowsDesktopNotifier
{
    public function __construct(
        private WindowsPowerShell $powerShell,
    ) {}

    public function send(string $title, string $body, string $type = 'task_started', bool $withSound = true): bool
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return false;
        }

        $titleB64 = base64_encode($title);
        $bodyB64 = base64_encode($body);
        $typeSafe = preg_replace('/[^a-z_]/', '', $type) ?: 'task_started';
        $soundFlag = $withSound ? '$true' : '$false';

        $script = <<<PS
\$ErrorActionPreference = 'SilentlyContinue'
\$title = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String('{$titleB64}'))
\$body  = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String('{$bodyB64}'))
\$type  = '{$typeSafe}'
\$playSound = {$soundFlag}

# 1) Mostrar notificacion nativa de Windows (Balloon / Toast via NotifyIcon)
Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

\$notify = New-Object System.Windows.Forms.NotifyIcon
\$notify.Icon = [System.Drawing.SystemIcons]::Information
if (\$type -eq 'time_critical' -or \$type -eq 'task_incomplete') {
    \$notify.Icon = [System.Drawing.SystemIcons]::Error
    \$notify.BalloonTipIcon = [System.Windows.Forms.ToolTipIcon]::Error
} elseif (\$type -eq 'time_warning') {
    \$notify.Icon = [System.Drawing.SystemIcons]::Warning
    \$notify.BalloonTipIcon = [System.Windows.Forms.ToolTipIcon]::Warning
} else {
    \$notify.BalloonTipIcon = [System.Windows.Forms.ToolTipIcon]::Info
}

\$notify.BalloonTipTitle = \$title
\$notify.BalloonTipText  = \$body
\$notify.Visible = \$true
\$notify.ShowBalloonTip(7000)

# 2) Reproducir alarma sonora de 5 segundos exactos usando WAV sintetizado en memoria
if (\$playSound) {
    \$sampleRate = 16000
    \$durationSec = 5
    \$numSamples = \$sampleRate * \$durationSec
    \$ms = New-Object System.IO.MemoryStream
    \$bw = New-Object System.IO.BinaryWriter(\$ms)

    # Cabecera WAV PCM 16-bit mono
    \$bw.Write([System.Text.Encoding]::ASCII.GetBytes('RIFF'))
    \$bw.Write([int](36 + (\$numSamples * 2)))
    \$bw.Write([System.Text.Encoding]::ASCII.GetBytes('WAVE'))
    \$bw.Write([System.Text.Encoding]::ASCII.GetBytes('fmt '))
    \$bw.Write([int]16)
    \$bw.Write([int16]1)
    \$bw.Write([int16]1)
    \$bw.Write([int]\$sampleRate)
    \$bw.Write([int](\$sampleRate * 2))
    \$bw.Write([int16]2)
    \$bw.Write([int16]16)
    \$bw.Write([System.Text.Encoding]::ASCII.GetBytes('data'))
    \$bw.Write([int](\$numSamples * 2))

    \$freqA = 880.0
    \$freqB = 660.0
    if (\$type -eq 'task_completed') { \$freqA = 587.33; \$freqB = 783.99 }
    elseif (\$type -eq 'time_warning') { \$freqA = 740.0; \$freqB = 587.33 }
    elseif (\$type -eq 'task_started') { \$freqA = 659.25; \$freqB = 880.0 }

    for (\$i = 0; \$i -lt \$numSamples; \$i++) {
        \$t = \$i / [double]\$sampleRate
        \$cyclePos = \$t - [Math]::Floor(\$t * 2.0) / 2.0
        if (\$cyclePos -lt 0.32) {
            \$freq = if (([int][Math]::Floor(\$t * 2.0)) % 2 -eq 0) { \$freqA } else { \$freqB }
            \$sample = [int16]([Math]::Sin(2.0 * [Math]::PI * \$freq * \$t) * 12000)
        } else {
            \$sample = [int16]0
        }
        \$bw.Write(\$sample)
    }

    \$bw.Flush()
    \$ms.Position = 0
    \$player = New-Object System.Media.SoundPlayer(\$ms)
    \$player.PlaySync()
    \$player.Dispose()
    \$bw.Dispose()
    \$ms.Dispose()
} else {
    Start-Sleep -Seconds 5
}

Start-Sleep -Milliseconds 500
\$notify.Dispose()
PS;

        $encoded = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));

        $result = $this->powerShell->run([
            '-NoProfile',
            '-NonInteractive',
            '-WindowStyle',
            'Hidden',
            '-EncodedCommand',
            $encoded,
        ], 15);

        return $result->successful();
    }
}
