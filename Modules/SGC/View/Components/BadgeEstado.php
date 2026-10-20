<?php

declare(strict_types=1);

namespace Modules\SGC\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\SGC\Enums\EstadoDocumento;

class BadgeEstado extends Component
{
    public string $etiqueta;
    public string $badgeClass;
    public string $icono;
    public ?string $version;
    public bool $pill;

    /**
     * Create a new component instance.
     *
     * @param EstadoDocumento|string|null $estado
     * @param string|null $version
     * @param bool $pill
     */
    public function __construct(
        EstadoDocumento|string|null $estado = null,
        ?string $version = null,
        bool $pill = true
    ) {
        $enum = $estado instanceof EstadoDocumento
            ? $estado
            : EstadoDocumento::tryFromLenient(is_string($estado) ? $estado : null);

        $this->etiqueta = $enum?->etiqueta() ?? EstadoDocumento::etiquetaDefault();
        $this->badgeClass = $enum?->badgeClass() ?? EstadoDocumento::badgeClassDefault();
        $this->icono = $enum?->icono() ?? EstadoDocumento::iconoDefault();
        $this->version = $version;
        $this->pill = $pill;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('sgc::components.badge-estado');
    }
}
