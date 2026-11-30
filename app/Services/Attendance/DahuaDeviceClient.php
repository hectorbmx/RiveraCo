<?php

namespace App\Services\Attendance;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DahuaDeviceClient
{
    private const PAGE_SIZE = 100;

    /**
     * @return list<array{uid: int, id: int, timestamp: string, type: ?int, name: ?string}>
     */
    public function fetchAttendance(string $ip, int $port, int $from, int $to): array
    {
        $scheme = config('services.attendance.dahua.scheme');
        $username = (string) config('services.attendance.dahua.username');
        $password = (string) config('services.attendance.dahua.password');

        if (! in_array($scheme, ['http', 'https'], true) || $username === '' || $password === '') {
            throw new RuntimeException('Configura el protocolo y las credenciales del checador Dahua.');
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP) || $port < 1 || $port > 65535 || $from > $to) {
            throw new RuntimeException('La dirección, el puerto o el intervalo del checador Dahua no es válido.');
        }

        $host = str_contains($ip, ':') ? "[{$ip}]" : $ip;
        $url = "{$scheme}://{$host}:{$port}/cgi-bin/recordFinder.cgi";
        $client = Http::withDigestAuth($username, $password)
            ->withoutRedirecting()->connectTimeout(5)->timeout(20);
        $pending = [[$from, $to]];
        $attendance = [];

        while ($pending !== []) {
            [$start, $end] = array_pop($pending);
            try {
                $response = $client->get($url, [
                    'action' => 'find',
                    'name' => 'AccessControlCardRec',
                    'StartTime' => $start,
                    'EndTime' => $end,
                    'count' => self::PAGE_SIZE,
                ]);
            } catch (ConnectionException) {
                throw new RuntimeException('No se pudo conectar con el Dahua. Revisa la red, el protocolo y el certificado.');
            }

            if (! $response->successful()) {
                throw new RuntimeException("La consulta al Dahua devolvió HTTP {$response->status()}.");
            }

            [$records, $truncated] = $this->parsePage($response->body());
            if ($truncated) {
                if ($start === $end) {
                    throw new RuntimeException('El Dahua devolvió una página incompleta para un mismo segundo.');
                }

                $middle = $start + intdiv($end - $start, 2);
                $pending[] = [$middle + 1, $end];
                $pending[] = [$start, $middle];
                continue;
            }

            foreach ($records as $record) {
                $status = $record['status'] ?? '1';
                if (! in_array($status, ['0', '1'], true)) {
                    throw new RuntimeException('El Dahua devolvió un resultado de acceso desconocido.');
                }
                if ($status === '0') {
                    continue;
                }
                if (! isset($record['userid'])) {
                    throw new RuntimeException('El Dahua devolvió un evento sin el campo de usuario esperado.');
                }
                if ($record['userid'] === '') {
                    continue;
                }

                $timestamp = $this->unsigned($record['createtime'] ?? '');
                if ($timestamp < $start || $timestamp > $end) {
                    throw new RuntimeException('El Dahua devolvió un registro fuera del intervalo solicitado.');
                }

                $uid = $this->unsigned($record['recno'] ?? '');
                $id = $this->unsigned($record['userid']);
                if ($id === 0 || (string) $id !== $record['userid']) {
                    throw new RuntimeException('El código de usuario Dahua debe ser numérico, positivo y sin ceros a la izquierda.');
                }
                $name = trim($record['cardname'] ?? '');
                $attendance["{$uid}:{$timestamp}"] = [
                    'uid' => $uid,
                    'id' => $id,
                    'timestamp' => CarbonImmutable::createFromTimestamp($timestamp, config('app.timezone'))->toDateTimeString(),
                    'type' => match (strtolower($record['type'] ?? '')) {
                        'entry' => 0,
                        'exit' => 1,
                        default => null,
                    },
                    'name' => $name !== '' && mb_check_encoding($name, 'UTF-8') ? mb_substr($name, 0, 150) : null,
                ];
            }
        }

        return array_values($attendance);
    }

    private function parsePage(string $body): array
    {
        $records = [];
        $found = null;
        $total = null;

        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            [$key, $value] = array_pad(explode('=', trim($line), 2), 2, null);
            $key = strtolower($key);

            if ($key === 'found' || $key === 'totalcount') {
                $count = $this->unsigned($value ?? '');
                if ($key === 'found') {
                    $found = $count;
                } else {
                    $total = $count;
                }
            } elseif (preg_match('/^records\[(\d+)\]\.([a-z0-9]+)$/D', $key, $matches)) {
                $records[$matches[1]][$matches[2]] = $value ?? '';
            }
        }

        if ($found === null || $found !== count($records) || ($total !== null && $total < $found)) {
            throw new RuntimeException('El Dahua devolvió una respuesta de historial inválida o incompatible.');
        }

        return [$records, $total > $found || ($total === null && $found >= self::PAGE_SIZE)];
    }

    private function unsigned(string $value): int
    {
        if (! ctype_digit($value) || (float) $value > 4294967295) {
            throw new RuntimeException('El Dahua devolvió un identificador, fecha o conteo incompatible con SIRICO. Verifica que los códigos de usuario sean numéricos.');
        }

        return (int) $value;
    }
}
