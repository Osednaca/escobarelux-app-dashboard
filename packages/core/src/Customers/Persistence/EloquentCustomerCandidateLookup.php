<?php

namespace EscobareLux\Core\Customers\Persistence;

use EscobareLux\Core\Customers\CustomerCandidate;
use EscobareLux\Core\Customers\CustomerCandidateLookup;
use EscobareLux\Core\Models\Customer;

final class EloquentCustomerCandidateLookup implements CustomerCandidateLookup
{
    public function findByContacts(?string $email, ?string $phone): iterable
    {
        if ($email === null && $phone === null) {
            return;
        }

        $query = Customer::query()->where(function ($query) use ($email, $phone) {
            if ($email !== null) {
                $query->where('normalized_email', $email);
            }
            if ($phone !== null) {
                $query->orWhere('normalized_phone', $phone);
            }
        })->orderBy('id');

        foreach ($query->cursor() as $customer) {
            yield new CustomerCandidate(
                (string) $customer->getKey(), $customer->normalized_email, $customer->normalized_phone,
            );
        }
    }
}
