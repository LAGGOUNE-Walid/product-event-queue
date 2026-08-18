<?php

declare(strict_types=1);

namespace App\Event;

/** The closed set of events a product mutation can raise. */
interface Event
{
    /** @return array<string, string> */
    public function toArray(): array;
}
