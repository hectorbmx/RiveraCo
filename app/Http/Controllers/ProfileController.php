<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $events = collect();
        $sources = [
            ['obra_requisiciones', 'solicitado_por', 'solicitado_at', 'folio', 'Requisición creada'],
            ['obra_requisiciones', 'autorizado_por', 'autorizado_at', 'folio', 'Requisición autorizada'],
            ['ordenes_compra', 'registrado_por', 'created_at', 'folio', 'Orden de compra creada'],
            ['ordenes_compra', 'autorizado_por', 'fecha_autorizacion', 'folio', 'Orden de compra autorizada'],
            ['obra_factura_borradores', 'creado_por', 'created_at', 'id', 'Borrador de factura creado'],
            ['obra_factura_borradores', 'autorizado_por', 'autorizado_at', 'id', 'Borrador de factura autorizado'],
        ];
        foreach ($sources as [$table, $actor, $date, $reference, $label]) {
            if (!Schema::hasTable($table) || !Schema::hasColumns($table, [$actor, $date, $reference])) continue;
            foreach (DB::table($table)->where($actor, $request->user()->id)->whereNotNull($date)
                ->orderByDesc($date)->limit(20)->get([$date, $reference]) as $row) {
                $events->push(['date' => Carbon::parse($row->$date), 'label' => $label, 'reference' => $row->$reference]);
            }
        }
        return view('profile.edit', [
            'user' => $request->user(),
            'events' => $events->sortByDesc('date')->take(20),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
