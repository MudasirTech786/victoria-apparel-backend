<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'jobCardPerson' => ['nullable', 'string', 'max:255'],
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
        ];
    }

    private function operationRules(): array
    {
        return collect(['varnish', 'screenPrinting', 'uv', 'pasting', 'die', 'dieCutting', 'eyelet', 'cord', 'foil', 'emboss'])
            ->mapWithKeys(fn (string $field): array => [$field => ['sometimes', 'boolean']])
            ->all();
    }
}
