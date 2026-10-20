<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use LogicException;
use RuntimeException;
use stdClass;

final readonly class ReadOnlyCoreUserProvider implements UserProvider
{
    public function __construct(private ConnectionResolverInterface $database, private Hasher $hasher) {}

    public function retrieveById($identifier): ?CoreUser
    {
        if ((! is_int($identifier) && ! is_string($identifier))
            || preg_match('/^[1-9][0-9]{0,19}$/D', (string) $identifier) !== 1) {
            return null;
        }

        return $this->identity($this->users()->where('id', $identifier)->first());
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?CoreUser
    {
        $email = $credentials['email'] ?? null;
        $password = $credentials['password'] ?? null;
        if (! is_string($email) || trim($email) === '' || ! is_string($password) || $password === '') {
            return null;
        }

        // Whitelist selectors rather than accepting arbitrary columns or closures.
        return $this->identity($this->users()->where('email', trim($email))->first());
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;
        if (! $user instanceof CoreUser || $user->role !== 'admin' || ! is_string($password) || $password === '') {
            return false;
        }

        try {
            return $this->hasher->check($password, $user->getAuthPassword());
        } catch (RuntimeException) {
            // Unsupported or malformed stored hashes fail authentication safely.
            return false;
        }
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?CoreUser
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        throw new LogicException('The dashboard does not support remember-me tokens.');
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        // Password ownership remains with the existing account application.
    }

    private function users(): Builder
    {
        return $this->database->connection(config('core.connection'))->table('users')
            ->select(['id', 'name', 'role', 'password'])->where('role', 'admin');
    }

    private function identity(?stdClass $row): ?CoreUser
    {
        // MySQL collation can match Admin/ADMIN; access still requires exact admin.
        if ($row === null || $row->role !== 'admin') {
            return null;
        }

        return new CoreUser((string) $row->id, $row->name, $row->role, $row->password);
    }
}
