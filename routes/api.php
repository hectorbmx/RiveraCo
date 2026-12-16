<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AppContextController;
use App\Http\Controllers\Api\V1\AsistenciasController;
use App\Http\Controllers\Api\V1\VehiculoKmController;
use App\Http\Controllers\Api\V1\ComisionController;
use App\Http\Controllers\Api\V1\MaquinaRegistroController;
use App\Http\Controllers\Api\V1\ResidenteComisionController;
use App\Http\Controllers\Api\V1\ResidenteReposicionGastoController;
use App\Http\Controllers\Api\V1\ResidenteObraCivilAvanceController;
use App\Http\Controllers\Api\V1\ResidenteObraCivilMaterialController;
use App\Http\Controllers\Api\V1\Gerencial\ObrasGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\PresupuestosGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\MaquinasGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\VehiculosGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\PersonalGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\InventarioGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\DashboardGerencialController;
use App\Http\Controllers\Api\V1\Gerencial\InventarioKardexGerencialController;
use App\Http\Controllers\Integrations\ContpaqiFacturaImportController;
use App\Http\Controllers\Api\V1\AttendanceIngestController;
use App\Http\Controllers\Api\V1\Attendance\AttendanceApiController;
use App\Http\Controllers\Api\Agent\AgentTelephonyController;

use App\Http\Controllers\Api\V1\PresupuestoController;
use App\Http\Controllers\Api\V1\PlaneacionGastosController;

use App\Http\Controllers\Api\V1\Gerencial\ObraComisionesApiController;



/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

Route::post('/presupuestos/sync', [PresupuestoController::class, 'store']);
Route::post('/planeacion-gastos/sync', [PlaneacionGastosController::class, 'sync']);


Route::prefix('v1/attendance/devices/{serial}')->where(['serial' => '[A-Za-z0-9_-]{1,64}'])->group(function () {
    Route::post('/ingest', [AttendanceIngestController::class, 'ingest']);
    Route::get('/sync', [AttendanceIngestController::class, 'pending']);
    Route::post('/sync/{syncId}', [AttendanceIngestController::class, 'finish'])->whereUuid('syncId');
});

Route::post('/integrations/contpaqi/invoices', [ContpaqiFacturaImportController::class, 'store'])
  ->middleware('api.key:contpaqi');

 
Route::prefix('v1')->group(function () {

    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('me', [AuthController::class, 'me']);
        Route::get('app/contexto-opciones', [AppContextController::class, 'opciones']);
        Route::get('app/notificaciones', [\App\Http\Controllers\Api\V1\AppNotificationController::class, 'index']);
        Route::post('app/notificaciones/{id}/leer', [\App\Http\Controllers\Api\V1\AppNotificationController::class, 'leer']);
        Route::prefix('mensajeria')->controller(\App\Http\Controllers\Api\V1\MessagingController::class)->group(function () {
            Route::get('usuarios', 'users');
            Route::get('conversaciones', 'conversations');
            Route::post('conversaciones', 'open');
            Route::get('conversaciones/{conversation}/mensajes', 'messages')->whereNumber('conversation');
            Route::post('conversaciones/{conversation}/mensajes', 'send')->whereNumber('conversation');
            Route::post('conversaciones/{conversation}/lectura', 'read')->whereNumber('conversation');
            Route::get('no-leidos', 'unread');
        });

        Route::prefix('mecanico')->middleware(\App\Http\Middleware\EnsureMobileAppAccess::class.':mecanico')->group(function () {
            Route::get('servicios/catalogos', [\App\Http\Controllers\Api\V1\Mecanico\CatalogoController::class, 'index']);
            Route::get('servicios', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'index']);
            Route::get('servicios/{servicio}', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'show'])->whereNumber('servicio');
            Route::post('servicios', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'store']);
            Route::patch('servicios/{servicio}', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'update']);
            Route::post('servicios/{servicio}/generar-orden', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'generarOrden'])->whereNumber('servicio');
            Route::post('servicios/{servicio}/iniciar', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'iniciar'])->whereNumber('servicio');
            Route::post('servicios/{servicio}/completar', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'completar'])->whereNumber('servicio');
            Route::patch('servicios/{servicio}/materiales', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'materiales'])->whereNumber('servicio');
            Route::post('servicios/{servicio}/abastecimientos', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'abastecimiento'])->whereNumber('servicio');
            Route::post('servicios/{servicio}/evidencias', [\App\Http\Controllers\Api\V1\Mecanico\ServicioProgramadoController::class, 'evidencias'])->whereNumber('servicio');
            Route::get('inventario/productos', [\App\Http\Controllers\Api\V1\Mecanico\InventarioController::class, 'productos']);
            Route::get('maquinas', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'index']);
            Route::get('maquinas/{maquinaId}/opciones-operacion', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'opciones'])->whereNumber('maquinaId');
            Route::post('maquinas/{maquinaId}/horas', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'horas'])->whereNumber('maquinaId');
            Route::post('maquinas/{maquinaId}/asignar-obra', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'asignarObra'])->whereNumber('maquinaId');
            Route::post('maquinas/{maquinaId}/baja-obra', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'bajaObra'])->whereNumber('maquinaId');
            Route::patch('maquinas/{maquinaId}/ubicacion', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'ubicacion'])->whereNumber('maquinaId');
            Route::get('maquinas/{maquina}', [\App\Http\Controllers\Api\V1\Mecanico\MaquinaController::class, 'show']);
            Route::get('vehiculos', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'index']);
            Route::get('vehiculos/{vehiculo}', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'show']);
            Route::get('vehiculos/{vehiculo}/detalle', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'detalle']);
            Route::get('vehiculos/{vehiculo}/asignaciones', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'asignaciones']);
            Route::get('vehiculos/{vehiculo}/servicios', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'servicios']);
            Route::get('vehiculos/{vehiculo}/seguros', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'seguros']);
            Route::get('vehiculos/{vehiculo}/combustible', [\App\Http\Controllers\Api\V1\Mecanico\VehiculoController::class, 'combustible']);
        });

        Route::middleware(\App\Http\Middleware\EnsureMobileAppAccess::class.':legacy')->group(function () {
        Route::get('maquinas/{obraMaquina}/registros', [MaquinaRegistroController::class, 'index']);
        Route::post('maquinas/{obraMaquina}/registros', [MaquinaRegistroController::class, 'store']);
        Route::post('maquinas/{obraMaquina}/reportar-falla', [MaquinaRegistroController::class, 'reportarFalla']);
        Route::post('maquinas/{obraMaquina}/actualizar-estado', [MaquinaRegistroController::class, 'actualizarEstado']);

        //checadas asistencias en obra
        Route::post('obras/{obra}/asistencias',[AsistenciasController::class, 'store']);

        Route::get('obras/{obra}/asistencias', [AsistenciasController::class, 'show']); //trae las asistencias de la obra
        Route::get('obras/{obra}/empleados/{empleado}/asistencias', [AsistenciasController::class, 'showEmpleado']);

        //ruta para eliminar una asistencia
        Route::delete('obras/{obra}/asistencias/{asistencia}', [AsistenciasController::class, 'destroy']);

        
        Route::get('obras/{obra}/comisiones', [ObraComisionesApiController::class, 'index']);

        Route::get('residente/comisiones', [ResidenteComisionController::class, 'index']);
        Route::post('residente/comisiones', [ResidenteComisionController::class, 'store']);
        Route::get('residente/comisiones/{comision}', [ResidenteComisionController::class, 'show']);
        Route::patch('residente/comisiones/{comision}/etapas/{etapa}', [ResidenteComisionController::class, 'updateEtapa']);
        Route::post('residente/comisiones/{comision}/etapas/{etapa}/fotos', [ResidenteComisionController::class, 'storeFoto']);

        Route::get('residente/obra-civil/avance/catalogo', [ResidenteObraCivilAvanceController::class, 'catalogo']);
        Route::get('residente/obra-civil/avance/reportes', [ResidenteObraCivilAvanceController::class, 'reportes']);
        Route::post('residente/obra-civil/avance/reportes', [ResidenteObraCivilAvanceController::class, 'store']);
        Route::get('residente/obra-civil/materiales', [ResidenteObraCivilMaterialController::class, 'index']);
        Route::get('residente/obra-civil/materiales/solicitudes', [ResidenteObraCivilMaterialController::class, 'requests']);
        Route::post('residente/obra-civil/materiales/solicitudes', [ResidenteObraCivilMaterialController::class, 'store']);

        Route::prefix('residente/reposicion-gastos')->group(function () {
            Route::get('/', [ResidenteReposicionGastoController::class, 'index']);
            Route::get('/catalogo', [ResidenteReposicionGastoController::class, 'catalogo']);
            Route::get('/buscar-cfdis', [ResidenteReposicionGastoController::class, 'buscarCfdis']);
            Route::post('/', [ResidenteReposicionGastoController::class, 'store']);
            Route::get('/{reposicion}', [ResidenteReposicionGastoController::class, 'show']);
        });


        
        Route::get('vehiculos/km-log', [VehiculoKmController::class, 'index']);
        Route::post('vehiculos/km-log', [VehiculoKmController::class, 'store']);
    
        Route::post('obras/{obra}/comisiones', [ComisionController::class, 'store']);

        Route::get('attendance/logs', [AttendanceApiController::class, 'index']);
        Route::get('attendance/employees/search', [AttendanceApiController::class, 'searchEmployees']);
        Route::get('attendance/employees/{employee}/summary', [AttendanceApiController::class, 'employeeSummary']);
        });

        //acceso gerencial
          Route::prefix('gerencial')->middleware([
              \App\Http\Middleware\EnsureMobileAppAccess::class.':gerencial',
              'permission:app.gerencial.access',
          ])->group(function () {

                Route::get('dashboard', [DashboardGerencialController::class, 'index']);
                Route::get('dashboard/empleados-en-obra', [DashboardGerencialController::class, 'empleadosEnObra']);

                Route::get('obras', [ObrasGerencialController::class, 'index']); // cabecera paginada
                Route::get('obras/{obra}', [ObrasGerencialController::class, 'show']);

                Route::prefix('presupuestos')->name('api.gerencial.presupuestos.')->group(function () {
                    Route::get('/', [PresupuestosGerencialController::class, 'index'])->name('index');
                    Route::get('{presupuesto}', [PresupuestosGerencialController::class, 'show'])->whereNumber('presupuesto')->name('show');
                    Route::get('{presupuesto}/pdf', [PresupuestosGerencialController::class, 'pdf'])->whereNumber('presupuesto')->name('pdf');
                    Route::get('{presupuesto}/versiones', [PresupuestosGerencialController::class, 'versiones'])->whereNumber('presupuesto')->name('versiones.index');
                    Route::get('{presupuesto}/versiones/{version}', [PresupuestosGerencialController::class, 'showVersion'])
                        ->whereNumber(['presupuesto', 'version'])->name('versiones.show');
                    Route::get('{presupuesto}/versiones/{version}/pdf', [PresupuestosGerencialController::class, 'pdfVersion'])
                        ->whereNumber(['presupuesto', 'version'])->name('versiones.pdf');
                });
                //catalogo de maquinas
                Route::get('maquinas', [MaquinasGerencialController::class, 'index']);
                Route::get('maquinas/{maquina}', [MaquinasGerencialController::class, 'show']);
                Route::get('maquinas/{maquina}/registros', [MaquinasGerencialController::class, 'registros']);
                Route::get('maquinas/{maquina}/registros/resumen', [MaquinasGerencialController::class, 'registrosResumen']);

                //catalogo de vehiculos
                Route::get('vehiculos', [VehiculosGerencialController::class, 'index']);
                Route::get('vehiculos/{vehiculo}', [VehiculosGerencialController::class, 'show']);
                Route::get('vehiculos/{vehiculo}/asignaciones', [VehiculosGerencialController::class, 'asignaciones']);
                Route::get('vehiculos/{vehiculo}/servicios', [VehiculosGerencialController::class, 'servicios']);
                Route::get('vehiculos/{vehiculo}/seguros', [VehiculosGerencialController::class, 'seguros']);
                Route::get('vehiculos/{vehiculo}/combustible', [VehiculosGerencialController::class, 'combustible']);
                
                //catalogo de empleados
                Route::get('empleados', [PersonalGerencialController::class, 'index']);
                Route::get('empleados/{empleado}', [PersonalGerencialController::class, 'show']); 
                Route::get('empleados/{empleado}/documentos/{documento}', [PersonalGerencialController::class, 'documento'])
                    ->whereNumber('documento');
                //catalogo de productos
                Route::get('inventario/stock', [InventarioGerencialController::class, 'stock']);
                Route::get('inventario/stock/resumen', [InventarioGerencialController::class, 'resumen']);
                
                Route::get('inventario/productos/{producto}/kardex', [InventarioKardexGerencialController::class, 'producto'])->name('api.gerencial.inventario.kardex.producto');
                Route::get('inventario/productos/{producto}/kardex/resumen', [InventarioKardexGerencialController::class, 'resumenProducto']);
            });

    });
});

Route::prefix('agent')->group(function () {
    Route::post('login', [\App\Http\Controllers\Api\Agent\AgentAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'agent.device'])->group(function () {
        Route::get('notifications/unread', [\App\Http\Controllers\Api\Agent\AgentNotificationController::class, 'unread']);
        Route::post('telephony/extensions', [AgentTelephonyController::class, 'syncExtensions']);
        Route::post('telephony/calls', [AgentTelephonyController::class, 'importCalls']);
        Route::post('telephony/call-requests/claim', [AgentTelephonyController::class, 'claimCallRequests']);
        Route::post('telephony/call-requests/{callRequest}/complete', [AgentTelephonyController::class, 'completeCallRequest']);
        Route::post('telephony/call-requests/{callRequest}/fail', [AgentTelephonyController::class, 'failCallRequest']);
        Route::post('notifications/{id}/open-link', [\App\Http\Controllers\Api\Agent\AgentNotificationController::class, 'openLink']);
        Route::post('notifications/{id}/read', [\App\Http\Controllers\Api\Agent\AgentNotificationController::class, 'markRead']);
        Route::post('logout', [\App\Http\Controllers\Api\Agent\AgentAuthController::class, 'logout']);
    });
});






