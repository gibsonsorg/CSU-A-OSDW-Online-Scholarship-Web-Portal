<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;
use App\Mail\EmailVerificationCodeMail;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Config::set('registration.email_verification_enabled', true);
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'student_id' => '23-11941',
            'email' => 'test.user@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'test.user@example.com',
            'email_verified_at' => null,
            'account_status' => 'pending',
        ]);
        $response->assertRedirect(route('verification.code'));
        Mail::assertQueued(EmailVerificationCodeMail::class);
    }

    public function test_registration_can_temporarily_skip_email_verification(): void
    {
        Config::set('registration.email_verification_enabled', false);
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Temporary User',
            'student_id' => '23-11942',
            'email' => 'temporary.user@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email' => 'temporary.user@example.com',
            'account_status' => 'approved',
        ]);
        $user = User::where('email', 'temporary.user@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->email_verification_code_hash);
        $this->assertNull($user->email_verification_expires_at);
        Mail::assertNothingQueued();

        $loginResponse = $this->post('/login', [
            'login_identifier' => 'temporary.user@example.com',
            'password' => 'StrongP@ssword9',
        ]);

        $loginResponse->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_requires_a_strong_password(): void
    {
        $response = $this->post('/register', [
            'email' => 'weak.password@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', ['email' => 'weak.password@example.com']);
    }

    public function test_registration_validation_is_preserved(): void
    {
        $response = $this->post('/register', [
            'email' => 'not-an-email',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseMissing('users', ['email' => 'not-an-email']);
    }

    public function test_registration_requires_full_name_and_student_id(): void
    {
        $response = $this->post('/register', [
            'name' => ' ',
            'student_id' => '   ',
            'email' => 'missing.identity@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $response->assertSessionHasErrors(['name', 'student_id']);
        $this->assertDatabaseMissing('users', ['email' => 'missing.identity@example.com']);
    }

    public function test_duplicate_student_id_is_rejected_for_unrelated_accounts(): void
    {
        User::factory()->approved()->create([
            'email' => 'existing.student@example.com',
            'student_id' => '23-11941',
            'name' => 'Existing Student',
        ]);

        $response = $this->post('/register', [
            'name' => 'Different Student',
            'student_id' => '23-11941',
            'email' => 'different.student@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $response->assertSessionHasErrors(['student_id']);
        $this->assertDatabaseMissing('users', ['email' => 'different.student@example.com']);
    }

    public function test_rejected_student_id_can_be_reused_for_a_retry(): void
    {
        $user = User::factory()->create([
            'email' => 'retry.student@example.com',
            'name' => 'Retry Student',
            'student_id' => '23-11980',
            'account_status' => 'rejected',
            'rejection_reason' => 'Incomplete requirements',
            'registered_attempt' => 1,
        ]);

        $response = $this->post('/register', [
            'name' => 'Retry Student',
            'student_id' => '23-11980',
            'email' => 'retry.student@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $response->assertRedirect(route('verification.code'));
        $this->assertSame('23-11980', $user->fresh()->student_id);
        $this->assertSame('Retry Student', $user->fresh()->name);
    }

    public function test_approved_duplicate_registration_is_rejected(): void
    {
        User::factory()->approved()->create([
            'email' => 'approved.user@example.com',
            'email_verified_at' => now(),
        ]);

        $response = $this->post('/register', [
            'name' => 'Approved User',
            'student_id' => '23-11943',
            'email' => 'approved.user@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'approved');
    }

    public function test_verification_code_activates_the_account(): void
    {
        Config::set('registration.email_verification_enabled', true);
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'student_id' => '23-11941',
            'email' => 'test.user@example.com',
            'password' => 'StrongP@ssword9',
            'password_confirmation' => 'StrongP@ssword9',
        ]);

        $mail = Mail::queued(EmailVerificationCodeMail::class)->first();
        $user = User::where('email', 'test.user@example.com')->firstOrFail();
        $this->get('/verify-code')->assertOk();

        $response = $this->withSession([
            'verification_user_id' => $user->id,
            'verification_email' => $user->email,
        ])->post('/verify-code', ['verification_code' => $mail->code]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'email' => 'test.user@example.com',
            'account_status' => 'approved',
        ]);
    }

    public function test_verification_accepts_the_exact_code_and_preserves_a_leading_zero(): void
    {
        $user = User::create([
            'name' => null,
            'student_id' => null,
            'email' => 'otp@example.com',
            'password' => Hash::make('password'),
            'role' => 1,
            'account_status' => 'pending',
            'registered_attempt' => 1,
            'email_verification_code_hash' => Hash::make('012345'),
            'email_verification_expires_at' => now()->addMinutes(10),
            'email_verification_attempts' => 0,
        ]);

        $response = $this->withSession(['verification_user_id' => $user->id, 'verification_email' => $user->email])
            ->post('/verify-code', ['verification_code' => '012345']);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_student_sidebar_displays_full_email_without_avatar(): void
    {
        $user = User::factory()->approved()->create([
            'name' => 'Jade Deleon Unciano Jr',
            'student_id' => '23-32321',
            'email' => 'jebsonsab@gmail.com',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['section' => 'acad']));

        $response->assertOk();
        $response->assertSee('Student ID:');
        $response->assertSee('23-32321');
        $response->assertSee('Jade Deleon Unciano Jr');
        $response->assertSee('jebsonsab@gmail.com');
        $response->assertDontSee('student-sidebar-avatar');
    }

    public function test_verification_accepts_the_code_reported_in_email(): void
    {
        $user = User::create([
            'name' => null,
            'student_id' => null,
            'email' => 'otp-reported@example.com',
            'password' => Hash::make('password'),
            'role' => 1,
            'account_status' => 'pending',
            'registered_attempt' => 1,
            'email_verification_code_hash' => Hash::make('483921'),
            'email_verification_expires_at' => now()->addMinutes(10),
            'email_verification_attempts' => 0,
        ]);

        $response = $this->withSession(['verification_user_id' => $user->id, 'verification_email' => $user->email])
            ->post(route('verification.submit'), ['verification_code' => '483921']);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('approved', $user->fresh()->account_status);
    }

    public function test_incorrect_and_expired_codes_are_rejected(): void
    {
        $user = User::create([
            'name' => null,
            'student_id' => null,
            'email' => 'otp-errors@example.com',
            'password' => Hash::make('password'),
            'role' => 1,
            'account_status' => 'pending',
            'registered_attempt' => 1,
            'email_verification_code_hash' => Hash::make('232881'),
            'email_verification_expires_at' => now()->addMinutes(10),
            'email_verification_attempts' => 0,
        ]);

        $response = $this->withSession(['verification_user_id' => $user->id, 'verification_email' => $user->email])
            ->post('/verify-code', ['verification_code' => '232882']);

        $response->assertSessionHas('error', 'verification_incorrect');
        $this->assertSame('pending', $user->fresh()->account_status);

        $user->update(['email_verification_expires_at' => Carbon::now()->subMinute()]);
        $response = $this->withSession(['verification_user_id' => $user->id, 'verification_email' => $user->email])
            ->post('/verify-code', ['verification_code' => '232881']);

        $response->assertSessionHas('error', 'verification_expired');
    }

    public function test_resending_code_replaces_the_previous_code(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => null,
            'student_id' => null,
            'email' => 'otp-resend@example.com',
            'password' => Hash::make('password'),
            'role' => 1,
            'account_status' => 'pending',
            'registered_attempt' => 1,
            'email_verification_code_hash' => Hash::make('483921'),
            'email_verification_expires_at' => now()->addMinutes(10),
            'email_verification_attempts' => 2,
        ]);

        $response = $this->withSession(['verification_user_id' => $user->id, 'verification_email' => $user->email])
            ->post(route('verification.resend'));

        $response->assertSessionHas('success', 'verification_resent');
        $newCode = Mail::queued(EmailVerificationCodeMail::class)->last()->code;
        $this->assertFalse(Hash::check('483921', $user->fresh()->email_verification_code_hash));
        $this->assertTrue(Hash::check($newCode, $user->fresh()->email_verification_code_hash));
        $this->assertSame(0, $user->fresh()->email_verification_attempts);
    }
}
