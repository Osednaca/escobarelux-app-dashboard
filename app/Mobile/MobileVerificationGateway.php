<?php

namespace App\Mobile;

/** Provider adapter boundary: verified claims/challenges must be implemented before enabling flags. */
interface MobileVerificationGateway
{
    public function execute(string $operation, array $input, ?MobileUser $user): array;
}
