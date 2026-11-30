<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMoodleConnectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->institution_id !== null;
    }

    public function rules(): array
    {
        $institutionId = $this->user()?->institution_id;

        $connection = $this->route('moodle_connection')
            ?? $this->route('moodleConnection');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('moodle_connections', 'name')
                    ->where(fn ($query) => $query->where('institution_id', $institutionId))
                    ->ignore($connection?->id),
            ],
            'host' => ['required', 'url', 'max:255'],
            'token' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre de conexión',
            'host' => 'host de Moodle',
            'token' => 'token de Moodle',
        ];
    }
}