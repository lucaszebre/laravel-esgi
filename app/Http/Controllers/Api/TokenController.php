<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Sanctum personal access tokens: log in = create a token, log out = delete it. */
class TokenController extends Controller
{
    /** POST /api/tokens {email, password, device_name?} */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        // Same check as the web login, without starting a session. The guard takes the same
        // time whether or not the email exists, so response times don't reveal accounts.
        $guard = Auth::guard('web');

        if (! $guard->validate($request->only('email', 'password'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]); // 422
        }

        $user = $guard->getLastAttempted();

        $token = $user->createToken($credentials['device_name'] ?? 'api');

        return response()->json([
            'token' => $token->plainTextToken, // send as "Authorization: Bearer <token>"
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    /** DELETE /api/tokens: revoke the token used for this request. */
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
