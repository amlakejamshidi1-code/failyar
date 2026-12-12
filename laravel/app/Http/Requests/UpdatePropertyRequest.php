<?php

namespace App\Http\Requests;

use App\Models\Property;

class UpdatePropertyRequest extends StorePropertyRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof Property
            && $this->user()?->can('update', $property) === true;
    }
}
