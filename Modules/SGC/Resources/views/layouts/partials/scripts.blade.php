{{--
    Manifiesto de scripts del SGC (orden de carga):
      core/fluid.js       Navegación sin recarga; emite sgc:carga-inicio / sgc:carga-fin.
      ui/skeleton.js      Skeleton, shimmer e interfaz optimista (escucha a fluid.js).
      ui/autofiltro.js    Filtros que consultan solos.
      ui/motion.js        Scroll suave, revelados, contadores y onda en botones.
--}}
@php $sgcScripts = ['core/fluid.js', 'ui/skeleton.js', 'ui/autofiltro.js']; @endphp
@foreach($sgcScripts as $sgcJs)
    <script src="{{ asset('modules/sgc/js/' . $sgcJs) }}?v={{ @filemtime(public_path('modules/sgc/js/' . $sgcJs)) }}"></script>
@endforeach
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="{{ asset('modules/sgc/js/ui/motion.js') }}?v={{ @filemtime(public_path('modules/sgc/js/ui/motion.js')) }}"></script>
