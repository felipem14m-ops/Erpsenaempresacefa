<?php

declare(strict_types=1);

namespace Modules\SGC\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\SGC\Models\Solicitud;

final class SolicitudRespondida implements ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Solicitud $solicitud,
        public readonly User $resolutor
    ) {}
}
