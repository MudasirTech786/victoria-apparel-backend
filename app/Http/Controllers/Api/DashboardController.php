<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobCardListResource;
use App\Models\JobCard;
use App\Services\JobCardNumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['today', 'week', 'month', 'year', 'custom'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'company' => ['nullable', Rule::in(array_keys(JobCardNumberGenerator::companies()))],
        ]);
        $now = CarbonImmutable::now('Asia/Karachi');
        [$from, $to] = match ($filters['period'] ?? 'month') {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'week' => [$now->startOfWeek(), $now->endOfWeek()],
            'year' => [$now->startOfYear(), $now->endOfYear()],
            'custom' => [CarbonImmutable::parse($filters['date_from'] ?? $now->startOfMonth()->toDateString())->startOfDay(), CarbonImmutable::parse($filters['date_to'] ?? $now->toDateString())->endOfDay()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };
        $company = $filters['company'] ?? null;
        $base = fn (): Builder => JobCard::query()->when($company, fn (Builder $query) => $query->where('issuer_company_code', $company));
        $period = fn (): Builder => $base()->whereBetween('card_date', [$from->toDateString(), $to->toDateString()]);
        $count = fn (Builder $query): int => $query->count();
        $statuses = ['Pending', 'In Progress', 'Completed', 'On Hold'];
        $statusCounts = (clone $period())->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
        $companies = [];
        foreach (JobCardNumberGenerator::companies() as $code => $name) {
            $group = (clone $period())->where('issuer_company_code', $code)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
            $companies[] = ['code' => $code, 'name' => $name, 'total' => (int) $group->sum(), 'inProgress' => (int) ($group['In Progress'] ?? 0), 'completed' => (int) ($group['Completed'] ?? 0), 'pending' => (int) ($group['Pending'] ?? 0)];
        }
        $monthly = (clone $base())->where('card_date', '>=', $now->subMonths(11)->startOfMonth()->toDateString())->selectRaw("DATE_FORMAT(card_date, '%Y-%m') as month, COUNT(*) as total")->groupBy('month')->orderBy('month')->get();
        $recentQuery = (clone $base())->with('jobCardPerson:id,name')->latest('card_date')->latest('id')->limit(10);
        $recent = $recentQuery->get(['id', 'job_card_number', 'job_card_person_id', 'job_card_person', 'company_name', 'issuer_company_name', 'issuer_company_code', 'card_date', 'tag_quantity', 'status', 'dc_number', 'invoice_number', 'po_number', 'po_quantity']);
        $alerts = (clone $base())->where(function (Builder $query): void {
            $query->where(fn (Builder $pending) => $pending->where('status', 'Pending')->whereDate('card_date', '<=', now('Asia/Karachi')->subDays(7)->toDateString()))
                ->orWhere(fn (Builder $done) => $done->where('status', 'Completed')->whereDate('updated_at', '>=', now('Asia/Karachi')->subDays(7)->toDateString()));
        })->with('jobCardPerson:id,name')->latest('updated_at')->limit(8)->get(['id', 'job_card_number', 'job_card_person_id', 'job_card_person', 'company_name', 'issuer_company_name', 'issuer_company_code', 'card_date', 'tag_quantity', 'status', 'dc_number', 'invoice_number', 'po_number', 'po_quantity']);
        $alerts = $alerts->map(fn (JobCard $card): array => ['type' => $card->status === 'Completed' ? 'completed' : 'stale_pending', 'id' => $card->job_card_number, 'company' => $card->issuer_company_name, 'status' => $card->status, 'cardDate' => $card->card_date?->format('Y-m-d')]);

        return response()->json(['success' => true, 'message' => 'Dashboard data retrieved successfully.', 'data' => [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'stats' => ['total' => $count($period()), 'inProgress' => (int) ($statusCounts['In Progress'] ?? 0), 'completed' => (int) ($statusCounts['Completed'] ?? 0), 'pending' => (int) ($statusCounts['Pending'] ?? 0), 'today' => $count($base()->whereDate('card_date', $now->toDateString())), 'month' => $count($base()->whereBetween('card_date', [$now->startOfMonth()->toDateString(), $now->endOfMonth()->toDateString()]))],
            'statuses' => collect($statuses)->map(fn (string $status): array => ['name' => $status, 'total' => (int) ($statusCounts[$status] ?? 0)])->values(),
            'companies' => $companies,
            'monthly' => $monthly->map(fn ($row): array => ['month' => $row->month, 'total' => (int) $row->total])->values(),
            'recent' => JobCardListResource::collection($recent)->resolve(), 'alerts' => $alerts->values(),
        ]]);
    }
}
