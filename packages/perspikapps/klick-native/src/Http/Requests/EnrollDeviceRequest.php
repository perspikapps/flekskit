<?php

namespace Perspikapps\KlickNative\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnrollDeviceRequest extends FormRequest
{
    use DeviceInfoRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:8', 'max:32'],
            ...$this->deviceRules(),
        ];
    }
}
