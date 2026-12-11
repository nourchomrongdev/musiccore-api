<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\LanguageController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MusicStreamController;


// Public Routes
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:public-api');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/login/legacy-verify', [AuthController::class, 'verifyLegacyLogin']);
Route::post('/check-email', [AuthController::class, 'checkEmail']);
Route::post('/check-username', [AuthController::class, 'checkUsername']);
Route::post('/social-login', [AuthController::class, 'socialLogin'])->middleware('throttle:login');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-recovery');
Route::post('/verify-code', [AuthController::class, 'verifyCode'])->middleware('throttle:otp');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-recovery');
Route::get('/genres', [UploadController::class, 'listGenres']);
Route::get('/tracks/public', [UploadController::class, 'publicTracks'])->middleware('throttle:metadata-api');
Route::get('/tracks/shared/{id}', [UploadController::class, 'sharedTrack'])->middleware('throttle:metadata-api');
Route::get('/tracks/new-releases', [UploadController::class, 'newReleases'])->middleware('throttle:metadata-api');
Route::get('/tracks/radio', [UploadController::class, 'radio'])->middleware('throttle:metadata-api');
Route::get('/albums/new-releases', [AlbumController::class, 'newReleases'])->middleware('throttle:metadata-api');
Route::get('/search', [UploadController::class, 'search'])->middleware('throttle:search-api');
Route::get('/users/{id}', [UploadController::class, 'showUser']);
Route::get('/albums/public', [AlbumController::class, 'publicAlbums'])->middleware('throttle:metadata-api');
Route::get('/genres/{id}/tracks', [UploadController::class, 'genreTracks'])->middleware('throttle:metadata-api');
Route::get('/albums/{id}', [AlbumController::class, 'show'])->middleware('throttle:metadata-api');
Route::get('/about', [AboutController::class, 'api']);
Route::get('/languages', [LanguageController::class, 'listLanguages']);
Route::get('/translations/{locale}', [LanguageController::class, 'getTranslations']);
Route::post('/translations/{locale}', [LanguageController::class, 'updateTranslations']);
Route::post('/languages', [LanguageController::class, 'updateLanguages']);
Route::post('/sync-translations', [LanguageController::class, 'syncTranslations']);
Route::get('/tracks/{track}/stream', MusicStreamController::class)->middleware('throttle:streaming');

// Protected Routes
Route::middleware(['auth:sanctum', 'check.status', 'throttle:authenticated-api'])->group(function () {

    Route::get('/me', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/user/update', [AuthController::class, 'updateProfile']);
    Route::post('/user/security-code', [AuthController::class, 'sendSecurityCode']);
    Route::post('/user/change-password', [AuthController::class, 'changePassword']);
    Route::post('/user/social/connect', [AuthController::class, 'connectSocialAccount']);
    Route::post('/user/social/disconnect', [AuthController::class, 'disconnectSocialAccount']);
    Route::get('/user/security', [AuthController::class, 'securityOverview']);
    Route::delete('/user/security/sessions', [AuthController::class, 'revokeAllSessions']);
    Route::delete('/user/security/sessions/{tokenId}', [AuthController::class, 'revokeSession']);

    // Tracks
    Route::post('/tracks/upload', [UploadController::class, 'upload'])->middleware('throttle:upload');
    Route::get('/tracks', [UploadController::class, 'index']);
    Route::get('/tracks/{id}', [UploadController::class, 'show']);
    Route::post('/tracks/{id}', [UploadController::class, 'update']);
    Route::put('/tracks/{id}', [UploadController::class, 'update']);
    Route::delete('/tracks/{id}', [UploadController::class, 'destroy']);

    // Albums
    Route::get('/albums/{id}/tracks', [AlbumController::class, 'tracks']);
    Route::apiResource('albums', AlbumController::class)->except(['create', 'edit']);


});
