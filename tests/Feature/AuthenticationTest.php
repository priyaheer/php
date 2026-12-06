<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_regular_and_admin_pages(): void
    {
        $this->get('/home')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_regular_users_cannot_access_the_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/admin/dashboard')
            ->assertRedirect('/admin/login');
    }

    public function test_verified_firebase_identity_creates_and_updates_one_user(): void
    {
        $identity = [
            'uid' => 'firebase-user-123',
            'email' => 'verified@example.com',
            'name' => 'Verified User',
            'photo_url' => 'https://example.com/avatar.jpg',
            'provider' => 'google.com',
        ];

        $this->mock(FirebaseTokenVerifier::class, function ($mock) use ($identity): void {
            $mock->shouldReceive('verify')
                ->twice()
                ->with('valid-id-token')
                ->andReturn($identity, [...$identity, 'name' => 'Updated Name']);
        });

        $this->postJson('/auth/firebase', ['idToken' => 'valid-id-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('home'));

        $firstLogin = User::where('firebase_uid', $identity['uid'])->firstOrFail();
        $this->assertAuthenticatedAs($firstLogin, 'web');
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('verified@example.com', $firstLogin->email);
        $this->assertSame('https://example.com/avatar.jpg', $firstLogin->photo_url);
        $this->assertNotNull($firstLogin->last_login_at);

        $this->travel(2)->seconds();
        $this->postJson('/auth/firebase', ['idToken' => 'valid-id-token'])
            ->assertOk();

        $updatedUser = User::where('firebase_uid', $identity['uid'])->firstOrFail();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Updated Name', $updatedUser->name);
        $this->assertTrue($updatedUser->last_login_at->greaterThan($firstLogin->last_login_at));
    }

    public function test_invalid_firebase_tokens_are_rejected(): void
    {
        $this->mock(FirebaseTokenVerifier::class, function ($mock): void {
            $mock->shouldReceive('verify')
                ->once()
                ->with('forged-token')
                ->andThrow(new FailedToVerifyToken('Invalid token'));
        });

        $this->postJson('/auth/firebase', ['idToken' => 'forged-token'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Google sign-in could not be verified. Please try again.');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_firebase_endpoint_requires_a_token(): void
    {
        $this->postJson('/auth/firebase', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('idToken');
    }

    public function test_firebase_endpoint_reports_missing_server_configuration_safely(): void
    {
        config(['services.firebase.credentials' => null]);

        $this->postJson('/auth/firebase', ['idToken' => 'syntactically-present-token'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Google sign-in is not configured yet. Please contact the administrator.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_can_sign_in_with_username_and_password(): void
    {
        $admin = Admin::create([
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'username' => 'siteadmin',
            'password' => Hash::make('a-strong-password'),
        ]);

        $this->post('/admin/login', [
            'login' => 'SITEADMIN',
            'password' => 'a-strong-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_admin_create_command_prompts_for_and_hashes_credentials(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Administrator name', 'Assessment Admin')
            ->expectsQuestion('Administrator email', 'admin@example.com')
            ->expectsQuestion('Username (optional; leave blank to skip)', 'assessment-admin')
            ->expectsQuestion('Password (at least 12 characters)', 'a-strong-password')
            ->expectsQuestion('Confirm password', 'a-strong-password')
            ->expectsOutput('Administrator account created successfully.')
            ->assertSuccessful();

        $this->assertDatabaseHas('admins', [
            'name' => 'Assessment Admin',
            'email' => 'admin@example.com',
            'username' => 'assessment-admin',
        ]);

        $admin = Admin::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('a-strong-password', $admin->password));
        $this->assertNotSame('a-strong-password', $admin->password);
    }

    public function test_invalid_admin_credentials_are_rejected(): void
    {
        Admin::create([
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'username' => 'siteadmin',
            'password' => Hash::make('a-strong-password'),
        ]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'login' => 'admin@example.com',
                'password' => 'incorrect-password',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest('admin');
    }

    public function test_admin_dashboard_search_and_pagination_work(): void
    {
        $admin = Admin::create([
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('a-strong-password'),
        ]);

        User::factory()->count(12)->sequence(
            fn ($sequence): array => [
                'name' => 'Member '.$sequence->index,
                'email' => 'member'.$sequence->index.'@example.com',
            ],
        )->create();

        $this->actingAs($admin, 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('Next')
            ->assertSee('Total users');

        $this->get('/admin/dashboard?q=member3%40example.com')
            ->assertOk()
            ->assertSee('member3@example.com')
            ->assertDontSee('member4@example.com');
    }

    public function test_user_and_admin_logout_invalidate_their_sessions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')
            ->post('/logout')
            ->assertRedirect('/login');
        $this->assertGuest('web');
        $this->get('/home')->assertRedirect('/login');

        $admin = Admin::create([
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('a-strong-password'),
        ]);
        $this->actingAs($admin, 'admin')
            ->post('/admin/logout')
            ->assertRedirect('/admin/login');
        $this->assertGuest('admin');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }
}
