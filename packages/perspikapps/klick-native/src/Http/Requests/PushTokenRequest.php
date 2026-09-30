<?php

namespace Perspikapps\KlickNative\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PushTokenRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['token' => ['present', 'nullable', 'string', 'max:4096']];
    }
}
