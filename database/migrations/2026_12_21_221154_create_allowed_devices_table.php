<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowed_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address', 64)->unique();
            $table->boolean('is_protected')->default(false);
            $table->timestamps();
        });

        // This machine is always allowed in, so the site can never lock its own admin out.
        DB::table('allowed_devices')->insert([
            ['name' => 'Localhost (IPv4)', 'address' => '127.0.0.0/8', 'is_protected' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Localhost (IPv6)', 'address' => '::1', 'is_protected' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('allowed_devices');
    }
};
