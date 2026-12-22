<?php

namespace App\Http\Requests\Api\V1;

use App\Services\MediaService;
use Illuminate\Foundation\Http\FormRequest;

/** Photo of a user: `users/{user}/image` needs the right to edit that user; `me/image` is always the signed-in user's own. */
class StoreUserImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target === null ? $this->user() !== null : ($this->user()?->can('update', $target) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['image' => ['required', ...MediaService::imageRules()]];
    }
}
