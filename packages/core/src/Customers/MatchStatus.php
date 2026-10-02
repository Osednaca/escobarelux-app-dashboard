<?php

namespace EscobareLux\Core\Customers;

enum MatchStatus: string
{
    case Matched = 'matched';
    case NotFound = 'not_found';
    case Ambiguous = 'ambiguous';
    case InsufficientIdentity = 'insufficient_identity';
}
