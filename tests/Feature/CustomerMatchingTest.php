<?php

namespace Tests\Feature;

use Composer\InstalledVersions;
use EscobareLux\Core\Customers\ContactIdentity;
use EscobareLux\Core\Customers\ContactNormalizer;
use EscobareLux\Core\Customers\CustomerCandidate;
use EscobareLux\Core\Customers\CustomerCandidateLookup;
use EscobareLux\Core\Customers\CustomerMatcher;
use EscobareLux\Core\Customers\CustomerMatchResult;
use EscobareLux\Core\Customers\MatchStatus;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class CustomerMatchingTest extends TestCase
{
    public static function normalizationCases(): array
    {
        return [
            'preserve email alias' => [' Alex.Example+VIP@EXAMPLE.TEST ', null, 'alex.example+vip@example.test', null, false],
            'explicit international' => [null, ' +12135550123 ', null, '+12135550123', false],
            'maximum phone length' => [null, '+123456789012345', null, '+123456789012345', false],
            'too short phone' => [null, '+1', null, null, true],
            'missing' => [null, null, null, null, false],
            'blank' => [" \t", '', null, null, false],
            'bad email' => ['not-an-email', null, null, null, true],
            'long email' => [str_repeat('a', 256).'@example.test', null, null, null, true],
            'control character' => ["\0alex@example.test", null, null, null, true],
            'local phone' => [null, '2135550123', null, null, true],
            'formatted phone' => [null, '+1 (213) 555-0123', null, null, true],
            'zero country prefix' => [null, '+0123456', null, null, true],
            'too long phone' => [null, '+1234567890123456', null, null, true],
            'extension' => [null, '+12135550123x9', null, null, true],
            'Unicode digits' => [null, '+١٢٣٤٥٦', null, null, true],
            'email valid phone invalid' => ['alex@example.test', '2135550123', 'alex@example.test', null, true],
            'phone valid email invalid' => ['invalid', '+12135550123', null, '+12135550123', true],
        ];
    }

    #[DataProvider('normalizationCases')]
    public function test_normalization_preserves_raw_values_and_refuses_inference(
        ?string $rawEmail, ?string $rawPhone, ?string $email, ?string $phone, bool $invalid,
    ): void {
        $normalizer = new ContactNormalizer;
        $identity = $normalizer->normalize($rawEmail, $rawPhone);

        $this->assertSame($rawEmail, $identity->rawEmail);
        $this->assertSame($rawPhone, $identity->rawPhone);
        $this->assertSame($email, $identity->email);
        $this->assertSame($phone, $identity->phone);
        $this->assertSame($invalid, $identity->hasInvalidContact);
        $this->assertSame(! $invalid && ($email !== null || $phone !== null), $identity->isUsable());
        $normalizedAgain = $normalizer->normalize($email, $phone);
        $this->assertSame($email, $normalizedAgain->email);
        $this->assertSame($phone, $normalizedAgain->phone);
    }

    public static function matchingCases(): array
    {
        $email = 'alex@example.test';
        $phone = '+12135550123';
        $both = new CustomerCandidate('customer-001', $email, $phone);

        return [
            'none' => [null, null, [], MatchStatus::InsufficientIdentity, null, 0],
            'mixed invalid email' => ['bad', $phone, [$both], MatchStatus::InsufficientIdentity, null, 0],
            'mixed invalid phone' => [$email, '2135550123', [$both], MatchStatus::InsufficientIdentity, null, 0],
            'invalid only' => ['bad', null, [$both], MatchStatus::InsufficientIdentity, null, 0],
            'no candidate' => [$email, $phone, [], MatchStatus::NotFound, null, 1],
            'email only' => [$email, null, [$both], MatchStatus::Matched, 'customer-001', 1],
            'phone only' => [null, $phone, [$both], MatchStatus::Matched, 'customer-001', 1],
            'both agree' => [$email, $phone, [$both], MatchStatus::Matched, 'customer-001', 1],
            'lookup gets normalized keys' => [' ALEX@EXAMPLE.TEST ', ' +12135550123 ', [$both], MatchStatus::Matched, 'customer-001', 1],
            'same repeated row' => [$email, $phone, [$both, new CustomerCandidate('customer-001', $email, $phone)], MatchStatus::Matched, 'customer-001', 1],
            'shared phone' => [null, $phone, [$both, new CustomerCandidate('other', null, $phone)], MatchStatus::Ambiguous, null, 1],
            'shared email' => [$email, null, [$both, new CustomerCandidate('other', $email, null)], MatchStatus::Ambiguous, null, 1],
            'crossed contacts' => [$email, $phone, [new CustomerCandidate('a', $email, null), new CustomerCandidate('b', null, $phone)], MatchStatus::Ambiguous, null, 1],
            'candidate phone missing' => [$email, $phone, [new CustomerCandidate('a', $email, null)], MatchStatus::Ambiguous, null, 1],
            'candidate email missing' => [$email, $phone, [new CustomerCandidate('a', null, $phone)], MatchStatus::Ambiguous, null, 1],
            'candidate phone differs' => [$email, $phone, [new CustomerCandidate('a', $email, '+12135550999')], MatchStatus::Ambiguous, null, 1],
            'candidate email differs' => [$email, $phone, [new CustomerCandidate('a', 'other@example.test', $phone)], MatchStatus::Ambiguous, null, 1],
            'numeric IDs stay distinct' => [$email, null, [new CustomerCandidate('01', $email, null), new CustomerCandidate('1', $email, null)], MatchStatus::Ambiguous, null, 1],
            'same ID inconsistent snapshot' => [$email, null, [$both, new CustomerCandidate('customer-001', $email, null)], MatchStatus::Ambiguous, null, 1],
        ];
    }

    #[DataProvider('matchingCases')]
    public function test_matcher_reads_candidates_without_merging_or_authorizing(
        ?string $email, ?string $phone, array $candidates, MatchStatus $status, ?string $id, int $calls,
    ): void {
        $lookup = new class($candidates) implements CustomerCandidateLookup
        {
            public array $calls = [];

            public function __construct(public readonly array $candidates) {}

            public function findByContacts(?string $email, ?string $phone): iterable
            {
                $this->calls[] = [$email, $phone];
                yield from $this->candidates;
            }
        };
        $identity = (new ContactNormalizer)->normalize($email, $phone);
        $result = (new CustomerMatcher($lookup))->match($identity);

        $this->assertSame($status, $result->status);
        $this->assertSame($id, $result->customerId);
        $this->assertCount($calls, $lookup->calls);
        if ($calls === 1) {
            $this->assertSame([[$identity->email, $identity->phone]], $lookup->calls);
        }
        $this->assertSame($candidates, $lookup->candidates);
    }

    public function test_every_domain_class_loads_from_the_current_installed_mirror(): void
    {
        $root = dirname(__DIR__, 2);
        $installed = InstalledVersions::getInstallPath('escobarelux/core');
        foreach ([ContactIdentity::class, ContactNormalizer::class, CustomerCandidate::class,
            CustomerCandidateLookup::class, CustomerMatcher::class, CustomerMatchResult::class, MatchStatus::class] as $class) {
            $relative = 'src/Customers/'.(new ReflectionClass($class))->getShortName().'.php';
            $this->assertSame(realpath($installed.'/'.$relative), realpath((new ReflectionClass($class))->getFileName()));
            $this->assertSame(hash_file('sha256', $root.'/packages/core/'.$relative), hash_file('sha256', $installed.'/'.$relative));
        }

        foreach ([ContactIdentity::class, CustomerCandidate::class, CustomerMatchResult::class] as $class) {
            $this->assertTrue((new ReflectionClass($class))->isReadOnly());
        }
        $this->assertSame(['findByContacts'], array_map(fn ($method) => $method->name, (new ReflectionClass(CustomerCandidateLookup::class))->getMethods()));
    }

    public static function invalidResults(): array
    {
        return [
            [MatchStatus::Matched, null],
            [MatchStatus::Matched, ' '],
            [MatchStatus::NotFound, 'candidate'],
            [MatchStatus::Ambiguous, 'candidate'],
            [MatchStatus::InsufficientIdentity, 'candidate'],
        ];
    }

    #[DataProvider('invalidResults')]
    public function test_unresolved_result_cannot_expose_an_identity(MatchStatus $status, ?string $id): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CustomerMatchResult($status, $id);
    }

    public function test_candidate_requires_a_nonblank_opaque_id(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CustomerCandidate(' ', null, null);
    }
}
