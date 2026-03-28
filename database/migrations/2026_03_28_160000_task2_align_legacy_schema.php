<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aligns databases that ran the pre-Task2 migrations with the new schema.
 * For SQLite, if users.kyc_status is still a string column, run migrate:fresh or alter manually.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('projects') && Schema::hasColumn('projects', 'budget_currency')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->dropColumn('budget_currency');
            });
        }

        if (Schema::hasTable('escrows') && Schema::hasColumn('escrows', 'transaction_hashes')) {
            Schema::table('escrows', function (Blueprint $table): void {
                if (! Schema::hasColumn('escrows', 'transaction_hash')) {
                    $table->string('transaction_hash', 128)->nullable()->after('escrow_status');
                }
            });

            foreach (DB::table('escrows')->cursor() as $row) {
                $hash = null;
                $raw = $row->transaction_hashes ?? null;
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && $decoded !== []) {
                        $last = end($decoded);
                        $hash = is_string($last) ? $last : null;
                    }
                }
                $status = (string) $row->escrow_status;
                if ($status === 'pending_deposit') {
                    $status = 'pending';
                }
                DB::table('escrows')->where('id', $row->id)->update([
                    'transaction_hash' => $hash,
                    'escrow_status' => $status,
                ]);
            }

            Schema::table('escrows', function (Blueprint $table): void {
                $table->dropColumn(['transaction_hashes', 'platform_fee', 'funded_at', 'released_at']);
            });
        }

        if (Schema::getConnection()->getDriverName() === 'mysql'
            && Schema::hasTable('users')
            && Schema::hasColumn('users', 'kyc_status')) {
            $col = DB::selectOne('SHOW COLUMNS FROM users WHERE Field = ?', ['kyc_status']);
            if ($col && str_contains(strtolower((string) $col->Type), 'varchar')) {
                DB::statement("UPDATE users SET kyc_status = CASE WHEN LOWER(CAST(kyc_status AS CHAR)) IN ('verified','true','1') THEN 1 ELSE 0 END");
                DB::statement('ALTER TABLE users MODIFY kyc_status TINYINT(1) NOT NULL DEFAULT 0');
            }
        }
    }

    public function down(): void
    {
        // Irreversible data shape change; no-op.
    }
};
