<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tblProductData', function (Blueprint $table) {
            $table->increments('intProductDataId')->comment('Primary key');
            $table->string('strProductName', 50)->comment('Product name');
            $table->string('strProductDesc', 255)->comment('Product description');
            $table->string('strProductCode', 10)->unique()->comment('Unique product code');
            $table->datetime('dtmAdded')->nullable()->comment('Date when product was added');
            $table->datetime('dtmDiscontinued')->nullable()->comment('Date when product was discontinued');
            $table->decimal('price', 10, 2)->default(0)->comment('Product price');
            $table->integer('stock')->default(0)->comment('Stock level');
            $table->timestamp('stmTimestamp')->useCurrent()->comment('Last update timestamp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblProductData');
    }
};
