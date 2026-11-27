<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 75)->nullable()->after('role');
            $table->string('last_name', 75)->nullable()->after('first_name');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->time('booking_time')->nullable()->after('booking_date');
        });

        DB::table('users')->orderBy('id')->each(function ($user): void {
            $parts = preg_split('/\s+/', trim($user->full_name), 2);
            DB::table('users')->where('id', $user->id)->update([
                'first_name' => $parts[0] ?? $user->full_name,
                'last_name' => $parts[1] ?? '',
            ]);
        });

        DB::table('bookings')->whereNull('booking_time')->update(['booking_time' => '07:00:00']);
        DB::table('bookings')->where('status', 'pending')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('booking_time'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['first_name', 'last_name']));
    }
};
