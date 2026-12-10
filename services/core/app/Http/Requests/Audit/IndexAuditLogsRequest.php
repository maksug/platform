<?php

namespace App\Http\Requests\Audit;

use App\Models\AuditLog;
use App\Support\Audit\AuditAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAuditLogsRequest extends FormRequest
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
            'causer_id' => ['nullable', 'integer', 'min:1'],
            'subject' => ['nullable', 'string', Rule::in(array_keys(AuditLog::SUBJECT_TYPES))],
            'subject_id' => ['nullable', 'integer', 'min:1', 'required_with:subject'],
            'action' => ['nullable', 'string', Rule::enum(AuditAction::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
