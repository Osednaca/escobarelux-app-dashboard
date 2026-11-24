<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Read\AvailabilityReadService;
use App\Domain\Admin\Read\CustomerReadService;
use App\Domain\Admin\Read\InboxReadService;
use App\Domain\Admin\Read\OverviewReadService;
use App\Domain\Admin\Read\PushCampaignReadService;
use App\Domain\Admin\Read\ReadFilters;
use App\Domain\Admin\Read\ReportsReadService;
use App\Domain\Admin\Read\TripReadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PDOException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use UnexpectedValueException;

final class AdminDashboardController
{
    public function __construct(
        private readonly OverviewReadService $overview,
        private readonly CustomerReadService $customers,
        private readonly TripReadService $trips,
        private readonly ReportsReadService $reports,
        private readonly AvailabilityReadService $availability,
        private readonly PushCampaignReadService $push,
        private readonly InboxReadService $inbox,
    ) {}

    public function __invoke(Request $request, string $section = 'overview'): Response|HttpResponse
    {
        abort_unless(in_array($section, config('dashboard.sections'), true), 404);

        try {
            return Inertia::render('Admin/LiveDashboard', [
                'mode' => 'live', 'section' => $section, 'data' => $this->read($request, $section),
            ]);
        } catch (ValidationException $exception) {
            // GET validation must not redirect back to the same invalid query forever.
            return response()->json(['message' => 'Revisa los filtros de la consulta.', 'errors' => $exception->errors()], 422)
                ->header('Cache-Control', 'no-store, private');
        } catch (PDOException|UnexpectedValueException) {
            // Never report SQL exceptions with customer search terms/bindings attached.
            return response('La información de Core no está disponible temporalmente.', 503)
                ->header('Cache-Control', 'no-store, private');
        }
    }

    private function read(Request $request, string $section): array
    {
        return match ($section) {
            'overview' => $this->overview->read(ReadFilters::trips($request->query())),
            'customers' => $this->customers->page(ReadFilters::customers($request->query())),
            'trips' => $this->trips->page(ReadFilters::trips($request->query())),
            'reports' => $this->report($request),
            'integrations' => $this->availability->integrations(),
            'settings' => $this->availability->settings(),
            'campaigns-push' => $this->push->read(),
            'campaigns-inbox' => $this->inbox->read($request->query()),
            default => $this->availability->unavailable($section),
        };
    }

    private function report(Request $request): array
    {
        $values = Validator::make(['report' => $request->query('report', 'trips')], [
            'report' => ['required', 'string', Rule::in(ReportsReadService::TYPES)],
        ])->validate();
        $filters = $values['report'] === 'customers'
            ? ReadFilters::customers($request->query()) : ReadFilters::trips($request->query());

        return $this->reports->read($values['report'], $filters);
    }
}
