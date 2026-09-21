<?php

namespace Modules\SGC\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\SGC\Models\Solicitud;
use App\Models\User;

class SolicitudRespondida
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param Solicitud $solicitud
     * @param User $resolutor
     */
    public function __construct(
        public readonly Solicitud $solicitud,
        public readonly User $resolutor
    ) {}
}
