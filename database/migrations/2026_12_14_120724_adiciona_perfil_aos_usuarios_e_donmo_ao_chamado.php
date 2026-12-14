<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('perfil')->default('servidor')->after('password');
            $table->string('setor')->nullable()->after('perfil');
            $table->string('telefone')->nullable()->after('setor');
            $table->string('matricula')->nullable()->after('telefone');
        });

        Schema::table('chamados', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        // O usuário da TI que já existe continua sendo TI
        DB::table('users')->where('email', 'ti@prefeitura.local')->update(['perfil' => 'ti']);
    }

    public function down(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['perfil', 'setor', 'telefone', 'matricula']);
        });
    }
};
