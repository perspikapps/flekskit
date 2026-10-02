<?php

namespace Perspikapps\KlickNative\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginDeviceRequest extends FormRequest
{
    use DeviceInfoRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required_without:challenge_id', 'nullable', 'string', 'email', 'max:255'],
            'password' => ['required_without:challenge_id', 'nullable', 'string', 'max:255'],
            'challenge_id' => ['nullable', 'string', 'size:40'],
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
            'team_id' => ['nullable', 'integer'],
            ...$this->deviceRules(),
        ];
    }
}
