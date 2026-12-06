<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreBookingRequest extends BookingPeriodRequest
{
    public function rules(): array
    {
        return array_merge($this->periodRules(), [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ]);
    }
}
