<?php

namespace Perspikapps\KlickNative\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefreshDeviceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['refresh_token' => ['required', 'string', 'size:64']];
    }
}
