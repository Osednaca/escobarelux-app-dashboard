<?php

namespace EscobareLux\Core\Models;

use EscobareLux\Core\Customers\ContactNormalizer;
use Illuminate\Database\Eloquent\Model;

final class Customer extends Model
{
    protected $table = 'customers';

    protected $fillable = [
        'name', 'email', 'phone', 'preferred_language', 'birthday', 'source',
        'last_trip_at', 'moovs_customer_id', 'stripe_customer_id',
    ];

    protected $attributes = ['preferred_language' => 'en'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'birthday' => 'date',
            'last_trip_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? config('core.connection');
    }

    public function save(array $options = [])
    {
        // Derive on every model save, including saveQuietly, without dispatcher state.
        $identity = (new ContactNormalizer)->normalize($this->email, $this->phone);
        $this->normalized_email = $identity->email;
        $this->normalized_phone = $identity->phone;

        return parent::save($options);
    }
}
