
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('products', function (Blueprint $table) {

      $table->id();
      $table->string('name', 150);
      $table->text('description')->nullable();
      $table->decimal('price', 12, 2);
      $table->string('image_path', 500);
      $table->foreignId('category_id')
        ->constrained('categories')
        ->restrictOnDelete();
    });

    // A database-level safety net: a price can never be negative.
    // SQLite cannot add a CHECK constraint with ALTER TABLE, so it is skipped there
    // (the form validation in StoreProductRequest still enforces min:0 everywhere).
    if (DB::getDriverName() !== 'sqlite') {
      DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_nonnegative
      CHECK(price >= 0)');
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('products');
  }
};
