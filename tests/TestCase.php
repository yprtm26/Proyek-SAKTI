<?php

namespace Tests;

use App\Services\LdapAvailability;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LdapRecord\Laravel\LdapUserRepository;
use Mockery;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // phpunit.xml tidak selalu mengalahkan .env (APP_ENV/DB_CONNECTION dari
        // .env tetap terbaca). Paksa DB in-memory SEBELUM aplikasi dibootstrap
        // agar RefreshDatabase tidak pernah menghapus database MySQL lokal.
        foreach ([
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'BROADCAST_CONNECTION' => 'null',
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ] as $key => $value) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        // Test tidak boleh menghubungi server LDAP kampus. Secara default
        // LDAP dianggap tersedia, tetapi pencarian user selalu kosong agar
        // jalur fallback database dapat diuji secara deterministik.
        $this->app->instance(
            LdapAvailability::class,
            Mockery::mock(LdapAvailability::class)
                ->shouldReceive('ensureAvailable')
                ->andReturnNull()
                ->getMock()
        );

        $this->app->bind(LdapUserRepository::class, function () {
            $repository = Mockery::mock(LdapUserRepository::class);
            $repository->shouldReceive('findByCredentials')->andReturnNull();

            return $repository;
        });

        $this->app['auth']->forgetGuards();
    }
}
