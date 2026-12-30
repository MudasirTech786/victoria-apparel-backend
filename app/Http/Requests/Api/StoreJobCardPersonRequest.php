<?php

namespace App\Http\Requests\Api;

use App\Models\JobCardPerson;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreJobCardPersonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $person = $this->route('jobCardPerson');
            $status = $this->input('status', $person instanceof JobCardPerson ? $person->status : 'active');
            $name = $this->input('name', $person instanceof JobCardPerson ? $person->name : null);
            if ($status !== 'active' || ! is_string($name) || trim($name) === '') {
                return;
            }

            $query = JobCardPerson::query()->where('status', 'active')
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))]);
            if ($person instanceof JobCardPerson) {
                $query->whereKeyNot($person->getKey());
            }
            if ($query->exists()) {
                $validator->errors()->add('name', 'An active person with this name already exists.');
            }
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}
