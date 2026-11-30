<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Forgot password, by emailed code:
 *   1. Forgot Password: email in, a 6-digit code out (PasswordResetCode).
 *   2. Enter Reset Code: the right code marks this session as verified.
 *   3. Set a New Password.
 *
 * Only a hash of each code is kept, in password_reset_tokens (one row per
 * email, replaced by every new code). Codes expire after 15 minutes and allow
 * 5 wrong tries. The email being reset and the "verified" mark live in the
 * session, never in the URL.
 *
 * The forms post with fetch() through auth-form.js like Sign In, so each
 * action answers JSON ({redirect}, or a 422 errors bag) when asked and a
 * normal redirect when not.
 */
class PasswordResetController extends Controller
{
    private const MAX_TRIES       = 5;
    private const RESEND_SECONDS  = 60;
    private const SESSION_EMAIL   = 'password_reset.email';
    private const SESSION_VERIFIED = 'password_reset.verified_at';

    // ── Step 1: Forgot Password ─────────────────────────────────────

    public function showRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendCode(Request $request)
    {
        $email = strtolower(trim($request->validate(['email' => 'required|email'])['email']));

        $request->session()->put(self::SESSION_EMAIL, $email);
        $request->session()->forget(self::SESSION_VERIFIED);

        $this->issueCode($email);

        // The same answer whether or not an account has that address, so the
        // form can't be used to find out who is signed up.
        return $this->goTo($request, route('password.code'));
    }

    // ── Step 2: Enter Reset Code ────────────────────────────────────

    public function showCodeForm(Request $request)
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (!$email) return redirect()->route('password.request');

        return view('auth.reset-code', ['email' => $email]);
    }

    public function verifyCode(Request $request)
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (!$email) return $this->goTo($request, route('password.request'));

        $code = preg_replace('/\D/', '', (string) $request->input('code'));
        if (strlen($code) !== 6) {
            return $this->refused($request, 'code', 'Enter the 6-digit code from the email.');
        }

        $row = $this->codeRow($email);
        if (!$row || Carbon::parse($row->created_at)->addMinutes(PasswordResetCode::EXPIRES_MINUTES)->isPast()) {
            return $this->refused($request, 'code', 'This code has expired. Ask for a new code.');
        }

        if (!Hash::check($code, $row->token)) {
            $tries = Cache::increment($this->triesKey($email));
            if ($tries >= self::MAX_TRIES) {
                $this->forgetCode($email);
                return $this->refused($request, 'code', 'Too many tries. Ask for a new code.');
            }
            return $this->refused($request, 'code', "That code isn't right. Check the email and try again.");
        }

        $request->session()->put(self::SESSION_VERIFIED, now()->timestamp);

        return $this->goTo($request, route('password.new'));
    }

    public function resendCode(Request $request)
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (!$email) return $this->goTo($request, route('password.request'));

        $row = $this->codeRow($email);
        if ($row && Carbon::parse($row->created_at)->addSeconds(self::RESEND_SECONDS)->isFuture()) {
            return $this->refused($request, 'code', 'Please wait a minute before asking for another code.');
        }

        $request->session()->forget(self::SESSION_VERIFIED);
        $this->issueCode($email);
        $request->session()->flash('status', 'A new code is on its way. Check your inbox and spam folder.');

        return $this->goTo($request, route('password.code'));
    }

    // ── Step 3: Set a New Password ──────────────────────────────────

    public function showNewPasswordForm(Request $request)
    {
        if (!$this->isVerified($request)) return redirect()->route('password.request');

        return view('auth.reset-password');
    }

    public function saveNewPassword(Request $request)
    {
        if (!$this->isVerified($request)) return $this->goTo($request, route('password.request'));

        // Same rule as Create an Account.
        $request->validate(['password' => 'required|string|min:8|confirmed']);

        $email = $request->session()->get(self::SESSION_EMAIL);
        $user  = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            // The 'hashed' cast on User hashes it; a new remember token signs
            // out any "remember me" sessions from before.
            $user->forceFill([
                'password'       => $request->input('password'),
                'remember_token' => Str::random(60),
            ])->save();
        }

        $this->forgetCode($email);
        $request->session()->forget([self::SESSION_EMAIL, self::SESSION_VERIFIED]);
        $request->session()->flash('status', 'Your password has been changed. Sign in with your new password.');

        return $this->goTo($request, route('login'));
    }

    // ── Helpers ─────────────────────────────────────────────────────

    /**
     * Emails a fresh code when an account uses $email; does nothing otherwise
     * (the caller answers the same either way). A new code replaces the old
     * one and starts the tries over.
     */
    private function issueCode(string $email): void
    {
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user) return;

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table($this->table())->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($code), 'created_at' => now()]
        );
        Cache::forget($this->triesKey($email));

        $user->notify(new PasswordResetCode($code));
    }

    private function codeRow(string $email): ?object
    {
        return DB::table($this->table())->where('email', $email)->first();
    }

    private function forgetCode(string $email): void
    {
        DB::table($this->table())->where('email', $email)->delete();
        Cache::forget($this->triesKey($email));
    }

    private function isVerified(Request $request): bool
    {
        $at = (int) $request->session()->get(self::SESSION_VERIFIED, 0);

        return $request->session()->has(self::SESSION_EMAIL)
            && $at > 0
            && now()->timestamp - $at <= PasswordResetCode::EXPIRES_MINUTES * 60;
    }

    private function table(): string
    {
        return config('auth.passwords.users.table', 'password_reset_tokens');
    }

    private function triesKey(string $email): string
    {
        return 'reset-code-attempts:' . sha1($email);
    }

    private function goTo(Request $request, string $url)
    {
        return $request->expectsJson()
            ? response()->json(['redirect' => $url])
            : redirect()->to($url);
    }

    private function refused(Request $request, string $field, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
        }

        return back()->withErrors([$field => $message]);
    }
}
