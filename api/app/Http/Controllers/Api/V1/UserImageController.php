<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserImageRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserImageController extends Controller
{
    /**
     * Upload a user's photo
     *
     * Multipart field `image` (jpeg, png or webp). Replaces the current photo. `me/image` is the signed-in user's own.
     */
    public function store(StoreUserImageRequest $request, MediaService $media, ?User $user = null): UserResource
    {
        $user ??= $request->user();
        $previous = $user->image;

        $user->forceFill(['image' => $media->store($request->file('image'), 'users')])->save();
        $media->delete($previous);

        return new UserResource($user->load('roles'));
    }

    /** Remove a user's photo */
    public function destroy(Request $request, MediaService $media, ?User $user = null): UserResource
    {
        $user ??= $request->user();

        if ($user->isNot($request->user())) {
            Gate::authorize('update', $user);
        }

        $media->delete($user->image);
        $user->forceFill(['image' => null])->save();

        return new UserResource($user->load('roles'));
    }
}
