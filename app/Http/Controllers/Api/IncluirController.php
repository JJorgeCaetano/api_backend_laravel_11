<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\tb_lista_despesas;
use Illuminate\Http\Request;

class IncluirController extends Controller
{
    

private $registro;
    public function __construct(tb_lista_despesas $registro){
       $this->registro = $registro;
    }
    
        public function storeDespesas(Request $request) {
            $registro = new tb_lista_despesas();
            $registro->name = $request->name;
            $registro->save();
        
            return response()->json([
                "message" => "Registro criando com sucesso!"
            ], 201);
          }

}
