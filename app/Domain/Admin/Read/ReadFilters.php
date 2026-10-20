<?php

namespace App\Domain\Admin\Read;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final readonly class ReadFilters
{
    private function __construct(
        public string $search,
        public int $page,
        public int $perPage,
        public ?string $from = null,
        public ?string $to = null,
        public ?string $status = null,
        public ?string $source = null,
    ) {}

    public static function customers(array $input): self
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'required', 'integer', Rule::in([25, 50, 100])],
        ];
        $values = Validator::make($input, $rules)->validate();

        return new self(
            trim($values['q'] ?? ''), (int) ($values['page'] ?? 1), (int) ($values['per_page'] ?? 25),
        );
    }

    public function toArray(): array
    {
        return ['q' => $this->search, 'from' => $this->from, 'to' => $this->to,
            'status' => $this->status, 'source' => $this->source];
    }
}
