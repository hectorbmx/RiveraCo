<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmpresaChecadorController extends Controller
{
    private const DUPLICATE_SERIAL = 'Ya hay un checador registrado con ese número de serie.';

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'ip' => ['required', 'ip'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'driver' => ['required', Rule::in(array_keys(AttendanceDevice::DRIVERS))],
            'serial' => $this->serialRules(),
        ], $this->serialMessages('serial'));

        try {
            AttendanceDevice::create($data + ['is_active' => false]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->isSerialConflict($exception)) {
                throw ValidationException::withMessages(['serial' => self::DUPLICATE_SERIAL]);
            }

            throw ValidationException::withMessages(['ip' => 'Ya hay un checador registrado con esa IP y puerto.']);
        }

        return to_route('empresa_config.edit', ['tab' => 'checadores'])
            ->with('success', 'Checador registrado. Ya puedes activarlo.');
    }

    public function updateSerial(Request $request, AttendanceDevice $device): RedirectResponse
    {
        $data = $request->validate([
            'registered_serial' => $this->serialRules($device),
        ], $this->serialMessages('registered_serial'));

        try {
            $device->update(['serial' => $data['registered_serial']]);
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->isSerialConflict($exception)) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'registered_serial' => self::DUPLICATE_SERIAL,
            ]);
        }

        return to_route('empresa_config.edit', ['tab' => 'checadores'])
            ->with('success', 'Número de serie actualizado.');
    }

    public function updateStatus(Request $request, AttendanceDevice $device): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');
        $device->update(['is_active' => $active]);

        return to_route('empresa_config.edit', ['tab' => 'checadores'])
            ->with('success', $active ? 'Checador activado.' : 'Checador desactivado.');
    }

    private function serialRules(?AttendanceDevice $device = null): array
    {
        $unique = Rule::unique('attendance_devices', 'serial');
        if ($device) {
            $unique->ignore($device);
        }

        return [$device ? 'present' : 'sometimes', 'nullable', 'string', 'max:64', 'regex:/\A[A-Za-z0-9_-]+\z/', $unique];
    }

    private function serialMessages(string $field): array
    {
        return [
            $field . '.unique' => self::DUPLICATE_SERIAL,
            $field . '.regex' => 'El número de serie solo admite letras, números, guiones y guiones bajos.',
        ];
    }

    private function isSerialConflict(UniqueConstraintViolationException $exception): bool
    {
        $detail = $exception->errorInfo[2] ?? '';

        return str_contains($detail, 'attendance_devices_serial_unique')
            || str_contains($detail, 'attendance_devices.serial');
    }
}
