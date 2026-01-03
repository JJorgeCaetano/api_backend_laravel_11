<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServicoResource;
use App\Models\Servico; // O nome do seu modelo de Serviço
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TbServicoController extends Controller
{
    /**
     * Exibe uma lista paginada e pesquisável de serviços.
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        $query = Servico::with('setor');
        $query->where('id_empresa', 526);

        // ✅ CORREÇÃO: Corrigido o erro de digitação de 'wheAn' para 'when'.
        $query->when($search, function ($q) use ($search) {
            return $q->where(function ($subQuery) use ($search) {
                $subQuery->where('nm_lst_servico', 'like', "%{$search}%")
                         ->orWhereHas('setor', function ($relationQuery) use ($search) {
                             $relationQuery->where('nm_setor', 'like', "%{$search}%");
                         });
            });
        });
        
        $servicosPaginados = $query->orderBy('id_lst_servico', 'desc')->paginate($perPage);

        return ServicoResource::collection($servicosPaginados);
    }

    /**
     * Exibe um serviço específico.
     */
    public function show(Servico $servico)
    {
        return new ServicoResource($servico->load('setor'));
    }

    /**
     * Remove um serviço (Soft Delete).
     */
    public function destroy(Servico $servico)
    {
        $servico->delete();
        return response()->noContent();
    }

    /**
     * Fornece uma lista completa de todos os serviços para exportação em Excel.
     */
    public function export(Request $request)
    {
        $search = $request->input('search');
        $query = Servico::with('setor');
        $query->where('id_empresa', 526);

        // ✅ CORREÇÃO: Corrigido o erro de digitação de 'wheAn' para 'when'.
        $query->when($search, function ($q) use ($search) {
            return $q->where(function ($subQuery) use ($search) {
                $subQuery->where('nm_lst_servico', 'like', "%{$search}%")
                         ->orWhereHas('setor', function ($relationQuery) use ($search) {
                             $relationQuery->where('nm_setor', 'like', "%{$search}%");
                         });
            });
        });

        $todosOsServicos = $query->orderBy('id_lst_servico', 'desc')->get();

        return ServicoResource::collection($todosOsServicos);
    }

    /**
     * Gera um PDF com a lista completa de todos os serviços.
     */
     public function exportPDF(Request $request)
    {
        $search = $request->input('search');
        $query = Servico::with('setor');
        $query->where('id_empresa', 526);
        
        $query->when($search, function ($q) use ($search) {
            return $q->where(function ($subQuery) use ($search) {
                $subQuery->where('nm_lst_servico', 'like', "%{$search}%")
                         ->orWhereHas('setor', function ($relationQuery) use ($search) {
                             $relationQuery->where('nm_setor', 'like', "%{$search}%");
                         });
            });
        });
        $todosOsServicos = $query->orderBy('id_lst_servico', 'desc')->get();

        $pdf = app('dompdf.wrapper')->loadView('pdfs.servicos', ['servicos' => $todosOsServicos])
                                   ->setPaper('a4', 'portrait');

        return $pdf->stream('relatorio-servicos.pdf');
    }
}
