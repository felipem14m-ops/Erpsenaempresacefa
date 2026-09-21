<?php

namespace Modules\SGC\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\SGC\Models\Solicitud;

class SolicitudRadicada
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param Solicitud $solicitud
     */
    public function __construct(
        public readonly Solicitud $solicitud
    ) {}
}
