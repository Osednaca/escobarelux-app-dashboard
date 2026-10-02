<?php

namespace Tests\Support;

use Illuminate\Foundation\Auth\User;

// Test-only host User, not a Core account model or a mobile authentication adapter.
final class SyntheticDriverAccount extends User
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    public function getConnectionName(): ?string
    {
        return MemoryOnlyDatabaseManager::NAME;
    }
}
