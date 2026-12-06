<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 45)->unique();
            $table->string('nama', 100);
            $table->timestamps();
        });

        $now = now();
        $managerRoleId = DB::table('roles')->insertGetId([
            'kode' => 'manager',
            'nama' => 'Manager',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('roles')->insert([
            'kode' => 'staff',
            'nama' => 'Staff',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('users', function (Blueprint $table) use ($managerRoleId) {
            $table->foreignId('roles_id')
                ->default($managerRoleId)
                ->after('email')
                ->constrained('roles')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('roles_id');
        });

        Schema::dropIfExists('roles');
    }
};
