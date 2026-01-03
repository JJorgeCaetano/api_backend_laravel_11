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
        // Garante que a tabela não existe antes de tentar criá-la
        Schema::dropIfExists('tb_policia_federal');

        Schema::create('tb_policia_federal', function (Blueprint $table) {
            // Chave Primária (PK)
            $table->id('id_pf_registro'); 

            // Chaves de Domínio (Tipos simplificados para evitar erros de FK)
            $table->integer('id_pedido'); 
            $table->integer('id_titular');
            $table->integer('id_empresa');
            $table->integer('id_lst_servico'); 
            
            // Chaves de Dicionário
            $table->integer('id_classif');
            $table->integer('id_pf_status');
            
            // Campos de Agendamento e Observação
            $table->date('dt_agendamento')->nullable();
            $table->time('hora_agendamento')->nullable();
            $table->string('local', 255)->nullable();
            $table->text('observacao')->nullable();
            
            // Timestamps (created_at e updated_at)
            $table->timestamps(); 
            
            // Índice de Unicidade Composta para o upsert (Essencial para o PHP)
            $table->unique(['id_titular', 'id_pedido', 'id_lst_servico'], 'pf_unique_registro');
            
            // 🛑 NENHUMA FOREIGN KEY DECLARADA 🛑
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_policia_federal');
    }
};