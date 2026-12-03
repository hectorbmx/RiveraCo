<?php

namespace Tests\Feature;

use App\Http\Controllers\OrdenCompraController;
use App\Models\OrdenCompra;
use App\Models\User;
use App\Support\Impresion\FirmaUsuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class FirmaCreadorImpresionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_creator_signature_is_rendered_and_can_be_embedded_in_purchase_order_pdf(): void
    {
        if (! extension_loaded('gd')) $this->markTestSkipped('Requiere GD para crear un PNG de prueba.');
        $user = new User(['name' => 'Creador de prueba']);
        $user->id = 12;
        $user->firma_digital_path = 'usuarios/12/firmas/prueba.png';
        Storage::disk('public')->put($user->firma_digital_path, $this->pngDePrueba());

        $path = FirmaUsuario::ruta($user);
        $this->assertNotNull($path);
        $html = view('impresion.firma-creador', ['usuarioFirma' => $user])->render();
        $this->assertStringContainsString('Firma de Creador de prueba', $html);
        $this->assertStringContainsString('usuarios/12/firmas/prueba.png', $html);
        $pdf = new \FPDF(); $pdf->AddPage(); $pdf->Image($path, 10, 10, 30, 10, 'PNG');
        $this->assertStringContainsString('/Subtype /Image', $pdf->Output('S'));
    }

    public function test_missing_invalid_or_other_users_signature_is_never_displayed(): void
    {
        $user = new User(['name' => 'Creador']); $user->id = 12;
        $this->assertNull(FirmaUsuario::ruta($user));
        $this->assertStringNotContainsString('<img', view('impresion.firma-creador', ['usuarioFirma' => $user])->render());
        $user->firma_digital_path = 'usuarios/12/firmas/inexistente.png';
        $this->assertNull(FirmaUsuario::ruta($user));
        Storage::disk('public')->put('usuarios/12/firmas/invalida.png', 'no es una imagen');
        $user->firma_digital_path = 'usuarios/12/firmas/invalida.png';
        $this->assertNull(FirmaUsuario::ruta($user));
        $user->firma_digital_path = 'usuarios/99/firmas/otra.png';
        $this->assertNull(FirmaUsuario::ruta($user));
    }

    public function test_purchase_order_embeds_the_signature_of_its_recorded_authorizer(): void
    {
        if (!extension_loaded('gd') || !extension_loaded('pdo_sqlite')) $this->markTestSkipped('Requiere GD y pdo_sqlite.');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2026_08_12_090000_create_documento_firmantes_table.php'))->up();

        $lector = Mockery::mock(User::class)->makePartial();
        $lector->shouldReceive('canAny')->andReturn(true);
        $this->actingAs($lector);

        $autorizador = new User(['name' => 'Autorizador de prueba']);
        $autorizador->id = 25;
        $autorizador->firma_digital_path = 'usuarios/25/firmas/autoriza.png';
        Storage::disk('public')->put($autorizador->firma_digital_path, $this->pngDePrueba());

        $orden = new class extends OrdenCompra {
            public function load($relations)
            {
                return $this;
            }
        };
        $orden->fill(['folio' => 'OC-PRUEBA', 'estado' => 'AUTORIZADA', 'autorizado_por' => $autorizador->id]);
        foreach (['proveedor', 'obra', 'centroCosto', 'areaCatalogo', 'registradoPor'] as $relacion) {
            $orden->setRelation($relacion, null);
        }
        $orden->setRelation('detalles', collect());
        $orden->setRelation('autorizadoPor', $autorizador);

        $controller = app(OrdenCompraController::class);
        $contarImagenes = fn () => substr_count($controller->print($orden)->getContent(), '/Subtype /Image');
        $imagenesConFirma = $contarImagenes();

        $orden->estado = 'BORRADOR';
        $imagenesBorrador = $contarImagenes();
        $orden->estado = 'VERIFICADA';
        $this->assertSame($imagenesConFirma, $contarImagenes());
        Storage::disk('public')->delete($autorizador->firma_digital_path);
        $imagenesSinFirma = $contarImagenes();

        $this->assertGreaterThan($imagenesSinFirma, $imagenesConFirma);
        $this->assertSame($imagenesSinFirma, $imagenesBorrador);
    }

    private function pngDePrueba(): string
    {
        $image = imagecreatetruecolor(120, 40);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        imageline($image, 5, 30, 110, 10, imagecolorallocate($image, 0, 0, 0));
        ob_start(); imagepng($image); $png = ob_get_clean(); imagedestroy($image);
        return $png;
    }
}
