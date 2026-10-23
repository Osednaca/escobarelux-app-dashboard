<?php

namespace App\Mobile;

final class UnavailableVerificationGateway implements MobileVerificationGateway
{
    public function execute(string $operation, array $input, ?MobileUser $user): array
    {
        throw new MobileApiException('integration_unavailable', 'Identity verification is temporarily unavailable.', 503, true);
    }
}
