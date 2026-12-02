<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('receptores', function (Blueprint $table) {
            $table->string('email')->nullable()->after('nombre_fiscal');
        });
    }
    public function down(): void {
        Schema::table('receptores', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};
