<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Verify the credentials and lock the account out after repeated failures.
     */
    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        // `once` authenticates for this single request without persisting a
        // session login — the API is stateless and tokens carry the session.
        //
        // The guard is resolved by name, never through the ambient default:
        // after any token-authenticated request the Authenticate middleware
        // re-points the process-wide default at the sanctum RequestGuard
        // (AuthManager::shouldUse), which has no `once()`. A login then
        // arriving in the same long-running worker (Octane, queue-style
        // servers, smoke scripts) would otherwise die with
        // "Method RequestGuard::once does not exist".
        $guard = auth()->guard('web');

        if (! $guard->once($this->credentials())) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = $guard->user();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        return $user;
    }

    /**
     * @return array{email: string, password: string}
     */
    public function credentials(): array
    {
        return $this->only('email', 'password');
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => RateLimiter::availableIn($this->throttleKey()),
            ]),
        ])->status(429);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
