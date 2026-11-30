<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AdminProductResource extends ProductResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}
