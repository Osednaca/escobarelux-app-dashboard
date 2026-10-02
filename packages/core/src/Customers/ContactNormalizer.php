<?php

namespace EscobareLux\Core\Customers;

final class ContactNormalizer
{
    public function normalize(?string $email, ?string $phone): ContactIdentity
    {
        $emailText = trim($email ?? '', " \t\r\n");
        $phoneText = trim($phone ?? '', " \t\r\n");
        $validEmail = $emailText !== '' && strlen($emailText) <= 255
            && filter_var($emailText, FILTER_VALIDATE_EMAIL) !== false;
        $validPhone = preg_match('/\A\+[1-9][0-9]{1,14}\z/', $phoneText) === 1;

        return new ContactIdentity(
            rawEmail: $email,
            rawPhone: $phone,
            email: $validEmail ? strtolower($emailText) : null,
            phone: $validPhone ? $phoneText : null,
            hasInvalidContact: ($emailText !== '' && ! $validEmail) || ($phoneText !== '' && ! $validPhone),
        );
    }
}
