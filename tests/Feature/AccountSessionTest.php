<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Tests\PharmacyCase;

class AccountSessionTest extends PharmacyCase
{
    private function browser(string $id): static
    {
        Auth::forgetGuards();
        session()->flush();

        return $this->withCookie(config('session.cookie'), $id);
    }

    private function signIn(): string
    {
        $response = $this->browser(str()->random(40))->post('/login', [
            'email' => $this->admin->email, 'password' => 'password',
        ])->assertRedirect('/admin');

        return $response->getCookie(config('session.cookie'))->getValue();
    }

    public function test_password_change_revokes_other_login_even_before_its_first_admin_get(): void
    {
        $first = $this->signIn();
        $other = $this->signIn();
        $this->assertNotSame($first, $other);
        $password = str()->random(24).'Aa1!';
        $result = $this->browser($first)->post('/admin/account', [
            'name' => 'Admin', 'email' => $this->admin->email, 'current_password' => 'password',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasNoErrors();
        $current = $result->getCookie(config('session.cookie'))->getValue();
        $this->browser($current)->get('/admin')->assertOk();
        $this->browser($other)->get('/admin')->assertRedirect('/login');
        $this->browser($current)->get('/admin/account')->assertOk();
    }

    public function test_pre_upgrade_session_without_password_binding_requires_login(): void
    {
        $id = $this->signIn();
        session()->forget('password_hash_'.Auth::getDefaultDriver());
        session()->save();
        $this->browser($id)->get('/admin')->assertRedirect('/login');
    }

    public function test_name_and_email_change_preserve_both_sessions(): void
    {
        $first = $this->signIn();
        $other = $this->signIn();
        $this->browser($other)->get('/admin')->assertOk();
        $result = $this->browser($first)->post('/admin/account', [
            'name' => 'Renamed', 'email' => 'updated@example.org', 'current_password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->browser($other)->get('/admin')->assertOk();
        $this->browser($result->getCookie(config('session.cookie'))->getValue())->get('/admin')->assertOk();
    }
}
