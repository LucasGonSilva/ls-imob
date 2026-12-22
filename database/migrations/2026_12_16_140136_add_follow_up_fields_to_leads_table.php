<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('whatsapp', 20)->nullable()->after('phone');
            $table->text('notes')->nullable()->after('message');
            $table->decimal('price_min', 12, 2)->nullable()->after('origin');
            $table->decimal('price_max', 12, 2)->nullable()->after('price_min');
            $table->softDeletes();

            $table->index('name');
            $table->index('phone');
            $table->index('origin');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['phone']);
            $table->dropIndex(['origin']);
            $table->dropSoftDeletes();
            $table->dropColumn(['whatsapp', 'notes', 'price_min', 'price_max']);
        });
    }
};
