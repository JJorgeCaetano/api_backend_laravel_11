<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePedidoTesteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Regras para os campos principais do pedido
            'id_empresa' => 'sometimes|required|integer|exists:tb_empresas,id_empresa',
            'id_divisao' => 'sometimes|required|integer|exists:tb_divisao,id_divisao',
            'id_mrs_contato' => 'sometimes|required|integer|exists:tb_mrs_contatos,id_mrs_contato',
            'id_grp_part' => 'sometimes|nullable|integer|exists:tb_grupo_particular,id_grp_part',
            'id_parceiro' => 'sometimes|nullable|integer|exists:tb_parceiro,id_parceiro', // ✅ CORRIGIDO
            'nm_cont_emp' => 'sometimes|nullable|string|max:255',
            'num_controle' => 'sometimes|nullable|string|max:255',
            'ped_obs' => 'sometimes|nullable|string',
             'id_situacao' => 'sometimes|required|integer|exists:tb_situacao,id_situacao',
             'num_fiscal' => 'sometimes|nullable|string|max:20',
             'dt_faturada' => 'sometimes|nullable|date',

            // ✅ REGRAS ADICIONADAS PARA OS ARRAYS
            
            'titulares' => 'sometimes|array',
            'titulares.*' => 'integer|exists:tb_titulares,id_titular',

            'dependentes' => 'sometimes|array',
            'dependentes.*.id_dependente' => 'required|integer|exists:tb_dependentes,id_dependente',
            'dependentes.*.id_titular' => 'required|integer|exists:tb_titulares,id_titular',

            'detalhesServicos' => 'sometimes|array',
            'detalhesServicos.*.id_lst_servico' => 'required|integer|exists:tb_lista_servicos,id_lst_servico',
            'detalhesServicos.*.preco' => 'required|integer',
            'detalhesServicos.*.quantidade' => 'required|integer|min:1',

            'detalhesDespesas' => 'sometimes|array',
            'detalhesDespesas.*.id_lst_despesa' => 'required|integer|exists:tb_lista_despesas,id_lst_despesa',
            'detalhesDespesas.*.valor' => 'required|integer',
            'detalhesDespesas.*.quantidade' => 'required|integer|min:1',
            'detalhesDespesas.*.recibo' => 'nullable|string|max:255',
            'detalhesDespesas.*.dt_despesa' => 'nullable|date',

           // ...
        // ✅ ADICIONE ESTA REGRA SE AINDA NÃO FOI FEITO NO ARQUIVO FINAL:
       // 'tipo_solicitacao' => 'required|string|in:TITULAR,DEPENDENTE,AMBOS',
        // ...
    
        ];
    }
}