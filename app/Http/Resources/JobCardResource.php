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
            'issuerCompanyName' => $this->issuer_company_name ?? 'Victoria Apparel',
            'issuerCompanyCode' => $this->issuer_company_code ?? 'VA',
            'cardDate' => $this->card_date?->format('Y-m-d'),
            'paper' => $this->paper,
            'gsm' => $this->gsm ?? '',
            'cardSize' => $this->card_size,
            'tagQuantity' => $this->tag_quantity,
            'labelQuantity' => $this->label_quantity ?? 0,
            'sheetQuantity' => $this->sheet_quantity,
            'cuttingSize' => $this->cutting_size ?? '',
            'cuttingSizeQuantity' => $this->cutting_size_quantity ?? 0,
            'paperLabel' => $this->paper_label ?? '',
            'satinLabel' => $this->satin_label ?? '',
            'puPatch' => $this->pu_patch ?? '',
            'tissuePaper' => $this->tissue_paper ?? '',
            'inLayCard' => $this->in_lay_card ?? '',
            'hangTag' => $this->hang_tag ?? '',
            'thermelSticker' => $this->thermel_sticker ?? '',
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
            'paperCutting' => $this->paper_cutting ?? false,
            'ultrasonicCutting' => $this->ultrasonic_cutting ?? false,
            'leatherStamping' => $this->leather_stamping ?? false,
            'eyelet' => $this->eyelet,
            'cord' => $this->cord,
            'foil' => $this->foil,
            'emboss' => $this->emboss,
            'status' => $this->status,
            'dcNumber' => $this->dc_number ?? '',
            'dcQuantity' => $this->dc_quantity,
            'invoiceNumber' => $this->invoice_number ?? '',
            'invoiceQuantity' => $this->invoice_quantity,
            'poNumber' => $this->po_number ?? '',
            'poQuantity' => $this->po_quantity,
            'remarks' => $this->remarks ?? '',
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
