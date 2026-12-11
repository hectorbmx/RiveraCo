<a href="{{ $urlPdf }}" target="_blank" rel="noopener" aria-label="Ver PDF en otra pestaña"
   @if($compacto ?? false) title="Ver PDF en otra pestaña" @endif
   class="flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500/20 {{ ($compacto ?? false) ? 'h-10 w-10' : 'gap-3 px-4 py-3 text-sm font-bold' }}">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
        <circle cx="12" cy="12" r="3" />
    </svg>
    @unless($compacto ?? false)
        <span>Ver</span>
    @endunless
</a>
