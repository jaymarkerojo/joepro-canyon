<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('audit_logs');

        $this->dropExistingColumns('users', ['api_token_hash']);
        $this->dropExistingColumns('packages', ['group_discount_percent', 'group_discount_min_guests']);
        $this->dropExistingColumns('bookings', [
            'emergency_contact_name', 'emergency_contact_phone', 'discount_amount',
            'waiver_accepted_at', 'policies_accepted_at',
        ]);
        $this->dropExistingColumns('payments', ['refund_reference', 'refund_reason', 'refunded_at']);
    }

    public function down(): void
    {
        // These optional features are intentionally not restored.
    }

    private function dropExistingColumns(string $tableName, array $columns): void
    {
        $existingColumns = array_values(array_filter(
            $columns,
            fn (string $column) => Schema::hasColumn($tableName, $column),
        ));

        if ($existingColumns !== []) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($existingColumns));
        }
    }
};
