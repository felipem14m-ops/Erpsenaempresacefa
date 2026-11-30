<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documento->codigo }} • SGC</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; font-family: Arial, sans-serif; color: #1e293b; background: #f1f5f9; }
        header { padding: 16px; background: #fff; border-bottom: 4px solid #2E6F40; }
        h1 { margin: 4px 0 8px; font-size: 20px; }
        .datos { display: flex; flex-wrap: wrap; gap: 6px 20px; font-size: 14px; }
        .visor { position: relative; flex: 1; min-height: 75vh; }
        iframe { width: 100%; height: 100%; min-height: 75vh; border: 0; }
        .aviso { padding: 48px 16px; text-align: center; }
    </style>
</head>
<body>
    <header>
        <strong>SENA • Sistema de Gestión de Calidad — COPIA CONTROLADA</strong>
        <h1>{{ $documento->nombre }}</h1>
        <div class="datos">
            <span><strong>Código:</strong> {{ $documento->codigo }}</span>
            <span><strong>Versión:</strong> {{ $documento->version_publica }}</span>
            <span><strong>Proceso:</strong> {{ $documento->proceso?->nombre }}</span>
            <span><strong>Área:</strong> {{ $documento->area?->nombre }}</span>
            <span><strong>Tipo:</strong> {{ $documento->tipoDoc?->nombre }}</span>
            <a href="{{ route('sgc.index') }}">Volver al portal</a>
        </div>
    </header>
    <main class="visor">
        @if(in_array(strtolower($version?->archivo_formato ?? 'pdf'), ['pdf', 'doc', 'docx', 'xls', 'xlsx'], true))
            <iframe src="{{ route('sgc.public.documento.pdf', $documento->id) }}#toolbar=0" title="{{ $documento->nombre }}"></iframe>
        @else
            <p class="aviso">Este formato no admite vista previa. Puede descargarlo desde el portal.</p>
        @endif
    </main>
</body>
</html>
