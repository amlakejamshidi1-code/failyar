<?php

namespace App\Http\Requests;

use App\Models\FollowUp;

class UpdateFollowUpRequest extends StoreFollowUpRequest
{
    public function authorize(): bool
    {
        $followUp = $this->route('follow_up');

        return $followUp instanceof FollowUp
            && $this->user()?->can('update', $followUp) === true;
    }
}
