<?php

return [
    // Prices belong in Core. This setting controls offer lifetime, not fare amounts.
    'quote_ttl_seconds' => (int) env('PRICING_QUOTE_TTL_SECONDS', 900),
];
