<?php

namespace App\Services\Attendance;

use Carbon\CarbonImmutable;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class DahuaSdkClient
{
    public function isConfigured(): bool
    {
        return PHP_OS_FAMILY === 'Windows'
            && is_dir((string) config('services.attendance.dahua.sdk_path'))
            && filled(config('services.attendance.dahua.username'))
            && filled(config('services.attendance.dahua.password'))
            && $this->powerShellPath() !== null;
    }

    public function fetchAttendance(string $ip, int $port, int $from, int $to): array
    {
        $sdkPath = config('services.attendance.dahua.sdk_path');
        $username = config('services.attendance.dahua.username');
        $password = config('services.attendance.dahua.password');

        if (! $this->isConfigured()) {
            throw new RuntimeException('Configura NetSDK, PowerShell 7 y las credenciales en la PC Windows que sincroniza.');
        }

        $timezone = config('app.timezone');
        $process = new Process(
            [$this->powerShellPath(), '-NoProfile', '-NonInteractive', '-File', base_path('tools/read_dahua_attendance.ps1')],
            base_path(),
            // The PHP development server may omit SystemRoot when building the child process environment.
            ['SystemRoot' => getenv('SystemRoot')],
            json_encode(compact('sdkPath', 'username', 'password', 'ip', 'port', 'from', 'to'), JSON_THROW_ON_ERROR),
            120,
        );
        $process->run();

        if (! $process->isSuccessful()) {
            $sdkError = trim($process->getErrorOutput());
            // Only expose short, controlled errors from the bridge, never process context.
            $detail = preg_match('/^DAHUA_SDK: ([^\r\n]{1,200})$/uD', $sdkError, $matches)
                ? ' ' . $matches[1] : '';
            throw new RuntimeException('La lectura por NetSDK falló.' . $detail);
        }

        $rows = json_decode($process->getOutput(), true);
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new RuntimeException('NetSDK devolvió una respuesta incompatible.');
        }

        $records = [];
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $uid = $row['uid'] ?? null;
            $epoch = $row['timestamp'] ?? null;
            if (! is_string($id) || ! preg_match('/^[1-9][0-9]*$/D', $id) || (float) $id > 4294967295
                || ! is_int($uid) || $uid < 0 || $uid > 4294967295
                || ! is_int($epoch) || $epoch < $from || $epoch > $to) {
                throw new RuntimeException('NetSDK devolvió una fecha o código incompatible con SIRICO.');
            }

            $name = trim($row['name'] ?? '');
            $timestamp = CarbonImmutable::createFromTimestamp($epoch, $timezone)->toDateTimeString();
            $records[$uid . ':' . $timestamp] = [
                'uid' => $uid,
                'id' => (int) $id,
                'timestamp' => $timestamp,
                'type' => null,
                'name' => $name !== '' ? mb_substr($name, 0, 150) : null,
            ];
        }

        return array_values($records);
    }

    private function powerShellPath(): ?string
    {
        $path = config('services.attendance.dahua.powershell_path');
        if (filled($path)) {
            return is_file($path) ? $path : null;
        }

        return (new ExecutableFinder)->find('pwsh.exe');
    }
}
