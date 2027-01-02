<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreJobCardRequest;
use App\Http\Requests\Api\UpdateJobCardRequest;
use App\Http\Resources\JobCardListResource;
use App\Http\Resources\JobCardResource;
use App\Models\JobCard;
use App\Models\JobCardPerson;
use App\Services\JobCardNumberGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JobCardController extends Controller
{
    private const SUGGESTION_FIELDS = [
        'companyName' => 'company_name',
        'paper' => 'paper',
        'gsm' => 'gsm',
        'cardSize' => 'card_size',
        'sheetQuantity' => 'sheet_quantity',
        'cuttingSize' => 'cutting_size',
        'paperLabel' => 'paper_label',
        'satinLabel' => 'satin_label',
        'puPatch' => 'pu_patch',
        'tissuePaper' => 'tissue_paper',
        'inLayCard' => 'in_lay_card',
        'hangTag' => 'hang_tag',
        'thermelSticker' => 'thermel_sticker',
        'machineMan' => 'machine_man',
        'color' => 'color',
        'dcNumber' => 'dc_number',
        'invoiceNumber' => 'invoice_number',
        'poNumber' => 'po_number',
        'remarks' => 'remarks',
    ];

    private const FIELD_MAP = [
        'job_card_person' => 'jobCardPerson',
        'job_card_person_id' => 'jobCardPersonId',
        'company_name' => 'companyName',
        'card_date' => 'cardDate',
        'paper' => 'paper',
        'gsm' => 'gsm',
        'card_size' => 'cardSize',
        'tag_quantity' => 'tagQuantity',
        'label_quantity' => 'labelQuantity',
        'sheet_quantity' => 'sheetQuantity',
        'cutting_size' => 'cuttingSize',
        'cutting_size_quantity' => 'cuttingSizeQuantity',
        'paper_label' => 'paperLabel',
        'satin_label' => 'satinLabel',
        'pu_patch' => 'puPatch',
        'tissue_paper' => 'tissuePaper',
        'in_lay_card' => 'inLayCard',
        'hang_tag' => 'hangTag',
        'thermel_sticker' => 'thermelSticker',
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
        'paper_cutting' => 'paperCutting',
        'ultrasonic_cutting' => 'ultrasonicCutting',
        'leather_stamping' => 'leatherStamping',
        'eyelet' => 'eyelet',
        'cord' => 'cord',
        'foil' => 'foil',
        'emboss' => 'emboss',
        'status' => 'status',
        'dc_number' => 'dcNumber',
        'dc_quantity' => 'dcQuantity',
        'invoice_number' => 'invoiceNumber',
        'invoice_quantity' => 'invoiceQuantity',
        'po_number' => 'poNumber',
        'po_quantity' => 'poQuantity',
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
            'sort_by' => ['nullable', Rule::in(['id', 'jobCardPerson', 'companyName', 'issuerCompanyName', 'cardDate', 'paper', 'gsm', 'cardSize', 'tagQuantity', 'sheetQuantity', 'cuttingSize', 'lamination', 'press', 'color', 'status', 'dcNumber', 'dcQuantity', 'invoiceNumber', 'invoiceQuantity', 'poNumber', 'poQuantity'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $this->applyFilters(JobCard::query()->with('jobCardPerson:id,name'), $filters);

        $sortFields = ['id' => 'job_card_number', 'jobCardPerson' => 'job_card_person', 'companyName' => 'company_name', 'issuerCompanyName' => 'issuer_company_name', 'cardDate' => 'card_date', 'paper' => 'paper', 'gsm' => 'gsm', 'cardSize' => 'card_size', 'tagQuantity' => 'tag_quantity', 'sheetQuantity' => 'sheet_quantity', 'cuttingSize' => 'cutting_size', 'lamination' => 'lamination', 'press' => 'press', 'color' => 'color', 'status' => 'status', 'dcNumber' => 'dc_number', 'dcQuantity' => 'dc_quantity', 'invoiceNumber' => 'invoice_number', 'invoiceQuantity' => 'invoice_quantity', 'poNumber' => 'po_number', 'poQuantity' => 'po_quantity'];
        $sortBy = $filters['sort_by'] ?? 'cardDate';
        $paginator = $query->select([
            'id', 'job_card_number', 'job_card_person_id', 'job_card_person', 'company_name', 'issuer_company_name', 'issuer_company_code', 'card_date', 'tag_quantity', 'status', 'dc_number', 'invoice_number', 'po_number', 'po_quantity',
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

    public function selectionIds(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Pending', 'In Progress', 'Completed', 'On Hold'])],
            'product_type' => ['nullable', 'string', 'max:255'],
            'productType' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $ids = $this->applyFilters(JobCard::query(), $filters)
            ->orderBy('id')
            ->pluck('job_card_number')
            ->values();

        return response()->json(['success' => true, 'data' => $ids]);
    }

    public function bulkDetails(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string', 'max:255', 'distinct'],
        ]);
        $requestedIds = $filters['ids'];
        $cards = JobCard::query()
            ->with('jobCardPerson:id,name')
            ->whereIn('job_card_number', $requestedIds)
            ->get()
            ->keyBy('job_card_number');
        if ($cards->count() !== count($requestedIds)) {
            return response()->json(['success' => false, 'message' => 'One or more selected Job Cards are no longer available. Refresh the list and select them again.'], 404);
        }
        $orderedCards = collect($requestedIds)->map(fn (string $id): JobCard => $cards->get($id));

        return response()->json([
            'success' => true,
            'message' => 'Selected Job Cards retrieved successfully.',
            'data' => JobCardResource::collection($orderedCards)->resolve(),
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'field' => ['required', 'string', Rule::in(array_keys(self::SUGGESTION_FIELDS))],
            'search' => ['required', 'string', 'min:1', 'max:100'],
        ]);
        $column = self::SUGGESTION_FIELDS[$filters['field']];
        $search = trim($filters['search']);
        if ($search === '') {
            return response()->json(['success' => true, 'data' => []]);
        }

        $suggestions = DB::table('job_cards')
            ->whereNotNull($column)
            ->whereRaw("TRIM({$column}) <> ''")
            ->whereRaw("LOWER(TRIM({$column})) LIKE ?", ['%'.mb_strtolower($search).'%'])
            ->selectRaw("TRIM(MAX({$column})) as value, COUNT(*) as frequency, MAX(id) as last_used_id")
            ->groupByRaw("LOWER(TRIM({$column}))")
            ->orderByRaw("CASE WHEN LOWER(TRIM({$column})) LIKE ? THEN 0 ELSE 1 END", [mb_strtolower($search).'%'])
            ->orderByDesc('frequency')
            ->orderByDesc('last_used_id')
            ->limit(10)
            ->get()
            ->pluck('value')
            ->values();

        return response()->json(['success' => true, 'data' => $suggestions]);
    }

    public function store(StoreJobCardRequest $request, JobCardNumberGenerator $numberGenerator): JsonResponse
    {
        $data = $request->validated();
        $companyCode = $data['issuerCompanyCode'] ?? 'VA';
        $card = DB::transaction(function () use ($data, $companyCode, $numberGenerator): JobCard {
            $card = new JobCard;
            $card->fill($this->toModelAttributes($data));
            $card->forceFill([
                'job_card_number' => $numberGenerator->nextNumber($companyCode),
                'issuer_company_name' => $numberGenerator->companyName($companyCode),
                'issuer_company_code' => $companyCode,
            ])->save();

            return $card->refresh();
        }, attempts: 5);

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

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (($term = trim((string) ($filters['search'] ?? ''))) !== '') {
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('job_card_number', 'like', "%{$term}%")
                    ->orWhere('job_card_person', 'like', "%{$term}%")
                    ->orWhereHas('jobCardPerson', fn (Builder $personQuery) => $personQuery->where('name', 'like', "%{$term}%"))
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('issuer_company_name', 'like', "%{$term}%")
                    ->orWhere('po_number', 'like', "%{$term}%")
                    ->orWhere('paper', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $productType = $filters['product_type'] ?? $filters['productType'] ?? null;
        if ($productType) {
            $query->where('paper', 'like', '%'.trim($productType).'%');
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('card_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('card_date', '<=', $filters['date_to']);
        }

        return $query;
    }

    private function toModelAttributes(array $data): array
    {
        $attributes = [];
        foreach (self::FIELD_MAP as $column => $input) {
            if (array_key_exists($input, $data)) {
                $attributes[$column] = $data[$input];
            }
        }

        if (array_key_exists('jobCardPersonId', $data)) {
            $attributes['job_card_person'] = JobCardPerson::query()->findOrFail($data['jobCardPersonId'])->name;
        }

        return $attributes;
    }
}
