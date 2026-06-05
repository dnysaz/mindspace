<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brainstorm_sessions', function (Blueprint $table) {
            $table->string('uuid', 36)->nullable()->unique()->after('id');
            $table->json('messages')->nullable()->after('response');
        });

        // Backfill UUIDs for existing sessions
        DB::table('brainstorm_sessions')->whereNull('uuid')->each(function ($row) {
            DB::table('brainstorm_sessions')->where('id', $row->id)->update([
                'uuid' => (string) Str::uuid(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('brainstorm_sessions', function (Blueprint $table) {
            $table->dropColumn('uuid');
            $table->dropColumn('messages');
        });
    }
};
