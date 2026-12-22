<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lead_id', 'property_id']);
        });

        $now = now();

        DB::table('leads')
            ->whereNotNull('property_id')
            ->orderBy('id')
            ->lazy()
            ->each(function (object $lead) use ($now): void {
                $exists = DB::table('properties')->where('id', $lead->property_id)->exists();

                if (! $exists) {
                    return;
                }

                DB::table('lead_interests')->insert([
                    'lead_id' => $lead->id,
                    'property_id' => $lead->property_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_interests');
    }
};
