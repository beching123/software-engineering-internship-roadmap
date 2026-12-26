<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('categories')->insertOrIgnore([
            'id' => 1,
            'name' => 'Default',
            'folder_name' => 'default'
        ]);




        // After inserting a row with a hand-picked id (1), PostgreSQL's id counter must be
        // moved forward, otherwise the next category would also try to use id 1.
        // SQLite and MySQL handle this automatically, so only PostgreSQL needs it.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                SELECT setval(
                    pg_get_serial_sequence('categories', 'id'),
                    GREATEST((SELECT COALESCE(MAX(id), 1) FROM categories), 1)
                )
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
