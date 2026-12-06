<?php

namespace App\Http\Requests;

class AvailabilityRequest extends BookingPeriodRequest
{
    public function rules(): array
    {
        return array_merge($this->periodRules(), [
            'max_capacity' => ['required', 'integer', 'min:1'],
        ]);
    }
}
