<?php

namespace App\Mobile;

use Laravel\Sanctum\PersonalAccessToken;

final class MobileToken extends PersonalAccessToken
{
    protected $table = 'mobile_access_tokens';

    public function getConnectionName(): ?string
    {
        return config('core.connection');
    }
}
