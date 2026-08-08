<?php

namespace Modules\SynoPkgHub\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the query parameters a Synology DSM Package Center sends
 * when requesting a catalog feed (build, arch, language, update channel).
 */
class CatalogRequest extends FormRequest
{
    /**
     * DSM sends the catalog request as a plain GET (query string) - the
     * synology package repository protocol has no method requirement, it
     * only differs by which params are present. A stray browser hit won't
     * carry these params and fails validation; redirect it home instead of
     * a raw 422.
     */
    protected $redirectRoute = 'welcome';

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'build' => ['required', 'integer'],
            'arch' => ['required', 'string'],
            'language' => ['required', 'string'],
            'package_update_channel' => ['nullable', 'string'],
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
