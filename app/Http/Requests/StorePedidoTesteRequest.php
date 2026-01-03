<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePedidoTesteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Regras para os campos principais do pedido
            'id_empresa' => 'required|integer|exists:tb_empresas,id_empresa',
            'id_divisao' => 'required|integer|exists:tb_divisao,id_divisao',
            'id_mrs_contato' => 'required|integer|exists:tb_mrs_contatos,id_mrs_contato',
            'id_grp_part' => 'nullable|integer|exists:tb_grupo_particular,id_grp_part',
            'id_parceiro' => 'nullable|integer|exists:tb_parceiro,id_parceiro', // ✅ CORRIGIDO
            'nm_cont_emp' => 'nullable|string|max:255',
            'num_controle' => 'nullable|string|max:255',
            'ped_obs' => 'nullable|string',

            // ✅ REGRAS ADICIONADAS PARA OS ARRAYS
            
            // Valida o array de titulares
            'titulares' => 'nullable|array',
            'titulares.*' => 'integer|exists:tb_titulares,id_titular', // Valida cada item dentro do array

            // Valida o array de dependentes
            'dependentes' => 'nullable|array',
            'dependentes.*.id_dependente' => 'required|integer|exists:tb_dependentes,id_dependente',
            'dependentes.*.id_titular' => 'required|integer|exists:tb_titulares,id_titular',

            // Valida o array de detalhes dos serviços
            'detalhesServicos' => 'nullable|array',
            'detalhesServicos.*.id_lst_servico' => 'required|integer|exists:tb_lista_servicos,id_lst_servico',
            'detalhesServicos.*.preco' => 'required|integer',
            'detalhesServicos.*.quantidade' => 'required|integer|min:1',

            // Valida o array de detalhes das despesas
            'detalhesDespesas' => 'nullable|array',
            'detalhesDespesas.*.id_lst_despesa' => 'required|integer|exists:tb_lista_despesas,id_lst_despesa',
            'detalhesDespesas.*.valor' => 'required|integer',
            'detalhesDespesas.*.quantidade' => 'required|integer|min:1',
            'detalhesDespesas.*.recibo' => 'nullable|string|max:255',
            'detalhesDespesas.*.dt_despesa' => 'nullable|date',
            
              // ...
        // ✅ ADICIONE ESTA REGRA SE AINDA NÃO FOI FEITO NO ARQUIVO FINAL:
     //   'tipo_solicitacao' => 'required|string|in:TITULAR,DEPENDENTE,AMBOS',
        // ...
    
        ];
    }
}
