@extends('sgc::pdf.reportes.layout')

@section('pie', "Generado por: {$usuarioGen}")

@section('detalle')
    <table class="datos">
        <thead>
            <tr>
                @foreach($resultado->columnas as $columna)
                    <th>{{ $columna }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($resultado->filas as $fila)
                <tr @class(['totales' => $loop->last && $resultado->tieneFilaTotales()])>
                    @foreach($fila as $celda)
                        <td @class(['centrado' => is_int($celda)])>{{ $celda }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
