<?php

declare(strict_types=1);

namespace App\Reservation\Http\Request;

use App\Reservation\Dto\CreateBookingData;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function toCreateBookingData(): CreateBookingData
    {
        $validated = $this->validated();

        return CreateBookingData::fromValidatedApiPayload($validated);
    }

    public function rules(): array
    {
        return [
            'resource_id' => ['required', 'string', 'uuid', 'exists:resources,id'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'customer_name' => ['required', 'string', 'max:255'],
        ];
    }
}
