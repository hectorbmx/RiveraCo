<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PerfilInstitucionalTest extends TestCase
{
    public function test_perfil_y_cambio_de_contrasena(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        DB::beginTransaction();
        try {
            $user = User::factory()->create(['password' => Hash::make('actual-segura')]);
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()
                ->assertSee('Mi perfil')->assertSee('Mi actividad reciente')->assertDontSee('Eliminar cuenta');
            $this->put(route('password.update'), [
                'current_password' => 'incorrecta', 'password' => 'nueva-segura',
                'password_confirmation' => 'nueva-segura',
            ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
            $this->put(route('password.update'), [
                'current_password' => 'actual-segura', 'password' => 'nueva-segura',
                'password_confirmation' => 'nueva-segura',
            ])->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('nueva-segura', $user->fresh()->password));
        } finally {
            DB::rollBack();
        }
    }
}
