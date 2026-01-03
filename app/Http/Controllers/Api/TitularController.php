<?php
// app/Http/Controllers/Api/TitularController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Titular;

class TitularController extends Controller
{
    public function index(Request $request)
    {
        $perPage  = (int) $request->input('per_page', 10);
        $search   = $request->input('search');
        $sortBy   = $request->input('sortBy', 'id_titular');
        $sortType = $request->input('sortType', 'asc');

        $query = Titular::with(['empresa', 'consulado']);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nm_titular', 'like', "%{$search}%")
                  ->orWhere('passaport', 'like', "%{$search}%")
                  ->orWhere('nm_rnm', 'like', "%{$search}%");
            });
        }

        if ($sortBy) {
            $query->orderBy($sortBy, $sortType === 'desc' ? 'desc' : 'asc');
        }

        $pag = $query->paginate($perPage);

        // mapeia incluindo dt_nascimento e dt_validade
        $items = $pag->map(function ($t) {
            return [
                'id_titular'    => $t->id_titular,
                'nm_titular'    => $t->nm_titular,
                'passaport'     => $t->passaport,
                'nm_rnm'        => $t->nm_rnm,
                'id_empresa'    => $t->id_empresa,
                'nm_empresa'    => $t->empresa->nm_empresa ?? '',
                'id_consulado'  => $t->id_consulado,
                'nm_consulado'  => $t->consulado->nm_consulado ?? '',
                'dt_nascimento' => optional($t->dt_nascimento)->format('Y-m-d'),
                'dt_validade'   => optional($t->dt_validade)->format('Y-m-d'),
                'created_at'    => $t->created_at,
            ];
        });

        return response()->json([
            'data'  => $items,
            // ✅ entregue também total na raiz (o seu front lê isso)
            'total' => $pag->total(),
            // mantém meta se quiser
            'meta'  => [
                'total'        => $pag->total(),
                'per_page'     => $pag->perPage(),
                'current_page' => $pag->currentPage(),
                'last_page'    => $pag->lastPage(),
            ],
        ]);
    }

    // show() pode continuar como está, só garanta que carrega relações
}
