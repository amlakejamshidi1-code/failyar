<?php

namespace App\Http\Requests;

use App\Models\Demand;

class UpdateDemandRequest extends StoreDemandRequest
{
    public function authorize(): bool
    {
        $demand = $this->route('demand');

        return $demand instanceof Demand
            && $this->user()?->can('update', $demand) === true;
    }
}
