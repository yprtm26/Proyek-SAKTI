<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LdapAvailability;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Mockery;
use Tests\TestCase;

class LocalAuthModeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $this->app->detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    private function createLocalUser(): User
    {
        return User::create([
            'name' => 'Mahasiswa TI',
            'username' => 'mahasiswa.ti',
            'email' => 'mahasiswa.ti@gmail.com',
            'password' => 'password123',
            'role' => 'mahasiswa',
            'prodi' => 'TI',
            'npm' => '1402021086',
        ]);
    }

    public function test_mode_local_only_mengizinkan_login_akun_seeder_tanpa_ldap_pada_env_local(): void
    {
        $user = $this->createLocalUser();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('auth.local_only', true);
        Config::set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => User::class,
        ]);
        $this->app['auth']->forgetGuards();

        $ldap = Mockery::mock(LdapAvailability::class);
        $ldap->shouldNotReceive('ensureAvailable');
        $this->app->instance(LdapAvailability::class, $ldap);

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/mahasiswa/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_mode_local_only_tetap_menolak_password_salah(): void
    {
        $user = $this->createLocalUser();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->app->detectEnvironment(fn () => 'local');
        Config::set('auth.local_only', true);
        Config::set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => User::class,
        ]);
        $this->app['auth']->forgetGuards();

        $ldap = Mockery::mock(LdapAvailability::class);
        $ldap->shouldNotReceive('ensureAvailable');
        $this->app->instance(LdapAvailability::class, $ldap);

        $response = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['username']);
        $this->assertGuest();
    }

    public function test_mode_local_only_diabaikan_di_production_dan_tetap_fail_closed(): void
    {
        $user = $this->createLocalUser();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->app->detectEnvironment(fn () => 'production');
        Config::set('auth.local_only', true);
        Config::set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => User::class,
        ]);
        $this->app['auth']->forgetGuards();

        $ldap = Mockery::mock(LdapAvailability::class);
        $ldap->shouldReceive('ensureAvailable')
            ->once()
            ->andThrow(new \RuntimeException('LDAP unreachable'));
        $this->app->instance(LdapAvailability::class, $ldap);

        $response = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['username']);
        $this->assertGuest();
    }
}
