<?php

namespace EscobareLux\Core\Customers;

use InvalidArgumentException;

final readonly class CustomerMatchResult
{
    public function __construct(public MatchStatus $status, public ?string $customerId = null)
    {
        if (($status === MatchStatus::Matched) !== ($customerId !== null && trim($customerId) !== '')) {
            throw new InvalidArgumentException('Only a matched result may identify a customer.');
        }

        if ($status !== MatchStatus::Matched && $customerId !== null) {
            throw new InvalidArgumentException('Unresolved results cannot identify a customer.');
        }
    }
}
