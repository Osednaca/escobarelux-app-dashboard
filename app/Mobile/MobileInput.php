<?php

namespace App\Mobile;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class MobileInput
{
    public static function validate(Request $request, array $rules): array
    {
        $body = $request->json()->all();
        $unknown = array_diff(array_keys($body), array_keys($rules));
        if ($unknown) {
            throw new MobileApiException('validation_failed', 'Please check the supplied fields.', 422, false, array_fill_keys($unknown, ['This field is not accepted.']));
        }

        return Validator::make($body, $rules)->validate();
    }
}
