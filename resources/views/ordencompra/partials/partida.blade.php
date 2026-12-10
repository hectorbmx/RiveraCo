    @php
        $detailCommercialRequest = is_array($d->obra_civil_insumo_snapshot['commercial_request'] ?? null)
            ? $d->obra_civil_insumo_snapshot['commercial_request']
            : null;
        $detailCommercialLines = collect($detailCommercialRequest['items'] ?? [])->filter(fn ($line) => is_array($line));
        $detailCommercialTotal = (float) ($detailCommercialRequest['total_commercial_quantity'] ?? $detailCommercialLines->sum(fn ($line) => (float) ($line['commercial_quantity'] ?? 0)));
        $detailConvertedTotal = (float) ($detailCommercialRequest['converted_quantity'] ?? 0);
        $detailShowsCommercial = $detailCommercialLines->isNotEmpty() && $detailCommercialTotal > 0 && $detailConvertedTotal > 0;
        $detailDisplayQuantity = $detailShowsCommercial
            ? round(((float) $d->cantidad / $detailConvertedTotal) * $detailCommercialTotal, 4)
            : (float) $d->cantidad;
        $detailDisplayUnit = $detailShowsCommercial && $detailCommercialLines->pluck('unidad_compra')->filter()->unique()->count() === 1
            ? (string) $detailCommercialLines->pluck('unidad_compra')->filter()->first()
            : ($detailShowsCommercial ? 'PZA' : (string) $d->unidad);
        $detailDisplayPrice = $detailShowsCommercial && $detailDisplayQuantity > 0
            ? (float) $d->subtotal_bruto / $detailDisplayQuantity
            : (float) $d->precio_unitario;
        $cotizacion = $d->presentacionCotizacion();
        $compraEnKg = (bool) ($d->obra_civil_insumo_snapshot['presentacion_por_piezas'] ?? false);
        if ($cotizacion) {
            $detailDisplayQuantity = $cotizacion['cantidad'];
            $detailDisplayUnit = $cotizacion['unidad'];
        }
        $detailIvaEffective = (float) ($d->iva_efectivo ?? $d->iva_calculado);
        $detailPrecioTope = ! is_null($d->precio_tope)
            ? (float) $d->precio_tope
            : (float) ($d->obra_civil_insumo_snapshot['precio_unitario'] ?? 0);
        $detailHasPrecioTope = ! is_null($d->precio_tope) || ! is_null($d->obra_civil_material_request_item_id);
        $detailTieneSobreprecio = $detailHasPrecioTope && $detailPrecioTope > 0 && (float) $d->precio_unitario > $detailPrecioTope;
        // margen_informativo = (precio_tope - precio_unitario) * cantidad
    @endphp
    <tr data-oc-partida="{{ $d->id }}">
        <td class="p-2 text-center">
            <div>{{ $d->descripcion }}</div>
            @if($d->fuera_explosion_civil)
                <div class="text-xs text-slate-500">Insumo extra · Fuera de la explosión</div>
            @elseif($requisicionOrigen && !$d->obra_requisicion_detalle_id && ($d->obra_civil_insumo_id || $d->producto_id))
                <div class="text-xs text-slate-500">Adicional de Compras · {{ $d->obra_civil_insumo_id ? 'Explosión de insumos' : 'Catálogo de inventario' }}</div>
            @endif

            @if($d->producto)
                <div class="mt-1 text-[11px] text-slate-400">
                    SKU: {{ $d->producto->sku ?: '-' }}

                    @if($d->producto->descripcion)
                        · {{ $d->producto->descripcion }}
                    @endif
                </div>
            @endif

            @if($d->notas)
                <div class="mt-1 text-[11px] text-slate-500">
                    Nota: {{ $d->notas }}
                </div>
            @endif
        </td>

        <td class="p-2 text-center">
            @if(!$bloqueado && !$detailShowsCommercial && !$d->obra_requisicion_detalle_id)
                <input form="formEncabezadoOc"
                       name="detalles[{{ $d->id }}][cantidad]"
                       type="number"
                       step="0.0001"
                       min="0.0001"
                       class="js-detalle-auto-save js-cantidad-oc-input w-28 rounded border p-1.5 text-right"
                       value="{{ number_format((float) $d->cantidad, 4, '.', '') }}"
                       data-original-value="{{ number_format((float) $d->cantidad, 4, '.', '') }}"
                       data-update-url="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                       data-producto-id="{{ $d->producto_id }}"
                       data-civil-concept-id="{{ $d->civil_concept_id }}"
                       data-obra-civil-insumo-id="{{ $d->obra_civil_insumo_id }}"
                       data-legacy-prod-id="{{ $d->legacy_prod_id }}"
                       data-descripcion="{{ $d->descripcion }}"
                       data-unidad="{{ $d->unidad }}"
                       data-cantidad="{{ $d->cantidad }}"
                       data-precio-unitario="{{ $d->precio_unitario }}"
                       data-descuento-porcentaje="{{ $d->descuento_porcentaje }}"
                       data-importe="{{ $d->importe }}"
                       data-iva="{{ $d->iva }}"
                       data-tipo-retencion-id="{{ $d->tipo_retencion_id }}"
                       data-otros-impuestos="{{ $d->otros_impuestos }}"
                       data-notas="{{ $d->notas }}"
                       data-auto-iva="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       data-subtotal="{{ number_format((float) $d->subtotal, 2, '.', '') }}"
                       data-otros="{{ number_format((float) $d->otros_impuestos, 2, '.', '') }}"
                       data-retenciones="{{ number_format((float) $d->retenciones, 2, '.', '') }}"
                       data-importe-target="detalleImporte-{{ $d->id }}"
                       data-subtotal-target="detalleSubtotal-{{ $d->id }}">
                <div class="text-xs text-slate-400">{{ $detailDisplayUnit }}</div>
                <div class="js-detalle-auto-save-status mt-1 text-[11px] text-slate-400"></div>
            @else
                <div>{{ number_format($detailDisplayQuantity, 4) }} {{ $detailDisplayUnit }}</div>
                @if($cotizacion && $compraEnKg)
                    <div class="text-xs text-slate-500">{{ number_format($cotizacion['piezas']) }} PZA de la requisición</div>
                @elseif($cotizacion)
                    <div class="text-xs text-slate-500">{{ $cotizacion['descripcion'] }}</div>
                    <div class="text-xs text-slate-500">
                        {{ number_format($cotizacion['piezas'], 4) }} PZA / {{ number_format($cotizacion['kg'], 4) }} KG
                    </div>
                @endif
            @endif
            @if($d->cantidad_antes_ajuste !== null)
                <div class="mt-1 text-xs text-slate-500">Cantidad original {{ number_format((float) $d->cantidad_antes_ajuste, 3) }} {{ $d->unidad }}</div>
                <div class="mt-1 text-xs text-slate-700">Ajuste: {{ $d->motivo_ajuste_cantidad }}</div>
            @endif
            @if(!$bloqueado && $d->obra_requisicion_detalle_id && (float) $d->cantidad_recibida <= 0)
                @php($errorAjuste = (int) old('partida_ajuste') === (int) $d->id && $errors->hasAny(['cantidad_ajuste', 'motivo_ajuste_cantidad']))
                <details class="mx-auto mt-2 max-w-56" @if($errorAjuste) open @endif>
                    <summary class="cursor-pointer text-xs font-semibold text-[#0B265A]">Ajustar cantidad</summary>
                    <form method="POST" action="{{ route('ordenes_compra.detalles.ajustar_cantidad', [$oc->id, $d->id]) }}" class="mt-2 space-y-2 text-left" data-loading-form>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="partida_ajuste" value="{{ $d->id }}">
                        <label for="cantidad-ajuste-{{ $d->id }}" class="block text-xs">Cantidad de compra ({{ $d->unidad }})</label>
                        <input id="cantidad-ajuste-{{ $d->id }}" name="cantidad_ajuste" type="number" required min="0.001" step="0.001"
                               value="{{ $errorAjuste ? old('cantidad_ajuste') : $d->cantidad }}" class="w-full rounded border p-1.5 text-right">
                        <label for="motivo-ajuste-{{ $d->id }}" class="block text-xs">Motivo del ajuste</label>
                        <textarea id="motivo-ajuste-{{ $d->id }}" name="motivo_ajuste_cantidad" required maxlength="255" rows="2"
                                  class="w-full rounded border p-1.5 text-xs">{{ $errorAjuste ? old('motivo_ajuste_cantidad') : '' }}</textarea>
                        @if($errorAjuste)
                            <p role="alert" class="text-xs text-red-700">{{ $errors->first('cantidad_ajuste') ?: $errors->first('motivo_ajuste_cantidad') }}</p>
                        @endif
                        <button type="submit" class="rounded bg-[#0B265A] px-2 py-1 text-xs font-semibold text-white">Guardar ajuste</button>
                    </form>
                </details>
            @endif
        </td>

        <td class="p-2 text-center">
            @if($cotizacion && !$compraEnKg)
                @if(!$bloqueado && (float) $d->cantidad_recibida <= 0)
                    <form method="POST" action="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                          class="space-y-1" data-loading-form>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="unidad_cotizacion" value="{{ $cotizacion['unidad'] }}">
                        <input id="precio-cotizacion-{{ $d->id }}" name="precio_unitario" type="number"
                               aria-label="Precio OC de {{ $d->descripcion }} por {{ $cotizacion['unidad'] }}"
                               required min="0" step="0.0001" class="w-28 rounded border p-1.5 text-right"
                               value="{{ number_format($cotizacion['precio'], 4, '.', '') }}">
                        <span class="text-xs text-slate-500">/ {{ $cotizacion['unidad'] }}</span>
                        <button class="block mx-auto text-xs font-semibold text-blue-700">Guardar precio</button>
                    </form>
                @else
                    ${{ number_format($cotizacion['precio'], 4) }} / {{ $cotizacion['unidad'] }}
                @endif
            @elseif(!$bloqueado && (!$compraEnKg || (float) $d->cantidad_recibida <= 0))
                <input form="formEncabezadoOc"
                       name="detalles[{{ $d->id }}][precio_unitario]"
                       aria-label="Precio OC de {{ $d->descripcion }} por {{ $d->unidad }}"
                       type="number"
                       step="0.0001"
                       min="0"
                       class="js-detalle-auto-save js-precio-oc-input w-28 rounded border p-1.5 text-right {{ $detailTieneSobreprecio ? 'border-amber-500 bg-amber-50' : '' }}"
                       value="{{ number_format((float) $d->precio_unitario, 4, '.', '') }}"
                       data-original-value="{{ number_format((float) $d->precio_unitario, 4, '.', '') }}"
                       data-update-url="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                       data-producto-id="{{ $d->producto_id }}"
                       data-civil-concept-id="{{ $d->civil_concept_id }}"
                       data-obra-civil-insumo-id="{{ $d->obra_civil_insumo_id }}"
                       data-legacy-prod-id="{{ $d->legacy_prod_id }}"
                       data-descripcion="{{ $d->descripcion }}"
                       data-unidad="{{ $d->unidad }}"
                       data-cantidad="{{ $d->cantidad }}"
                       data-precio-unitario="{{ $d->precio_unitario }}"
                       data-precio-tope="{{ $detailHasPrecioTope ? number_format($detailPrecioTope, 4, '.', '') : '' }}"
                       data-descuento-porcentaje="{{ $d->descuento_porcentaje }}"
                       data-importe="{{ $d->importe }}"
                       data-iva="{{ $d->iva }}"
                       data-tipo-retencion-id="{{ $d->tipo_retencion_id }}"
                       data-otros-impuestos="{{ $d->otros_impuestos }}"
                       data-notas="{{ $d->notas }}"
                       data-auto-iva="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       data-subtotal="{{ number_format((float) $d->subtotal, 2, '.', '') }}"
                       data-otros="{{ number_format((float) $d->otros_impuestos, 2, '.', '') }}"
                       data-retenciones="{{ number_format((float) $d->retenciones, 2, '.', '') }}"
                       data-importe-target="detalleImporte-{{ $d->id }}"
                       data-subtotal-target="detalleSubtotal-{{ $d->id }}">
                <div class="js-precio-oc-alert mt-1 text-[11px] font-semibold text-amber-600">{{ $detailTieneSobreprecio ? 'Requiere autorizacion por sobreprecio' : '' }}</div>
                @if($compraEnKg)<span class="text-xs text-slate-500">/ {{ $d->unidad }}</span>@endif
                <div class="js-detalle-auto-save-status mt-1 text-[11px] text-slate-400"></div>
            @else
                ${{ number_format((float) $d->precio_unitario, $compraEnKg ? 4 : 2) }} @if($compraEnKg) / {{ $d->unidad }} @endif
            @endif
        </td>

        <td class="p-2 text-center">
            @if($detailHasPrecioTope)
                <div class="font-semibold text-slate-700">${{ number_format($detailPrecioTope, 2) }} @if($cotizacion) / {{ $d->unidad }} @endif</div>
                @if($detailTieneSobreprecio)
                    @if($d->sobreprecio_autorizado_at)
                        <div class="text-[11px] font-semibold text-emerald-600">Sobreprecio autorizado</div>
                    @else
                        <div class="text-[11px] font-semibold text-amber-600">Sobreprecio pendiente</div>
                    @endif
                @endif
            @else
                <span class="text-slate-400">-</span>
            @endif
        </td>

        <td class="p-2 text-center">
            <div id="detalleSubtotal-{{ $d->id }}">${{ number_format((float) $d->subtotal_bruto, 2) }}</div>
            @if((float) $d->descuento_calculado > 0)
                <div class="text-[11px] text-slate-500">Neto: <span data-subtotal-neto>${{ number_format((float) $d->subtotal, 2) }}</span></div>
            @endif
        </td>

        <td class="p-2 text-center">
            @if((float) $d->descuento_calculado > 0)
                <div data-descuento-linea class="text-red-600">-${{ number_format((float) $d->descuento_calculado, 2) }}</div>
                <div class="text-xs text-slate-500">{{ number_format((float) $d->descuento_porcentaje, 2) }}%</div>
            @else
                <span class="text-slate-400">-</span>
            @endif
        </td>

        {{-- IVA real/manual: si se deja vacio, vuelve al calculo por porcentaje. --}}
        <td class="p-2 text-center">
            @if(!$bloqueado)
                <input form="formEncabezadoOc"
                       name="detalles[{{ $d->id }}][iva_importe_manual]"
                       type="number"
                       step="0.01"
                       min="0"
                       class="js-detalle-auto-save js-iva-real-input w-28 rounded border p-1.5 text-right"
                       value="{{ $d->iva_importe_manual === null ? '' : number_format((float) $d->iva_importe_manual, 2, '.', '') }}"
                       placeholder="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       aria-label="Importe de IVA de {{ $d->descripcion }}. Deja el campo vacío para calcularlo por porcentaje."
                       data-original-value="{{ $d->iva_importe_manual === null ? '' : number_format((float) $d->iva_importe_manual, 2, '.', '') }}"
                       data-descuento="{{ $d->descuento_calculado }}"
                       data-retencion-porcentaje="{{ $d->retencion_porcentaje }}"
                       data-update-url="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                       data-producto-id="{{ $d->producto_id }}"
                       data-civil-concept-id="{{ $d->civil_concept_id }}"
                       data-obra-civil-insumo-id="{{ $d->obra_civil_insumo_id }}"
                       data-legacy-prod-id="{{ $d->legacy_prod_id }}"
                       data-descripcion="{{ $d->descripcion }}"
                       data-unidad="{{ $d->unidad }}"
                       data-cantidad="{{ $d->cantidad }}"
                       data-precio-unitario="{{ $d->precio_unitario }}"
                       data-descuento-porcentaje="{{ $d->descuento_porcentaje }}"
                       data-importe="{{ $d->importe }}"
                       data-iva="{{ $d->iva }}"
                       data-tipo-retencion-id="{{ $d->tipo_retencion_id }}"
                       data-otros-impuestos="{{ $d->otros_impuestos }}"
                       data-notas="{{ $d->notas }}"
                       data-auto-iva="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       data-subtotal="{{ number_format((float) $d->subtotal, 2, '.', '') }}"
                       data-otros="{{ number_format((float) $d->otros_impuestos, 2, '.', '') }}"
                       data-retenciones="{{ number_format((float) $d->retenciones, 2, '.', '') }}"
                       data-importe-target="detalleImporte-{{ $d->id }}"
                       data-subtotal-target="detalleSubtotal-{{ $d->id }}">
                <div data-modo-iva class="mt-1 text-xs text-slate-500">{{ $d->iva_importe_manual === null ? 'Automático' : 'Manual' }}</div>
                <div class="js-detalle-auto-save-status js-iva-real-status mt-1 text-[11px] text-slate-400"></div>
            @else
                ${{ number_format($detailIvaEffective, 2) }}
            @endif
        </td>

        {{-- Retención --}}
        <td class="p-2 text-center">
            @if($d->tipoRetencion)
                <div class="font-medium text-slate-700">
                    {{ $d->tipoRetencion->nombre }}
                </div>

                <div class="text-xs text-slate-500">
                    {{ number_format((float) $d->retencion_porcentaje, 2) }}%
                </div>

                <div data-retencion-linea class="text-sm text-red-600">
                    -${{ number_format((float) $d->retenciones, 2) }}
                </div>
            @else
                <span class="text-slate-400">Sin retención</span>
            @endif
        </td>

        <td class="p-2 text-center font-semibold">
            <span id="detalleImporte-{{ $d->id }}">${{ number_format((float) $d->total, 2) }}</span>
        </td>

        <td class="p-2 text-center">
            @if(!$bloqueado)
                <form method="POST"
                      action="{{ route('ordenes_compra.detalles.destroy', [$oc->id, $d->id]) }}">
                    @csrf
                    @method('DELETE')

                    <button class="text-red-600">
                        Eliminar
                    </button>
                </form>
            @endif
        </td>
    </tr>
