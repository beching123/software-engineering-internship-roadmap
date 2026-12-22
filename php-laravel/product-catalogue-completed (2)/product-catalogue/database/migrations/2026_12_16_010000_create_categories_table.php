<?php 

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
 {
    /**
     * Runn the migratins
     */
    public function up(): void {

    Schema::create('categories', function(Blueprint $table) {
        $table->id();
        $table->string('name', 100)->unique();
        $table->string('folder_name', 150)->unique();
    });


    }

    // reverse migration 
    public function down(): void 
    {
        Schema::dropIfExists('categories');
    }
 };