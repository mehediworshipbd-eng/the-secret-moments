<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Creates all 53 shop tables from database/sql/schema.sql
 * (the reviewed MySQL schema from docs/DATABASE.md). Keeping the schema in one
 * SQL file means phpMyAdmin on Hostinger and Laravel always use the same tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(file_get_contents(database_path('sql/schema.sql')));
    }

    public function down(): void
    {
        $sql = file_get_contents(database_path('sql/schema.sql'));
        preg_match_all('/CREATE TABLE\s+`?(\w+)`?/i', $sql, $m);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (array_reverse($m[1]) as $table) {
            DB::statement("DROP TABLE IF EXISTS `$table`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};
