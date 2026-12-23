<?php
namespace App\Services;

use App\Models\User;
use App\Notifications\VerificationCodeNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/** كود تفعيل من 6 أرقام: صالح لمدة محددة ولعدد محاولات محدود */
class EmailVerificationService
{
    public const MINUTES  = 15;
    public const ATTEMPTS = 5;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($user), Hash::make($code), now()->addMinutes(self::MINUTES));
        Cache::put($this->key($user, 'tries'), 0, now()->addMinutes(self::MINUTES));
        $user->notify(new VerificationCodeNotification($code, self::MINUTES));
    }

    public function verify(User $user, string $code): bool
    {
        $hash = Cache::get($this->key($user));
        if (!$hash || Cache::increment($this->key($user, 'tries')) > self::ATTEMPTS || !Hash::check($code, $hash)) {
            return false;
        }
        Cache::forget($this->key($user));
        $user->forceFill(['email_verified_at' => now()])->save();
        return true;
    }

    private function key(User $user, string $suffix = 'code'): string
    {
        return "email-verification:{$user->id}:{$suffix}";
    }
}
