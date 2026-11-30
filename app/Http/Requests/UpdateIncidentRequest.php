<?php

namespace App\Http\Requests;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidentRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in([
                Incident::STATUS_OPEN,
                Incident::STATUS_INVESTIGATING,
                Incident::STATUS_RESOLVED,
            ])],
            'note' => ['sometimes', 'string', 'max:500'],
        ];
    }
}
