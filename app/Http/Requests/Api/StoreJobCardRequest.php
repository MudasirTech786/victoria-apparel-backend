<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\JobCard;

class StoreJobCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'id' => ['prohibited'],
            'jobCardNumber' => ['prohibited'],
            'jobCardPersonId' => ['required', 'integer', Rule::exists('job_card_persons', 'id')->where(function ($query): void {
                $query->whereNull('deleted_at');
                $query->where(function ($query): void {
                    $query->where('status', 'active');
                    $jobCard = $this->route('jobCard');
                    if ($jobCard instanceof JobCard && $jobCard->job_card_person_id !== null) {
                        $query->orWhere('id', $jobCard->job_card_person_id);
                    }
                });
            })],
            'jobCardPerson' => ['sometimes', 'nullable', 'string', 'max:255'],
            'companyName' => ['nullable', 'string', 'max:255'],
            'cardDate' => ['required', 'date_format:Y-m-d'],
            'paper' => ['required', 'string', 'max:255'],
            'gsm' => ['nullable', 'string', 'max:32'],
            'cardSize' => ['required', 'string', 'max:100'],
            'tagQuantity' => ['sometimes', 'integer', 'min:0'],
            'sheetQuantity' => ['required', 'integer', 'min:1'],
            'cuttingSize' => ['nullable', 'string', 'max:100'],
            'lamination' => ['nullable', Rule::in(['Matt', 'Gloss', 'None'])],
            'machineMan' => ['nullable', 'string', 'max:255'],
            'press' => ['nullable', Rule::in(['Solna', 'Rota', 'GTO', 'GTO-52'])],
            'color' => ['nullable', 'string', 'max:255'],
            ...$this->operationRules(),
            'status' => ['sometimes', Rule::in(['Pending', 'In Progress', 'Completed', 'On Hold'])],
            'dcNumber' => ['nullable', 'string', 'max:255'],
            'dcQuantity' => ['sometimes', 'integer', 'min:0'],
            'invoiceNumber' => ['nullable', 'string', 'max:255'],
            'invoiceQuantity' => ['sometimes', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function operationRules(): array
    {
        return collect(['varnish', 'screenPrinting', 'uv', 'pasting', 'die', 'dieCutting', 'eyelet', 'cord', 'foil', 'emboss'])
            ->mapWithKeys(fn (string $field): array => [$field => ['sometimes', 'boolean']])
            ->all();
    }
}
