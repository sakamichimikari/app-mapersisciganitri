<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Test lama mengunci perilaku login DENGAN OTP email. Default aplikasi (OTP mati) diuji
        // tersendiri di Tests\Feature\Auth\LoginOtpToggleTest.
        config(['security.login_otp_default' => true]);
    }
}
