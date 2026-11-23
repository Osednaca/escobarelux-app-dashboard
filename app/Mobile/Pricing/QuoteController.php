<?php

namespace App\Mobile\Pricing;

use App\Mobile\MobileApiException;
use App\Mobile\MobileIdempotency;
use App\Mobile\MobileResponse;
use App\Pricing\Catalog\PricingCatalog;
use App\Pricing\Quotes\PricingReadiness;
use App\Pricing\Quotes\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class QuoteController
{
    public function store(QuoteRequest $request, QuoteService $quotes): JsonResponse
    {
        $this->installed();
        if ($request->hasHeader('Idempotency-Key') && ($replay = MobileIdempotency::replay($request, 'pricing-quote')) !== null) {
            return $replay;
        }
        $limit = 'mobile-pricing:'.$request->user()->customerId();
        if (RateLimiter::tooManyAttempts($limit, 20)) {
            throw new MobileApiException('rate_limited', 'Please try again later.', 429, true, [], max(1, RateLimiter::availableIn($limit)));
        }
        RateLimiter::hit($limit, 60);
        // Provider work precedes the idempotency/domain transaction and revision lock.
        $payload = $request->validated();
        $preview = $quotes->preview($payload);
        $persist = fn () => MobileResponse::data($quotes->persist($payload, $preview,
            (int) $request->user()->customerId(), (int) $request->user()->id), 201);

        return $request->hasHeader('Idempotency-Key') ? MobileIdempotency::run($request, 'pricing-quote', $persist) : $persist();
    }

    public function show(Request $request, string $quote_id, QuoteService $quotes): JsonResponse
    {
        return MobileResponse::data($quotes->find($quote_id, (int) $request->user()->customerId(), (int) $request->user()->id));
    }

    public function services(PricingCatalog $catalog): JsonResponse
    {
        $this->installed();
        $services = array_values(array_filter($catalog->read()['service_types'], fn ($row) => $row['is_active']));
        usort($services, fn ($a, $b) => [$a['sort_order'], $a['slug']] <=> [$b['sort_order'], $b['slug']]);

        return MobileResponse::data(array_map(fn ($row) => ['id' => $row['slug'], 'slug' => $row['slug'],
            'name' => $row['name'], 'description' => $row['description'], 'sort_order' => $row['sort_order']], $services));
    }

    public function categories(PricingCatalog $catalog): JsonResponse
    {
        $this->installed();
        $configuration = $catalog->read();
        $rows = array_map(function ($category) use ($configuration) {
            $rate = collect($configuration['rates'])->first(fn ($row) => $row['category'] === $category && $row['is_active']);

            return ['id' => $category, 'name' => $category, 'available' => $rate !== null,
                'minimum_hours' => $rate === null ? null : $rate['minimum_hours']];
        }, $configuration['categories']);

        return MobileResponse::data($rows);
    }

    private function installed(): void
    {
        if (! PricingReadiness::installed()) {
            throw new MobileApiException('integration_unavailable', 'Pricing is temporarily unavailable.', 503, true, [], 30);
        }
    }
}
