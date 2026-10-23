<?php

namespace App\Mobile;

use EscobareLux\Core\Models\Customer;
use Illuminate\Foundation\Auth\User;
use Laravel\Sanctum\HasApiTokens;

final class MobileUser extends User
{
    use HasApiTokens;

    protected $table = 'users';

    protected $guarded = ['id', 'role'];

    protected $hidden = ['password', 'remember_token'];

    public function getConnectionName(): ?string
    {
        return config('core.connection');
    }

    public function customer(): Customer
    {
        return Customer::where('user_id', $this->getKey())->first() ?? throw new MobileApiException('identity_link_required', 'Please contact support to verify your identity.', 409);
    }

    public function customerId(): string
    {
        return (string) $this->customer()->getKey();
    }
}
