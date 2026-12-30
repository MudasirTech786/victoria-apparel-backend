<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreJobCardPersonRequest;
use App\Http\Requests\Api\UpdateJobCardPersonRequest;
use App\Http\Resources\JobCardPersonResource;
use App\Http\Resources\PersonJobCardListResource;
use App\Models\JobCardPerson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JobCardPersonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'sort_by' => ['nullable', Rule::in(['name', 'status', 'jobCardCount', 'createdAt'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = JobCardPerson::query()->withCount('jobCards');
        if (($term = trim((string) ($filters['search'] ?? ''))) !== '') {
            $query->where('name', 'like', "%{$term}%");
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $sortFields = ['name' => 'name', 'status' => 'status', 'jobCardCount' => 'job_cards_count', 'createdAt' => 'created_at'];
        $paginator = $query->orderBy($sortFields[$filters['sort_by'] ?? 'name'], $filters['sort_direction'] ?? 'asc')
            ->orderBy('id')->paginate($filters['per_page'] ?? 15)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => JobCardPersonResource::collection($paginator->getCollection())->resolve(),
            'meta' => ['current_page' => $paginator->currentPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total(), 'last_page' => $paginator->lastPage()],
        ]);
    }

    public function store(StoreJobCardPersonRequest $request): JsonResponse
    {
        $person = JobCardPerson::query()->create($request->validated() + ['status' => 'active']);

        return response()->json(['success' => true, 'data' => (new JobCardPersonResource($person->loadCount('jobCards')))->resolve()], 201);
    }

    public function show(JobCardPerson $jobCardPerson): JsonResponse
    {
        $person = $jobCardPerson->loadCount('jobCards');

        return response()->json(['success' => true, 'data' => (new JobCardPersonResource($person))->resolve()]);
    }

    public function update(UpdateJobCardPersonRequest $request, JobCardPerson $jobCardPerson): JsonResponse
    {
        $jobCardPerson->fill($request->validated())->save();

        return response()->json(['success' => true, 'data' => (new JobCardPersonResource($jobCardPerson->refresh()->loadCount('jobCards')))->resolve()]);
    }

    public function destroy(JobCardPerson $jobCardPerson): JsonResponse
    {
        $hasCards = DB::table('job_cards')->where('job_card_person_id', $jobCardPerson->id)->exists();
        if ($hasCards) {
            return response()->json([
                'success' => false,
                'message' => 'This person cannot be deleted because Job Cards are associated with them. Deactivate the person to preserve their history.',
            ], 409);
        }

        if ($jobCardPerson->status === 'active') {
            $jobCardPerson->status = 'inactive';
            $jobCardPerson->save();
        }
        $jobCardPerson->delete();

        return response()->json(['success' => true, 'message' => 'Job Card Person deleted successfully.']);
    }

    public function jobCards(Request $request, JobCardPerson $jobCardPerson): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'sort_by' => ['nullable', Rule::in(['id', 'cardDate', 'companyName', 'tagQuantity', 'status'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $jobCardPerson->jobCards()->with('jobCardPerson:id,name');
        if (($term = trim((string) ($filters['search'] ?? ''))) !== '') {
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('job_card_number', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('card_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('card_date', '<=', $filters['date_to']);
        }

        $sortFields = ['id' => 'job_card_number', 'cardDate' => 'card_date', 'companyName' => 'company_name', 'tagQuantity' => 'tag_quantity', 'status' => 'status'];
        $paginator = $query->orderBy($sortFields[$filters['sort_by'] ?? 'cardDate'], $filters['sort_direction'] ?? 'desc')
            ->orderBy('id', 'desc')->paginate($filters['per_page'] ?? 15)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => PersonJobCardListResource::collection($paginator->getCollection())->resolve(),
            'meta' => ['current_page' => $paginator->currentPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total(), 'last_page' => $paginator->lastPage()],
        ]);
    }
}
