<?php

use App\Models\Role;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('share links expose published tracks and provide a playable web page', function () {
    $role = Role::create(['role_name' => 'user']);
    $artist = User::create([
        'role_id' => $role->id,
        'username' => 'shareartist',
        'email' => 'shareartist@example.com',
        'password' => Hash::make('password'),
        'status' => 'active',
    ]);

    $publishedTrack = Track::create([
        'user_id' => $artist->id,
        'title' => 'Shared Song',
        'audio_file' => 'tracks/shared-song.mp3',
        'status' => 'published',
    ]);
    $draftTrack = Track::create([
        'user_id' => $artist->id,
        'title' => 'Private Draft',
        'audio_file' => 'tracks/private-draft.mp3',
        'status' => 'processing',
    ]);

    $this->getJson("/api/tracks/shared/{$publishedTrack->id}")
        ->assertOk()
        ->assertJsonPath('title', 'Shared Song');
    $this->getJson("/api/tracks/shared/{$draftTrack->id}")
        ->assertNotFound();

    $this->get("/track/{$publishedTrack->id}")
        ->assertOk()
        ->assertSee('Shared Song')
        ->assertSee("musicapp://track/{$publishedTrack->id}", false)
        ->assertSee('/api/tracks/'.$publishedTrack->id.'/stream', false);
});
