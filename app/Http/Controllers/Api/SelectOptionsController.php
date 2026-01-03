<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dependente;
use App\Models\Divisao;
use App\Models\GrupoParticular;
use App\Models\MrsContato;
use App\Models\Parceiro;
use App\Models\Empresa;
use App\Models\Situacao;
use App\Models\Titular;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SelectOptionsController extends Controller
{
    /**
     * Retorna a lista de Divisões.
     * No modo 'create', remove a opção "NENHUM" (assumindo ID 2).
     */
    public function indexListaDivisao(Request $request)
    {
        $contexto = $request->input('contexto', 'create');
        $query = Divisao::query();

        if ($contexto === 'create') {
            // Assumindo que o ID de "NENHUM" na sua tabela de divisões é 2
            $query->where('id_divisao', '!=', 2);
        }

        $registros = $query->orderBy('nm_divisao', 'asc')->get(['id_divisao', 'nm_divisao']);
        return response()->json($registros);
    }

    /**
     * Retorna a lista de Contatos MRS.
     * No modo 'create', remove a opção "NENHUM" (assumindo ID 1).
     */
    public function indexListaMrsContato(Request $request)
    {
        $contexto = $request->input('contexto', 'create');
        $query = MrsContato::where('status', 1);

        if ($contexto === 'create') {
            $query->where('id_mrs_contato', '!=', 1);
        }

        $registros = $query->orderBy('nm_mrs_contato', 'asc')->get(['id_mrs_contato', 'nm_mrs_contato']);
        return response()->json($registros);
    }

    /**
     * Retorna a lista de Grupos.
     * No modo 'create', remove a opção "NENHUM" (assumindo ID 11).
     */
    public function indexListaGrupo(Request $request)
    {
        $contexto = $request->input('contexto', 'create');
        $query = GrupoParticular::where('status', 1);

        if ($contexto === 'create') {
            // Assumindo que o ID de "NENHUM" na sua tabela de grupos é 11
            $query->where('id_grp_part', '!=', 11);
        }

        $registros = $query->orderBy('nm_grp_particular', 'asc')->get(['id_grp_part', 'nm_grp_particular']);
        return response()->json($registros);
    }

    /**
     * Retorna a lista de Parceiros.
     * No modo 'create', remove a opção "NENHUM" (assumindo ID 1).
     */
    public function indexListaParceiro(Request $request)
    {
        $contexto = $request->input('contexto', 'create');
        $query = Parceiro::query();

        if ($contexto === 'create') {
            // É mais seguro e performático filtrar pelo ID
            $query->where('id_parceiro', '!=', 1);
        }

        $registros = $query->orderBy('nm_parceiro', 'asc')->get(['id_parceiro', 'nm_parceiro']);
        return response()->json($registros);
    }

    /**
     * Retorna a lista de Empresas.
     */
    public function indexListaEmpresas()
    {
        // Este select não parece precisar da lógica de contexto, mas pode ser adicionada se necessário.
        $registros = Empresa::orderBy('nm_empresa', 'asc')->get(['id_empresa', 'nm_empresa']);
        return response()->json($registros);
    }


    //ROTA 1 SELECT TITULARES
    public function indexListaTitulares()
    {
        $registro = Titular::orderBy('nm_titular', 'asc')->get(['id_titular', 'nm_titular']);
        return response()->json($registro);
    }

    /**
     * Retorna os titulares de uma empresa específica.
     */
  public function showEmpresaTitulares(Empresa $empresa): JsonResponse
{
    $rows = Titular::query()
        ->where('id_empresa', (int) $empresa->id_empresa)
        ->select([
            'id_titular',
            DB::raw("UPPER(TRIM(COALESCE(nm_titular, ''))) AS nm_titular"),
        ])
        ->orderBy('nm_titular') // ordena já pelo alias
        ->get();

    return response()->json($rows);
}
    /**
     * ✅ MÉTODO CORRIGIDO:
     * Retorna a lista de dependentes para um ou mais titulares.
     */
    public function indexListaDependentes(Request $request)
    {
        // 1. Valida se o parâmetro 'ids' foi enviado
        $validated = $request->validate([
            'ids' => 'required|string',
        ]);

        // 2. Converte a string de IDs (ex: "33,45,51") num array
        $titularIds = explode(',', $validated['ids']);

        // 3. Busca todos os dependentes cujo 'id_titular' esteja nesse array
        $dependentes = Dependente::whereIn('id_titular', $titularIds)
                                 ->orderBy('nm_dependente', 'asc')
                                 ->get();
        
        return response()->json($dependentes);
    }

     public function indexListaSituacao()
    {
        // Este select não parece precisar da lógica de contexto, mas pode ser adicionada se necessário.
        $registros = Situacao::orderBy('nm_situacao', 'desc')->get(['id_situacao', 'nm_situacao']);
        return response()->json($registros);
    }

}
