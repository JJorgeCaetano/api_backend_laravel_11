<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardResumoPedidosController extends Controller
{
    /**
     * GET /api/dashboard/resumo-pedidos-anual?ano=YYYY
     * Requer JWT (auth:api ou jwt.auth).
     * Retorna "cards" + "monthlyData" apenas do usuário autenticado e sua id_empresa.
     */
    public function resumoPedidosAnual(Request $request)
    {
        $user = Auth::user(); // com JWT: auth('api')->user() também funciona
        if (!$user || !isset($user->id_empresa)) {
            return response()->json(['message' => 'Usuário não autorizado ou sem ID de empresa.'], 403);
        }

        $userId    = (int) $user->id;
        $empresaId = (int) $user->id_empresa;
        $ano       = (int) ($request->query('ano') ?? now()->year);

        // 🔧 AJUSTE ESTES NOMES CONFORME O SEU SCHEMA
        $T_PEDIDOS = 'tb_pedidos';
        $COL_EMP   = 'id_empresa';
        $COL_USER  = 'created_by';   // troque p/ 'id_user' ou 'user_id' se for o seu caso
        $COL_SIT   = 'id_situacao';  // 1=Em Andamento, 2=Concluída, 3=Cancelada, 4=Faturada (exemplo)
        $COL_DATA  = 'dt_situacao';  // troque p/ 'created_at' ou 'dt_pedido' se necessário

        // ===== Base filtrada por empresa + usuário + ano =====
        $base = DB::table("$T_PEDIDOS as p")
            ->where("p.$COL_EMP",  $empresaId)
            ->where("p.$COL_USER", $userId)
            ->whereYear("p.$COL_DATA", $ano);

        // Totais por situação
        $totais = (clone $base)
            ->selectRaw("
                SUM(CASE WHEN p.$COL_SIT = 1 THEN 1 ELSE 0 END) AS emAndamento,
                SUM(CASE WHEN p.$COL_SIT = 2 THEN 1 ELSE 0 END) AS concluida,
                SUM(CASE WHEN p.$COL_SIT = 3 THEN 1 ELSE 0 END) AS cancelada,
                SUM(CASE WHEN p.$COL_SIT = 4 THEN 1 ELSE 0 END) AS faturada
            ")
            ->first();

        // Mensal por situação
        $monthly = (clone $base)
            ->selectRaw("MONTH(p.$COL_DATA) AS mes, p.$COL_SIT AS situacao, COUNT(*) AS total")
            ->groupBy('mes', 'situacao')
            ->orderBy('mes')
            ->get();

        // Shape esperado pelo front
        $cards = [
            'emAndamento' => (int) ($totais->emAndamento ?? 0),
            'concluida'   => (int) ($totais->concluida   ?? 0),
            'cancelada'   => (int) ($totais->cancelada   ?? 0),
            'faturada'    => (int) ($totais->faturada    ?? 0),
        ];

        // sempre 12 meses
        $emptyYear = fn() => collect(range(1, 12))->map(fn($m)=> ['mes'=>$m,'total'=>0])->values()->all();
        $monthlyData = [
            'emAndamento' => $emptyYear(),
            'concluida'   => $emptyYear(),
            'cancelada'   => $emptyYear(),
            'faturada'    => $emptyYear(),
        ];

        foreach ($monthly as $row) {
            $mes = (int) $row->mes; $sit = (int) $row->situacao; $qt = (int) $row->total;
            $i = $mes - 1;
            if ($sit === 1) $monthlyData['emAndamento'][$i]['total'] = $qt;
            if ($sit === 2) $monthlyData['concluida'][$i]['total']   = $qt;
            if ($sit === 3) $monthlyData['cancelada'][$i]['total']   = $qt;
            if ($sit === 4) $monthlyData['faturada'][$i]['total']    = $qt;
        }

        return response()->json([
            'ano'         => $ano,
            'user'        => ['id' => $userId, 'id_empresa' => $empresaId],
            'cards'       => $cards,
            'monthlyData' => $monthlyData,
        ]);
    }
}
