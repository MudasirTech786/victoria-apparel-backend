<?php

namespace App\Http\Requests\Api;

class UpdateJobCardPersonRequest extends StoreJobCardPersonRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['name'][0] = 'sometimes';

        return $rules;
    }
}
