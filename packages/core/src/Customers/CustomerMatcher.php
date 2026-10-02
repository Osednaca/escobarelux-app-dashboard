<?php

namespace EscobareLux\Core\Customers;

final readonly class CustomerMatcher
{
    public function __construct(private CustomerCandidateLookup $lookup) {}

    public function match(ContactIdentity $identity): CustomerMatchResult
    {
        if (! $identity->isUsable()) {
            return new CustomerMatchResult(MatchStatus::InsufficientIdentity);
        }

        $candidate = null;
        foreach ($this->lookup->findByContacts($identity->email, $identity->phone) as $found) {
            // Identical duplicate rows are harmless; distinct or inconsistent identities are not.
            if ($candidate !== null && ($candidate->id !== $found->id
                || $candidate->normalizedEmail !== $found->normalizedEmail
                || $candidate->normalizedPhone !== $found->normalizedPhone)) {
                return new CustomerMatchResult(MatchStatus::Ambiguous);
            }
            $candidate = $found;
        }

        if ($candidate === null) {
            return new CustomerMatchResult(MatchStatus::NotFound);
        }

        if (($identity->email !== null && $candidate->normalizedEmail !== $identity->email)
            || ($identity->phone !== null && $candidate->normalizedPhone !== $identity->phone)) {
            return new CustomerMatchResult(MatchStatus::Ambiguous);
        }

        return new CustomerMatchResult(MatchStatus::Matched, $candidate->id);
    }
}
