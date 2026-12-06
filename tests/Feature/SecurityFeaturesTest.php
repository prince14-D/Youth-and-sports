<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\LoginOtpCode;
use App\Models\User;
use App\Services\EncryptedFileService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SecurityFeaturesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_requires_six_digit_email_otp_and_completes_on_valid_code(): void
    {
        Mail::fake();
        config()->set('security.email_2fa_enabled', true);

        $user = User::create([
            'name'      => 'Security Tester',
            'email'     => 'security.tester.' . uniqid() . '@mys.gov.lr',
            'password'  => Hash::make('StrongPass@2026!'),
            'is_active' => true,
        ]);

        // Step 1: Valid email + password redirects to 2FA challenge without logging in yet
        $response = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'StrongPass@2026!',
        ]);

        $response->assertRedirect(route('2fa.challenge'));
        $this->assertGuest();

        $capturedCode = null;
        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use ($user, &$capturedCode) {
            if ($mail->hasTo($user->email)) {
                $capturedCode = $mail->code;
                return preg_match('/^\d{6}$/', $mail->code) === 1;
            }
            return false;
        });

        $this->assertNotNull($capturedCode);
        $this->assertDatabaseHas('login_otp_codes', ['user_id' => $user->id]);

        // Step 2: Wrong 6-digit code is rejected
        $wrongCode = $capturedCode === '000000' ? '111111' : '000000';
        $badAttempt = $this->post(route('2fa.verify'), ['code' => $wrongCode]);
        $badAttempt->assertSessionHasErrors('code');
        $this->assertGuest();

        $otp = LoginOtpCode::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame(1, $otp->attempts);

        // Step 3: Correct 6-digit code completes login and consumes the code
        $goodAttempt = $this->post(route('2fa.verify'), ['code' => $capturedCode]);
        $goodAttempt->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $otp->refresh();
        $this->assertNotNull($otp->consumed_at);
    }

    public function test_uploaded_files_are_encrypted_at_rest_with_aes_256_gcm_and_tamper_checked(): void
    {
        config()->set('security.file_encryption_enabled', true);

        $secretPayload = 'TOP SECRET MINISTRY CONTRACT PAYLOAD ' . uniqid();
        $fakeUpload = UploadedFile::fake()->createWithContent('confidential_contract.txt', $secretPayload);

        $storedPath = EncryptedFileService::storeUploadedFile($fakeUpload, 'tests/vault');

        try {
            $this->assertStringEndsWith('.enc', $storedPath);
            $this->assertTrue(Storage::disk('local')->exists($storedPath));
            $this->assertFalse(Storage::disk('public')->exists($storedPath));

            // Raw bytes on disk must NOT contain plaintext and MUST start with MYSENC01
            $rawDiskBytes = Storage::disk('local')->get($storedPath);
            $this->assertStringStartsWith(EncryptedFileService::MAGIC_HEADER, $rawDiskBytes);
            $this->assertStringNotContainsString($secretPayload, $rawDiskBytes);

            // Authorized decryption recovers exact original bytes
            $decrypted = EncryptedFileService::getDecryptedContents($storedPath);
            $this->assertSame($secretPayload, $decrypted);

            // Tampering with even 1 byte of ciphertext must fail GCM authentication
            $tampered = $rawDiskBytes;
            $tampered[strlen($tampered) - 1] = chr(ord($tampered[strlen($tampered) - 1]) ^ 0xFF);
            Storage::disk('local')->put($storedPath, $tampered);

            $this->expectException(RuntimeException::class);
            EncryptedFileService::getDecryptedContents($storedPath);
        } finally {
            EncryptedFileService::delete($storedPath);
        }
    }

    public function test_unauthenticated_users_cannot_access_secure_file_routes(): void
    {
        $response = $this->get('/secure-files/employee-documents/1');
        $response->assertRedirect(route('login'));
    }
}
