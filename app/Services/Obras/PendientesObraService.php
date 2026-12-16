<?php

namespace App\Services\Obras;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PendientesObraService
{
    public function paraUsuario(int $obraId, User $user): array
    {
        $permissions = [
            'requisiciones' => $user->can('requisiciones.autorizar.access'),
            'ordenes' => $user->canAny(['ordenes_compra.authorize.access', 'ordenes_compra.autorizar']),
            'borradores' => $user->can('obra_factura_borradores.authorize.access'),
        ];
        if (!in_array(true, $permissions, true)) return array_fill_keys(array_keys($permissions), 0);
        $counts = $this->porObras([$obraId])->get($obraId);
        return collect($permissions)->map(fn ($allowed, $type) => $allowed ? $counts[$type] : 0)->all();
    }

    public function porObras(iterable $obraIds): Collection
    {
        $ids = collect($obraIds)->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) return collect();

        $requisiciones = DB::table('obra_requisiciones as r')
            ->whereIn('r.obra_id', $ids)
            ->whereIn('r.estado', ['pendiente_revision', 'autorizada', 'en_surtido', 'surtida_parcial', 'surtida'])
            ->whereExists(function ($q) {
                $q->selectRaw('1')->from('obra_requisicion_detalles as d')
                    ->whereColumn('d.obra_requisicion_id', 'r.id')
                    ->whereNotIn('d.estado', ['rechazada', 'cancelada'])
                    ->whereRaw('COALESCE(d.cantidad_solicitada, 0) > COALESCE(d.cantidad_autorizada, 0)');
            })
            ->selectRaw('r.obra_id, COUNT(*) as total')->groupBy('r.obra_id')->pluck('total', 'obra_id');

        $ordenes = DB::table('ordenes_compra')->whereIn('obra_id', $ids)
            ->whereRaw("UPPER(COALESCE(estado, 'BORRADOR')) IN (?, ?)", ['BORRADOR', 'PROGRAMADA'])
            ->selectRaw('obra_id, COUNT(*) as total')->groupBy('obra_id')->pluck('total', 'obra_id');

        $borradores = DB::table('obra_factura_borradores')->whereIn('obra_id', $ids)
            ->where('estatus', 'pendiente_revision')
            ->selectRaw('obra_id, COUNT(*) as total')->groupBy('obra_id')->pluck('total', 'obra_id');

        return $ids->mapWithKeys(fn ($id) => [$id => [
            'requisiciones' => (int) ($requisiciones[$id] ?? 0),
            'ordenes' => (int) ($ordenes[$id] ?? 0),
            'borradores' => (int) ($borradores[$id] ?? 0),
        ]]);
    }
}
