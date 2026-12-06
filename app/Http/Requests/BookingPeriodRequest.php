<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class BookingPeriodRequest extends FormRequest
{
    private const OPENS_AT = '09:00';

    private const CLOSES_AT = '20:00';

    public function authorize(): bool
    {
        return true;
    }

    protected function periodRules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time_from' => ['required', 'date_format:H:i'],
            'time_to' => ['required', 'date_format:H:i'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (['date', 'time_from', 'time_to'] as $field) {
                    if ($validator->errors()->has($field) || ! $this->filled($field)) {
                        return;
                    }
                }

                $startsAt = $this->startsAt();
                $endsAt = $this->endsAt();

                if ($endsAt->lessThanOrEqualTo($startsAt)) {
                    $validator->errors()->add('time_to', 'The end time must be after the start time.');

                    return;
                }

                if ($endsAt->getTimestamp() - $startsAt->getTimestamp() < 15 * 60) {
                    $validator->errors()->add('time_to', 'The booking period must be at least 15 minutes.');
                }

                if ($this->input('time_from') < self::OPENS_AT) {
                    $validator->errors()->add('time_from', 'The start time must be at or after 09:00.');
                }

                if ($this->input('time_to') > self::CLOSES_AT) {
                    $validator->errors()->add('time_to', 'The end time must be at or before 20:00.');
                }
            },
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $this->input('date') . ' ' . $this->input('time_from'),
            config('app.timezone'),
        );
    }

    public function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $this->input('date') . ' ' . $this->input('time_to'),
            config('app.timezone'),
        );
    }
}
