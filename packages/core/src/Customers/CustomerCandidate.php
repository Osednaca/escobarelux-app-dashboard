<?php

namespace EscobareLux\Core\Customers;

use InvalidArgumentException;

final readonly class CustomerCandidate
{
    public function __construct(
        public string $id,
        public ?string $normalizedEmail,
        public ?string $normalizedPhone,
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('A customer candidate requires an opaque identifier.');
        }
    }
}
