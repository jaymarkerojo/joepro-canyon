<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('method', 30)->default('gcash')->change();
            $table->string('proof_path')->nullable()->after('provider_reference');
            $table->text('verification_notes')->nullable()->after('proof_path');
            $table->timestamp('submitted_at')->nullable()->after('verification_notes');
            $table->foreignId('verified_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['proof_path', 'verification_notes', 'submitted_at']);
        });
    }
};
