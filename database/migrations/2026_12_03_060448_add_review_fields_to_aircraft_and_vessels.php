<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->unsignedInteger('life_vest_count')->nullable();
            $table->date('dgac_expires_at')->nullable();
        });
        Schema::table('vessels', function (Blueprint $table): void {
            $table->date('dicapi_expires_at')->nullable();
        });
    }
};
