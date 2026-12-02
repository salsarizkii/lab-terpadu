<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index tambahan untuk kolom yang sering dipakai filter/relasi.
     * SQLite tidak otomatis membuat index untuk foreign key, sehingga
     * query `whereHas`, filter status, dan daftar per user bisa full scan.
     */
    private array $indexes = [
        ['berita_acaras', 'berita_acaras_user_id_index', ['user_id']],
        ['berita_acaras', 'berita_acaras_status_index', ['status']],
        ['berita_acaras', 'berita_acaras_analyst_id_index', ['analyst_id']],
        ['berita_acaras', 'berita_acaras_created_at_index', ['created_at']],
        ['users', 'users_role_index', ['role']],
        ['activity_logs', 'activity_logs_user_id_index', ['user_id']],
        ['payments', 'payments_berita_acara_id_index', ['berita_acara_id']],
        ['payments', 'payments_status_index', ['status']],
        ['samples', 'samples_berita_acara_id_index', ['berita_acara_id']],
        ['samples', 'samples_status_index', ['status']],
        ['certificates', 'certificates_berita_acara_id_index', ['berita_acara_id']],
        ['pengujians', 'pengujians_berita_acara_id_index', ['berita_acara_id']],
        ['berita_acara_revisions', 'berita_acara_revisions_berita_acara_id_index', ['berita_acara_id']],
        ['discount_histories', 'discount_histories_payment_id_index', ['payment_id']],
        ['berita_acara_analysts', 'berita_acara_analysts_user_id_index', ['user_id']],
        ['berita_acara_penyelia', 'berita_acara_penyelia_user_id_index', ['user_id']],
        ['berita_acara_manager_teknis', 'berita_acara_manager_teknis_user_id_index', ['user_id']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as [$table, $name, $columns]) {
            if (Schema::hasTable($table) && !$this->hasIndex($table, $name)) {
                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->indexes) as [$table, $name]) {
            if (Schema::hasTable($table) && $this->hasIndex($table, $name)) {
                Schema::table($table, function (Blueprint $blueprint) use ($name) {
                    $blueprint->dropIndex($name);
                });
            }
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return DB::table('sqlite_master')
                ->where('type', 'index')
                ->where('name', $name)
                ->exists();
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return count(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name])) > 0;
        }

        return false;
    }
};
