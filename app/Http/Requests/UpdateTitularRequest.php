<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NotGibberish; 
use Illuminate\Validation\Rule;
use App\Models\Titular; 

class UpdateTitularRequest extends FormRequest
{
    /**
     * Determina se o utilizador está autorizado a fazer este pedido.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara os dados para validação.
     */
    protected function prepareForValidation()
    {
        if ($this->has('nm_titular')) {
            $this->merge(['nm_titular' => trim($this->nm_titular)]);
        }
        if ($this->has('passaport')) {
            // Garante que o passaporte seja em maiúsculas e sem espaços
            $this->merge(['passaport' => $this->passaport ? strtoupper(trim($this->passaport)) : null]);
        }
        if ($this->has('nm_rnm')) {
            // Garante que o RNM seja em maiúsculas e sem espaços
            $this->merge(['nm_rnm' => $this->nm_rnm ? strtoupper(trim($this->nm_rnm)) : null]);
        }
    }

    /**
     * Obtém as regras de validação que se aplicam ao pedido.
     */
    public function rules(): array
    {
        // 🛑 OBTÉM O ID DO TITULAR DA ROTA
        $titular = $this->route('titular');
        $titularId = $titular->id_titular ?? null;
        
        return [
            'nm_titular' => [
                'required',
                'string',
                'max:255',
                // 🛑 CORREÇÃO DA REGRA CUSTOMIZADA: Garante que o registro atual seja ignorado.
                function ($attribute, $value, $fail) use ($titular) {
                    // Obtém o passaporte atual ou o novo valor para a checagem combinada
                    // O valor do passaport é obtido do objeto de requisição (que foi preparado)
                    $passaport = $this->has('passaport') 
                        ? $this->passaport 
                        : $titular->passaport;

                    $query = Titular::where('nm_titular', $value)
                                    // Compara com o passaport (que pode ser null)
                                    ->where('passaport', $passaport);
                                    
                    // 🎯 IGNORA O REGISTRO ATUAL (ID_TITULAR)
                    if ($titular && $titular->id_titular) {
                        $query->where('id_titular', '!=', $titular->id_titular);
                    }
                    
                    if ($query->exists()) {
                        $fail('Esta combinação de Nome e Passaporte já está em uso!');
                    }
                },
                // new NotGibberish() // Assumindo que esta regra está funcionando
            ],
            
            // PASSAPORT: Ignora o ID do Titular atual
            'passaport' => [
                'nullable',
                'string',
                'alpha_num',
                'max:20',
                Rule::unique('tb_titulares', 'passaport')->ignore($titularId, 'id_titular'),
            ],

            // RNM: Ignora o ID do Titular atual
            'nm_rnm' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('tb_titulares', 'nm_rnm')->ignore($titularId, 'id_titular'), 
            ],

            'id_empresa' => 'nullable|exists:tb_empresas,id_empresa',
            'id_consulado' => 'nullable|exists:tb_consulados,id_consulado',
            'dt_nascimento' => 'nullable|date',
            'dt_validade' => 'nullable|date',
        ];
    }

    /**
     * Customiza as mensagens de erro.
     */
    public function messages(): array
    {
        return [
            'nm_titular.required' => 'O nome do Titular é necessário!',
            'passaport.alpha_num' => 'O Passaporte deve conter apenas letras e números.',
            'passaport.unique' => 'Este número de Passaporte já está em uso!',
            'id_empresa.exists' => 'A empresa selecionada não é válida!',
        ];
    }
}
