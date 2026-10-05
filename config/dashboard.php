<?php

return [
    'preview_enabled' => (bool) env('DASHBOARD_PREVIEW_ENABLED', false),
    'sections' => [
        'overview', 'customers', 'trips', 'loyalty-rules', 'loyalty-ledger',
        'loyalty-tiers', 'referrals', 'promotions', 'coupons', 'products',
        'campaigns-push', 'campaigns-popups', 'campaigns-inbox', 'reports',
        'integrations', 'settings', 'audit-logs',
    ],
];
