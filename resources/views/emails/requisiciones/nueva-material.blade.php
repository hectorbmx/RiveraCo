<p>Se creó la requisición de material <strong>{{ $requisicion->folio }}</strong> para la obra <strong>{{ $nombreObra }}</strong>.</p>
@if($requisicion->estado === \App\Models\ObraRequisicion::ESTADO_PENDIENTE_REVISION)
    <p>Está pendiente de revisión.</p>
@endif
<p><a href="{{ $url }}">Revisar requisición</a></p>
