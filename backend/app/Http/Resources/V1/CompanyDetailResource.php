<?php

namespace App\Http\Resources\V1;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fiche complète d'un transporteur (administrateur plateforme).
 *
 * @mixin Company
 */
class CompanyDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...CompanyResource::make($this->resource)->toArray($request),
            'legal_name' => $this->legal_name,
            'tax_id' => $this->tax_id,
            'rccm' => $this->rccm,
            'email' => $this->email,
            'ticket_terms' => $this->ticket_terms,
            'is_active' => $this->is_active,
        ];
    }
}
