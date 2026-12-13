<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthAndDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $relativePath) {
            $full = public_path($relativePath);
            if (file_exists($full) && is_file($full)) {
                @unlink($full);
            }
        }

        parent::tearDown();
    }

    public function test_storefront_customer_register_login_profile_and_logout(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'Salma Test',
            'email' => 'salma.test@example.com',
            'phone' => '+20 100 000 0001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'city' => 'Mansoura',
            'address' => 'Hay Elgam3a',
        ]);

        $register->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data' => ['user', 'token', 'token_type'], 'message']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'salma.test@example.com',
            'password' => 'password123',
        ]);

        $login->assertStatus(200)->assertJsonPath('success', true);
        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'salma.test@example.com');

        $avatar = UploadedFile::fake()->image('cust-avatar.jpg');
        $profile = $this->withToken($token)
            ->put('/api/auth/profile', [
                'city' => 'Cairo',
                'avatar' => $avatar,
            ], ['Accept' => 'application/json']);
        $profile->assertStatus(200)->assertJsonPath('data.city', 'Cairo');
        $this->createdFiles[] = $profile->json('data.avatar');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('data');
    }

    public function test_admin_api_login_profile_upload_and_dashboard_access_control(): void
    {
        $admin = User::factory()->create([
            'name' => 'Asmaa Kandil',
            'email' => 'admin@dalila.com',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $customer = User::factory()->create([
            'email' => 'cust@dalila.com',
            'role' => 'customer',
            'password' => 'password',
        ]);

        // Customer cannot log in via admin endpoint
        $this->postJson('/api/admin/login', [
            'email' => 'cust@dalila.com',
            'password' => 'password',
        ])->assertStatus(403)->assertJsonPath('success', false);

        // Customer cannot access admin dashboard API
        Sanctum::actingAs($customer);
        $this->getJson('/api/admin/dashboard')->assertStatus(403)->assertJsonPath('success', false);
        $this->app['auth']->forgetGuards();

        // Admin login & rate limit header
        $adminLogin = $this->postJson('/api/admin/login', [
            'email' => 'admin@dalila.com',
            'password' => 'password',
        ]);
        $adminLogin->assertStatus(200)
            ->assertHeader('X-RateLimit-Limit');

        $adminToken = $adminLogin->json('data.token');

        $this->withToken($adminToken)
            ->getJson('/api/admin/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'admin@dalila.com');

        // Admin profile update with avatar & cover_photo
        $avatar1 = UploadedFile::fake()->image('avatar1.jpg');
        $cover1 = UploadedFile::fake()->image('cover1.jpg');

        Sanctum::actingAs($admin);
        $profileUpdate = $this->put('/api/admin/profile', [
            'name' => 'Asmaa Kandil Updated',
            'avatar' => $avatar1,
            'cover_photo' => $cover1,
        ], ['Accept' => 'application/json']);

        $profileUpdate->assertStatus(200)->assertJsonPath('success', true);
        $oldAvatar = $profileUpdate->json('data.avatar');
        $oldCover = $profileUpdate->json('data.cover_photo');
        $this->createdFiles[] = $oldAvatar;
        $this->createdFiles[] = $oldCover;
        $this->assertFileExists(public_path($oldAvatar));
        $this->assertFileExists(public_path($oldCover));

        $avatar2 = UploadedFile::fake()->image('avatar2.png');
        $profileUpdate2 = $this->put('/api/admin/profile', [
            'avatar' => $avatar2,
        ], ['Accept' => 'application/json']);
        $profileUpdate2->assertStatus(200);
        $newAvatar = $profileUpdate2->json('data.avatar');
        $this->createdFiles[] = $newAvatar;
        $this->assertFileDoesNotExist(public_path($oldAvatar));
        $this->assertFileExists(public_path($newAvatar));

        // Dashboard caches result and invalidates on customer creation
        Cache::flush();
        $this->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.totals.customers_count', 1);

        DB::table('users')->insert([
            'name' => 'Direct Insert',
            'email' => 'direct@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getJson('/api/admin/dashboard')->assertJsonPath('data.totals.customers_count', 1);

        $this->postJson('/api/admin/customers', [
            'name' => 'API Customer',
            'email' => 'apicust@example.com',
            'password' => 'password123',
        ])->assertStatus(201);

        $this->getJson('/api/admin/dashboard')->assertJsonPath('data.totals.customers_count', 3);

        $this->withToken($adminToken)
            ->postJson('/api/admin/logout')
            ->assertStatus(200)
            ->assertJsonMissingPath('data');
    }

    public function test_google_oauth_unconfigured_redirect_new_customer_and_existing_email_linking(): void
    {
        // Unconfigured keys return a friendly 503 JSON error instead of a 500 crash
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => 'http://127.0.0.1:8000/api/auth/google/callback',
        ]);

        $this->getJson('/api/auth/google/redirect')
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        // Configured keys return Google authorization URL cleanly
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8000/api/auth/google/callback',
        ]);

        $redirectRes = $this->getJson('/api/auth/google/redirect')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertStringContainsString('accounts.google.com', (string) $redirectRes->json('data.url'));

        // 1. Mock new Google user sign-up
        $newSocialUser = (new SocialiteUser())->map([
            'id' => 'google-uid-1001',
            'name' => 'Laila Google',
            'email' => 'laila.google@example.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/laila-avatar',
        ]);

        $providerMock1 = Mockery::mock();
        $providerMock1->shouldReceive('stateless')->once()->andReturnSelf();
        $providerMock1->shouldReceive('user')->once()->andReturn($newSocialUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($providerMock1);

        $newCallback = $this->getJson('/api/auth/google/callback')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'laila.google@example.com')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.user.avatar_url', 'https://lh3.googleusercontent.com/a/laila-avatar');

        $newToken = $newCallback->json('data.token');
        $this->assertNotEmpty($newToken);
        $this->assertDatabaseHas('users', [
            'email' => 'laila.google@example.com',
            'google_id' => 'google-uid-1001',
            'role' => 'customer',
            'password' => null,
        ]);

        $this->withToken($newToken)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'laila.google@example.com');

        // 2. Mock existing email user linking google_id cleanly
        $existingUser = User::forceCreate([
            'name' => 'Mariam Existing',
            'email' => 'mariam.existing@example.com',
            'password' => 'secret123',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $existingSocialUser = (new SocialiteUser())->map([
            'id' => 'google-uid-2002',
            'name' => 'Mariam Existing',
            'email' => 'mariam.existing@example.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/mariam-avatar',
        ]);

        $providerMock2 = Mockery::mock();
        $providerMock2->shouldReceive('stateless')->once()->andReturnSelf();
        $providerMock2->shouldReceive('user')->once()->andReturn($existingSocialUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($providerMock2);

        $linkCallback = $this->getJson('/api/auth/google/callback')
            ->assertStatus(200)
            ->assertJsonPath('data.user.id', $existingUser->id)
            ->assertJsonPath('data.user.email', 'mariam.existing@example.com');

        $linkedToken = $linkCallback->json('data.token');
        $this->assertNotEmpty($linkedToken);
        $this->assertDatabaseHas('users', [
            'id' => $existingUser->id,
            'email' => 'mariam.existing@example.com',
            'google_id' => 'google-uid-2002',
        ]);
        $this->assertSame(1, User::where('email', 'mariam.existing@example.com')->count());
    }

    public function test_forgot_and_reset_password_for_standard_and_google_users_and_security_guards(): void
    {
        Notification::fake();

        // 1. Sanctum token expiration defaults to 10080 minutes (7 days)
        $this->assertSame(10080, config('sanctum.expiration'));

        // 2. Email enumeration prevention: identical 200 response for non-existent email
        $unknownResponse = $this->postJson('/api/auth/forgot-password', [
            'email' => 'nobody@example.com',
        ])->assertStatus(200)->assertJsonPath('success', true);

        Notification::assertNothingSent();

        // 3. Create a Google-only user (password = null) with an active Sanctum token
        $googleCustomer = User::forceCreate([
            'name' => 'Yara Google',
            'email' => 'yara.reset@example.com',
            'google_id' => 'google-reset-uid-99',
            'password' => null,
            'role' => 'customer',
            'is_active' => true,
        ]);
        $oldSanctumToken = $googleCustomer->createToken('storefront-token')->plainTextToken;

        // 4. Request reset link -> identical 200 message + Notification URL targets FRONTEND_URL/reset-password
        $knownResponse = $this->postJson('/api/auth/forgot-password', [
            'email' => 'yara.reset@example.com',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertSame($unknownResponse->json('message'), $knownResponse->json('message'));

        $capturedToken = null;
        Notification::assertSentTo(
            $googleCustomer,
            ResetPassword::class,
            function (ResetPassword $notification) use ($googleCustomer, &$capturedToken) {
                $capturedToken = $notification->token;
                $url = $notification->toMail($googleCustomer)->actionUrl;
                $expectedBase = rtrim((string) config('store.frontend_url'), '/').'/reset-password';

                return str_starts_with($url, $expectedBase)
                    && str_contains($url, 'token='.urlencode($capturedToken))
                    && str_contains($url, 'email='.urlencode('yara.reset@example.com'));
            }
        );

        $this->assertNotEmpty($capturedToken);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'yara.reset@example.com']);

        // Invalid token returns 422
        $this->postJson('/api/auth/reset-password', [
            'token' => 'invalid-token-123',
            'email' => 'yara.reset@example.com',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertStatus(422)->assertJsonPath('success', false);

        // 5. Valid reset sets password cleanly on Google user, clears reset token, and revokes old Sanctum tokens
        $this->postJson('/api/auth/reset-password', [
            'token' => $capturedToken,
            'email' => 'yara.reset@example.com',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $googleCustomer->refresh();
        $this->assertTrue(Hash::check('NewSecret123!', $googleCustomer->password));
        $this->assertNotNull($googleCustomer->email_verified_at);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'yara.reset@example.com']);
        $this->assertSame(0, $googleCustomer->tokens()->count());

        // Old Sanctum token is revoked (must return 401 -> reset guard explicitly)
        $this->app['auth']->forgetGuards();
        $this->withToken($oldSanctumToken)
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        // 6. Can log in normally with the newly created password
        $loginRes = $this->postJson('/api/auth/login', [
            'email' => 'yara.reset@example.com',
            'password' => 'NewSecret123!',
        ])->assertStatus(200)
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.google_id');

        $newToken = $loginRes->json('data.token');

        // 7. Mass assignment protection: customer profile update cannot escalate role or disable is_active
        $this->withToken($newToken)
            ->putJson('/api/auth/profile', [
                'name' => 'Yara Updated',
                'role' => 'admin',
                'is_active' => false,
            ])
            ->assertStatus(200);

        $googleCustomer->refresh();
        $this->assertSame('Yara Updated', $googleCustomer->name);
        $this->assertSame('customer', $googleCustomer->role);
        $this->assertTrue((bool) $googleCustomer->is_active);
    }
}
