<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracks', function (Blueprint $table) {
            $table->string('approval_status', 32)->default('pending')->index();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_comment')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
        });

        DB::table('tracks')->where('status', 'published')->update([
            'approval_status' => 'approved',
            'is_published' => true,
            'submitted_at' => DB::raw('COALESCE(submitted_at, created_at)'),
            'published_at' => DB::raw('COALESCE(published_at, updated_at)'),
        ]);

        DB::table('tracks')->where('status', 'processing')->update([
            'approval_status' => 'pending',
            'is_published' => false,
            'submitted_at' => DB::raw('COALESCE(submitted_at, created_at)'),
        ]);

        DB::table('tracks')->where('status', 'rejected')->update([
            'approval_status' => 'rejected',
            'is_published' => false,
        ]);

        Schema::table('genres', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->string('artwork')->nullable();
        });

        Schema::table('albums', function (Blueprint $table) {
            $table->timestamp('release_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('albums', function (Blueprint $table) {
            $table->dropColumn('release_date');
        });

        Schema::table('genres', function (Blueprint $table) {
            $table->dropColumn(['description', 'artwork']);
        });

        Schema::table('tracks', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn([
                'approval_status',
                'is_published',
                'submitted_at',
                'reviewed_at',
                'reviewed_by',
                'admin_comment',
                'published_at',
                'duration_seconds',
            ]);
        });
    }
};
