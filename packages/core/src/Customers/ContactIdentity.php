<?php

namespace EscobareLux\Core\Customers;

final readonly class ContactIdentity
{
    public function __construct(
        public ?string $rawEmail,
        public ?string $rawPhone,
        public ?string $email,
        public ?string $phone,
        public bool $hasInvalidContact,
    ) {}

    public function isUsable(): bool
    {
        return ! $this->hasInvalidContact && ($this->email !== null || $this->phone !== null);
    }
}
