{{--
    Parcial: tabla de resultados del reporte para la vista previa AJAX.
    Recibe: $resultado (ResultadoReporte).
    Solo formateo de presentación; todos los cálculos vienen del DTO.
--}}
@if($resultado->tieneDatos())
<div class="table-responsive">
    <table class="table table-sm table-hover table-bordered align-middle" style="font-size:13px;">
        <thead class="table-light">
            <tr>
                @foreach($resultado->columnas as $col)
                    <th class="fw-semibold text-uppercase" style="font-size:11px;letter-spacing:.5px;">{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($resultado->filas as $i => $fila)
                @php
                    $esTotal = isset($fila[0]) && strtoupper((string)$fila[0]) === 'TOTALES';
                @endphp
                <tr class="{{ $esTotal ? 'table-success fw-bold' : '' }}">
                    @foreach($fila as $celda)
                        <td>{{ $celda }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<div class="alert alert-warning mb-0">
    <i class="fas fa-info-circle me-2"></i>
    No se encontraron registros para los filtros aplicados.
</div>
@endif
