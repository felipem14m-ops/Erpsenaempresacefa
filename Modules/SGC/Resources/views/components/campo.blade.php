{{--
    Envoltura de campo de formulario con etiqueta, ayuda y error de validación.
    <x-sgc::campo etiqueta="Correo" nombre="email" :requerido="true" ayuda="Se usa para notificaciones">
        <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
    </x-sgc::campo>
--}}
@props(['etiqueta', 'nombre' => null, 'requerido' => false, 'ayuda' => null, 'para' => null])
<div {{ $attributes->class('ds-campo') }}>
    <label class="form-label {{ $requerido ? 'is-required' : '' }}" @if($para ?? $nombre) for="{{ $para ?? $nombre }}" @endif>{{ $etiqueta }}</label>
    {{ $slot }}
    @if($nombre)
        @error($nombre)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @endif
    @if($ayuda)<div class="form-text">{{ $ayuda }}</div>@endif
</div>
