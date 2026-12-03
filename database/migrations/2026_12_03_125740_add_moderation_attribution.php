<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_sanctions', function (Blueprint $table): void {
            $table->string('content_type')->nullable();
            $table->unsignedBigInteger('content_id')->nullable();
            $table->text('content_summary')->nullable();
        });
        Schema::table('organization_photos', function (Blueprint $table): void {
            $table->foreignId('author_id')->nullable()->constrained('users');
        });
        Schema::table('organizations', function (Blueprint $table): void {
            $table->foreignId('profile_author_id')->nullable()->constrained('users');
        });
    }
};
