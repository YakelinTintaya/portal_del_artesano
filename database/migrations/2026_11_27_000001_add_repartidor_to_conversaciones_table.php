<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('conversaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('artesano_id')->nullable()->change();
            $table->foreignId('repartidor_id')->nullable()->after('artesano_id')->constrained('users')->nullOnDelete();
            $table->string('tipo', 30)->default('cliente_artesano')->after('repartidor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversaciones', function (Blueprint $table) {
            $table->dropForeign(['repartidor_id']);
            $table->dropColumn(['repartidor_id', 'tipo']);
        });
    }
};
