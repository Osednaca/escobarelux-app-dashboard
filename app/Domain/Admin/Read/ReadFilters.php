<?php

namespace App\Domain\Admin\Read;

use Carbon\CarbonImmutable;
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
        return self::parse($input, false);
    }

    public static function trips(array $input): self
    {
        return self::parse($input, true);
    }

    private static function parse(array $input, bool $trips): self
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'required', 'integer', Rule::in([25, 50, 100])],
        ];
        if ($trips) {
            $rules += [
                'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
                'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:9999-12-31'],
                'status' => ['nullable', Rule::in(array_keys(TripStatusLabels::VALUES))],
                'source' => ['nullable', Rule::in(['driver', 'admin', 'dispatch', 'mobile_app', 'moovs', 'api', 'whatsapp'])],
            ];
        }
        $validator = Validator::make($input, $rules);
        $validator->after(function ($validation) use ($input, $trips) {
            if ($trips && $validation->errors()->isEmpty() && ! empty($input['from']) && ! empty($input['to'])
                && CarbonImmutable::parse($input['from'])->diffInDays(CarbonImmutable::parse($input['to'])) > 366) {
                $validation->errors()->add('to', 'El rango máximo es de 366 días.');
            }
        });
        $values = $validator->validate();

        return new self(
            trim($values['q'] ?? ''), (int) ($values['page'] ?? 1), (int) ($values['per_page'] ?? 25),
            ($values['from'] ?? null) ?: null, ($values['to'] ?? null) ?: null,
            ($values['status'] ?? null) ?: null, ($values['source'] ?? null) ?: null,
        );
    }

    public function toArray(): array
    {
        return ['q' => $this->search, 'from' => $this->from, 'to' => $this->to,
            'status' => $this->status, 'source' => $this->source];
    }
}
