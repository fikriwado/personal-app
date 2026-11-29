<?php

namespace App\Http\Requests\WhatsApp;

use App\Enums\WhatsAppLabelColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLabelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('whatsapp_labels', 'name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('label')),
            ],
            'color' => ['required', Rule::enum(WhatsAppLabelColor::class)],
        ];
    }
}
