<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
{
    Schema::create('students', function (Blueprint $table) {
        $table->increments('id');
        $table->boolean('status')->default(true);
        $table->string('name');
        $table->string('course');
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
        Schema::dropIfExists('students');
    }
};
