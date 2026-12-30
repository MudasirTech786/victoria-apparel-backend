<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreJobCardRequest;
use App\Http\Requests\Api\UpdateJobCardRequest;
use App\Http\Resources\JobCardListResource;
use App\Http\Resources\JobCardResource;
use App\Models\JobCard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JobCardController extends Controller
{
    private const FIELD_MAP = [
        'job_card_person' => 'jobCardPerson',
        'job_card_person_id' => 'jobCardPersonId',
        'company_name' => 'companyName',
        'card_date' => 'cardDate',
        'paper' => 'paper',
        'gsm' => 'gsm',
        'card_size' => 'cardSize',
        'tag_quantity' => 'tagQuantity',
        'sheet_quantity' => 'sheetQuantity',
        'cutting_size' => 'cuttingSize',
        'lamination' => 'lamination',
        'machine_man' => 'machineMan',
        'press' => 'press',
        'color' => 'color',
        'varnish' => 'varnish',
        'screen_printing' => 'screenPrinting',
        'uv' => 'uv',
        'pasting' => 'pasting',
        'die' => 'die',
        'die_cutting' => 'dieCutting',
        'eyelet' => 'eyelet',
        'cord' => 'cord',
        'foil' => 'foil',
        'emboss' => 'emboss',
        'status' => 'status',
        'dc_number' => 'dcNumber',
        'dc_quantity' => 'dcQuantity',
        'invoice_number' => 'invoiceNumber',
        'invoice_quantity' => 'invoiceQuantity',
        'remarks' => 'remarks',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Pending', 'In Progress', 'Completed', 'On Hold'])],
            'product_type' => ['nullable', 'string', 'max:255'],
            'productType' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'sort_by' => ['nullable', Rule::in(['id', 'jobCardPerson', 'companyName', 'cardDate', 'paper', 'gsm', 'cardSize', 'tagQuantity', 'sheetQuantity', 'cuttingSize', 'lamination', 'press', 'color', 'status', 'dcNumber', 'dcQuantity', 'invoiceNumber', 'invoiceQuantity'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = JobCard::query()->with('jobCardPerson:id,name');
        if (($term = trim((string) ($filters['search'] ?? ''))) !== '') {
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('job_card_number', 'like', "%{$term}%")
                    ->orWhere('job_card_person', 'like', "%{$term}%")
                    ->orWhereHas('jobCardPerson', fn (Builder $personQuery) => $personQuery->where('name', 'like', "%{$term}%"))
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('paper', 'like', "%{$term}%");
            });
        }
        if (!empty($filters['status']))
            $query->where('status', $filters['status']);
        $productType = $filters['product_type'] ?? $filters['productType'] ?? null;
        if ($productType)
            $query->where('paper', 'like', '%' . trim($productType) . '%');
        if (!empty($filters['date_from']))
            $query->whereDate('card_date', '>=', $filters['date_from']);
        if (!empty($filters['date_to']))
            $query->whereDate('card_date', '<=', $filters['date_to']);

        $sortFields = ['id' => 'job_card_number', 'jobCardPerson' => 'job_card_person', 'companyName' => 'company_name', 'cardDate' => 'card_date', 'paper' => 'paper', 'gsm' => 'gsm', 'cardSize' => 'card_size', 'tagQuantity' => 'tag_quantity', 'sheetQuantity' => 'sheet_quantity', 'cuttingSize' => 'cutting_size', 'lamination' => 'lamination', 'press' => 'press', 'color' => 'color', 'status' => 'status', 'dcNumber' => 'dc_number', 'dcQuantity' => 'dc_quantity', 'invoiceNumber' => 'invoice_number', 'invoiceQuantity' => 'invoice_quantity'];
        $sortBy = $filters['sort_by'] ?? 'cardDate';
        $paginator = $query->select([
            'id', 'job_card_number', 'job_card_person_id', 'job_card_person', 'company_name', 'card_date', 'tag_quantity', 'status', 'dc_number', 'invoice_number',
        ])->orderBy($sortFields[$sortBy], $filters['sort_direction'] ?? 'desc')
            ->orderBy('id', 'desc')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Job cards retrieved successfully.',
            'data' => JobCardListResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function store(StoreJobCardRequest $request): JsonResponse
    {
        $card = DB::transaction(function () use ($request): JobCard {
            $card = JobCard::query()->create($this->toModelAttributes($request->validated()));
            $card->forceFill(['job_card_number' => 'VA-JC-' . $card->getKey()])->save();

            return $card->refresh();
        });

        return response()->json(['success' => true, 'message' => 'Job card created successfully.', 'data' => (new JobCardResource($card))->resolve()], 201);
    }

    public function show(JobCard $jobCard): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Job card retrieved successfully.', 'data' => (new JobCardResource($jobCard))->resolve()]);
    }

    public function update(UpdateJobCardRequest $request, JobCard $jobCard): JsonResponse
    {
        $jobCard->fill($this->toModelAttributes($request->validated()))->save();

        return response()->json(['success' => true, 'message' => 'Job card updated successfully.', 'data' => (new JobCardResource($jobCard->refresh()))->resolve()]);
    }

    public function destroy(JobCard $jobCard): JsonResponse
    {
        $jobCard->delete();

        return response()->json(['success' => true, 'message' => 'Job card deleted successfully.']);
    }

    private function toModelAttributes(array $data): array
    {
        $attributes = [];
        foreach (self::FIELD_MAP as $column => $input) {
            if (array_key_exists($input, $data))
                $attributes[$column] = $data[$input];
        }

        if (array_key_exists('jobCardPersonId', $data)) {
            $attributes['job_card_person'] = \App\Models\JobCardPerson::query()->findOrFail($data['jobCardPersonId'])->name;
        }

        return $attributes;
    }
}
