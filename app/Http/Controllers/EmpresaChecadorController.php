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
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'ip' => ['required', 'ip'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'driver' => ['required', Rule::in(array_keys(AttendanceDevice::DRIVERS))],
        ]);

        try {
            AttendanceDevice::create($data + ['is_active' => false]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['ip' => 'Ya hay un checador registrado con esa IP y puerto.']);
        }

        return to_route('empresa_config.edit', ['tab' => 'checadores'])
            ->with('success', 'Checador registrado. Ya puedes activarlo.');
    }

    public function updateStatus(Request $request, AttendanceDevice $device): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');
        $device->update(['is_active' => $active]);

        return to_route('empresa_config.edit', ['tab' => 'checadores'])
            ->with('success', $active ? 'Checador activado.' : 'Checador desactivado.');
    }
}
