<?php

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('login endpoint returns 429 after the configured limit', function () {
    Setting::setValue('login_limit', '1');
    Setting::setValue('enabled', '1');

    $this->postJson('/api/login', [
        'email' => 'nobody@example.com',
        'password' => 'invalid-password',
    ]);

    $this->postJson('/api/login', [
        'email' => 'nobody@example.com',
        'password' => 'invalid-password',
    ])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});
