<?php

namespace App\Http\Controllers;

use App\Models\Divisao;
use App\Models\MrsContato;
use App\Models\GrupoParticular;
use App\Models\Parceiro;
use App\Models\Empresa;
use App\Models\Servico;
use App\Models\Despesa;
use App\Models\Situacao;
use App\Models\Estado;
use App\Models\Consulado;
use App\Models\Status;

use Illuminate\Http\Request;

class FormDependenciesController extends Controller
{
    /**
     * Retorna todos os dados necessários para o formulário de Pedido de OS.
     */
    public function getPedidoOSDependencies(Request $request)
    {
        $contexto = $request->input('contexto', 'create');

        $divisoesQuery = Divisao::query();
        if ($contexto === 'create') {
            $divisoesQuery->where('id_divisao', '!=', 2);
        }

        $mrsContatosQuery = MrsContato::where('status', 1);
        if ($contexto === 'create') {
            $mrsContatosQuery->where('id_mrs_contato', '!=', 1);
        }

        $gruposQuery = GrupoParticular::where('status', 1);
        if ($contexto === 'create') {
            $gruposQuery->where('id_grp_part', '!=', 11);
        }

        $parceirosQuery = Parceiro::query();
        if ($contexto === 'create') {
            $parceirosQuery->where('id_parceiro', '!=', 1);
        }

        $divisoes = $divisoesQuery->orderBy('nm_divisao', 'asc')->get(['id_divisao as id', 'nm_divisao as name']);
        $mrsContatos = $mrsContatosQuery->orderBy('nm_mrs_contato', 'asc')->get(['id_mrs_contato as id', 'nm_mrs_contato as name']);
        $grupos = $gruposQuery->orderBy('nm_grp_particular', 'asc')->get(['id_grp_part as id', 'nm_grp_particular as name']);
        $parceiros = $parceirosQuery->orderBy('nm_parceiro', 'asc')->get(['id_parceiro as id', 'nm_parceiro as name']);

        $empresas = Empresa::orderBy('nm_empresa', 'asc')->get(['id_empresa as id', 'nm_empresa as name']);
        $servicos = Servico::where('id_empresa', 526)
                           ->orWhereNull('id_empresa')
                           ->orderBy('nm_lst_servico', 'asc')
                           ->get(['id_lst_servico', 'nm_lst_servico']);

        $despesas = Despesa::orderBy('nm_lst_despesa', 'asc')->get(['id_lst_despesa', 'nm_lst_despesa']);
        $situacoes = Situacao::orderBy('nm_situacao', 'asc')->get(['id_situacao as id', 'nm_situacao as name']);

        $estados = Estado::orderBy('nm_estado', 'asc')->get(['id_estado', 'nm_estado', 'sigla_estado']);
        $consulados = Consulado::orderBy('nm_consulado', 'asc')->get(['id_consulado', 'nm_consulado']);

        return response()->json([
            'divisoes' => $divisoes,
            'contatosMrs' => $mrsContatos,
            'grupos' => $grupos,
            'parceiros' => $parceiros,
            'empresas' => $empresas,
            'servicos' => $servicos,
            'despesas' => $despesas,
            'situacoes' => $situacoes,
            'estados' => $estados,
            'consulados' => $consulados,
        ]);
    }

    /**
     * ✅ ADICIONADO: Retorna os dados necessários para o formulário de Titular.
     */
    public function getTitularDependencies()
    {
        $empresas = Empresa::orderBy('nm_empresa', 'asc')->get(['id_empresa as id', 'nm_empresa as name']);
        $consulados = Consulado::orderBy('nm_consulado', 'asc')->get(['id_consulado', 'nm_consulado']);

        return response()->json([
            'empresas' => $empresas,
            'consulados' => $consulados,
        ]);
    }
}
