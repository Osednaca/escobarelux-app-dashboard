<?php

namespace EscobareLux\Core\Customers;

interface CustomerCandidateLookup
{
    /**
     * Read all candidates matching either non-null normalized contact, without limits.
     * Contacts are exact lookup keys, not verification or permission to link accounts.
     *
     * @return iterable<CustomerCandidate>
     */
    public function findByContacts(?string $email, ?string $phone): iterable;
}
