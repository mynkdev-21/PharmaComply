<?php

namespace Tests\Feature;

use Tests\PharmacyCase;

class LoginProxyTest extends PharmacyCase
{
    private function attempt(string $client, string $email = 'admin@example.org', string $password = 'wrong')
    {
        return $this->withHeader('X-Forwarded-For', $client)->post('/login', compact('email', 'password'));
    }

    public function test_trusted_proxy_separates_clients_and_normalizes_email(): void
    {
        config(['trustedproxy.proxies' => ['192.0.2.0/24']]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.5']);
        for ($i = 0; $i < 5; $i++) {
            $this->attempt('198.51.100.1', $this->admin->email)->assertSessionHasErrors();
        }
        $this->attempt('198.51.100.1', ' '.strtoupper($this->admin->email).' ')->assertStatus(429);
        $this->attempt('198.51.100.2', $this->admin->email, 'password')->assertRedirect('/admin');
        $this->assertSame('198.51.100.2', request()->ip());
    }

    public function test_untrusted_forwarding_cannot_change_ip_or_evade_limits(): void
    {
        config(['trustedproxy.proxies' => ['192.0.2.0/24']]);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5']);
        for ($i = 1; $i <= 5; $i++) {
            $this->attempt("198.51.100.$i")->assertSessionHasErrors();
            $this->assertSame('203.0.113.5', request()->ip());
        }
        $this->attempt('198.51.100.6')->assertStatus(429);
    }

    public function test_ip_cap_applies_across_different_emails(): void
    {
        config(['trustedproxy.proxies' => ['2001:db8:1::/48']]);
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1::5']);
        for ($i = 0; $i < 20; $i++) {
            $this->attempt('2001:db8:2::1', "user$i@example.org")->assertStatus(302)->assertSessionHasErrors();
        }
        $this->attempt('2001:db8:2::1', 'another@example.org')->assertStatus(429);
        $this->attempt('2001:db8:2::2')->assertStatus(302);
    }

    public function test_only_explicit_addresses_and_valid_non_wildcard_cidrs_are_accepted(): void
    {
        $before = $_ENV['TRUSTED_PROXIES'] ?? null;
        try {
            $_ENV['TRUSTED_PROXIES'] = '192.0.2.1, 2001:db8::1,192.0.2.0/24,2001:db8::/32,*,**,0.0.0.0/0,::/0,192.0.2.0/33,::/129,::/-1,::/4/5,example.org,REMOTE_ADDR';
            $config = require config_path('trustedproxy.php');
            $this->assertSame(['192.0.2.1', '2001:db8::1', '192.0.2.0/24', '2001:db8::/32'], $config['proxies']);
        } finally {
            if ($before === null) {
                unset($_ENV['TRUSTED_PROXIES']);
            } else {
                $_ENV['TRUSTED_PROXIES'] = $before;
            }
        }
    }
}
