<?php

namespace App\Http\Requests;

use App\Rules\PublicHttpUrl;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMonitoredEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'url' => ['sometimes', 'string', 'max:2048', 'url:http,https', new PublicHttpUrl],
            'method' => ['sometimes', 'string', 'in:GET'],
            'check_interval' => ['sometimes', 'integer', 'min:60', 'max:3600'],
            'timeout_seconds' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'expected_status' => ['sometimes', 'integer', 'min:100', 'max:599'],
            'failure_threshold' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'latency_threshold_ms' => ['sometimes', 'integer', 'min:100', 'max:30000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
