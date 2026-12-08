<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
        public function up(): void
    {
        // Limpia los avisos de prueba anteriores (no estaban ligados a ninguna oferta eran de prueba xd)
        \Illuminate\Support\Facades\DB::table('avisos')->delete();

        Schema::table('avisos', function (Blueprint $table) {
            $table->unsignedBigInteger('promocion_id')->nullable()->index();
            $table->unique(['user_id', 'promocion_id']); // un solo aviso por persona y oferta
        });
    }

    public function down(): void
    {
        Schema::table('avisos', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'promocion_id']);
            $table->dropColumn('promocion_id');
        });
    }
};
