<?php

declare(strict_types=1);

namespace Modules\SGC\Exceptions;

use RuntimeException;
use Throwable;

final class FalloPublicacion extends RuntimeException
{
    public static function conCausa(string $mensaje, ?Throwable $causa = null): self
    {
        return new self($mensaje, 0, $causa);
    }
}
