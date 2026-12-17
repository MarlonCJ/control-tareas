<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

readonly class WindowsPowerShell
{
    /**
     * @param  list<string>  $arguments
     */
    public function run(array $arguments, int $timeout = 15): ProcessResult
    {
        return Process::timeout($timeout)
            ->env($this->environment())
            ->run([
                $this->executable(),
                ...$arguments,
            ]);
    }

    public function executable(): string
    {
        $systemRoot = $this->systemRoot();
        $fullPath = $systemRoot.'\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

        return is_file($fullPath) ? $fullPath : 'powershell.exe';
    }

    /**
     * Garantiza las variables de entorno críticas de Windows (especialmente SystemRoot)
     * que Apache/XAMPP o `php artisan serve` omiten al lanzar subprocesos y sin las cuales
     * PowerShell falla con el error 8009001d (NTE_PROVIDER_DLL_FAIL).
     *
     * @return array<string, string>
     */
    public function environment(): array
    {
        $systemRoot = $this->systemRoot();
        $systemDrive = $this->readEnv('SystemDrive') ?: substr($systemRoot, 0, 2);
        $tempDir = $this->readEnv('TEMP')
            ?: $this->readEnv('TMP')
            ?: sys_get_temp_dir();

        $programData = $this->readEnv('ProgramData') ?: $systemDrive.'\\ProgramData';
        $psModulePath = $this->readEnv('PSModulePath')
            ?: $systemRoot.'\\system32\\WindowsPowerShell\\v1.0\\Modules';

        $currentPath = $this->readEnv('PATH') ?: $this->readEnv('Path') ?: '';
        $requiredPaths = [
            $systemRoot.'\\System32\\WindowsPowerShell\\v1.0',
            $systemRoot.'\\System32',
            $systemRoot,
        ];
        $pathParts = array_filter(explode(';', $currentPath), static fn (string $p): bool => $p !== '');
        foreach ($requiredPaths as $required) {
            $exists = false;
            foreach ($pathParts as $part) {
                if (strcasecmp(rtrim($part, '\\'), $required) === 0) {
                    $exists = true;
                    break;
                }
            }
            if (! $exists) {
                $pathParts[] = $required;
            }
        }

        $env = [
            'SystemRoot' => $systemRoot,
            'WINDIR' => $systemRoot,
            'SystemDrive' => $systemDrive,
            'ComSpec' => $this->readEnv('ComSpec') ?: $systemRoot.'\\system32\\cmd.exe',
            'PATHEXT' => $this->readEnv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD;.VBS;.VBE;.JS;.JSE;.WSF;.WSH;.MSC;.CPL',
            'TEMP' => $tempDir,
            'TMP' => $tempDir,
            'ProgramData' => $programData,
            'ALLUSERSPROFILE' => $this->readEnv('ALLUSERSPROFILE') ?: $programData,
            'PSModulePath' => $psModulePath,
            'PATH' => implode(';', $pathParts),
        ];

        $username = $this->readEnv('USERNAME');
        if ($username !== null) {
            $env['USERNAME'] = $username;
        }

        $userProfile = $this->readEnv('USERPROFILE');
        if ($userProfile === null) {
            $homeDrive = $this->readEnv('HOMEDRIVE');
            $homePath = $this->readEnv('HOMEPATH');
            if ($homeDrive !== null && $homePath !== null) {
                $userProfile = $homeDrive.$homePath;
            } elseif ($username !== null && is_dir($systemDrive.'\\Users\\'.$username)) {
                $userProfile = $systemDrive.'\\Users\\'.$username;
            }
        }

        if ($userProfile !== null) {
            $env['USERPROFILE'] = $userProfile;
            $env['APPDATA'] = $this->readEnv('APPDATA') ?: $userProfile.'\\AppData\\Roaming';
            $env['LOCALAPPDATA'] = $this->readEnv('LOCALAPPDATA') ?: $userProfile.'\\AppData\\Local';
        }

        return $env;
    }

    public function cleanOutput(string $output): string
    {
        return trim(str_replace("\0", '', $output));
    }

    private function systemRoot(): string
    {
        $root = $this->readEnv('SystemRoot')
            ?: $this->readEnv('SYSTEMROOT')
            ?: $this->readEnv('WINDIR');

        if ($root !== null && is_dir($root)) {
            return rtrim($root, '\\/');
        }

        return 'C:\\Windows';
    }

    private function readEnv(string $key): ?string
    {
        $value = getenv($key);
        if (is_string($value) && $value !== '') {
            return $value;
        }

        foreach ([$_ENV, $_SERVER] as $source) {
            if (isset($source[$key]) && is_string($source[$key]) && $source[$key] !== '') {
                return $source[$key];
            }

            foreach ($source as $k => $v) {
                if (is_string($k) && strcasecmp($k, $key) === 0 && is_string($v) && $v !== '') {
                    return $v;
                }
            }
        }

        return null;
    }
}
