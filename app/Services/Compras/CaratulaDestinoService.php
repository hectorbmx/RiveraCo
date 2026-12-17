<?php

namespace App\Services\Compras;

use App\Models\OrdenCompra;

class CaratulaDestinoService
{
    public function destino(OrdenCompra $orden): array
    {
        $mantenimiento = $orden->mantenimientoAbastecimiento?->mantenimiento;
        $maquinaOrden = $mantenimiento?->maquina;
        $vehiculoOrden = $mantenimiento?->vehiculo;
        $destinos = [];

        foreach ($orden->detalles as $detalle) {
            $requisicion = $detalle->requisicionDetalle;
            $mantenimientoLinea = $detalle->mantenimientoAbastecimientoDetalle?->abastecimiento?->mantenimiento;
            $maquina = $requisicion?->maquina ?? $mantenimientoLinea?->maquina ?? $maquinaOrden;
            $vehiculo = $requisicion?->vehiculo ?? $mantenimientoLinea?->vehiculo ?? $vehiculoOrden;
            if ($maquina || $requisicion?->maquina_id) {
                $destinos['maquina:'.($maquina?->id ?? $requisicion->maquina_id)] = [
                    'grupo' => 'Máquinas', 'nombre' => trim(($maquina?->codigo ?: $requisicion?->equipo_identificador_snapshot ?: '').' '.($maquina?->nombre ?: $requisicion?->equipo_nombre_snapshot ?: 'Máquina')),
                ];
            } elseif ($vehiculo || $requisicion?->vehiculo_id) {
                $destinos['vehiculo:'.($vehiculo?->id ?? $requisicion->vehiculo_id)] = [
                    'grupo' => 'Vehículos y otros', 'nombre' => trim('Vehículo '.($vehiculo?->codigo ?? $requisicion?->equipo_identificador_snapshot ?? '')),
                ];
            } else {
                $destinos['general'] = $this->destinoGeneral($orden);
            }
        }
        if (! $destinos) return $this->destinoGeneral($orden);
        if (count($destinos) > 1) return ['grupo' => 'Mixtos / revisar', 'nombre' => implode(' / ', array_column($destinos, 'nombre'))];
        return reset($destinos);
    }

    private function destinoGeneral(OrdenCompra $orden): array
    {
        if ($orden->modalidad_entrega === OrdenCompra::ENTREGA_OBRA_DIRECTA) {
            return ['grupo' => 'Entrega directa a obra', 'nombre' => $orden->obra?->nombre ?: 'Obra sin identificar'];
        }
        if ($orden->modalidad_entrega === OrdenCompra::ENTREGA_OFICINA_DIRECTA) return ['grupo' => 'Oficina', 'nombre' => 'Oficina'];
        if ($orden->modalidad_entrega === OrdenCompra::ENTREGA_ALMACEN || $orden->modalidad_entrega === null) {
            return ['grupo' => 'Almacén', 'nombre' => $orden->almacenDestino?->nombre ?: 'Almacén'];
        }
        return ['grupo' => 'Sin identificar', 'nombre' => 'Sin identificar'];
    }
}
