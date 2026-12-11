<?php

use App\Models\Role;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('pending tracks stay hidden from public APIs', function () {
    $role = Role::create(['role_name' => 'user']);
    $artist = User::create([
        'role_id' => $role->id,
        'username' => 'pendingartist',
        'email' => 'pendingartist@example.com',
        'password' => Hash::make('password'),
        'status' => 'active',
    ]);

    $track = Track::create([
        'user_id' => $artist->id,
        'title' => 'Pending Song',
        'artist_name' => 'Pending Artist',
        'audio_file' => 'tracks/pending-song.mp3',
        'status' => 'processing',
    ]);

    expect($track->approval_status)->toBe('pending')
        ->and($track->is_published)->toBeFalse();

    $this->getJson('/api/tracks/public')
        ->assertOk()
        ->assertJsonMissing(['title' => 'Pending Song']);
});

test('approved tracks can be published and become publicly visible', function () {
    $adminRole = Role::create(['role_name' => 'admin']);
    $userRole = Role::create(['role_name' => 'user']);

    $admin = User::create([
        'role_id' => $adminRole->id,
        'username' => 'admin',
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'status' => 'active',
    ]);

    $artist = User::create([
        'role_id' => $userRole->id,
        'username' => 'approvedartist',
        'email' => 'approvedartist@example.com',
        'password' => Hash::make('password'),
        'status' => 'active',
    ]);

    $track = Track::create([
        'user_id' => $artist->id,
        'title' => 'Approved Song',
        'artist_name' => 'Approved Artist',
        'audio_file' => 'tracks/approved-song.mp3',
        'status' => 'processing',
    ]);

    $this->actingAs($admin)
        ->post("/admin/tracks/{$track->id}/approve", [
            'publish' => true,
            'admin_comment' => 'Ready for release',
        ])
        ->assertRedirect();

    $track->refresh();

    expect($track->approval_status)->toBe('approved')
        ->and($track->is_published)->toBeTrue()
        ->and($track->reviewed_by)->toBe($admin->id);

    $this->getJson('/api/tracks/public')
        ->assertOk()
        ->assertJsonFragment(['title' => 'Approved Song']);
});
