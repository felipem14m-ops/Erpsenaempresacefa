{{-- Partes comunes de los reportes: ficha, pie, información general e indicadores. --}}
@extends('sgc::pdf.layout')

@section('titulo', $resultado->titulo)

@section('ficha')
    <strong>Sistema de Gestión de Calidad</strong><br>
    Emisión: {{ $fechaHoraGen }}<br>
    Registros: {{ $resultado->totalRegistros() }}
@endsection

@section('contenido')
    <table class="info">
        <tr>
            <td class="etiqueta">Período</td>
            <td>{{ $resultado->filtros->periodoDescripcion() }}</td>
            <td class="etiqueta">Generado por</td>
            <td>{{ $usuarioGen }}</td>
        </tr>
    </table>

    @if($indicadores = $resultado->indicadoresVisibles())
        <table class="indicadores">
            <tr>
                @foreach($indicadores as $nombre => $valor)
                    <td>
                        <div class="valor">{{ $valor }}</div>
                        <div class="nombre">{{ $nombre }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @yield('detalle')
@endsection
