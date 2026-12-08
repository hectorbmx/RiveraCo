<?php

namespace App\Services\Maquinas;

use App\Models\Almacen;
use App\Models\GiraldaBote;
use App\Models\GiraldaBoteConsumo;
use App\Models\InventarioDocumento;
use App\Models\InventarioDocumentoDetalle;
use App\Models\Maquina;
use App\Models\ObraMaquina;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GiraldaBoteService
{
    public function almacen(): Almacen
    {
        return Almacen::whereIn('nombre', ['Almacén Giralda', 'Almacen Giralda'])
            ->orWhere('codigo', 'ALM-GIRALDA')->firstOrFail();
    }

    public function admiteBotes(Maquina $maquina): bool
    {
        $identidad = Str::lower(Str::ascii(implode(' ', [$maquina->nombre, $maquina->marca, $maquina->modelo])));

        return ! str_contains($identidad, 'bauer')
            && preg_match('/\b(?:ez\s*)?bore\b|\bspira\s*drill?\b/', $identidad) === 1;
    }

    public function opciones()
    {
        if (! Schema::hasTable('giralda_botes')) {
            return collect();
        }

        return GiraldaBote::disponibles()->with(['herramienta', 'maquinas'])->get()
            ->flatMap(fn ($bote) => $bote->maquinas->filter(fn ($maquina) => $this->admiteBotes($maquina))
                ->map(fn ($maquina) => ['maquina_id' => $maquina->id, 'id' => $bote->id,
                    'nombre' => $bote->herramienta->codigo.' · '.$bote->herramienta->nombre]))
            ->groupBy('maquina_id');
    }

    public function reservar(ObraMaquina $asignacion, array $ids, ?int $usuario): void
    {
        if ($ids === []) {
            return;
        }

        DB::transaction(function () use ($asignacion, $ids, $usuario) {
            $asignacion = ObraMaquina::activas()->whereKey($asignacion->id)->lockForUpdate()->firstOrFail();
            $this->validar($this->admiteBotes($asignacion->maquina), 'La máquina debe ser Bore o Spiradrill.');
            $botes = GiraldaBote::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $this->validar($botes->count() === count($ids), 'Selecciona botes válidos.');
            foreach ($botes as $bote) {
                $this->validar(GiraldaBote::disponibles()->whereKey($bote->id)->exists()
                    && $bote->maquinas()->whereKey($asignacion->maquina_id)->exists(),
                    "El bote {$bote->herramienta->codigo} no está disponible para esta máquina.");
                $bote->asignaciones()->create(['obra_maquina_id' => $asignacion->id, 'reservado_por' => $usuario]);
            }
        }, 3);
    }

    public function mover(GiraldaBote $bote, string $accion, array $data, int $usuario): void
    {
        DB::transaction(function () use ($bote, $accion, $data, $usuario) {
            $destino = $accion === 'traslado'
                ? ObraMaquina::activas()->whereKey($data['destino_id'])->lockForUpdate()->firstOrFail()
                : null;
            $bote = GiraldaBote::lockForUpdate()->findOrFail($bote->id);
            $actual = $bote->asignacionActiva;

            if ($accion === 'verificar') {
                $this->validar(! $actual && $bote->herramienta->estado === 'activa', 'Solo se verifica herramienta recibida en Giralda.');
                $bote->update(['verificado_at' => now()]);
                return;
            }

            $this->validar((bool) $actual, 'El bote no tiene una asignación abierta.');
            if ($destino) {
                $this->validar($actual->salida_at && (int) $actual->obra_maquina_id !== (int) $destino->id
                    && $this->admiteBotes($destino->maquina) && $bote->maquinas()->whereKey($destino->maquina_id)->exists(),
                    'El traslado requiere otra asignación activa de una máquina compatible.');
                $ahora = now();
                $actual->update([
                    'cierre' => 'trasladado', 'cierre_at' => $ahora, 'cerrado_por' => $usuario,
                    'condicion_regreso' => $data['condicion'],
                ]);
                $bote->asignaciones()->create([
                    'obra_maquina_id' => $destino->id, 'salida_at' => $ahora, 'entregado_por' => $usuario,
                    'responsable' => $data['responsable'], 'condicion_salida' => $data['condicion'],
                ]);
                return;
            }
            if ($accion === 'salida') {
                $this->validar(! $actual->salida_at && ObraMaquina::activas()->whereKey($actual->obra_maquina_id)->exists(),
                    'La reserva debe estar pendiente y la máquina debe seguir asignada a la obra.');
                $actual->update([
                    'salida_at' => now(), 'entregado_por' => $usuario,
                    'responsable' => $data['responsable'], 'condicion_salida' => $data['condicion'],
                ]);
                return;
            }

            $this->validar(($accion === 'regreso') === (bool) $actual->salida_at,
                'La acción no corresponde al estado actual del bote.');
            $actual->update([
                'cierre' => $accion === 'regreso' ? 'devuelto' : 'cancelado',
                'cierre_at' => now(), 'cerrado_por' => $usuario,
                'condicion_regreso' => $data['condicion'] ?? null,
            ]);
            if ($accion === 'regreso' && ($data['taller'] ?? false)) {
                $bote->herramienta->update(['estado' => 'en_mantenimiento']);
            }
        }, 3);
    }

    public function mantenimiento(GiraldaBote $bote, array $data, int $usuario): void
    {
        DB::transaction(function () use ($bote, $data, $usuario) {
            $bote = GiraldaBote::lockForUpdate()->findOrFail($bote->id);
            $this->validar(! $bote->asignacionActiva && $bote->verificado_at
                && $bote->herramienta->estado !== 'baja', 'Recibe y verifica el bote en Giralda antes de registrar mantenimiento.');
            $bote->mantenimientos()->create([
                ...\Illuminate\Support\Arr::except($data, ['liberar']), 'usuario_id' => $usuario, 'finalizado_at' => now(),
            ]);
            $bote->herramienta->update(['estado' => $data['liberar'] ? 'activa' : 'en_mantenimiento']);
        }, 3);
    }

    public function consumir(GiraldaBote $bote, array $data, int $usuario): void
    {
        DB::transaction(function () use ($bote, $data, $usuario) {
            $bote = GiraldaBote::lockForUpdate()->findOrFail($bote->id);
            $asignacion = $bote->asignaciones()->whereNotNull('salida_at')->findOrFail($data['asignacion_id']);
            $detalle = InventarioDocumentoDetalle::findOrFail($data['detalle_id']);
            $doc = InventarioDocumento::lockForUpdate()->findOrFail($detalle->documento_id);
            $detalle->refresh();
            $this->validar($doc->estado === 'aplicado' && in_array($doc->tipo, ['salida', 'resguardo'], true)
                && (int) $doc->almacen_id === (int) $bote->herramienta->almacen_id
                && (int) $doc->obra_id === (int) $asignacion->asignacionMaquina->obra_id,
                'Selecciona una salida aplicada de Giralda para la misma obra.');
            $producto = $detalle->producto;
            $unidad = Str::upper(trim((string) ($producto?->unidad_base ?: $producto?->unidad)));
            $this->validar(in_array($unidad, ['PZA', 'PZ', 'PZAS', 'PIEZA', 'PIEZAS', 'H87'], true),
                'La partida de dientes debe estar en piezas.');
            $this->validar(! $detalle->maquina_id || (int) $detalle->maquina_id === (int) $asignacion->asignacionMaquina->maquina_id,
                'La partida corresponde a otra máquina.');
            $this->validar($data['fecha'] >= max($asignacion->salida_at->toDateString(), $doc->fecha->toDateString())
                && $data['fecha'] <= ($asignacion->cierre_at?->toDateString() ?? now()->toDateString()),
                'La fecha de uso debe estar dentro de la asignación y a partir de la salida de dientes.');

            $usadasDetalle = GiraldaBoteConsumo::where('documento_detalle_id', $detalle->id)->sum('piezas');
            $emitidas = $doc->detalles()->where('producto_id', $detalle->producto_id)->sum('cantidad');
            $saldo = $emitidas - $this->devueltas($doc, $detalle->producto_id) - $this->usadas($doc, $detalle->producto_id);
            $this->validar($data['piezas'] <= min($saldo, $detalle->cantidad - $usadasDetalle),
                'Las piezas exceden el saldo de la salida después de descontar consumos y devoluciones.');
            $asignacion->consumos()->create([
                'documento_detalle_id' => $detalle->id, 'piezas' => $data['piezas'],
                'fecha' => $data['fecha'], 'notas' => $data['notas'] ?? null, 'usuario_id' => $usuario,
            ]);
        }, 3);
    }

    public function usadas(InventarioDocumento $doc, ?int $productoId = null): int
    {
        $detalleIds = $doc->detalles()->when($productoId, fn ($query) => $query->where('producto_id', $productoId))->select('id');

        return (int) GiraldaBoteConsumo::whereIn('documento_detalle_id', $detalleIds)->sum('piezas');
    }

    public function devueltas(InventarioDocumento $doc, int $productoId): float
    {
        $devoluciones = $doc->derivados()->where('tipo', 'devolucion')->where('estado', 'aplicado')->select('id');

        $directas = InventarioDocumentoDetalle::whereIn('documento_id', $devoluciones)
            ->where('producto_id', $productoId)->sum('cantidad');
        if (! Schema::hasTable('obra_devolucion_recepcion_detalles')) {
            return (float) $directas;
        }

        $desdeObra = DB::table('obra_devolucion_recepcion_detalles as rd')
            ->join('obra_devolucion_detalles as p', 'p.id', '=', 'rd.devolucion_detalle_id')
            ->join('inventario_movimientos as salida', 'salida.id', '=', 'p.inventario_movimiento_id')
            ->join('inventario_documento_detalles as detalle', 'detalle.id', '=', 'rd.inventario_documento_detalle_id')
            ->join('inventario_documentos as dev', 'dev.id', '=', 'detalle.documento_id')
            ->where('salida.documento_id', $doc->id)->where('salida.producto_id', $productoId)
            ->where('dev.estado', 'aplicado')->whereNull('dev.deleted_at')
            ->whereNull('dev.documento_origen_id')->sum('detalle.cantidad');

        return (float) $directas + (float) $desdeObra;
    }

    public function validarDevolucion(InventarioDocumento $origen, int $productoId, float $cantidad): void
    {
        $usadas = $this->usadas($origen, $productoId);
        if ($usadas === 0) {
            return;
        }

        $emitidas = $origen->detalles()->where('producto_id', $productoId)->sum('cantidad');
        $saldo = $emitidas - $usadas - $this->devueltas($origen, $productoId);
        if ($cantidad > $saldo + 0.000001) {
            throw new \RuntimeException('La devolución excede el saldo de piezas sin consumir de la salida.');
        }
    }

    private function validar(bool $valido, string $mensaje): void
    {
        if (! $valido) {
            throw ValidationException::withMessages(['bote' => $mensaje]);
        }
    }
}
