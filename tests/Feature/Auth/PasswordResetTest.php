<?php
namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Forgot password by emailed 6-digit code: email → code → new password.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['email' => 'ana@example.com', 'password' => 'old-password-1']);
    }

    /** Asks for a code and returns the one that was emailed. */
    private function requestCode(string $email = 'ana@example.com'): ?string
    {
        Notification::fake();
        $this->postJson(route('password.email'), ['email' => $email])
            ->assertOk()->assertJson(['redirect' => route('password.code')]);

        $code = null;
        Notification::assertSentTimes(PasswordResetCode::class, $email === 'ana@example.com' ? 1 : 0);
        if ($email === 'ana@example.com') {
            Notification::assertSentTo(User::where('email', $email)->sole(), PasswordResetCode::class,
                function (PasswordResetCode $n) use (&$code) { $code = $n->code; return true; });
        }

        return $code;
    }

    private function verify(string $code)
    {
        return $this->postJson(route('password.code.verify'), ['code' => $code]);
    }

    private function wrong(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    public function test_sign_in_has_the_link_under_the_password_field(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/id="password".*?<div class="auth-forgot">\s*<a href="' . preg_quote(route('password.request'), '/') . '">Forgot password\?<\/a>.*?type="submit"/s',
            $html
        );
    }

    public function test_the_forgot_page_asks_for_an_email(): void
    {
        $this->get(route('password.request'))->assertOk()
            ->assertSee('<h1 class="auth-title">Forgot Password</h1>', false)
            ->assertSee('Send Code');
    }

    public function test_a_six_digit_code_is_emailed_and_only_its_hash_is_kept(): void
    {
        $this->user();
        $code = $this->requestCode();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $stored = DB::table('password_reset_tokens')->where('email', 'ana@example.com')->value('token');
        $this->assertNotSame($code, $stored);
        $this->assertTrue(Hash::check($code, $stored));

        $mail = (new PasswordResetCode($code))->toMail($this->user ?? User::first());
        $this->assertSame('Your Budgetra password reset code', $mail->subject);
        $this->assertStringContainsString($code, implode(' ', array_map('strval', $mail->introLines)));
    }

    public function test_an_unknown_address_gets_the_same_answer_and_no_email(): void
    {
        $this->requestCode('nobody@example.com');

        $this->get(route('password.code'))->assertOk()
            ->assertSee('Enter Reset Code')->assertSee('nobody@example.com');
        $this->verify('123456')->assertStatus(422);
    }

    public function test_the_code_page_needs_an_email_first(): void
    {
        $this->get(route('password.code'))->assertRedirect(route('password.request'));
    }

    public function test_the_right_code_opens_the_new_password_step(): void
    {
        $this->user();
        $code = $this->requestCode();

        $this->get(route('password.new'))->assertRedirect(route('password.request'));

        $this->verify($code)->assertOk()->assertJson(['redirect' => route('password.new')]);
        $this->get(route('password.new'))->assertOk()->assertSee('Set a New Password');
    }

    public function test_a_wrong_code_is_refused_and_five_wrong_tries_kill_it(): void
    {
        $this->user();
        $code = $this->requestCode();

        for ($i = 1; $i <= 4; $i++) {
            $this->verify($this->wrong($code))->assertStatus(422)
                ->assertJsonPath('errors.code.0', "That code isn't right. Check the email and try again.");
        }
        $this->verify($this->wrong($code))->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'Too many tries. Ask for a new code.');

        // Even the right one is dead now.
        $this->verify($code)->assertStatus(422);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_a_code_expires_after_15_minutes(): void
    {
        $this->user();
        $code = $this->requestCode();

        $this->travel(16)->minutes();

        $this->verify($code)->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'This code has expired. Ask for a new code.');
    }

    public function test_resend_waits_a_minute_then_replaces_the_code(): void
    {
        $this->user();
        $first = $this->requestCode();

        $this->postJson(route('password.code.resend'))->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'Please wait a minute before asking for another code.');

        $this->travel(61)->seconds();
        Notification::fake();
        $this->postJson(route('password.code.resend'))->assertOk()->assertJson(['redirect' => route('password.code')]);

        $second = null;
        Notification::assertSentTo(User::first(), PasswordResetCode::class,
            function (PasswordResetCode $n) use (&$second) { $second = $n->code; return true; });

        if ($first !== $second) $this->verify($first)->assertStatus(422);
        $this->verify($second)->assertOk();
    }

    public function test_the_new_password_works_and_the_old_one_does_not(): void
    {
        $user = $this->user();
        $this->verify($this->requestCode())->assertOk();

        $this->postJson(route('password.new.save'), [
            'password' => 'new-password-2', 'password_confirmation' => 'new-password-2',
        ])->assertOk()->assertJson(['redirect' => route('login')]);

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-2', $user->password));
        $this->assertFalse(Hash::check('old-password-1', $user->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        $this->get(route('login'))->assertSee('Your password has been changed');

        // The finished reset can't be replayed.
        $this->get(route('password.new'))->assertRedirect(route('password.request'));
    }

    public function test_the_new_password_follows_the_sign_up_rules(): void
    {
        $this->user();
        $this->verify($this->requestCode())->assertOk();

        $this->postJson(route('password.new.save'), [
            'password' => 'short', 'password_confirmation' => 'different',
        ])->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_the_code_page_has_six_boxes(): void
    {
        $this->user();
        $this->requestCode();

        $html = $this->get(route('password.code'))->getContent();
        $this->assertSame(6, substr_count($html, 'class="code-box"'));
        $this->assertStringContainsString('autocomplete=one-time-code', $html);
    }

    public function test_signed_in_travelers_are_sent_away_from_these_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.request'))->assertRedirect();
    }
}
