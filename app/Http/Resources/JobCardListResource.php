<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobCardListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->job_card_number,
            'jobCardPersonId' => $this->job_card_person_id,
            'jobCardPerson' => $this->jobCardPerson?->name ?? $this->job_card_person ?? '',
            'companyName' => $this->company_name ?? '',
            'cardDate' => $this->card_date?->format('Y-m-d'),
            'tagQuantity' => $this->tag_quantity,
            'status' => $this->status,
            'dcNumber' => $this->dc_number ?? '',
            'invoiceNumber' => $this->invoice_number ?? '',
        ];
    }
}
