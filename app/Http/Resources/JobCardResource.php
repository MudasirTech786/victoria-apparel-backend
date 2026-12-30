<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->job_card_number,
            'jobCardPersonId' => $this->job_card_person_id,
            'jobCardPerson' => $this->jobCardPerson?->name ?? $this->job_card_person ?? '',
            'jobCardPersonStatus' => $this->jobCardPerson?->status,
            'companyName' => $this->company_name ?? '',
            'cardDate' => $this->card_date?->format('Y-m-d'),
            'paper' => $this->paper,
            'gsm' => $this->gsm ?? '',
            'cardSize' => $this->card_size,
            'tagQuantity' => $this->tag_quantity,
            'sheetQuantity' => $this->sheet_quantity,
            'cuttingSize' => $this->cutting_size ?? '',
            'lamination' => $this->lamination ?? '',
            'machineMan' => $this->machine_man ?? '',
            'press' => $this->press ?? '',
            'color' => $this->color ?? '',
            'varnish' => $this->varnish,
            'screenPrinting' => $this->screen_printing,
            'uv' => $this->uv,
            'pasting' => $this->pasting,
            'die' => $this->die,
            'dieCutting' => $this->die_cutting,
            'eyelet' => $this->eyelet,
            'cord' => $this->cord,
            'foil' => $this->foil,
            'emboss' => $this->emboss,
            'status' => $this->status,
            'dcNumber' => $this->dc_number ?? '',
            'dcQuantity' => $this->dc_quantity,
            'invoiceNumber' => $this->invoice_number ?? '',
            'invoiceQuantity' => $this->invoice_quantity,
            'remarks' => $this->remarks ?? '',
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
