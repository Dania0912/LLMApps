<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'system_prompt' => 'required|string|max:5000',
            'default_model' => 'nullable|string|max:100',
            'temperature' => 'required|numeric|between:0,2',
            'top_p' => 'required|numeric|between:0,1',
            'num_ctx' => 'required|integer|min:512|max:32768',
            'max_tokens' => 'nullable|integer|min:1',
            'is_default' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'name.max' => 'Name must not exceed 100 characters.',
            'system_prompt.required' => 'System prompt is required.',
            'system_prompt.max' => 'System prompt must not exceed 5000 characters.',
            'temperature.required' => 'Temperature is required.',
            'temperature.numeric' => 'Temperature must be a number.',
            'temperature.between' => 'Temperature must be between 0 and 2.',
            'top_p.required' => 'Top p is required.',
            'top_p.numeric' => 'Top p must be a number.',
            'top_p.between' => 'Top p must be between 0 and 1.',
            'num_ctx.required' => 'Number of context tokens is required.',
            'num_ctx.integer' => 'Number of context tokens must be an integer.',
            'num_ctx.min' => 'Number of context tokens must be at least 512.',
            'num_ctx.max' => 'Number of context tokens must not exceed 32768.',
            'max_tokens.integer' => 'Max tokens must be an integer.',
            'max_tokens.min' => 'Max tokens must be at least 1.',
        ];
    }
}
