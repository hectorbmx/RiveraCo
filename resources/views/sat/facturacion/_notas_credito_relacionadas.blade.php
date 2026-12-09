<details open class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white text-sm shadow-sm">
    <summary class="cursor-pointer px-6 py-4 font-semibold text-[#0B265A]">
        Notas de crédito relacionadas ({{ $notasCredito->count() }})
    </summary>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#0B265A] text-white">
                <tr class="text-xs uppercase">
                    <th scope="col" class="px-5 py-3 text-left">Folio</th>
                    <th scope="col" class="px-5 py-3 text-left">UUID</th>
                    <th scope="col" class="px-5 py-3 text-center">Fecha de emisión</th>
                    <th scope="col" class="px-5 py-3 text-right">Importe</th>
                    <th scope="col" class="px-5 py-3 text-center">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($notasCredito as $nota)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-4">
                            <a href="{{ route('sat.notas-credito.show', $nota) }}" class="font-semibold text-blue-700 hover:underline">
                                {{ trim($nota->serie . '-' . $nota->folio, '-') ?: 'Ver nota' }}
                            </a>
                        </td>
                        <td class="px-5 py-4 text-xs">{{ $nota->uuid ?: 'Sin UUID' }}</td>
                        <td class="px-5 py-4 text-center">{{ $nota->fecha_emision?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right font-semibold">
                            ${{ number_format((float) $nota->total, 2) }} {{ $nota->moneda ?: 'MXN' }}
                        </td>
                        <td class="px-5 py-4 text-center">{{ ucfirst(str_replace('_', ' ', $nota->estado ?? '')) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-4 text-center text-slate-500">No hay notas de crédito relacionadas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</details>
