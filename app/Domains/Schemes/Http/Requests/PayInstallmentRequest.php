<?php

namespace App\Domains\Schemes\Http\Requests;

use App\Models\SchemeInstallment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayInstallmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * method is optional; the collect button posts none and the action records UPI, as before.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'method' => ['nullable', Rule::in(SchemeInstallment::METHODS)],
        ];
    }
}
