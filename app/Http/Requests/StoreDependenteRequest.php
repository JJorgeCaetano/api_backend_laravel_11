<?php



namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\NotGibberish;
use Illuminate\Validation\Rule;

class StoreDependenteRequest extends FormRequest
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
        if ($this->has('nm_dependente')) {
            $this->merge(['nm_dependente' => mb_strtoupper(trim($this->nm_dependente), 'UTF-8')]);
        }
    }

    /**
     * Obtém as regras de validação que se aplicam ao pedido.
     */
    public function rules(): array
    {
        return [
            'nm_dependente' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\p{L}\s\-()]+$/u',
                // Garante que o nome do dependente seja único para um titular específico.
                Rule::unique('tb_dependentes')->where('id_titular', $this->id_titular),
                new NotGibberish(),
            ],
           'id_empresa' => 'required|integer|exists:tb_empresas,id_empresa',
            'id_titular' => 'required|integer|exists:tb_titulares,id_titular',
        ];
    }

    /**
     * Obtém as mensagens de erro personalizadas.
     */
    public function messages(): array
    {
        return [
            'nm_dependente.required' => 'O nome do dependente é obrigatório.',
            'nm_dependente.unique' => 'Este dependente já está registado para este titular.',
            'id_empresa.required' => 'A seleção da empresa é obrigatória.',
            'id_titular.required' => 'A seleção do titular é obrigatória.',
        ];
    }
}
