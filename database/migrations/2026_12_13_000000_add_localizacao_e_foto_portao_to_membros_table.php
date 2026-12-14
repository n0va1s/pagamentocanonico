<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membros', function (Blueprint $table) {
            $table->decimal('num_latitude', 10, 7)->nullable()->after('end_complemento');
            $table->decimal('num_longitude', 10, 7)->nullable()->after('num_latitude');
            $table->string('arq_foto_portao', 255)->nullable()->after('num_longitude');
        });
    }

    public function down(): void
    {
        Schema::table('membros', function (Blueprint $table) {
            $table->dropColumn(['num_latitude', 'num_longitude', 'arq_foto_portao']);
        });
    }
};
