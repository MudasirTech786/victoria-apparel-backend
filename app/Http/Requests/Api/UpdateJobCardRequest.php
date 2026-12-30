<?php

namespace App\Http\Requests\Api;

class UpdateJobCardRequest extends StoreJobCardRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        foreach (['jobCardPersonId', 'cardDate', 'paper', 'cardSize', 'sheetQuantity'] as $requiredField) {
            $rules[$requiredField][0] = 'sometimes';
        }

        return $rules;
    }
}
