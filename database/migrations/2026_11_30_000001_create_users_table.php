<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void { $table->id(); $table->string('username')->unique(); $table->string('password'); $table->rememberToken(); $table->timestamps(); });
        Schema::create('availabilities', function (Blueprint $table): void { $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->unsignedTinyInteger('weekday')->nullable(); $table->date('date')->nullable(); $table->time('start_time'); $table->time('end_time'); $table->boolean('recurring')->default(false); $table->timestamps(); $table->index(['weekday', 'date']); });
        Schema::create('passkeys', function (Blueprint $table): void { $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('credential_id')->unique(); $table->text('public_key'); $table->unsignedBigInteger('sign_count')->default(0); $table->string('name')->default('Passkey'); $table->timestamps(); });
    }
    public function down(): void { Schema::dropIfExists('passkeys'); Schema::dropIfExists('availabilities'); Schema::dropIfExists('users'); }
};
