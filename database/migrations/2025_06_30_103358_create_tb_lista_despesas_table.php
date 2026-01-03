<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
       public function up()
{
    Schema::create('tb_lista_despesas_teste', function (Blueprint $table) {
        $table->increments('id');
        $table->boolean('status')->default(true);
        $table->string('name', 250);
        $table->timestamps();
        $table->softDeletes(); // Add this line for soft deletes
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tb_lista_despesas_teste');
    }
};