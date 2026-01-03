<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Consulado;

class ConsuladosController extends Controller
{
    /**
     * Retorna a lista de Consulados.
     */
    public function index()
    {
        $consulados = Consulado::orderBy('nm_consulado', 'asc')->get(['id_consulado', 'nm_consulado']);
        return response()->json($consulados);
    }
}
