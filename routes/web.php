<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ClienteDocumentoController;
use App\Http\Controllers\ClientePortalController;
use App\Http\Controllers\ObraController;
use App\Http\Controllers\ObraCivilController;
use App\Http\Controllers\ObraCivilConceptReportController;
use App\Http\Controllers\ObraCivilFieldReviewController;
use App\Http\Controllers\ObraCivilMaterialRequestController;
use App\Http\Controllers\ObraCivilWorkReportController;
use App\Http\Controllers\ObraContratoController;
use App\Http\Controllers\ObraPlanoController;
use App\Http\Controllers\ObraPresupuestoController;
use App\Http\Controllers\ObraRequisicionController;
use App\Http\Controllers\ObraEmpleadoController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\EmpleadoNotaController;
use App\Http\Controllers\EmpleadoContactoEmergenciaController;
use App\Http\Controllers\NominaGeneradorController;
use App\Http\Controllers\ComisionController;
use App\Http\Controllers\ComisionPilaController;
use App\Http\Controllers\ObraMaquinaController;
use App\Http\Controllers\CatalogoPilaController;
use App\Http\Controllers\ObraPilaController;
use App\Http\Controllers\ObraFacturaController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\MantenimientoController;
use App\Http\Controllers\MaquinaController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\OrdenCompraDetalleController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\EmpleadoDocumentoController;
use App\Http\Controllers\GiraldaController;
use App\Http\Controllers\EmpleadoEppEntregaController;

use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\Costos\CatalogoMaterialController;
use App\Http\Controllers\Admin\EmpresaSecurityController;
use App\Http\Controllers\Admin\EmpresaConfigAreaController;
use App\Http\Controllers\Admin\EmpresaConfigListaRayaController;

use App\Http\Controllers\EmpresaConfigController;
use App\Http\Controllers\EmpresaServicioPreventivoTipoController;
use App\Http\Controllers\ObraMaquinaHorasController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\EmpresaConfigMaquinaController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\SnapshotsController;
use App\Http\Controllers\CatalogoRolController;
use App\Http\Controllers\MaquinasReporteDiarioController;

use App\Http\Controllers\Maquinas\MaquinaSeguroController;
use App\Http\Controllers\Maquinas\MaquinaFotoController;
use App\Http\Controllers\Maquinas\MaquinaDocumentoController;
use App\Http\Controllers\Vehiculos\VehiculoSeguroController;
use App\Http\Controllers\Vehiculos\VehiculoDocumentoController;


use App\Http\Controllers\Nomina\NominaCorridaController;
use App\Http\Controllers\Nomina\NominaPromedioController;
use App\Http\Controllers\Inventario\InventarioStockController;
use App\Http\Controllers\Inventario\InventarioKardexController;
use App\Http\Controllers\Inventario\InventarioDocumentoController;
use App\Http\Controllers\Inventario\HuentitanInventarioController;
use App\Http\Controllers\Inventario\HuentitanEntradaController;
use App\Http\Controllers\Inventario\HuentitanSalidaController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Attendance\AttendanceWebController;
use App\Http\Controllers\Telephony\TelephonyExtensionController;
use App\Http\Controllers\Telephony\TelephonyClickToCallController;


use App\Http\Controllers\Sat\SatDownloadController;
use App\Http\Controllers\Sat\SatCfdiController;
use App\Http\Controllers\Sat\SatEmpresaController;
use App\Http\Controllers\Sat\SatCaptchaController;
use App\Http\Controllers\Sat\SatCfdiEstadisticaController;
use App\Http\Controllers\Sat\SatCfdiPagoController;
use App\Http\Controllers\Sat\SatFacturacionController;
use App\Http\Controllers\Sat\SatNotaCreditoController;
use App\Http\Controllers\Sat\SatFacturaBorradorController;
use App\Http\Controllers\Sat\SatCatalogoController;
use App\Http\Controllers\Sat\SatFacturaPagoController;
use App\Http\Controllers\Sat\SatComplementoPagoController;

use App\Http\Controllers\ProgramacionPagosController;
use App\Http\Controllers\PagoProveedorController;
use App\Http\Controllers\ObraReposicionGastoController;
use App\Http\Controllers\CajaChicaController;
use App\Http\Controllers\ReposicionCajaChicaController;
use App\Http\Controllers\EquipoComputoController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\CalendarioOperacionalController;





/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
Route::get('/test-xsl', function () {
    return [
        'extension_loaded' => extension_loaded('xsl'),
        'class_exists' => class_exists('XSLTProcessor'),
    ];
});
Route::get('/agent/open/{token}', [\App\Http\Controllers\AgentOpenLinkController::class, 'show'])->name('agent.open');

Route::get('/', function () {
    // return view('welcome');
      return redirect()->route('login');
});

Route::get('/privacidad', function () {
    return view('privacidad.index');
})->name('privacidad');

Route::get('/sat/notas-credito/{factura}/zip', [SatNotaCreditoController::class, 'descargarZip'])
    ->middleware('signed')->name('sat.notas-credito.zip');

Route::middleware(['auth', 'verified'])
    ->prefix('sat')
    ->name('sat.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | EMPRESAS SAT
        |--------------------------------------------------------------------------
        */
        Route::prefix('empresas')->name('empresas.')->middleware('permission:sat.empresas.access')->group(function () {
            Route::get('/', [SatEmpresaController::class, 'index'])->name('index');
            Route::get('/create', [SatEmpresaController::class, 'create'])->name('create');
            Route::post('/', [SatEmpresaController::class, 'store'])->name('store');
            Route::delete('/{empresa}', [SatEmpresaController::class, 'destroy'])->name('destroy');
            Route::get('/{empresa}/edit', [SatEmpresaController::class, 'edit'])->name('edit');
            Route::put('/{empresa}', [SatEmpresaController::class, 'update'])->name('update');
            Route::post('/{empresa}/solicitar-csf', [SatEmpresaController::class, 'storeCsfRequest'])->name('solicitar-csf');
            Route::post('/{empresa}/solicitar-d32', [SatEmpresaController::class, 'storeD32Request'])->name('solicitar-d32');
        });

        /*
        |--------------------------------------------------------------------------
        | SOLICITUDES / DESCARGAS SAT
        |--------------------------------------------------------------------------
        */
        Route::prefix('descargas')->name('descargas.')->middleware('permission:sat.solicitudes.access')->group(function () {
            Route::get('/', [SatDownloadController::class, 'index'])->name('index');
            Route::get('/create', [SatDownloadController::class, 'create'])->name('create');
            Route::post('/', [SatDownloadController::class, 'store'])->name('store');
            Route::post('/{id}/retry', [SatDownloadController::class, 'retry'])->name('retry');
        });

        /*
        |--------------------------------------------------------------------------
        | CFDIs DESCARGADOS
        |--------------------------------------------------------------------------
        */
     Route::prefix('cfdis')->name('cfdis.')->middleware('permission:sat.documentos.access')->group(function () {

        /*
        |----------------------------------------------------------------------
        | ESTADISTICAS CFDI
        |----------------------------------------------------------------------
        */
        Route::get('/estadisticas', [SatCfdiEstadisticaController::class, 'index'])->name('estadisticas');
        Route::get('/estadisticas/data', [SatCfdiEstadisticaController::class, 'data'])->name('estadisticas.data');
        Route::get('/estadisticas/{empresa}', [SatCfdiEstadisticaController::class, 'index'])->name('estadisticas.empresa');
        Route::get('/estadisticas/{empresa}/detalle-mes', [SatCfdiEstadisticaController::class, 'detalleMes'])->name('estadisticas.detalleMes');


        Route::get('/', [SatCfdiController::class, 'index'])->name('index');
        Route::get('/export', [SatCfdiController::class, 'export'])->name('export');
        Route::get('/emisor/{rfc}', [SatCfdiController::class, 'emisor'])->name('emisor');
        Route::get('/{cfdi}', [SatCfdiController::class, 'show'])->name('show');
        Route::get('/{cfdi}/detalle', [SatCfdiController::class, 'detalle'])->name('detalle');
        // Route::get('/sat/cfdis/{cfdi}/pdf',[SatCfdiController::class, 'pdf'])->name('sat.cfdis.pdf');
        Route::get('/{cfdi}/pdf',[SatCfdiController::class, 'pdf'])->name('pdf');


        //RELACIONAR UNA FACTURA CON UNA OBRA
        // Route::put('/{cfdi}/relacionar-obra', [SatCfdiController::class, 'relacionarObra'])->name('relacionarObra');
        Route::post('/{cfdi}/relacionar', [SatCfdiController::class, 'relacionar'])->name('relacionar');

        /*
        |--------------------------------------------------------------------------
        | PAGOS CFDI
        |--------------------------------------------------------------------------
        */
        Route::post('/{cfdi}/pagos', [SatCfdiPagoController::class, 'store'])->name('pagos.store');

        Route::put('/pagos/{pago}', [SatCfdiPagoController::class, 'update'])->name('pagos.update');

        Route::post('/pagos/{pago}/cancelar', [SatCfdiPagoController::class, 'cancelar'])->name('pagos.cancelar');
});
        /*
        |--------------------------------------------------------------------------
        | BORRADORES CFDI
        |--------------------------------------------------------------------------
        */
        Route::prefix('borradores')
            ->name('borradores.')
            ->middleware('permission:sat.borradores.access')
            ->group(function () {
                Route::get('/', [SatFacturaBorradorController::class, 'index'])->name('index');
            });
        /*
        |--------------------------------------------------------------------------
        | FACTURACION CFDI
        |--------------------------------------------------------------------------
        */
        Route::prefix('facturacion')->name('facturacion.')->middleware('permission:sat.facturacion.access')->group(function () {
            Route::get('/', [SatFacturacionController::class, 'index'])->name('index');
            Route::get('/create', [SatFacturacionController::class, 'create'])->name('create');
            Route::get('/relacionables', [SatFacturacionController::class, 'relacionables'])->name('relacionables');
            Route::post('/preview', [SatFacturacionController::class, 'preview'])->name('preview');
            Route::post('/borradores', [SatFacturacionController::class, 'storeBorrador'])->name('borradores.store');
            Route::delete('/borradores/{borrador}', [SatFacturacionController::class, 'destroyBorrador'])->name('borradores.destroy');
            Route::post('/', [SatFacturacionController::class, 'store'])->name('store');
            Route::get('/clientes/{cliente}', [SatFacturacionController::class, 'clienteResumen'])->name('clientes.show');
            Route::get('/{factura}', [SatFacturacionController::class, 'show'])->name('show');
            Route::get('/{factura}/xml', [SatFacturacionController::class, 'downloadXml'])->name('xml');
            Route::get('/{factura}/pdf', [SatFacturacionController::class, 'downloadPdf'])->name('pdf');
            Route::get('/{factura}/zip', [SatFacturacionController::class, 'downloadZip'])->name('zip')->middleware('signed');
            Route::post('/{factura}/enviar', [SatFacturacionController::class, 'enviar'])->name('enviar');
            Route::post('/{factura}/cancelar', [SatFacturacionController::class, 'cancelar'])->name('cancelar');
            Route::post('/{factura}/sincronizar-cancelacion', [SatFacturacionController::class, 'sincronizarCancelacion'])->name('sincronizar-cancelacion');
            Route::get('/{factura}/acuse-cancelacion/{format}', [SatFacturacionController::class, 'acuseCancelacion'])->name('acuse');
            Route::post('/{factura}/pagos', [SatFacturaPagoController::class, 'store'])->name('pagos.store');
            Route::post('/{factura}/cobro-local', [SatFacturacionController::class, 'registrarCobroLocal'])->name('cobros-locales.store');
            Route::delete('/{factura}/pagos/{pago}', [SatFacturaPagoController::class, 'eliminarError'])->name('pagos.destroy');
            Route::get('/pagos/{pago}', [SatFacturaPagoController::class, 'show'])->name('pagos.show');
            Route::get('/pagos/{pago}/xml', [SatFacturaPagoController::class, 'xml'])->name('pagos.xml');
            Route::get('/pagos/{pago}/pdf', [SatFacturaPagoController::class, 'pdf'])->name('pagos.pdf');
            Route::get('/pagos/{pago}/acuse-cancelacion/{format}', [SatFacturaPagoController::class, 'acuseCancelacion'])->name('pagos.acuse');
            Route::post('/pagos/{pago}/enviar', [SatFacturaPagoController::class, 'enviar'])->name('pagos.enviar');
            Route::post('/pagos/{pago}/cancelar', [SatFacturaPagoController::class, 'cancelar'])->name('pagos.cancelar');
            Route::post('/pagos/{pago}/sincronizar-cancelacion', [SatFacturaPagoController::class, 'sincronizarCancelacion'])->name('pagos.sincronizar-cancelacion');
        });

        Route::get('/notas-credito', [SatNotaCreditoController::class, 'index'])
            ->middleware('permission:sat.facturacion.access')
            ->name('notas-credito.index');
        Route::get('/notas-credito/facturas', [SatNotaCreditoController::class, 'facturas'])
            ->middleware('permission:sat.facturacion.access')
            ->name('notas-credito.facturas');
        Route::post('/notas-credito/borradores', [SatNotaCreditoController::class, 'guardarBorrador'])
            ->middleware('permission:sat.facturacion.access')
            ->name('notas-credito.borradores.store');
        Route::put('/notas-credito/borradores/{borrador}', [SatNotaCreditoController::class, 'actualizarBorrador'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.borradores.update');
        Route::delete('/notas-credito/borradores/{borrador}', [SatNotaCreditoController::class, 'eliminarBorrador'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.borradores.destroy');
        Route::get('/notas-credito/borradores/{borrador}/previsualizar', [SatNotaCreditoController::class, 'previsualizar'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.borradores.preview');
        Route::post('/notas-credito/borradores/{borrador}/timbrar', [SatNotaCreditoController::class, 'timbrar'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.borradores.timbrar');
        Route::post('/notas-credito/borradores/{borrador}/consultar', [SatNotaCreditoController::class, 'consultarEmision'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.borradores.consultar');
        Route::get('/notas-credito/{factura}/archivo/{formato}', [SatNotaCreditoController::class, 'descargarArchivo'])
            ->middleware('permission:sat.facturacion.access')->whereIn('formato', ['xml', 'pdf'])->name('notas-credito.archivo');
        Route::get('/notas-credito/{factura}', [SatNotaCreditoController::class, 'show'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.show');
        Route::post('/notas-credito/{factura}/enviar', [SatNotaCreditoController::class, 'enviar'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.enviar');
        Route::post('/notas-credito/{factura}/cancelar', [SatNotaCreditoController::class, 'cancelar'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.cancelar');
        Route::post('/notas-credito/{factura}/consultar-cancelacion', [SatNotaCreditoController::class, 'consultarCancelacion'])
            ->middleware('permission:sat.facturacion.access')->name('notas-credito.cancelacion.consultar');

        Route::prefix('complementos-pago')->name('complementos-pago.')->group(function () {
            Route::get('/', [SatComplementoPagoController::class, 'index'])->name('index');
            Route::get('/create', [SatComplementoPagoController::class, 'create'])->name('create');
            Route::post('/', [SatComplementoPagoController::class, 'store'])->name('store');
            Route::post('/{pago}/reintentar', [SatComplementoPagoController::class, 'reintentar'])->name('reintentar');
        });

        /*
        |--------------------------------------------------------------------------
        | CATALOGOS SAT
        |--------------------------------------------------------------------------
        */
        Route::prefix('catalogos')->name('catalogos.')->group(function () {

            Route::get('/conceptos', [SatCatalogoController::class, 'conceptos'])->name('conceptos');
            Route::post('/conceptos', [SatCatalogoController::class, 'storeConcepto'])->name('conceptos.store');
            Route::put('/conceptos/{concepto}', [SatCatalogoController::class, 'updateConcepto'])->name('conceptos.update');
            Route::get('/productos-sat/buscar', [SatCatalogoController::class, 'buscarProductosSat'])->name('productos-sat.buscar');
            Route::get('/unidades-sat/buscar', [SatCatalogoController::class, 'buscarUnidadesSat'])->name('unidades-sat.buscar');

        });
        /*
|--------------------------------------------------------------------------
| SOLICITUDES DE DOCUMENTOS SAT (CAPTCHA)
|--------------------------------------------------------------------------
*/
        Route::prefix('document-requests')->name('document-requests.')->group(function () {
            Route::delete('/failed', [SatEmpresaController::class, 'destroyFailedDocumentRequests'])->name('failed.destroy');
            Route::post('/{documentRequest}/captcha', [SatEmpresaController::class, 'submitCaptcha'])->name('captcha');
           Route::get('/{documentRequest}/pdf', [SatEmpresaController::class, 'downloadPdf'])->name('pdf');
           Route::patch('/{documentRequest}/cancel', [SatEmpresaController::class, 'cancelDocumentRequest'])->name('cancel');
           Route::delete('/{documentRequest}', [SatEmpresaController::class, 'destroyDocumentRequest']) ->name('destroy');

        });

        /*
        |--------------------------------------------------------------------------
        | CAPTCHA SESSIONS (flujo nuevo)
        |--------------------------------------------------------------------------
        */
        Route::prefix('captcha')->name('captcha.')->group(function () {
            Route::get('/{token}', [SatCaptchaController::class, 'image'])->name('image');
            Route::post('/{token}', [SatCaptchaController::class, 'submit'])->name('submit');
        });

    });

// Route::get('/phpinfo', function() { phpinfo(); });

Route::prefix('inventario')->group(function () {
    Route::get('stock', [InventarioStockController::class, 'index'])
        ->name('inventario.stock.index.temp');
});
Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('mensajes')->name('messages.')->middleware('permission:mensajeria.access')->controller(\App\Http\Controllers\WebMessagingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/resumen', 'summary')->name('summary');
        Route::post('/presencia', 'presence')->name('presence');
        Route::get('/usuarios', 'users')->name('users');
        Route::post('/conversaciones', 'open')->name('open');
        Route::get('/conversaciones/{conversation}', 'history')->whereNumber('conversation')->name('history');
        Route::get('/conversaciones/{conversation}/presencia', 'conversationPresence')->whereNumber('conversation')->name('conversationPresence');
        Route::post('/conversaciones/{conversation}/mensajes', 'send')->whereNumber('conversation')->name('send');
        Route::post('/conversaciones/{conversation}/lectura', 'read')->whereNumber('conversation')->name('read');
    });
    // Notificaciones
    Route::prefix('notificaciones')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::post('/{id}/mark-read-json', [\App\Http\Controllers\NotificationController::class, 'markReadJson'])->name('markReadJson');
        Route::get('/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read'])->name('read');
        Route::post('/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('markAllRead');
        Route::get('/unread-json', [\App\Http\Controllers\NotificationController::class, 'unreadJson'])->name('unreadJson');
    });

    Route::prefix('calendario-operacional')
        ->name('calendario-operacional.')
        ->group(function () {
            Route::get('/', [CalendarioOperacionalController::class, 'index'])->name('index');
            Route::get('/events', [CalendarioOperacionalController::class, 'events'])->name('events');
        });

    Route::get('/seguimientos', [\App\Http\Controllers\MailFollowupController::class, 'index'])->name('seguimientos.index');

    Route::prefix('usuarios')
    ->name('usuarios.')
    ->group(function () {

        Route::get('/', [UsuarioController::class, 'index'])->name('index');
        Route::get('/create', [UsuarioController::class, 'create'])->name('create');
        // buscador empleados legacy (JSON)
        Route::get('/empleados/search', [UsuarioController::class, 'searchEmpleados'])->name('empleados.search');
        Route::get('/exportar', [EmpleadoController::class, 'export'])->name('export');
        Route::post('/', [UsuarioController::class, 'store'])->name('store');
        Route::get('/{usuario}/edit', [UsuarioController::class, 'edit'])->name('edit');
        Route::put('/{usuario}', [UsuarioController::class, 'update'])->name('update');
        Route::put('/{usuario}/permisos', [UsuarioController::class, 'syncPermissions'])->name('permissions.sync');
        Route::put('/{usuario}/notificaciones', [\App\Http\Controllers\NotificationRecipientController::class, 'saveOverrides'])
            ->middleware(['auth', 'role:admin|super-admin'])->name('notifications.update');
        Route::put('/{usuario}/firmas-impresas', [UsuarioController::class, 'syncFirmasImpresas'])->name('firmas-impresas.sync');

    });
    Route::prefix('costos')
        ->name('costos.')
        ->group(function () {
            Route::get('/materiales', [CatalogoMaterialController::class, 'index'])->name('materiales.index');
            Route::post('/materiales/familias', [CatalogoMaterialController::class, 'storeFamily'])->name('materiales.familias.store');
            Route::get('/materiales/{materiale}', [CatalogoMaterialController::class, 'show'])->name('materiales.show');
            Route::put('/materiales/{materiale}', [CatalogoMaterialController::class, 'updateFamily'])->name('materiales.familias.update');
            Route::patch('/materiales/{materiale}/estado', [CatalogoMaterialController::class, 'updateFamilyStatus'])->name('materiales.familias.estado');
            Route::post('/materiales/{materiale}/hijos', [CatalogoMaterialController::class, 'storeChild'])->name('materiales.hijos.store');
            Route::put('/materiales/{materiale}/hijos/{hijo}', [CatalogoMaterialController::class, 'updateChild'])->name('materiales.hijos.update');
            Route::patch('/materiales/{materiale}/hijos/{hijo}/estado', [CatalogoMaterialController::class, 'updateChildStatus'])->name('materiales.hijos.estado');
        });
    //rutas nomina
Route::middleware(['auth','verified'])
    ->prefix('nomina')
    ->name('nomina.')
    ->group(function () {

        Route::get('promedios', [NominaPromedioController::class, 'index'])->name('promedios.index');
        Route::get('promedios/empleados/{empleado}', [NominaPromedioController::class, 'detalle'])->name('promedios.empleados.show');
        Route::post('promedios/empleados/{empleado}/recalcular', [NominaPromedioController::class, 'recalcular'])->name('promedios.empleados.recalcular');

        Route::post('corridas',[NominaCorridaController::class, 'store'])->name('corridas.store');

        Route::get('corridas/{corrida}/imprimir',[NominaCorridaController::class, 'imprimir'])->name('corridas.imprimir');
        Route::get('corridas/{corrida}',[NominaCorridaController::class, 'show'])->name('corridas.show');
        Route::post('corridas/{corrida}/recibos/generar',[NominaCorridaController::class, 'generarRecibos'])->name('corridas.recibos.generar');
        Route::post('corridas/{corrida}/horas-extra-giralda/sincronizar',[NominaCorridaController::class, 'sincronizarHorasExtraGiralda'])->name('corridas.horas-extra-giralda.sincronizar');
        Route::post('corridas/{corrida}/recibos/guardar',[NominaCorridaController::class, 'guardarRecibos'])->name('corridas.recibos.guardar');
        Route::post('corridas/{corrida}/recibos/{recibo}/autosave',[NominaCorridaController::class, 'autosave'])->name('corridas.recibos.autosave');
        Route::delete('corridas/{corrida}/recibos',[NominaCorridaController::class, 'destroyRecibos'])->name('corridas.recibos.destroy');
        Route::delete('corridas/{corrida}',[NominaCorridaController::class, 'destroy'])->name('corridas.destroy');

        Route::post('corridas/{corrida}/cerrar', [NominaCorridaController::class, 'cerrar'])->name('corridas.cerrar');
        Route::post('corridas/{corrida}/pagar',  [NominaCorridaController::class, 'marcarPagada'])->name('corridas.pagar');
        Route::post('corridas/{corrida}/reabrir',[NominaCorridaController::class, 'reabrir'])->name('corridas.reabrir');

    });

Route::middleware('auth','verified')->group(function () {


    Route::prefix('factura')->group(function(){

            Route::get('facturas',[FacturaController::class,'index'])->name('facturas.index');

    });

    Route::prefix('presupuesto')->group(function(){
        Route::get('presupuestos', [App\Http\Controllers\PresupuestoController::class, 'index'])->name('presupuesto.index');
        Route::get('presupuestos/nuevo', [App\Http\Controllers\PresupuestoController::class, 'create'])->name('presupuesto.create');
        Route::middleware('can:empresa.access')->group(function () {
            Route::get('presupuestos/notas/{grupo?}', [App\Http\Controllers\PresupuestoNotasController::class, 'edit'])
                ->name('presupuesto.notas.edit');
            Route::put('presupuestos/notas/{grupo}', [App\Http\Controllers\PresupuestoNotasController::class, 'update'])
                ->name('presupuesto.notas.update');
        });
        Route::get('clientes/buscar', [App\Http\Controllers\PresupuestoController::class, 'buscarClientes'])->name('presupuesto.clientes.buscar');
        Route::post('presupuestos', [App\Http\Controllers\PresupuestoController::class, 'store'])->name('presupuesto.store');
        Route::post('presupuestos/{presupuesto}/duplicar', [App\Http\Controllers\PresupuestoController::class, 'duplicar'])->name('presupuesto.duplicar');
        Route::patch('presupuestos/{presupuesto}', [App\Http\Controllers\PresupuestoController::class, 'update'])->name('presupuesto.update');
        Route::patch('presupuestos/{presupuesto}/partidas', [App\Http\Controllers\PresupuestoPartidasController::class, 'update'])
            ->name('presupuesto.partidas.update');
        Route::post('presupuestos/{presupuesto}/partidas/importacion', [App\Http\Controllers\PresupuestoPartidasController::class, 'previsualizarImportacion'])
            ->name('presupuesto.partidas.importacion');
        Route::patch('presupuestos/{presupuesto}/presentacion', [App\Http\Controllers\PresupuestoController::class, 'updatePresentacion'])->name('presupuesto.presentacion.update');
        Route::patch('presupuestos/{presupuesto}/presentacion/nota-ejecucion', [App\Http\Controllers\PresupuestoController::class, 'updateNotaEjecucion'])
            ->name('presupuesto.presentacion.nota-ejecucion.update');
        Route::post('presupuestos/{presupuesto}/presentacion/notas-base', [App\Http\Controllers\PresupuestoController::class, 'recargarNotasPilas'])
            ->name('presupuesto.presentacion.notas-base');
        Route::patch('presupuestos/{presupuesto}/presentacion/conceptos/{renglon}', [App\Http\Controllers\PresupuestoController::class, 'updateConceptoPresentacion'])
            ->where('renglon', '[a-z0-9-]+')->name('presupuesto.presentacion.conceptos.update');
        Route::patch('presupuestos/{presupuesto}/previo', [App\Http\Controllers\PresupuestoController::class, 'updatePrevio'])->name('presupuesto.previo.update');
        Route::post('presupuestos/{presupuesto}/previo/aplicar', [App\Http\Controllers\PresupuestoController::class, 'aplicarPrevio'])->name('presupuesto.previo.aplicar');
        Route::patch('presupuestos/{presupuesto}/duracion-apupi', [App\Http\Controllers\PresupuestoController::class, 'updateDuracionApupi'])->name('presupuesto.duracion-apupi.update');
        Route::patch('presupuestos/{presupuesto}/gastos-semanales', [App\Http\Controllers\PresupuestoController::class, 'updateGastoSemanal'])->name('presupuesto.gastos-semanales.update');
        Route::patch('presupuestos/{presupuesto}/gastos-semanales/equipos', [App\Http\Controllers\PresupuestoController::class, 'updateEquiposPlaneacion'])
            ->name('presupuesto.gastos-semanales.equipos.update');
        Route::patch('presupuestos/{presupuesto}/apupi/indirecto-traslado', [App\Http\Controllers\PresupuestoController::class, 'updateIndirectoTrasladoApupi'])->name('presupuesto.apupi.indirecto-traslado.update');
        Route::patch('presupuestos/{presupuesto}/apupi/indirectos/{partida}', [App\Http\Controllers\PresupuestoController::class, 'updateIndirectoApupi'])
            ->where('partida', '[a-z0-9-]+')->name('presupuesto.apupi.indirecto.update');
        Route::patch('presupuestos/{presupuesto}/apupi/propuesta/{renglon}', [App\Http\Controllers\PresupuestoController::class, 'updateRenglonPropuestaApupi'])
            ->where('renglon', '[a-z0-9-]+')->name('presupuesto.apupi.propuesta.update');
        Route::patch('presupuestos/{presupuesto}/apupi/{detalle}', [App\Http\Controllers\PresupuestoController::class, 'updateCostoApupi'])
            ->where('detalle', '[0-9]+|apupi-[0-9]+|traslado-[a-z0-9-]+')->name('presupuesto.apupi.update');
        // Ruta para ver el detalle de uno especifico (la usaremos despues)
        Route::get('presupuestos/{id}', [App\Http\Controllers\PresupuestoController::class, 'show'])->name('presupuesto.show');
        Route::post('presupuestos/{presupuesto}/versiones', [App\Http\Controllers\PresupuestoController::class, 'storeVersion'])->name('presupuesto.versiones.store');
        Route::get('presupuestos/{presupuesto}/versiones', [App\Http\Controllers\PresupuestoController::class, 'historialVersiones'])->name('presupuesto.versiones.index');
        Route::post('presupuestos/{presupuesto}/versiones/{version}/revision', [App\Http\Controllers\PresupuestoController::class, 'crearRevision'])
            ->whereNumber('version')->name('presupuesto.versiones.revisar');
        Route::post('presupuestos/{presupuesto}/versiones/{version}/planeacion-semanal', [App\Http\Controllers\PresupuestoController::class, 'aplicarPlaneacionSemanal'])
            ->whereNumber('version')->name('presupuesto.versiones.planeacion.aplicar');
        Route::get('presupuestos/{presupuesto}/versiones/{version}', [App\Http\Controllers\PresupuestoController::class, 'showVersion'])
            ->whereNumber('version')->name('presupuesto.versiones.show');
        Route::middleware('permission:presupuestos.approve.access')->group(function () {
            Route::get('presupuestos/{presupuesto}/versiones/{version}/aprobar', [ObraController::class, 'confirmarAprobacionPresupuesto'])
                ->whereNumber('version')->name('presupuesto.versiones.aprobar.confirmar');
            Route::post('presupuestos/{presupuesto}/versiones/{version}/aprobar', [ObraController::class, 'aprobarPresupuesto'])
                ->whereNumber('version')->name('presupuesto.versiones.aprobar');
        });
        Route::get('presupuestos/{presupuesto}/versiones/{version}/pdf', [App\Http\Controllers\PresupuestoController::class, 'exportVersionPdf'])
            ->whereNumber('version')->name('presupuesto.versiones.pdf');
        Route::post('presupuestos/{presupuesto}/versiones/{version}/seguimiento', [App\Http\Controllers\PresupuestoController::class, 'storeSeguimiento'])
            ->whereNumber('version')->name('presupuesto.versiones.seguimiento.store');
        Route::get('presupuestos/{id}/pdf', [App\Http\Controllers\PresupuestoController::class, 'exportPdf'])->name('presupuesto.pdf');
        Route::post('presupuestos/{presupuesto}/pilas-vol', [App\Http\Controllers\PresupuestoController::class, 'storePilaVol'])->name('presupuesto.pilas-vol.store');
        Route::post('presupuestos/{presupuesto}/pilas-vol/calcular', [App\Http\Controllers\PresupuestoController::class, 'previewPilaVol'])->name('presupuesto.pilas-vol.calcular');
        Route::patch('presupuestos/{presupuesto}/pilas-vol/traslape', [App\Http\Controllers\PresupuestoController::class, 'updateTraslapeVol'])->name('presupuesto.pilas-vol.traslape');
        Route::patch('presupuestos/{presupuesto}/pilas-vol/{pilaVol}', [App\Http\Controllers\PresupuestoController::class, 'updatePilaVol'])->whereNumber('pilaVol')->name('presupuesto.pilas-vol.update');
        Route::delete('presupuestos/{presupuesto}/pilas-vol/{pilaVol}', [App\Http\Controllers\PresupuestoController::class, 'destroyPilaVol'])->whereNumber('pilaVol')->name('presupuesto.pilas-vol.destroy');
        Route::delete('presupuestos/{id}', [App\Http\Controllers\PresupuestoController::class, 'destroy'])
            ->middleware('permission:presupuestos.delete.access')->name('presupuesto.destroy');

        });



    Route::prefix('telefonia')
        ->name('telephony.')
        ->group(function () {
            Route::get('/', [TelephonyExtensionController::class, 'index'])->name('extensions.index');
            Route::post('/calls/import-today', [TelephonyExtensionController::class, 'importToday'])->name('calls.import-today');
            Route::post('/phone-numbers/{phoneNumber}/llamar', [TelephonyClickToCallController::class, 'phoneNumber'])->name('phone-numbers.call');
            Route::post('/extensions/sync', [TelephonyExtensionController::class, 'syncExtensions'])->name('extensions.sync');
            Route::get('/extensions/{phoneExtension}', [TelephonyExtensionController::class, 'show'])->name('extensions.show');
            Route::patch('/extensions/{phoneExtension}/assign', [TelephonyExtensionController::class, 'assign'])->name('extensions.assign');
        });
   Route::prefix('attendance')->group(function () {
        Route::get('logs', [AttendanceWebController::class, 'index'])->name('attendance.logs.index');
        Route::middleware('role:admin|super-admin')->group(function () {
            Route::post('logs/sync', [AttendanceWebController::class, 'syncRecent'])->name('attendance.logs.sync');
            Route::get('logs/sync/status', [AttendanceWebController::class, 'syncStatus'])->name('attendance.logs.sync-status');
            Route::get('sirico-employees/search', [AttendanceWebController::class, 'searchSiricoEmployees'])->name('attendance.sirico-employees.search');
            Route::patch('employees/{employee}/link', [AttendanceWebController::class, 'linkEmployee'])->name('attendance.employees.link');
        });
        Route::get('employees/{employee}', [AttendanceWebController::class, 'showEmployee'])->name('attendance.employees.show');
        Route::get('/attendance/employees/search', [AttendanceWebController::class, 'searchEmployees'])->name('attendance.employees.search');
        Route::get('/attendance/logs/export', [AttendanceWebController::class, 'export'])->name('attendance.logs.export');
        });

    Route::middleware('permission:huentitan.access')
        ->prefix('huentitan')
        ->name('huentitan.')
        ->group(function () {
            Route::get('/', [HuentitanInventarioController::class, 'dashboard'])->name('index');
            Route::get('/empleados', [HuentitanInventarioController::class, 'empleados'])->middleware('permission:huentitan.empleados.view')->name('empleados.index');
            Route::get('/productos', [HuentitanInventarioController::class, 'productos'])->middleware('permission:huentitan.productos.view')->name('productos.index');
            Route::get('/herramientas', [HuentitanInventarioController::class, 'herramientas'])->middleware('permission:huentitan.herramientas.view')->name('herramientas.index');
            Route::get('/herramientas/create', [HuentitanInventarioController::class, 'crearHerramienta'])->middleware('permission:huentitan.herramientas.create')->name('herramientas.create');
            Route::post('/herramientas', [HuentitanInventarioController::class, 'guardarHerramienta'])->middleware('permission:huentitan.herramientas.create')->name('herramientas.store');
            Route::get('/herramientas/{herramienta}/edit', [HuentitanInventarioController::class, 'editarHerramienta'])->middleware('permission:huentitan.herramientas.edit')->name('herramientas.edit');
            Route::patch('/herramientas/{herramienta}', [HuentitanInventarioController::class, 'actualizarHerramienta'])->middleware('permission:huentitan.herramientas.edit')->name('herramientas.update');
            Route::delete('/herramientas/{herramienta}', [HuentitanInventarioController::class, 'desactivarHerramienta'])->middleware('permission:huentitan.herramientas.delete')->name('herramientas.destroy');
            Route::get('/productos/create', [HuentitanInventarioController::class, 'crearProducto'])->middleware('permission:huentitan.productos.view')->name('productos.create');
            Route::post('/productos', [HuentitanInventarioController::class, 'guardarProducto'])->middleware('permission:huentitan.productos.view')->name('productos.store');
            Route::get('/productos/{producto}/edit', [HuentitanInventarioController::class, 'editarProducto'])->middleware('permission:huentitan.productos.view')->name('productos.edit');
            Route::patch('/productos/{producto}', [HuentitanInventarioController::class, 'actualizarProductoCatalogo'])->middleware('permission:huentitan.productos.view')->name('productos.catalogo.update');
            Route::delete('/productos/{producto}', [HuentitanInventarioController::class, 'desactivarProducto'])->middleware('permission:huentitan.productos.view')->name('productos.destroy');
            Route::get('/productos-detalles/{producto}', [HuentitanInventarioController::class, 'productoDetalle'])->middleware('permission:huentitan.productos.view')->name('productos.show');
            Route::patch('/productos-detalles/{producto}', [HuentitanInventarioController::class, 'actualizarProductoGeneral'])->middleware('permission:huentitan.productos.view')->name('productos.update');
            Route::patch('/productos-detalles/{producto}/especificaciones', [HuentitanInventarioController::class, 'actualizarProductoEspecificaciones'])->middleware('permission:huentitan.productos.view')->name('productos.especificaciones.update');
            Route::patch('/productos-detalles/{producto}/formula', [HuentitanInventarioController::class, 'actualizarProductoFormula'])->middleware('permission:huentitan.productos.view')->name('productos.formula.update');
            Route::get('/productos-detalles/{producto}/formula/materiales-buscar', [HuentitanInventarioController::class, 'buscarMaterialesFormula'])->middleware('permission:huentitan.productos.view')->name('productos.formula-materiales.buscar');
            Route::post('/productos-detalles/{producto}/formula/materiales', [HuentitanInventarioController::class, 'agregarProductoFormulaMaterial'])->middleware('permission:huentitan.productos.view')->name('productos.formula-materiales.store');
              Route::patch('/productos-detalles/{producto}/formula/materiales/{material}', [HuentitanInventarioController::class, 'actualizarProductoFormulaMaterial'])->middleware('permission:huentitan.productos.view')->name('productos.formula-materiales.update');
            Route::delete('/productos-detalles/{producto}/formula/materiales/{material}', [HuentitanInventarioController::class, 'eliminarProductoFormulaMaterial'])->middleware('permission:huentitan.productos.view')->name('productos.formula-materiales.destroy');
            Route::get('/productos-detalles/{producto}/formula/herramientas-buscar', [HuentitanInventarioController::class, 'buscarHerramientasFormula'])->middleware('permission:huentitan.productos.view')->name('productos.formula-herramientas.buscar');
            Route::post('/productos-detalles/{producto}/formula/herramientas', [HuentitanInventarioController::class, 'agregarProductoFormulaHerramienta'])->middleware('permission:huentitan.productos.view')->name('productos.formula-herramientas.store');
            Route::delete('/productos-detalles/{producto}/formula/herramientas/{herramienta}', [HuentitanInventarioController::class, 'eliminarProductoFormulaHerramienta'])->middleware('permission:huentitan.productos.view')->name('productos.formula-herramientas.destroy');
            Route::get('/inventario', [HuentitanInventarioController::class, 'index'])->middleware('permission:huentitan.inventario.view')->name('inventario.index');
            Route::get('/ordenes-compra', [HuentitanInventarioController::class, 'ordenesCompra'])->middleware('permission:huentitan.ordenes_compra.view')->name('ordenes-compra.index');
            Route::get('/ordenes-fabricacion/create', [HuentitanInventarioController::class, 'crearOrdenFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.create')->name('ordenes-fabricacion.create');
            Route::post('/ordenes-fabricacion', [HuentitanInventarioController::class, 'guardarOrdenFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.create')->name('ordenes-fabricacion.store');
            Route::post('/ordenes-fabricacion/{orden}/calcular', [HuentitanInventarioController::class, 'calcularOrdenFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.create')->name('ordenes-fabricacion.calcular');
            Route::post('/ordenes-fabricacion/{orden}/apartar', [HuentitanInventarioController::class, 'apartarOrdenFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.create')->name('ordenes-fabricacion.apartar');
            Route::post('/ordenes-fabricacion/{orden}/enviar-produccion', [HuentitanInventarioController::class, 'enviarProduccionOrdenFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.create')->name('ordenes-fabricacion.enviar-produccion');
            Route::patch('/ordenes-fabricacion/{orden}/materiales/{material}/compra', [HuentitanInventarioController::class, 'actualizarCompraMaterialOrden'])->middleware('permission:huentitan.ordenes_fabricacion.create')->name('ordenes-fabricacion.materiales.compra');
            Route::get('/ordenes-fabricacion', [HuentitanInventarioController::class, 'ordenesFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.view')->name('ordenes-fabricacion.index');
            Route::get('/ordenes-fabricacion/{orden}', [HuentitanInventarioController::class, 'verOrdenFabricacion'])->middleware('permission:huentitan.ordenes_fabricacion.view')->name('ordenes-fabricacion.show');

            // Entradas HUENTITAN
            Route::get('/entradas', [HuentitanEntradaController::class, 'index'])->middleware('permission:huentitan.entradas.view')->name('entradas.index');
            Route::get('/entradas/create', [HuentitanEntradaController::class, 'create'])->middleware('permission:huentitan.entradas.create')->name('entradas.create');
            Route::post('/entradas', [HuentitanEntradaController::class, 'store'])->middleware('permission:huentitan.entradas.create')->name('entradas.store');
            Route::get('/entradas/{entrada}', [HuentitanEntradaController::class, 'show'])->middleware('permission:huentitan.entradas.view')->name('entradas.show');
            Route::post('/entradas/{entrada}/aplicar', [HuentitanEntradaController::class, 'aplicar'])->middleware('permission:huentitan.entradas.apply')->name('entradas.aplicar');
            Route::post('/entradas/{entrada}/cancelar', [HuentitanEntradaController::class, 'cancelar'])->middleware('permission:huentitan.entradas.apply')->name('entradas.cancelar');
            Route::get('/entradas-oc-detalles/{ordenCompra}', [HuentitanEntradaController::class, 'ordenCompraDetalles'])->middleware('permission:huentitan.entradas.create')->name('entradas.oc-detalles');

            // Salidas HUENTITAN
            Route::get('/salidas', [HuentitanSalidaController::class, 'index'])->middleware('permission:huentitan.salidas.view')->name('salidas.index');
            Route::get('/salidas/create', [HuentitanSalidaController::class, 'create'])->middleware('permission:huentitan.salidas.create')->name('salidas.create');
            Route::post('/salidas', [HuentitanSalidaController::class, 'store'])->middleware('permission:huentitan.salidas.create')->name('salidas.store');
            Route::get('/salidas/{salida}/imprimir', [HuentitanSalidaController::class, 'imprimir'])->middleware('permission:huentitan.salidas.view')->name('salidas.print');
            Route::get('/salidas/{salida}', [HuentitanSalidaController::class, 'show'])->middleware('permission:huentitan.salidas.view')->name('salidas.show');
            Route::post('/salidas/{salida}/aplicar', [HuentitanSalidaController::class, 'aplicar'])->middleware('permission:huentitan.salidas.apply')->name('salidas.aplicar');
            Route::post('/salidas/{salida}/cancelar', [HuentitanSalidaController::class, 'cancelar'])->middleware('permission:huentitan.salidas.cancel')->name('salidas.cancelar');
        });
    Route::prefix('inventario')->group(function () {
        Route::get('devoluciones-obra', [\App\Http\Controllers\Inventario\ObraDevolucionPendienteController::class, 'index'])
            ->middleware(['permission:obra.devoluciones.view.access', 'permission:obra.devoluciones.receive.access'])
            ->name('inventario.devoluciones-obra.index');
        Route::get('devoluciones-obra/{devolucion}/recibir', [\App\Http\Controllers\Inventario\ObraDevolucionPendienteController::class, 'create'])
            ->middleware(['permission:obra.devoluciones.view.access', 'permission:obra.devoluciones.receive.access'])->name('inventario.devoluciones-obra.recibir');
        Route::post('devoluciones-obra/{devolucion}/recibir', [\App\Http\Controllers\Inventario\ObraDevolucionPendienteController::class, 'store'])
            ->middleware(['permission:obra.devoluciones.view.access', 'permission:obra.devoluciones.receive.access'])->name('inventario.devoluciones-obra.store');
        Route::post('devoluciones-obra/recepciones/{recepcion}/aplicar', [\App\Http\Controllers\Inventario\ObraDevolucionPendienteController::class, 'aplicar'])
            ->middleware(['permission:obra.devoluciones.view.access', 'permission:obra.devoluciones.receive.access'])->name('inventario.devoluciones-obra.aplicar');
        Route::post('devoluciones-obra/recepciones/{recepcion}/pendiente-evaluacion', [\App\Http\Controllers\Inventario\ObraDevolucionPendienteController::class, 'registrarEvaluacion'])
            ->middleware(['permission:obra.devoluciones.view.access', 'permission:obra.devoluciones.receive.access'])->name('inventario.devoluciones-obra.evaluacion');
    // STOCK
    // STOCK
        Route::middleware('permission:huentitan.access')->group(function () {
            Route::get('huentitan', fn () => redirect()->route('huentitan.inventario.index'))->name('inventario.huentitan.index');
            Route::post('huentitan/importar', [HuentitanInventarioController::class, 'importar'])->name('inventario.huentitan.importar');
            Route::get('huentitan/cortes/{corte}', [HuentitanInventarioController::class, 'show'])->name('inventario.huentitan.cortes.show');
            Route::patch('huentitan/cortes-detalles/{detalle}', [HuentitanInventarioController::class, 'actualizarDetalle'])->name('inventario.huentitan.detalles.update');
            Route::post('huentitan/cortes/{corte}/aplicar', [HuentitanInventarioController::class, 'aplicar'])->name('inventario.huentitan.cortes.aplicar');
        });
        Route::get('stock', [InventarioStockController::class, 'view'])->name('inventario.stock.index');

        Route::get('documentos/buscar-proveedor', [InventarioDocumentoController::class, 'buscarProveedor'])->name('inventario.documentos.buscar-proveedor');
        Route::get('documentos/buscar-producto', [InventarioDocumentoController::class, 'buscarProducto'])->name('inventario.documentos.buscar-producto');
        Route::get('documentos/buscar-ordenes-compra', [InventarioDocumentoController::class, 'buscarOrdenesCompra'])->name('inventario.documentos.buscar-ordenes-compra');
        Route::get('documentos/buscar-gastos-caja-chica', [InventarioDocumentoController::class, 'buscarGastosCajaChica'])->name('inventario.documentos.buscar-gastos-caja-chica');
        Route::get('documentos/solicitudes-almacen-pendientes', [InventarioDocumentoController::class, 'solicitudesAlmacenPendientes'])
            ->name('inventario.documentos.solicitudes-almacen-pendientes');
        Route::get('documentos/ordenes-compra/{ordenCompra}', [InventarioDocumentoController::class, 'detalleOrdenCompra'])->name('inventario.documentos.orden-compra-detalles');

        Route::get('stock.json', [InventarioStockController::class, 'index'])->name('inventario.stock.index.json');
        // DOCUMENTOS (MOVIMIENTOS)
        // Index con tabs (?tipo=entrada|salida|resguardo|devolucion|ajuste)
        Route::get('documentos', [InventarioDocumentoController::class, 'index'])->name('inventario.documentos.index');
        // Crear
        Route::get('documentos/create', [InventarioDocumentoController::class, 'create'])->name('inventario.documentos.create');
        // Guardar (borrador o guardar+aplicar)
        Route::post('documentos', [InventarioDocumentoController::class, 'store'])->name('inventario.documentos.store');
        // Ver
        Route::get('documentos/{doc}', [InventarioDocumentoController::class, 'show'])->name('inventario.documentos.show');
        // Editar (solo borrador)
        Route::get('documentos/{doc}/edit', [InventarioDocumentoController::class, 'edit'])->name('inventario.documentos.edit');
        // Actualizar (solo borrador)
        Route::put('documentos/{doc}', [InventarioDocumentoController::class, 'update'])->name('inventario.documentos.update');
        // Corrección controlada de relación para entradas aplicadas.
        Route::get('documentos/{doc}/corregir-relacion', [InventarioDocumentoController::class, 'editRelacion'])
            ->middleware('permission:inventario.documentos.correccion_relacion.access')
            ->name('inventario.documentos.edit-relacion');
        Route::put('documentos/{doc}/corregir-relacion', [InventarioDocumentoController::class, 'updateRelacion'])
            ->middleware('permission:inventario.documentos.correccion_relacion.access')
            ->name('inventario.documentos.update-relacion');
        Route::delete('documentos/{doc}', [InventarioDocumentoController::class, 'destroy'])
            ->middleware('permission:borrar_documentos_entrada.access')
            ->name('inventario.documentos.destroy');
        // Aplicar
        Route::post('documentos/{doc}/aplicar', [InventarioDocumentoController::class, 'aplicar'])->name('inventario.documentos.aplicar');
        // Cancelar (crea documento cancelacion)
        Route::post('documentos/{doc}/cancelar', [InventarioDocumentoController::class, 'cancelar'])->name('inventario.documentos.cancelar');

        Route::get('kardex', [InventarioKardexController::class, 'index'])->name('inventario.kardex.index');
        Route::get('kardex/productos/{producto}', [InventarioKardexController::class, 'producto'])
            ->name('inventario.kardex.producto');

});


        Route::get('/configuracion-empresa', [EmpresaConfigController::class, 'edit'])->name('empresa_config.edit');
        Route::middleware('role:admin|super-admin')
            ->prefix('configuracion-empresa/checadores')->name('empresa_config.checadores.')
            ->group(function () {
                Route::post('/', [\App\Http\Controllers\EmpresaChecadorController::class, 'store'])->name('store');
                Route::patch('/{device}/estado', [\App\Http\Controllers\EmpresaChecadorController::class, 'updateStatus'])->name('status');
                Route::patch('/{device}/serie', [\App\Http\Controllers\EmpresaChecadorController::class, 'updateSerial'])->name('serial');
                Route::post('/{device}/token-connect', [\App\Http\Controllers\EmpresaChecadorController::class, 'issueConnectToken'])->name('connect-token');
            });
        Route::put('/configuracion-empresa', [EmpresaConfigController::class, 'update'])->name('empresa_config.update');
        Route::get('/configuracion-empresa/servicios-preventivos/validar-codigo', [EmpresaServicioPreventivoTipoController::class, 'validarCodigo'])->name('empresa_config.servicios-preventivos.validar-codigo');
        Route::post('/configuracion-empresa/servicios-preventivos', [EmpresaServicioPreventivoTipoController::class, 'store'])->name('empresa_config.servicios-preventivos.store');
        Route::put('/configuracion-empresa/servicios-preventivos/{tipo}', [EmpresaServicioPreventivoTipoController::class, 'update'])->name('empresa_config.servicios-preventivos.update');
        Route::patch('/configuracion-empresa/servicios-preventivos/{tipo}/toggle-activo', [EmpresaServicioPreventivoTipoController::class, 'toggleActivo'])->name('empresa_config.servicios-preventivos.toggle-activo');
        Route::get('/configuracion-empresa/servicios-preventivos/{tipo}/detalle-materiales', [EmpresaServicioPreventivoTipoController::class, 'materialesPorServicio'])->name('empresa_config.servicios-preventivos.materiales.detail');
        Route::get('/configuracion-empresa/servicios-preventivos/{tipo}/materiales', [EmpresaServicioPreventivoTipoController::class, 'materiales'])->name('empresa_config.servicios-preventivos.materiales.index');
        Route::post('/configuracion-empresa/servicios-preventivos/{tipo}/materiales', [EmpresaServicioPreventivoTipoController::class, 'storeMaterial'])->name('empresa_config.servicios-preventivos.materiales.store');
        Route::get('/configuracion-empresa/servicios-preventivos/{tipo}/maquinas/{maquina}/materiales', [EmpresaServicioPreventivoTipoController::class, 'materiales'])->name('empresa_config.servicios-preventivos.maquinas.materiales.index');
        Route::post('/configuracion-empresa/servicios-preventivos/{tipo}/maquinas/{maquina}/materiales', [EmpresaServicioPreventivoTipoController::class, 'storeMaterial'])->name('empresa_config.servicios-preventivos.maquinas.materiales.store');
        Route::put('/configuracion-empresa/servicios-preventivos/materiales/{material}', [EmpresaServicioPreventivoTipoController::class, 'updateMaterial'])->name('empresa_config.servicios-preventivos.materiales.update');
        Route::patch('/configuracion-empresa/servicios-preventivos/materiales/{material}/toggle-activo', [EmpresaServicioPreventivoTipoController::class, 'toggleMaterialActivo'])->name('empresa_config.servicios-preventivos.materiales.toggle-activo');
        Route::post('/configuracion-empresa/cuentas-banco', [EmpresaConfigController::class,'storeCuentaBanco'])->name('empresa_config.cuentas.store');
        Route::put('/configuracion-empresa/cuentas-banco/{cuenta}', [EmpresaConfigController::class, 'updateCuentaBanco'])->name('empresa_config.cuentas.update');
        Route::post('/configuracion-empresa/viaticos-tarifas', [EmpresaConfigController::class, 'storeViaticoTarifa'])->name('empresa_config.viaticos.store');
        Route::patch('/configuracion-empresa/cuentas-banco/{cuenta}/toggle-activa', [EmpresaConfigController::class,'toggleCuentaBancoActiva'])->name('empresa_config.cuentas.toggle-activa');
        Route::patch('/configuracion-empresa/cuentas-banco/{cuenta}/principal', [EmpresaConfigController::class,'marcarCuentaBancoPrincipal'])->name('empresa_config.cuentas.principal');
        // Documentos de empleado configurables por empresa
        Route::post('/configuracion-empresa/documentos-empleado', [EmpresaConfigController::class, 'storeDocumentoEmpleado'])->name('empresa_config.documentos.store');
        Route::put('/configuracion-empresa/documentos-empleado/{documentoTipo}', [EmpresaConfigController::class, 'updateDocumentoEmpleado'])->name('empresa_config.documentos.update');
        Route::patch('/configuracion-empresa/documentos-empleado/{documentoTipo}/toggle-activo', [EmpresaConfigController::class, 'toggleDocumentoEmpleadoActivo'])->name('empresa_config.documentos.toggle-activo');
        Route::delete('/configuracion-empresa/documentos-empleado/{documentoTipo}', [EmpresaConfigController::class, 'destroyDocumentoEmpleado'])->name('empresa_config.documentos.destroy');
        Route::post('/configuracion-empresa/firmas-imprimibles', [EmpresaConfigController::class, 'storeDocumentoFirmaDefinicion'])->name('empresa_config.firmas-imprimibles.store');
        Route::put('/configuracion-empresa/firmas-imprimibles/{firmaDefinicion}', [EmpresaConfigController::class, 'updateDocumentoFirmaDefinicion'])->name('empresa_config.firmas-imprimibles.update');
        Route::patch('/configuracion-empresa/firmas-imprimibles/{firmaDefinicion}/toggle-activo', [EmpresaConfigController::class, 'toggleDocumentoFirmaDefinicion'])->name('empresa_config.firmas-imprimibles.toggle-activo');
    Route::post('/configuracion-empresa/centros-costo', [EmpresaConfigController::class, 'storeCentroCosto'])->name('empresa_config.centros-costo.store');
    Route::patch('/configuracion-empresa/centros-costo/{centroCosto}/toggle-activo', [EmpresaConfigController::class, 'toggleCentroCosto'])->name('empresa_config.centros-costo.toggle-activo');
    Route::post('/configuracion-empresa/tipos-iva', [EmpresaConfigController::class, 'storeTipoIva'])->name('empresa_config.tipos-iva.store');
    Route::patch('/configuracion-empresa/tipos-iva/{tipoIva}/toggle-activo', [EmpresaConfigController::class, 'toggleTipoIva'])->name('empresa_config.tipos-iva.toggle-activo');
    Route::patch('/configuracion-empresa/tipos-iva/{tipoIva}/default', [EmpresaConfigController::class, 'marcarTipoIvaDefault'])->name('empresa_config.tipos-iva.default');
    Route::post('/configuracion-empresa/tipos-sueldo', [EmpresaConfigController::class, 'storeTipoSueldo'])->name('empresa_config.tipos-sueldo.store');
    Route::patch('/configuracion-empresa/tipos-sueldo/{tipoSueldo}/toggle-activo', [EmpresaConfigController::class, 'toggleTipoSueldo'])->name('empresa_config.tipos-sueldo.toggle-activo');
    Route::patch('/configuracion-empresa/folios-obra/{folio}', [EmpresaConfigController::class, 'updateFolioObra'])->name('empresa_config.folios-obra.update');
    Route::patch('/configuracion-empresa/folios-presupuesto', [EmpresaConfigController::class, 'updateFolioPresupuesto'])->name('empresa_config.folios-presupuesto.update');
    Route::post('/configuracion-empresa/tipos-obra', [EmpresaConfigController::class, 'storeTipoObraConfiguracion'])->name('empresa_config.tipos-obra.store');
    Route::patch('/configuracion-empresa/tipos-obra/{tipo}', [EmpresaConfigController::class, 'updateTipoObraConfiguracion'])->name('empresa_config.tipos-obra.update');

    // Tipos de Retencion
    Route::post('/configuracion-empresa/tipos-retencion', [EmpresaConfigController::class, 'storeTipoRetencion'])->name('empresa_config.tipos-retencion.store');
    Route::patch('/configuracion-empresa/tipos-retencion/{tipoRetencion}/toggle-activo', [EmpresaConfigController::class, 'toggleTipoRetencion'])->name('empresa_config.tipos-retencion.toggle-activo');


        Route::get('/configuracion-empresa/equipos-computo/buscar-facturas', [EquipoComputoController::class, 'buscarFacturas'])->name('empresa_config.equipos-computo.buscar-facturas');
        Route::get('/configuracion-empresa/equipos-computo/fotos/{foto}', [EquipoComputoController::class, 'verFoto'])->name('empresa_config.equipos-computo.fotos.show');
        Route::get('/configuracion-empresa/equipos-computo/{equipo}/archivo/{tipo}', [EquipoComputoController::class, 'verArchivo'])->name('empresa_config.equipos-computo.archivo');
        Route::post('/configuracion-empresa/equipos-computo', [EquipoComputoController::class, 'store'])->name('empresa_config.equipos-computo.store');
        Route::put('/configuracion-empresa/equipos-computo/{equipo}', [EquipoComputoController::class, 'update'])->name('empresa_config.equipos-computo.update');
        Route::patch('/configuracion-empresa/equipos-computo/{equipo}/asignar', [EquipoComputoController::class, 'asignar'])->name('empresa_config.equipos-computo.asignar');
        Route::patch('/configuracion-empresa/equipos-computo/{equipo}/baja', [EquipoComputoController::class, 'baja'])->name('empresa_config.equipos-computo.baja');


        Route::middleware(['role:admin|super-admin'])->prefix('configuracion-empresa')->name('empresa_config.')->group(function () {

        Route::put('/notificaciones/{event}', [\App\Http\Controllers\NotificationRecipientController::class, 'saveRule'])
            ->middleware('auth')->name('notifications.update');

        // Roles
        Route::post('/roles', [EmpresaSecurityController::class, 'roleStore'])->name('roles.store');
        Route::put('/roles/{role}', [EmpresaSecurityController::class, 'roleUpdate'])->name('roles.update');
        Route::delete('/roles/{role}', [EmpresaSecurityController::class, 'roleDestroy'])->name('roles.destroy');

        // Asignar permisos a un rol
        Route::put('/roles/{role}/permisos', [EmpresaSecurityController::class, 'roleSyncPermissions'])->name('roles.permissions.sync');

        // Permisos
        Route::post('/permisos', [EmpresaSecurityController::class, 'permissionStore'])->name('permissions.store');
        Route::put('/permisos/{permission}', [EmpresaSecurityController::class, 'permissionUpdate'])->name('permissions.update');
        Route::delete('/permisos/{permission}', [EmpresaSecurityController::class, 'permissionDestroy'])->name('permissions.destroy');


       Route::post('catalogo-roles', [CatalogoRolController::class, 'store'])->name('catalogo_roles.store');
       Route::put('catalogo-roles/{rol}', [CatalogoRolController::class, 'update'])->name('catalogo_roles.update');
       Route::delete('catalogo-roles/{rol}', [CatalogoRolController::class, 'destroy'])->name('catalogo_roles.destroy');

       Route::get('catalogo-roles/create', [CatalogoRolController::class, 'create'])
        ->name('catalogo_roles.create');

       Route::get('catalogo-roles/{rol}/edit', [CatalogoRolController::class, 'edit'])
            ->name('catalogo_roles.edit');

       Route::get('comisiones/tarifarios/create', fn() => 'TODO create tarifario')->name('comisiones.tarifarios.create');
       Route::get('comisiones/tarifarios/{tarifario}', fn() => 'TODO show tarifario')->name('comisiones.tarifarios.show');
       Route::get('comisiones/tarifarios/{tarifario}/detalles/create', fn() => 'TODO create detalle')->name('comisiones.detalles.create');


    });

    Route::get('/configuracion-empresa/maquinas/create', [EmpresaConfigMaquinaController::class, 'create'])->name('empresa_config.maquinas.create');
    Route::post('/empresa-config/maquinas', [EmpresaConfigMaquinaController::class, 'store'])->name('empresa_config.maquinas.store');
    Route::put('/empresa-config/maquinas/{maquina}', [EmpresaConfigMaquinaController::class, 'update'])->name('empresa_config.maquinas.update');

    Route::post('/empresa-config/almacenes', [EmpresaConfigAreaController::class, 'storeAlmacen'])->name('empresa-config.almacenes.store');
    Route::patch('/empresa-config/almacenes/{almacen}', [EmpresaConfigAreaController::class, 'updateAlmacen'])->name('empresa-config.almacenes.update');
    Route::patch('/empresa-config/almacenes/{almacen}/toggle', [EmpresaConfigAreaController::class, 'toggleAlmacen'])->name('empresa-config.almacenes.toggle');
    Route::post('/empresa-config/areas', [EmpresaConfigAreaController::class, 'store'])->name('empresa-config.areas.store');
    Route::patch('/empresa-config/areas/{area}', [EmpresaConfigAreaController::class, 'update'])->name('empresa-config.areas.update');
    Route::patch('/empresa-config/areas/{area}/toggle', [EmpresaConfigAreaController::class, 'toggle'])->name('empresa-config.areas.toggle');
    Route::delete('/empresa-config/areas/{area}', [EmpresaConfigAreaController::class, 'destroy'])->name('empresa-config.areas.destroy');

    Route::post('/empresa-config/listas-raya', [EmpresaConfigListaRayaController::class, 'store'])->name('empresa-config.listas-raya.store');
    Route::patch('/empresa-config/listas-raya/{listaRaya}', [EmpresaConfigListaRayaController::class, 'update'])->name('empresa-config.listas-raya.update');
    Route::patch('/empresa-config/listas-raya/{listaRaya}/toggle', [EmpresaConfigListaRayaController::class, 'toggle'])->name('empresa-config.listas-raya.toggle');
    Route::delete('/empresa-config/listas-raya/{listaRaya}', [EmpresaConfigListaRayaController::class, 'destroy'])->name('empresa-config.listas-raya.destroy');

    Route::get('/configuracion-empresa/maquinas/{maquina}/edit', [EmpresaConfigMaquinaController::class, 'edit'])->name('empresa_config.maquinas.edit');


    Route::get('/reportes/maquinaria/diario', [MaquinasReporteDiarioController::class, 'index'])
        ->name('reportes.maquinaria.reporte_diario');

        //pra los snapshots
    Route::get('/reportes/maquinaria/snapshots', [MaquinasReporteDiarioController::class, 'snapshotsIndex'])
        ->name('reportes.maquinaria.snapshots.index');


    Route::get('/reportes/maquinaria/historial', [MaquinasReporteDiarioController::class, 'historial'])
        ->name('reportes.maquinaria.historial');

    Route::patch('/reportes/maquinaria/historial/observaciones', [MaquinasReporteDiarioController::class, 'updateObservacionSnapshot'])
    ->name('reportes.maquinaria.historial.observaciones.update');



    // Route::get('/maquinas/reporte-diario', [MaquinasReporteDiarioController::class, 'index'])
    // ->name('maquinas.reporte_diario.index');

    // Route::post('/maquinas/reporte-diario/guardar', [MaquinasReporteDiarioController::class, 'store'])
    // ->name('maquinas.reporte_diario.store');

    Route::get('/reportes', [ReportesController::class, 'index'])
        ->name('reportes.index');
   //para guardar el reporte diario de obra y que quede configurable

    Route::post('snapshots', [MaquinasReporteDiarioController::class, 'storeSnapshot'])
        ->name('snapshots.store');

        Route::delete('/empresa-config/maquinas/{maquina}', [EmpresaConfigMaquinaController::class, 'destroy'])
            ->name('empresa_config.maquinas.destroy');

        Route::post('reportes/maquinaria/snapshots', [MaquinasReporteDiarioController::class, 'storeSnapshot'])
        ->name('reportes.maquinaria.snapshots.store');


    // Route::get('empresa-config', [EmpresaConfigController::class, 'index'])->name('empresa_config.index');
    // Route::put('empresa-config/{section}', [EmpresaConfigController::class, 'update'])->name('empresa_config.update');



    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/agenda', [AgendaController::class, 'index'])
        ->middleware('permission:agenda.access')
        ->name('agenda.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('clientes/check-duplicate', [ClienteController::class, 'checkDuplicate'])->name('clientes.checkDuplicate');
    Route::post('clientes/{cliente}/telefonia/llamar/{phoneNumber}', [TelephonyClickToCallController::class, 'cliente'])->name('clientes.telephony.call');
    Route::post('clientes/{cliente}/portales', [ClientePortalController::class, 'store'])->name('clientes.portales.store');
    Route::put('clientes/{cliente}/portales/{portal}', [ClientePortalController::class, 'update'])->name('clientes.portales.update');
    Route::delete('clientes/{cliente}/portales/{portal}', [ClientePortalController::class, 'destroy'])->name('clientes.portales.destroy');
    Route::post('clientes/{cliente}/documentos', [ClienteDocumentoController::class, 'store'])->name('clientes.documentos.store');
    Route::delete('clientes/{cliente}/documentos/{documento}', [ClienteDocumentoController::class, 'destroy'])->name('clientes.documentos.destroy');
    // Contactos de cliente
    Route::post('clientes/{cliente}/contactos', [\App\Http\Controllers\ClienteContactoController::class, 'store'])->name('clientes.contactos.store');
    Route::put('clientes/{cliente}/contactos/{contacto}', [\App\Http\Controllers\ClienteContactoController::class, 'update'])->name('clientes.contactos.update');
    Route::delete('clientes/{cliente}/contactos/{contacto}', [\App\Http\Controllers\ClienteContactoController::class, 'destroy'])->name('clientes.contactos.destroy');
    Route::resource('clientes', ClienteController::class)->except(['show']);
    Route::get('obras/folio-siguiente', [ObraController::class, 'folioSiguiente'])->name('obras.folio-siguiente');
    Route::get('obras/pendientes', [ObraController::class, 'pendientes'])->name('obras.pendientes');
    Route::resource('obras', ObraController::class)->except(['show']);
    Route::prefix('obra_civil')->name('obra_civil.')->group(function () {
        Route::get('/', [ObraCivilController::class, 'index'])->name('index');
        Route::post('{obra}/catalogo', [ObraCivilController::class, 'uploadCatalog'])->name('catalog.upload');
        Route::delete('catalogos/{import}', [ObraCivilController::class, 'destroyOrphanCatalog'])->name('catalog.destroy-orphan');
        Route::post('{obra}/insumos', [ObraCivilController::class, 'uploadInsumos'])->name('insumos.upload');
        Route::get('{obra}/insumos', [ObraCivilController::class, 'insumos'])->name('insumos.index');
        Route::get('{obra}/solicitudes-material', [ObraCivilMaterialRequestController::class, 'index'])->name('material-requests.index');
        Route::get('{obra}/solicitudes-material/{materialRequest}', [ObraCivilMaterialRequestController::class, 'show'])->name('material-requests.show');
        Route::post('{obra}/solicitudes-material/{materialRequest}/aprobar-completo', [ObraCivilMaterialRequestController::class, 'approveFull'])->name('material-requests.approve-full');
        Route::post('{obra}/solicitudes-material/{materialRequest}/aprobar-cantidades', [ObraCivilMaterialRequestController::class, 'approveQuantities'])->name('material-requests.approve-quantities');
        Route::post('{obra}/solicitudes-material/{materialRequest}/rechazar', [ObraCivilMaterialRequestController::class, 'reject'])->name('material-requests.reject');
        Route::delete('{obra}/insumos/{import}', [ObraCivilController::class, 'destroyInsumoImport'])->name('insumos.destroy');
        Route::get('{obra}/insumos/{insumo}/ordenes', [ObraCivilController::class, 'insumoOrders'])->name('insumos.orders');
        Route::get('{obra}/catalogo/preview/{import}', [ObraCivilController::class, 'preview'])->name('catalog.preview');
        Route::delete('{obra}/catalogo/{import}', [ObraCivilController::class, 'destroyCatalog'])->name('catalog.destroy');
        Route::post('{obra}/catalogo/preview/{import}', [ObraCivilController::class, 'confirmCatalog'])->name('catalog.confirm');
        Route::get('{obra}/detalles', [ObraCivilController::class, 'details'])->name('details');
        Route::get('{obra}/revision-campo', [ObraCivilFieldReviewController::class, 'index'])->name('field-review.index');
        Route::get('{obra}/reportes-campo', [ObraCivilWorkReportController::class, 'index'])->name('work-reports.index');
        Route::get('{obra}/reportes-campo/{report}', [ObraCivilWorkReportController::class, 'show'])->name('work-reports.show');
        Route::patch('{obra}/revision-campo/avances/{report}/aprobar', [ObraCivilFieldReviewController::class, 'approveReport'])->name('field-review.reports.approve');
        Route::patch('{obra}/revision-campo/avances/{report}/rechazar', [ObraCivilFieldReviewController::class, 'rejectReport'])->name('field-review.reports.reject');
        Route::post('{obra}/revision-campo/avances/{report}/convertir-estimacion', [ObraCivilFieldReviewController::class, 'convertReportToEstimation'])->name('field-review.reports.convert-estimation');
        Route::patch('{obra}/revision-campo/materiales/{materialRequest}/aprobar', [ObraCivilFieldReviewController::class, 'approveMaterialRequest'])->name('field-review.material.approve');
        Route::patch('{obra}/revision-campo/materiales/{materialRequest}/rechazar', [ObraCivilFieldReviewController::class, 'rejectMaterialRequest'])->name('field-review.material.reject');
        Route::post('{obra}/revision-campo/materiales/{materialRequest}/convertir-oc', [ObraCivilFieldReviewController::class, 'convertMaterialRequestToOrdenCompra'])->name('field-review.material.convert-oc');
        Route::get('{obra}/estimaciones', [ObraCivilController::class, 'estimationsIndex'])->name('estimations.index');
        Route::post('{obra}/estimaciones', [ObraCivilController::class, 'storeEstimation'])->name('estimations.store');
        Route::get('{obra}/estimaciones/{estimation}', [ObraCivilController::class, 'showEstimation'])->name('estimations.show');
        Route::get('{obra}/conceptos/{concept}/reportes', [ObraCivilConceptReportController::class, 'show'])->name('concept.reports');
        Route::get('{obra}/conceptos/{concept}/ordenes', [ObraCivilController::class, 'conceptOrders'])->name('concept.orders');
    });
    Route::get('obras/{obra}/asistencias/reporte', [ObraController::class, 'reporteAsistencias'])
        ->name('obras.asistencias.reporte');
    Route::post('obras/{obra}/asistencias/manual', [ObraController::class, 'guardarAsistenciaManual'])
        ->name('obras.asistencias.manual.guardar');
    Route::post('obras/{obra}/asistencias/semanal', [ObraController::class, 'guardarAsistenciaSemanal'])
        ->name('obras.asistencias.semanal.guardar');
    Route::get('obras/{obra}/asistencias/semanal/{reporte}/imprimir', [ObraController::class, 'imprimirAsistenciaSemanal'])
        ->name('obras.asistencias.semanal.imprimir');

    // Route::resource('obras', ObraController::class)->except(['show']);


    // Contratos de obra (solo store y destroy por ahora)
    Route::post('obras/{obra}/contratos', [ObraContratoController::class, 'store'])
        ->name('obras.contratos.store');

    Route::delete('obras/{obra}/contratos/{contrato}', [ObraContratoController::class, 'destroy'])
        ->name('obras.contratos.destroy');

    Route::post('obras/{obra}/planos', [ObraPlanoController::class, 'store'])
    ->name('obras.planos.store');

    Route::delete('obras/{obra}/planos/{plano}', [ObraPlanoController::class, 'destroy'])
    ->name('obras.planos.destroy');
    Route::post('obras/{obra}/presupuestos', [ObraPresupuestoController::class, 'store'])
    ->name('obras.presupuestos.store');

    Route::delete('obras/{obra}/presupuestos/{presupuesto}', [ObraPresupuestoController::class, 'destroy'])
        ->name('obras.presupuestos.destroy');
    Route::post('obras/{obra}/empleados', [ObraEmpleadoController::class, 'store'])
    ->name('obras.empleados.store');

    Route::patch('obras/{obra}/empleados/{asignacion}/fecha-alta', [ObraEmpleadoController::class, 'updateFechaAlta'])
    ->name('obras.empleados.fecha-alta.update');

    Route::patch('obras/{obra}/empleados/{asignacion}/rol', [ObraEmpleadoController::class, 'updateRol'])
    ->name('obras.empleados.rol.update');

    Route::patch('obras/{obra}/empleados/{asignacion}/baja', [ObraEmpleadoController::class, 'baja'])
    ->name('obras.empleados.baja');

    Route::patch('obras/{obra}/bentonita', [ObraController::class, 'updateBentonita'])
        ->name('obras.bentonita.update');

    Route::post('obras/{obra}/facturas', [ObraFacturaController::class, 'store'])
        ->name('obras.facturas.store');

    Route::delete('obras/{obra}/facturas/{factura}', [ObraFacturaController::class, 'destroy'])
        ->name('obras.facturas.destroy');

          // NUEVAS: cambio de estado
    Route::patch('obras/{obra}/facturas/{factura}/pagada', [ObraFacturaController::class, 'marcarPagada'])->name('obras.facturas.pagada');
    Route::patch('obras/{obra}/facturas/{factura}/cancelada', [ObraFacturaController::class, 'marcarCancelada'])->name('obras.facturas.cancelada');
    Route::get('obras/{obra}/maquinaria/{obraMaquina}/horas/create',[ObraMaquinaHorasController::class,'create'])->name('obras.horas_maquina.create');
    Route::post('obras/{obra}/maquinaria/{obraMaquina}/horas',[ObraMaquinaHorasController::class, 'store'])->name('obras.horas_maquina.store');
    Route::put('obras/{obra}/maquinaria/{obraMaquina}/horas/{registro}', [ObraMaquinaHorasController::class, 'update'])
        ->middleware('permission:editar_horas_maquina.access')
        ->name('obras.horas_maquina.update');
    Route::delete('obras/{obra}/maquinaria/{obraMaquina}/horas/{registro}', [ObraMaquinaHorasController::class, 'destroy'])
        ->middleware('permission:borrar_horas_maquina.access')
        ->name('obras.horas_maquina.destroy');
// routes/web.php
    Route::post('obras/{id}/vincular-presupuesto', [ObraController::class, 'vincularPresupuesto'])->name('obras.vincularPresupuesto');
    // Rutas de Obras
    Route::post('obras/{obra}/guardar-planeacion', [ObraController::class, 'guardarPlaneacion'])->name('obras.guardarPlaneacion');
//relacionar facturas desde la vista de las obras
    Route::post('/obras/{obra}/relacionar-cfdis', [ObraController::class, 'relacionarCfdis'])->name('obras.relacionarCfdis');
    Route::delete('/obras/{obra}/facturas-relacionadas/{source}/{factura}/desvincular', [ObraController::class, 'desvincularFacturaRelacionada'])->name('obras.facturas-relacionadas.desvincular');
    Route::post('/obras/{obra}/facturas-sat/pagos', [ObraController::class, 'storeFacturaPago'])->name('obras.facturas-sat.pagos.store');
    Route::post('/obras/{obra}/factura-borradores', [ObraController::class, 'storeFacturaBorrador'])->name('obras.factura-borradores.store');
    Route::get('/obras/{obra}/factura-borradores/anticipos', [ObraController::class, 'anticiposFacturaBorrador'])->name('obras.factura-borradores.anticipos');
    Route::get('/obras/{obra}/factura-borradores/{borrador}', [ObraController::class, 'showFacturaBorrador'])->name('obras.factura-borradores.show');
    Route::put('/obras/{obra}/factura-borradores/{borrador}', [ObraController::class, 'updateFacturaBorrador'])->name('obras.factura-borradores.update');
    Route::delete('/obras/{obra}/factura-borradores/{borrador}', [ObraController::class, 'destroyFacturaBorrador'])->name('obras.factura-borradores.destroy');
    Route::get('/obras/{obra}/factura-borradores/{borrador}/imprimir', [ObraController::class, 'printFacturaBorrador'])->name('obras.factura-borradores.print');
    Route::post('/obras/{obra}/factura-borradores/{borrador}/autorizar', [ObraController::class, 'autorizarFacturaBorrador'])->name('obras.factura-borradores.autorizar');
    Route::post('/obras/{obra}/factura-borradores/{borrador}/rechazar', [ObraController::class, 'rechazarFacturaBorrador'])->name('obras.factura-borradores.rechazar');
    Route::post('/obras/{obra}/factura-borradores/{borrador}/revocar-autorizacion', [ObraController::class, 'revocarAutorizacionFacturaBorrador'])->name('obras.factura-borradores.revocar-autorizacion');
    Route::prefix('giralda')->name('giralda.')->group(function () {
        Route::get('/', [GiraldaController::class, 'index'])->name('index');
        Route::prefix('herramienta')->name('herramienta.')->middleware('can:giralda.access')->group(function () {
            $controller = \App\Http\Controllers\GiraldaHerramientaController::class;
            Route::get('/', [$controller, 'index'])->name('index');
            Route::get('/crear', [$controller, 'create'])->name('create');
            Route::post('/', [$controller, 'store'])->name('store');
            Route::post('/previsualizar', [$controller, 'previsualizar'])->name('preview');
            Route::post('/importar', [$controller, 'importar'])->name('import');
            Route::get('/{bote}', [$controller, 'show'])->name('show');
            Route::put('/{bote}', [$controller, 'update'])->name('update');
            Route::post('/{bote}/reservar', [$controller, 'reservar'])->name('reservar');
            Route::post('/{bote}/movimientos', [$controller, 'mover'])->name('movimientos');
            Route::post('/{bote}/mantenimientos', [$controller, 'mantener'])->name('mantenimientos');
            Route::post('/{bote}/dientes', [$controller, 'consumir'])->name('dientes');
        });
        Route::get('/empleados', [GiraldaController::class, 'empleados'])->name('empleados');
        Route::get('/empleados/exportar', [GiraldaController::class, 'exportEmpleados'])->name('empleados.export');
        Route::get('/asistencia', fn () => redirect()->route('giralda.empleados', ['tab' => 'asistencia']))->name('asistencia.index');
        Route::post('/asistencia', [GiraldaController::class, 'storeAsistencia'])->name('asistencia.store');
        Route::get('/asistencia/imprimir', [GiraldaController::class, 'printAsistencia'])->name('asistencia.print');
        Route::get('/empleados/{empleado}/horas-extras', [GiraldaController::class, 'horasExtrasEmpleado'])->name('empleados.horas-extras');
        Route::post('/horas-extras', [GiraldaController::class, 'storeHoraExtra'])->name('horas-extras.store');
        Route::post('/horas-extras/{horaExtra}/autorizar', [GiraldaController::class, 'autorizarHoraExtra'])->name('horas-extras.autorizar');
        Route::match(['put', 'patch'], '/horas-extras/{horaExtra}', [GiraldaController::class, 'updateHoraExtra'])->name('horas-extras.update');
        Route::delete('/horas-extras/{horaExtra}', [GiraldaController::class, 'destroyHoraExtra'])->name('horas-extras.destroy');
        Route::get('/horas-extras/imprimir', [GiraldaController::class, 'printHorasExtras'])->name('horas-extras.print');
        Route::get('/horas-extras/exportar', [GiraldaController::class, 'exportHorasExtras'])->name('horas-extras.export');
        Route::get('/horas-extras/{horaExtra}', [GiraldaController::class, 'redirectHoraExtra'])->name('horas-extras.redirect');
    });
    Route::resource('ordenes_compra', OrdenCompraController::class)->except(['show']);
    Route::get('obras/{obra}/ordenes/{orden}/entrega', [\App\Http\Controllers\ObraRecepcionAvisoController::class, 'create'])->middleware('auth')->name('obras.recepcion-avisos.create');
    Route::post('obras/{obra}/ordenes/{orden}/entrega', [\App\Http\Controllers\ObraRecepcionAvisoController::class, 'store'])->middleware('auth')->name('obras.recepcion-avisos.store');
    Route::get('ordenes_compra/{orden}/avisos/{aviso}/evidencia/{indice}', [\App\Http\Controllers\ObraRecepcionAvisoController::class, 'evidencia'])->middleware('auth')->whereNumber('indice')->name('ordenes_compra.avisos.evidencia');
    Route::post('ordenes_compra/{orden}/avisos/{aviso}/confirmar', [\App\Http\Controllers\ObraRecepcionAvisoController::class, 'confirmar'])->middleware('auth')->name('ordenes_compra.avisos.confirmar');
    Route::post('ordenes_compra/{orden}/avisos/{aviso}/devolver', [\App\Http\Controllers\ObraRecepcionAvisoController::class, 'devolver'])->middleware('auth')->name('ordenes_compra.avisos.devolver');
    Route::get('ordenes_compra/{ordenCompra}/facturas', [\App\Http\Controllers\OrdenCompraFacturaController::class, 'index'])->name('ordenes_compra.facturas.index');
    Route::post('ordenes_compra/{ordenCompra}/facturas', [\App\Http\Controllers\OrdenCompraFacturaController::class, 'store'])->name('ordenes_compra.facturas.store');
    Route::get('ordenes_compra/{ordenCompra}/facturas/{factura}/xml', [\App\Http\Controllers\OrdenCompraFacturaController::class, 'xml'])->name('ordenes_compra.facturas.xml');
    Route::get('ordenes_compra/{ordenCompra}/recepciones-directas/create', [\App\Http\Controllers\CompraRecepcionDirectaController::class, 'create'])
        ->middleware(['auth', 'permission:ordenes_compra.direct_receipts.confirm.access'])
        ->name('ordenes_compra.recepciones_directas.create');
    Route::post('ordenes_compra/{ordenCompra}/recepciones-directas', [\App\Http\Controllers\CompraRecepcionDirectaController::class, 'store'])
        ->middleware(['auth', 'permission:ordenes_compra.direct_receipts.confirm.access'])
        ->name('ordenes_compra.recepciones_directas.store');
    Route::get('ordenes_compra/{ordenCompra}/recepciones-directas/{recepcion}', [\App\Http\Controllers\CompraRecepcionDirectaController::class, 'show'])
        ->middleware(['auth', 'permission:ordenes_compra.direct_receipts.view.access'])
        ->name('ordenes_compra.recepciones_directas.show');
    Route::get('ordenes_compra/{ordenCompra}/recepciones-directas/{recepcion}/imprimir', [\App\Http\Controllers\CompraRecepcionDirectaController::class, 'imprimir'])
        ->middleware(['auth', 'permission:ordenes_compra.direct_receipts.view.access'])->name('ordenes_compra.recepciones_directas.imprimir');
    Route::post('ordenes_compra/{ordenCompra}/recepciones-directas/{recepcion}/revertir', [\App\Http\Controllers\CompraRecepcionDirectaController::class, 'revertir'])
        ->middleware(['auth', 'permission:ordenes_compra.direct_receipts.reverse.access'])->name('ordenes_compra.recepciones_directas.revertir');
    Route::get('ordenes_compra/{ordenCompra}/recepciones-directas/{recepcion}/evidencias/{archivo}', [\App\Http\Controllers\CompraRecepcionDirectaController::class, 'evidencia'])
        ->middleware(['auth', 'permission:ordenes_compra.direct_receipts.view.access'])->name('ordenes_compra.recepciones_directas.evidencia');
    Route::post('ordenes_compra/{id}/autorizar', [OrdenCompraController::class, 'autorizar'])->name('ordenes_compra.autorizar');
    Route::post('ordenes_compra/{id}/revocar-autorizacion', [OrdenCompraController::class, 'revocarAutorizacion'])->name('ordenes_compra.revocar_autorizacion');
    Route::post('ordenes_compra/{id}/verificar', [OrdenCompraController::class, 'verificar'])->name('ordenes_compra.verificar');
    Route::post('ordenes_compra/{id}/cancelar', [OrdenCompraController::class, 'cancelar'])->name('ordenes_compra.cancelar');
    Route::get('ordenes-compra/solicitudes-mantenimiento/buscar', [OrdenCompraController::class, 'buscarSolicitudesMantenimiento'])->name('ordenes_compra.solicitudes_mantenimiento.buscar');
                    // Detalles anidados
    Route::post('ordenes_compra/{orden}/detalles', [OrdenCompraDetalleController::class, 'store'])->name('ordenes_compra.detalles.store');

    Route::put('ordenes_compra/{orden}/detalles/{detalle}', [OrdenCompraDetalleController::class, 'update'])->name('ordenes_compra.detalles.update');
    Route::patch('ordenes_compra/{orden}/detalles/{detalle}/cantidad', [OrdenCompraDetalleController::class, 'ajustarCantidad'])->name('ordenes_compra.detalles.ajustar_cantidad');

    Route::delete('ordenes_compra/{orden}/detalles/{detalle}', [OrdenCompraDetalleController::class, 'destroy'])->name('ordenes_compra.detalles.destroy');
    Route::get('ordenes_compra/{orden_compra}/print', [OrdenCompraController::class, 'print'])->name('ordenes_compra.print');

    Route::get('ordenes-compra/obras/buscar', [OrdenCompraController::class, 'buscarObras'])->name('ordenes_compra.obras.buscar');
    Route::get('ordenes-compra/partidas-obra/{obra_id}', [OrdenCompraController::class, 'partidasPorObra'])->name('ordenes_compra.partidas_obra');
    Route::get('ordenes-compra/requisiciones/obra/{obra}', [OrdenCompraController::class, 'requisicionesAutorizadasPorObra'])->name('ordenes_compra.requisiciones_obra');
    Route::get('ordenes-compra/solicitudes-requisiciones', [OrdenCompraController::class, 'solicitudesCompraRequisicion'])->name('ordenes_compra.solicitudes_requisicion');
    Route::get('ordenes-compra/solicitudes-material/obra/{obra}', [OrdenCompraController::class, 'solicitudesMaterialAprobadasPorObra'])->name('ordenes_compra.solicitudes_material_obra');
    Route::get('ordenes-compra/huentitan/materiales-pendientes', [OrdenCompraController::class, 'materialesHuentitanPendientesCompra'])->name('ordenes_compra.huentitan_materiales_pendientes');
    Route::get('ordenes-compra/{orden_compra}/conceptos-civiles/buscar', [OrdenCompraController::class, 'buscarConceptosCivil'])->name('ordenes_compra.conceptos_civiles.buscar');
    Route::get('ordenes-compra/{orden_compra}/insumos-obra/buscar', [OrdenCompraController::class, 'buscarInsumosObra'])->name('ordenes_compra.insumos_obra.buscar');
    Route::get('ordenes-compra/exportar-pagos/{formaPago}',[OrdenCompraController::class, 'exportarListaPagos'])->name('ordenes_compra.exportar_pagos');
    Route::get('ordenes-compra/exportar-gastos-sin-factura', [OrdenCompraController::class, 'exportarGastosSinFactura'])->name('ordenes_compra.exportar_gastos_sin_factura');
    Route::get('ordenes-compra/caratula-giralda', [OrdenCompraController::class, 'exportarCaratulaGiralda'])->name('ordenes_compra.caratula_giralda');

    Route::get('proveedores/buscar', [ProveedorController::class, 'buscar'])->name('proveedores.buscar');
    Route::post('proveedores/{proveedor}/telefonia/llamar/{phoneNumber}', [TelephonyClickToCallController::class, 'proveedor'])->name('proveedores.telephony.call');

    Route::get('proveedores/{proveedor}/facturas/{cfdi}', [ProveedorController::class, 'showFactura'])->name('proveedores.facturas.show');

    Route::post('proveedores/{proveedor}/facturas/{cfdi}/relacionar',[ProveedorController::class, 'relacionarFactura'])->name('proveedores.facturas.relacionar');
    Route::post('proveedores/{proveedor}/facturas/{cfdi}/programar-pago',[ProveedorController::class, 'programarPagoFactura'])->name('proveedores.facturas.programar-pago');
    Route::get('proveedores-pagos-programados', [ProveedorController::class, 'pagosProgramados'])->name('proveedores.pagos-programados');


    Route::resource('proveedores', ProveedorController::class)
    ->parameters(['proveedores' => 'proveedor'])
    ->except(['destroy']);

    Route::post('proveedores/{proveedor}/toggle-activo', [ProveedorController::class, 'toggleActivo'])->name('proveedores.toggleActivo');

//productos
    Route::get('productos/buscar', [ProductoController::class, 'buscar'])->name('productos.buscar');
    Route::post('productos/{producto}/toggle-activo', [ProductoController::class, 'toggleActivo'])->name('productos.toggleActivo');
    Route::resource('productos', ProductoController::class)->except(['destroy', 'show']);
    Route::post('productos/{producto}/proveedores', [ProductoController::class, 'proveedoresAttach'])->name('productos.proveedores.attach');
    Route::put('productos/{producto}/proveedores/{proveedor}', [ProductoController::class, 'proveedoresUpdate'])->name('productos.proveedores.update');
    Route::delete('productos/{producto}/proveedores/{proveedor}', [ProductoController::class, 'proveedoresDetach'])->name('productos.proveedores.detach');
//mantenimiento y vehiculos
    Route::prefix('mantenimiento')->name('mantenimiento.')->group(function () {
        // Catalogo de vehiculos
        Route::resource('vehiculos', VehiculoController::class)
            ->except(['destroy']);
              // Asignar vehiculo a empleado
        Route::post('vehiculos/{vehiculo}/asignar', [VehiculoController::class, 'asignar'])
        ->name('vehiculos.asignar');

        Route::post('vehiculos/{vehiculo}/km-log', [VehiculoController::class, 'guardarKmLog'])
            ->middleware('permission:vehiculos.km_logs.create.access')
            ->name('vehiculos.km-log.store');

        // Route::post('vehiculos/{vehiculo}/seguro', [VehiculoController::class, 'guardarSeguro'])
        // ->name('vehiculos.seguro.store');
        // Mantenimientos de vehiculos
        Route::resource('mantenimientos', MantenimientoController::class)
            ->except(['destroy']);
        Route::get('mantenimientos/{mantenimiento}/imprimir', [MantenimientoController::class, 'imprimirReporte'])
            ->name('mantenimientos.print');
        Route::get('mantenimientos/{mantenimiento}/orden-servicio/imprimir', [MantenimientoController::class, 'imprimirOrdenServicio'])
            ->name('mantenimientos.orden-servicio.print');
        Route::post('mantenimientos/{mantenimiento}/generar-orden-servicio', [MantenimientoController::class, 'generarOrdenServicio'])
            ->name('mantenimientos.generar-orden-servicio');
        Route::post('mantenimientos/{mantenimiento}/materiales-orden', [MantenimientoController::class, 'actualizarMaterialesOrden'])
            ->name('mantenimientos.materiales-orden.update');
        Route::post('mantenimientos/{mantenimiento}/abastecimientos', [MantenimientoController::class, 'solicitarAbastecimiento'])
            ->name('mantenimientos.abastecimientos.store');
        Route::get('mantenimientos/abastecimientos/{abastecimiento}/imprimir', [MantenimientoController::class, 'imprimirAbastecimiento'])
            ->name('mantenimientos.abastecimientos.print');

    });
//ara la vista de maquinas en el menu (no es el de la empresa config)
    Route::prefix('maquinas')->name('maquinas.')->group(function(){

        Route::get('/', [MaquinaController::class, 'index'])->name('index');
        Route::get('maquinas/{maquina}/ajuste-servicio', [\App\Http\Controllers\MaquinaPreventivoReferenciaController::class, 'edit'])
            ->middleware('permission:ajuste_horario_servicio.access')->name('preventivo.edit');
        Route::post('maquinas/{maquina}/ajuste-servicio', [\App\Http\Controllers\MaquinaPreventivoReferenciaController::class, 'store'])
            ->middleware('permission:ajuste_horario_servicio.access')->name('preventivo.store');
        Route::get('obras/{obra}/pilas-activas',[MaquinaController::class, 'pilasActivasObra'])->middleware('permission:maquinas.asignar_obra.access')->name('obras.pilas-activas');
        Route::get('maquinas/{maquina}', [MaquinaController::class, 'show'])->name('show');
        Route::put('maquinas/{maquina}/general', [MaquinaController::class, 'updateGeneral'])->name('updateGeneral');
        Route::post('maquinas/{maquina}/fotos', [MaquinaFotoController::class, 'store'])
            ->middleware(['auth', 'permission:fotos_maquinas_create.access'])
            ->name('fotos.store');
        Route::post('maquinas/{maquina}/documentos', [MaquinaDocumentoController::class, 'store'])
            ->middleware('permission:documentos_maquinas_create.access')
            ->name('documentos.store');
        Route::get('maquinas/{maquina}/documentos/{documento}', [MaquinaDocumentoController::class, 'ver'])
            ->middleware('permission:documentos_maquinas_view.access')
            ->name('documentos.ver');
        Route::get('maquinas/{maquina}/documentos/{documento}/descargar', [MaquinaDocumentoController::class, 'descargar'])
            ->middleware('permission:documentos_maquinas_view.access')
            ->name('documentos.descargar');
        Route::put('maquinas/{maquina}/documentos/{documento}', [MaquinaDocumentoController::class, 'update'])
            ->middleware('permission:documentos_maquinas_edit.access')
            ->name('documentos.update');
        Route::delete('maquinas/{maquina}/documentos/{documento}', [MaquinaDocumentoController::class, 'destroy'])
            ->middleware('permission:documentos_maquinas_delete.access')
            ->name('documentos.destroy');
        Route::put('maquinas/{maquina}/fotos/{foto}', [MaquinaFotoController::class, 'update'])
            ->middleware(['auth', 'permission:fotos_maquinas_edit.access'])
            ->name('fotos.update');
        Route::delete('maquinas/{maquina}/fotos/{foto}', [MaquinaFotoController::class, 'destroy'])
            ->middleware(['auth', 'permission:fotos_maquinas_delete.access'])
            ->name('fotos.destroy');
    // acciones puntuales (NO crear maquina, solo cambiar estado/ubicacion y agregar seguro)
        Route::post('maquinas/{maquina}/cambiar-estado', [MaquinaController::class, 'cambiarEstado'])->name('cambiarEstado');
        Route::get('maquinas/{maquina}/opciones-ubicacion', [MaquinaController::class, 'opcionesUbicacion'])
            ->whereNumber('maquina')->name('opcionesUbicacion');
        Route::post('maquinas/{maquina}/cambiar-ubicacion', [MaquinaController::class, 'cambiarUbicacion'])
            ->whereNumber('maquina')->name('cambiarUbicacion');
        // Route::post('maquinas/{maquina}/seguros', [MaquinaSeguroController::class, 'store'])->name('seguros.store');
        Route::post('maquinas/{maquina}/toggle-servicio', [MaquinaController::class, 'toggleServicio'])->name('toggleServicio');
        Route::post('maquinas/{maquina}/horas', [MaquinaController::class, 'guardarHoras'])
            ->middleware('permission:maquinas.horas.create.access')
            ->name('horas.store');
        Route::post('maquinas/{maquina}/estado', [MaquinaController::class, 'cambiarEstado'])->name('maquinas.cambiarEstado');
        Route::post('maquinas/{maquina}/asignar-obra', [MaquinaController::class, 'asignarObra'])
            ->middleware('permission:maquinas.asignar_obra.access')
            ->name('asignarObra');
        Route::post('{maquina}/asignaciones/{asignacion}/herramienta', [MaquinaController::class, 'reservarHerramienta'])
            ->middleware('permission:maquinas.asignar_obra.access')
            ->whereNumber('maquina')->whereNumber('asignacion')
            ->name('herramienta.reservar');
        Route::post('maquinas/{maquina}/baja-obra', [MaquinaController::class, 'bajaDeObra'])
            ->middleware('permission:baja_maquinas.access')
            ->name('bajaObra');
            

    });
    Route::middleware(['auth'])->prefix('maquinas/{maquina}/seguros')->name('maquinas.seguros.')->group(function () {
            Route::get('/', [MaquinaSeguroController::class, 'index'])->name('index');
            Route::get('/create', [MaquinaSeguroController::class, 'create'])->name('create');
            Route::get('/edit/{seguro}', [MaquinaSeguroController::class, 'edit'])->name('edit');
            Route::post('/', [MaquinaSeguroController::class, 'store'])->name('store');
            Route::get('/{seguro}', [MaquinaSeguroController::class, 'show'])->name('show');
            Route::put('/{seguro}', [MaquinaSeguroController::class, 'update'])->name('update');
            Route::delete('/{seguro}', [MaquinaSeguroController::class, 'destroy'])->name('destroy');
        });

    Route::prefix('vehiculos/{vehiculo}/seguros')->name('vehiculos.seguros.')->group(function () {
            Route::get('/create', [VehiculoSeguroController::class, 'create'])->name('create');
            Route::post('/', [VehiculoSeguroController::class, 'store'])->name('store');
            Route::get('/edit/{seguro}', [VehiculoSeguroController::class, 'edit'])->name('edit');
            Route::put('/{seguro}', [VehiculoSeguroController::class, 'update'])->name('update');
    });

    Route::prefix('vehiculos/{vehiculo}/documentos')->name('vehiculos.documentos.')->group(function () {

        Route::post('/', [VehiculoDocumentoController::class, 'store'])->name('store');

        Route::delete('/{documento}', [VehiculoDocumentoController::class, 'destroy'])->name('destroy');

    });

    Route::prefix('obras/{obra}')
        ->name('obras.')
        ->group(function () {
            // Lista de comisiones de una obra (TAB Comisiones)
            Route::get('comisiones', [ComisionController::class, 'index'])
                ->name('comisiones.index');
            Route::get('comisiones/reporte-semanal', [ComisionController::class, 'reporteSemanal'])
                ->middleware('permission:obras.edit')->name('comisiones.reporte-semanal');
            // Formulario para crear nueva comision
            Route::get('comisiones/create', [ComisionController::class, 'create'])
                ->name('comisiones.create');
            // Guardar nueva comision
            Route::post('comisiones', [ComisionController::class, 'store'])
                ->name('comisiones.store');
            Route::post('comisiones/por-etapas', [\App\Http\Controllers\ComisionEtapaController::class, 'crear'])
                ->middleware('permission:obras.edit')
                ->name('comisiones.store-etapas');
            // Ver detalle de una comision (y desde aqui imprimir)
            Route::get('comisiones/{comision}', [ComisionController::class, 'show'])
                ->name('comisiones.show');

            Route::post('comisiones/{comision}/etapas/{etapa}/activar', [\App\Http\Controllers\ComisionEtapaController::class, 'activar'])
                ->middleware('permission:obras.edit')
                ->name('comisiones.etapas.activar');
            Route::post('comisiones/{comision}/etapas/{etapa}/guardar', [\App\Http\Controllers\ComisionEtapaController::class, 'guardar'])
                ->middleware('permission:obras.edit')
                ->name('comisiones.etapas.guardar');
            // Editar comision
            Route::get('comisiones/{comision}/etapas/{etapa}/editar', [\App\Http\Controllers\ComisionEtapaCorreccionController::class, 'editar'])
                ->whereIn('etapa', ['perforacion', 'acero', 'tuberia_tremi', 'colado'])
                ->middleware('permission:editar_perforacion.access|editar_acero.access|editar_colado.access')->name('comisiones.etapas.editar');
            Route::put('comisiones/{comision}/etapas/{etapa}', [\App\Http\Controllers\ComisionEtapaCorreccionController::class, 'actualizar'])
                ->whereIn('etapa', ['perforacion', 'acero', 'tuberia_tremi', 'colado'])
                ->middleware('permission:editar_perforacion.access|editar_acero.access|editar_colado.access')->name('comisiones.etapas.actualizar');
            Route::delete('comisiones/{comision}/etapas/{etapa}', [\App\Http\Controllers\ComisionEtapaCorreccionController::class, 'borrar'])
                ->whereIn('etapa', ['perforacion', 'acero', 'tuberia_tremi', 'colado'])
                ->middleware('permission:borrar_perforacion.access|borrar_acero.access|borrar_colado.access')->name('comisiones.etapas.borrar');
            Route::delete('comisiones/{comision}/etapas/{etapa}/fotos/{foto}', [\App\Http\Controllers\ComisionEtapaCorreccionController::class, 'borrarFoto'])
                ->whereIn('etapa', ['perforacion', 'acero', 'tuberia_tremi', 'colado'])
                ->middleware('permission:borrar_fotos_perforacion.access|borrar_fotos_acero.access|borrar_fotos_colado.access')->name('comisiones.etapas.fotos.borrar');
            Route::get('comisiones/{comision}/edit', [ComisionController::class, 'edit'])
                ->name('comisiones.edit');
            // Actualizar comision
            Route::put('comisiones/{comision}', [ComisionController::class, 'update'])
                ->name('comisiones.update');
            // Eliminar comision
            Route::delete('comisiones/{comision}', [ComisionController::class, 'destroy'])
                ->name('comisiones.destroy');
            // Vista para imprimir el formato (opcional, pero muy util)
            Route::get('comisiones/{comision}/imprimir', [ComisionController::class, 'print'])
                ->name('comisiones.print');
                   // Asignar maquina a la obra
            Route::post('maquinaria', [ObraMaquinaController::class, 'store'])
                ->name('maquinaria.store');
            // Dar de baja una maquina de la obra
            Route::patch('maquinaria/{asignacion}/baja', [ObraMaquinaController::class, 'baja'])
                ->name('maquinaria.baja');
            // Captura de kilometraje y gasolina del residente; la autorizacion se definira en el paso siguiente.
            Route::post('vehiculos/{asignacion}/combustible', [ObraController::class, 'storeVehiculoCombustible'])
                ->middleware('permission:obras.vehiculos.combustible.create.access')
                ->name('vehiculos.combustible.store');

            // Edicion y eliminacion controlada de registros de combustible.
            Route::patch('vehiculos/combustible/{log}', [ObraController::class, 'updateVehiculoCombustible'])
                ->middleware('permission:obras.vehiculos.combustible.edit.access')
                ->name('vehiculos.combustible.update');
            Route::delete('vehiculos/combustible/{log}', [ObraController::class, 'destroyVehiculoCombustible'])
                ->middleware('permission:obras.vehiculos.combustible.delete.access')
                ->name('vehiculos.combustible.destroy');
        });
    // Rutas para gestion de empleados
    Route::post('empleados/documentos/exportar', [EmpleadoDocumentoController::class, 'descargarMasivo'])
        ->middleware(['can:empleados.access', 'can:'.EmpleadoDocumentoController::PERMISO_EXPORTAR_EXPEDIENTES])
        ->name('empleados.documentos.exportar');

     Route::resource('empleados', EmpleadoController::class)->except(['destroy']);

    Route::post('empleados/{empleado}/hora-extra-tarifas', [\App\Http\Controllers\EmpleadoHoraExtraTarifaController::class, 'store'])
        ->name('empleados.hora-extra-tarifas.store');

    // Ruta para dar de baja / alta (cambiar estatus)
    Route::patch('empleados/{empleado}/toggle-status', [EmpleadoController::class, 'toggleStatus'])
        ->name('empleados.toggle-status');

    Route::post('empleados/{empleado}/notas', [EmpleadoNotaController::class, 'store'])
    ->name('empleados.notas.store');

    Route::delete('empleados/{empleado}/notas/{nota}', [EmpleadoNotaController::class, 'destroy'])
    ->name('empleados.notas.destroy');

    Route::post('empleados/{empleado}/contactos', [EmpleadoContactoEmergenciaController::class, 'store'])
    ->name('empleados.contactos.store');

    Route::put('empleados/{empleado}/contactos/{contacto}', [EmpleadoContactoEmergenciaController::class, 'update'])
        ->name('empleados.contactos.update');

    Route::delete('empleados/{empleado}/contactos/{contacto}', [EmpleadoContactoEmergenciaController::class, 'destroy'])
        ->name('empleados.contactos.destroy');

    Route::post('empleados/{empleado}/epp-entregas', [EmpleadoEppEntregaController::class, 'store'])
        ->name('empleados.epp.store');

    Route::post('empleados/{empleado}/documentos', [EmpleadoDocumentoController::class, 'store'])
        ->name('empleados.documentos.store');

    Route::patch('empleados/{empleado}/documentos/{documento}/revision', [EmpleadoDocumentoController::class, 'revisar'])
        ->middleware('can:'.EmpleadoDocumentoController::PERMISO_VALIDAR_DOCUMENTOS)
        ->name('empleados.documentos.revisar');

    Route::post('empleados/{empleado}/documentos/descargar-seleccion', [EmpleadoDocumentoController::class, 'descargarSeleccion'])
        ->middleware('permission:empleados.access')->name('empleados.documentos.descargar-seleccion');

    Route::delete('empleados/{empleado}/documentos/{documento}', [EmpleadoDocumentoController::class, 'destroy'])
        ->name('empleados.documentos.destroy');


    Route::get('nomina/generador', [NominaGeneradorController::class, 'index'])
        ->name('nomina.generador.index');
    Route::post('nomina/generador/{empleado}/guardar',[NominaGeneradorController::class, 'storeEmpleado'])
        ->name('nomina.generador.storeEmpleado');

    Route::get('catalogo-pilas', [CatalogoPilaController::class, 'index'])
        ->name('catalogo-pilas.index');

    Route::get('catalogo-pilas/create', [CatalogoPilaController::class, 'create'])
        ->name('catalogo-pilas.create');

    Route::post('catalogo-pilas', [CatalogoPilaController::class, 'store'])
        ->name('catalogo-pilas.store');

    Route::post('obras/{obra}/pilas', [ObraPilaController::class, 'store'])
        ->name('obras.pilas.store');
    Route::post('obras/{obra}/pilas/presupuesto', [ObraController::class, 'cargarPerforacionesPresupuesto'])
        ->middleware('permission:presupuestos.approve.access')->name('obras.pilas.presupuesto');

    Route::patch('obras/{obra}/pilas/{pila}/baja', [ObraPilaController::class, 'baja'])
        ->name('obras.pilas.baja');

});
Route::prefix('programacion-pagos')
    ->name('programacion-pagos.')
    ->middleware(['auth'])
    ->group(function () {

        Route::get('/', [ProgramacionPagosController::class, 'index'])->name('index');
        Route::post('/store', [ProgramacionPagosController::class, 'store'])->name('store');
        Route::patch('/{programacion}/revisar', [ProgramacionPagosController::class, 'revisar'])->name('revisar');
        Route::patch('/{programacion}/autorizar', [ProgramacionPagosController::class, 'autorizar'])->name('autorizar');


    });

Route::prefix('pagos-proveedores')
    ->name('pagos-proveedores.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', [PagoProveedorController::class, 'index'])->name('index');
        Route::get('/imprimir-programados', [PagoProveedorController::class, 'imprimirProgramados'])->name('imprimir-programados');
        Route::get('/create', [PagoProveedorController::class, 'create'])->name('create');
        Route::post('/', [PagoProveedorController::class, 'store'])->name('store');
        Route::patch('/{pago}/autorizar', [PagoProveedorController::class, 'autorizar'])->name('autorizar');
        Route::patch('/{pago}/pagar', [PagoProveedorController::class, 'pagar'])->name('pagar');
        Route::patch('/{pago}/cancelar', [PagoProveedorController::class, 'cancelar'])->name('cancelar');
    });

    Route::prefix('obras')
    ->name('obras.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/{obra}/finiquito-materiales', [ObraController::class, 'finiquitoMateriales'])->name('devoluciones.finiquito');
        Route::get('/{obra}/finiquito-materiales/imprimir', [ObraController::class, 'imprimirFiniquitoMateriales'])->name('devoluciones.finiquito.imprimir');
        Route::post('/{obra}/devoluciones', [ObraController::class, 'crearDevolucion'])->name('devoluciones.store');
        Route::get('/{obra}/devoluciones/{devolucion}/imprimir', [ObraController::class, 'imprimirDevolucion'])->name('devoluciones.imprimir');
        Route::post('/{obra}/devoluciones/{devolucion}/presentar', [ObraController::class, 'presentarDevolucion'])->name('devoluciones.presentar');
        Route::patch('/{obra}/devoluciones/{devolucion}', [ObraController::class, 'actualizarDevolucion'])->name('devoluciones.update');
        Route::post('/{obra}/devoluciones/{devolucion}/cancelar', [ObraController::class, 'cancelarDevolucion'])->name('devoluciones.cancelar');
        Route::get('/{obra}/reposicion-gastos', [ObraReposicionGastoController::class,'index'])->name('reposicion-gastos.index');

        Route::get('/{obra}/reposicion-gastos/buscar-cfdis', [ObraReposicionGastoController::class,'buscarCfdis'])->name('reposicion-gastos.buscar-cfdis');
        Route::post('/{obra}/reposicion-gastos', [ObraReposicionGastoController::class,'store'])->name('reposicion-gastos.store');
        Route::get('/{obra}/reposicion-gastos/{reposicion}', [ObraReposicionGastoController::class,'show'])->name('reposicion-gastos.show');
        Route::get('/{obra}/reposicion-gastos/{reposicion}/pdf', [ObraReposicionGastoController::class,'pdf'])->name('reposicion-gastos.pdf');
        Route::patch('/{obra}/reposicion-gastos/{reposicion}/programar', [ObraReposicionGastoController::class,'programar'])->name('reposicion-gastos.programar');
        Route::patch('{obra}/reposicion-gastos/{reposicion}/aprovisionar',[ObraReposicionGastoController::class, 'aprovisionar'])->name('reposicion-gastos.aprovisionar');
        Route::patch('/{obra}/reposicion-gastos/{reposicion}/autorizar',[ObraReposicionGastoController::class, 'autorizar'])->name('reposicion-gastos.autorizar');
        Route::patch('/{obra}/reposicion-gastos/{reposicion}/rechazar',[ObraReposicionGastoController::class, 'rechazar'])->name('reposicion-gastos.rechazar');

        // REQUISICIONES DE OBRA
        Route::get('/{obra}/requisiciones', [ObraRequisicionController::class, 'index'])->name('requisiciones.index');
        Route::get('/{obra}/requisiciones/create', [ObraRequisicionController::class, 'create'])->name('requisiciones.create');
        Route::get('/{obra}/requisiciones/catalogo', [ObraRequisicionController::class, 'catalogo'])->name('requisiciones.catalogo');
        Route::post('/{obra}/requisiciones', [ObraRequisicionController::class, 'store'])->name('requisiciones.store');
        Route::get('/{obra}/requisiciones/{requisicion}/imprimir', [ObraRequisicionController::class, 'imprimir'])->name('requisiciones.imprimir');
        Route::get('/{obra}/requisiciones/{requisicion}', [ObraRequisicionController::class, 'show'])->name('requisiciones.show');
        Route::post('/{obra}/requisiciones/{requisicion}/autorizar', [ObraRequisicionController::class, 'autorizar'])->middleware('permission:requisiciones.autorizar.access')->name('requisiciones.autorizar');
        Route::get('/{obra}/requisiciones/{requisicion}/edit', [ObraRequisicionController::class, 'edit'])->name('requisiciones.edit');
        Route::patch('/{obra}/requisiciones/{requisicion}', [ObraRequisicionController::class, 'update'])->name('requisiciones.update');
        Route::post('/{obra}/requisiciones/{requisicion}/detalles', [ObraRequisicionController::class, 'storeDetalle'])->name('requisiciones.detalles.store');
        Route::delete('/{obra}/requisiciones/{requisicion}/detalles/{detalle}', [ObraRequisicionController::class, 'destroyDetalle'])->name('requisiciones.detalles.destroy');

        // SOLICITUDES DE GASTO
        Route::get('/{obra}/solicitudes-gastos/create', [\App\Http\Controllers\ObraSolicitudGastoController::class, 'create'])->name('solicitudes-gastos.create');
        Route::post('/{obra}/solicitudes-gastos', [\App\Http\Controllers\ObraSolicitudGastoController::class, 'store'])->name('solicitudes-gastos.store');
        Route::get('/{obra}/solicitudes-gastos/{solicitud}', [\App\Http\Controllers\ObraSolicitudGastoController::class, 'show'])->name('solicitudes-gastos.show');
        Route::post('/{obra}/solicitudes-gastos/{solicitud}/autorizar', [\App\Http\Controllers\ObraSolicitudGastoController::class, 'autorizar'])->name('solicitudes-gastos.autorizar');
        Route::post('/{obra}/solicitudes-gastos/{solicitud}/rechazar', [\App\Http\Controllers\ObraSolicitudGastoController::class, 'rechazar'])->name('solicitudes-gastos.rechazar');

        });

        Route::prefix('reposicion-caja-chica')
            ->name('reposicion-caja-chica.')
            ->middleware(['auth'])
            ->group(function () {
                Route::get('/', [ReposicionCajaChicaController::class, 'index'])->name('index');
                Route::get('/create', [ReposicionCajaChicaController::class, 'create'])->name('create');
                Route::post('/parse-xml', [ReposicionCajaChicaController::class, 'parseXml'])->name('parse-xml');
                Route::post('/', [ReposicionCajaChicaController::class, 'store'])->name('store');
                Route::get('/revision', [ReposicionCajaChicaController::class, 'revision'])->name('revision');
                Route::get('/imprimir', [ReposicionCajaChicaController::class, 'imprimirReporte'])->name('imprimir');
                Route::get('/imprimir-formato-administrativo', [ReposicionCajaChicaController::class, 'imprimirFormatoAdministrativo'])->name('imprimir-formato-administrativo');
                Route::get('/exportar-excel', [ReposicionCajaChicaController::class, 'exportarExcel'])->name('exportar-excel');
                Route::get('/relaciones', [ReposicionCajaChicaController::class, 'relaciones'])->name('relaciones.index');
                Route::get('/relaciones/{relacion}/imprimir', [ReposicionCajaChicaController::class, 'imprimirRelacion'])->name('relaciones.imprimir');
                Route::post('/{gasto}/autorizar', [ReposicionCajaChicaController::class, 'autorizar'])->name('autorizar');
                Route::post('/{gasto}/autorizar-parcial', [ReposicionCajaChicaController::class, 'autorizarParcial'])->name('autorizar-parcial');
                Route::post('/{gasto}/rechazar', [ReposicionCajaChicaController::class, 'rechazar'])->name('rechazar');
                Route::get('/{gasto}/edit', [ReposicionCajaChicaController::class, 'edit'])->middleware('permission:caja_chica.edit.access')->name('edit');
                Route::match(['put', 'patch'], '/{gasto}', [ReposicionCajaChicaController::class, 'update'])->middleware('permission:caja_chica.edit.access')->name('update');
                Route::delete('/{gasto}', [ReposicionCajaChicaController::class, 'destroy'])
                    ->middleware('permission:caja_chica.delete.access')
                    ->name('destroy');
                Route::get('/{gasto}', [ReposicionCajaChicaController::class, 'show'])->name('show');
            });

        Route::prefix('cajas-chicas')
            ->name('cajas-chicas.')
            ->middleware(['auth'])
            ->group(function () {

                Route::get('/', [CajaChicaController::class, 'index'])->name('index');

    });

});

require __DIR__.'/auth.php';













