<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable()->after('role');
        });

        Schema::create('brokers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cpf', 11)->nullable()->unique();
            $table->date('birth_date')->nullable();
            $table->string('phone', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('address', 180)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('creci_number', 20);
            $table->string('creci_state', 2);
            $table->date('hired_at');
            $table->string('employment_type', 20)->nullable();
            $table->decimal('commission_percent', 5, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['creci_number', 'creci_state']);
            $table->index('hired_at');
        });

        Schema::create('broker_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->text('body');
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broker_activities');
        Schema::dropIfExists('brokers');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('deactivated_at');
        });
    }
};
