<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use JsonSerializable;
use LogicException;

/** Read-only authentication identity projected from the existing Core users row. */
final readonly class CoreUser implements Authenticatable, JsonSerializable
{
    public function __construct(
        public string $id,
        public string $name,
        public string $role,
        #[\SensitiveParameter] private string $passwordHash,
    ) {}

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): string
    {
        return $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return $this->passwordHash;
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken(#[\SensitiveParameter] $value): void
    {
        throw new LogicException('The dashboard does not support remember-me tokens.');
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    /** @return array{id: string, name: string, role: string} */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'role' => $this->role];
    }
}
