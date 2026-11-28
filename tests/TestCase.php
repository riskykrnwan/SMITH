<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Berganti pengguna di tengah uji seperti masuk sungguhan: hash kata sandi pengguna sebelumnya yang disimpan
     * middleware auth.session (AuthenticateSession) dibuang. Di aplikasi, Keluar menghapus seluruh sesi, jadi
     * pengguna berikutnya tidak pernah mewarisi hash itu.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($this->app->bound('session.store')) {
            $this->app['session.store']->forget('password_hash_'.($guard ?? $this->app['auth']->getDefaultDriver()));
        }

        return parent::actingAs($user, $guard);
    }
}
