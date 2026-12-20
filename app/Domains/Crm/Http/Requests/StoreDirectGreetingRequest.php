<?php

namespace App\Domains\Crm\Http\Requests;

use App\Models\MarketingCampaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDirectGreetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'occasion' => ['required', Rule::in(MarketingCampaign::OCCASIONS)],
            'channel' => ['required', Rule::in(MarketingCampaign::CHANNELS)],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }
}
