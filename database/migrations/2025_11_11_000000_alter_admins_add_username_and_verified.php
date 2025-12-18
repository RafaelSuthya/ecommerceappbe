<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admins')) {
            Schema::table('admins', function (Blueprint $table) {
                if (! Schema::hasColumn('admins', 'username')) {
                    $table->string('username')->unique()->after('name');
                }
                if (! Schema::hasColumn('admins', 'email_verified_at')) {
                    $table->timestamp('email_verified_at')->nullable()->after('email');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admins')) {
            Schema::table('admins', function (Blueprint $table) {
                if (Schema::hasColumn('admins', 'username')) {
                    $table->dropUnique(['username']);
                    $table->dropColumn('username');
                }
                if (Schema::hasColumn('admins', 'email_verified_at')) {
                    $table->dropColumn('email_verified_at');
                }
            });
        }
    }
};