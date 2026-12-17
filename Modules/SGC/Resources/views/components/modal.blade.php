{{--
    Modal estándar (Bootstrap 5).
    <x-sgc::modal id="modalCrear" titulo="Registrar usuario" subtitulo="..." icono="fa-user-plus" tamano="lg" tono="verde"
                  :formulario="['accion' => route('...'), 'metodo' => 'PUT', 'id' => 'formX', 'archivos' => true]">
        ...cuerpo...
        <x-slot:pie>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-sgc-primary">Guardar</button>
        </x-slot:pie>
    </x-sgc::modal>
    tono: verde | azul | ambar | rojo · tamano: sm | lg | xl
--}}
@props(['id', 'titulo', 'subtitulo' => null, 'icono' => null, 'tamano' => null, 'tono' => 'verde', 'formulario' => null, 'estatico' => false])
<div class="modal fade ds-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Titulo" aria-hidden="true"
     @if($estatico) data-bs-backdrop="static" data-bs-keyboard="false" @endif {{ $attributes }}>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $tamano ? 'modal-' . $tamano : '' }}">
        <div class="modal-content">
            <div class="modal-header">
                <div class="ds-modal-cabecera">
                    @if($icono)<span class="ds-modal-icono is-{{ $tono }}" aria-hidden="true"><i class="fas {{ $icono }}"></i></span>@endif
                    <div class="min-w-0">
                        <h2 class="modal-title" id="{{ $id }}Titulo">{{ $titulo }}</h2>
                        @if($subtitulo)<p class="ds-modal-subtitulo">{{ $subtitulo }}</p>@endif
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            @if($formulario)
                <form action="{{ $formulario['accion'] }}" method="POST"
                      @if(!empty($formulario['id'])) id="{{ $formulario['id'] }}" @endif
                      @if(!empty($formulario['archivos'])) enctype="multipart/form-data" @endif>
                    @csrf
                    @if(!empty($formulario['metodo']) && strtoupper($formulario['metodo']) !== 'POST') @method($formulario['metodo']) @endif
            @endif
                <div class="modal-body">{{ $slot }}</div>
                @isset($pie)<div class="modal-footer">{{ $pie }}</div>@endisset
            @if($formulario)
                </form>
            @endif
        </div>
    </div>
</div>
