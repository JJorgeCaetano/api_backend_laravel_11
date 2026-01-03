<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\FormDependenciesController;
use App\Http\Controllers\PrazoController;
use App\Http\Controllers\PedidoController;

use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\TitularController;
use App\Http\Controllers\Api\DependenteController;
use App\Http\Controllers\Api\DespesaController;
use App\Http\Controllers\Api\SelectOptionsController;
use App\Http\Controllers\Api\ConsultarController;
use App\Http\Controllers\Api\ServicoController;
use App\Http\Controllers\Api\SetorController;
use App\Http\Controllers\Api\UpdateTitularController;
use App\Http\Controllers\ConsuladosController;
use App\Http\Controllers\CslRelatorioMensalController;
use App\Http\Controllers\DashboardPrazosController;
use App\Http\Controllers\DashboardResumoPedidosController;
use App\Http\Controllers\PedidoTesteController;
use App\Http\Controllers\PedidoTitularController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\RelatorioEmpresaController;
use App\Http\Controllers\StoreTitularController;
use App\Http\Controllers\UpdateDependenteController;
use App\Http\Controllers\UpdatePedidoServicoController;
use App\Http\Controllers\UpdatePedidoTesteController;
use App\Http\Controllers\UpdatePedidoTitularController;
use App\Http\Controllers\UpdateServicoController;

use App\Http\Controllers\StoreDependenteController;
use App\Http\Controllers\StorePedidoDependenteController;
use App\Http\Controllers\StorePedidoDespesaController;
use App\Http\Controllers\StorePedidoServicoController;
use App\Http\Controllers\StorePedidoTesteController;
use App\Http\Controllers\StorePedidoTitularController;
use App\Http\Controllers\StoreServicoController;
use App\Http\Controllers\TbServicoController;

use App\Http\Requests\StoreTitularRequest;
use App\Models\Dependente;
use App\Models\TbServico;
use Soap\Url;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Reorganizado por blocos. Nada foi excluído; apenas removidas duplicatas
| e agrupado por contexto para facilitar manutenção.
*/

/* ===========================
 * PUBLIC (sem autenticação)
 * =========================== */

// Auth
Route::post('login', [AuthController::class, 'login'])->name('login');
Route::post('refresh',  [AuthController::class, 'refresh']);
// Export público (mantido conforme original)
Route::get('pedidos-teste/{pedidoTeste}/export-pdf', [PedidoTesteController::class, 'exportPdf'])
    ->name('pedidos-teste.export-pdf');


/* ==================================
 * PROTECTED (requer auth:api / JWT)
 * ================================== */
Route::middleware('auth:api')->group(function () {

    /* ---- Menus ---- */
    Route::get('/menus', [MenuController::class, 'getMenus']);

    /* ---- Auth protegido ---- */
    Route::post('logout',   [AuthController::class, 'logout']);
    Route::post('register', [AuthController::class, 'register']);
    Route::get('me',        [AuthController::class, 'me']);

    /* ---- Users ---- */
    Route::apiResource('users', UserController::class);
    Route::get('users/excluidos/{user}', [UserController::class, 'showTrashed'])->name('users-excluidos');
    Route::post('users/{user}/restore',  [UserController::class, 'restore'])->name('users-restore');
    Route::get('users/only-trashed',     [UserController::class, 'listTrashed'])->name('users-only-trashed');

    /* ---- Selects / Listas ---- */
    // Empresas
    Route::get('/lista-empresas',                    [SelectOptionsController::class, 'indexListaEmpresas'])->name('lista-empresas');
    Route::get('/lista-empresas-show/{id}',          [SelectOptionsController::class, 'showListaEmpresas'])->name('lista-empresas-show');
    Route::get('/lista-empresas-titulares-show/{id}',[SelectOptionsController::class, 'showEmpresaTitulares'])->name('lista-empresas-titulares-show');

    // Empresa → Titulares (alias já existente)
    Route::get('/empresas/{empresa}/titulares', [SelectOptionsController::class, 'showEmpresaTitulares'])->name('empresas.titulares.show');

    // Titulares/Dependentes (listas)
    Route::get('/lista-titulares',       [SelectOptionsController::class, 'indexListaTitulares'])->name('lista-titulares');
    Route::get('/titulares/dependentes', [SelectOptionsController::class, 'indexListaDependentes']);

    // Outras listas
    Route::get('/lista-divisao',     [SelectOptionsController::class, 'indexListaDivisao'])->name('lista-divisao');
    Route::get('/lista-mrs-contato', [SelectOptionsController::class, 'indexListaMrsContato'])->name('lista-mrs-contato');
    Route::get('/lista-grupo',       [SelectOptionsController::class, 'indexListaGrupo'])->name('lista-grupo');
    Route::get('/lista-parceiro',    [SelectOptionsController::class, 'indexListaParceiro'])->name('lista-parceiro');
    Route::get('/lista-situacao',    [SelectOptionsController::class, 'indexListaSituacao'])->name('lista-situacao');

    /* ---- Titulares ---- */
    Route::apiResource('titulares', TitularController::class)->except(['store', 'update']);
    Route::post('titulares', StoreTitularController::class);
    Route::put('titulares/{titular:id_titular}', UpdateTitularController::class);

    /* ---- Dependentes ---- */
    Route::apiResource('dependentes', DependenteController::class)->except(['store', 'update']);
    Route::post('dependentes',                 StoreDependenteController::class);
    Route::put('dependentes/{dependente}',     UpdateDependenteController::class);

    /* ---- Setores & Serviços ---- */
    Route::get('/setores', [SetorController::class, 'index']);

    // Export de serviços
    Route::get('/servicos/export-pdf', [TbServicoController::class, 'exportPDF']);
    Route::get('/servicos/export',     [TbServicoController::class, 'export']);

    // Serviços (resource + store/update)
    Route::apiResource('servicos', TbServicoController::class)->except(['store', 'update']);
    Route::post('servicos',                       StoreServicoController::class);
    Route::put('servicos/{servico}',              UpdateServicoController::class);
    Route::patch('servicos/{servico}',            UpdateServicoController::class);

    /* ---- Despesas ---- */
    Route::apiResource('despesas', DespesaController::class);

    /* ---- Consultas ---- */
    Route::get('/titular-show', [ConsultarController::class, 'show'])->name('titular-show');
    Route::get('/empresa-show', [SelectOptionsController::class, 'showEmpresaTitulares'])->name('empresa-show');

    /* ---- Form dependencies ---- */
    Route::get('/form-dependencies/pedido-os',        [FormDependenciesController::class, 'getPedidoOSDependencies']);
    Route::get('/form-dependencies/os-table-filters', [FormDependenciesController::class, 'getOsTableFilters']);

    /* ---- Pedidos / OS ---- */
    // Pedidos-teste (resource parcial + store/update)
    Route::apiResource('pedidos-teste', PedidoTesteController::class)
        ->except(['store', 'update'])
        ->parameters(['pedidos-teste' => 'pedidoTeste:id_pedido']);
    Route::post('pedidos-teste',                  StorePedidoTesteController::class);
    Route::put('pedidos-teste/{pedidoTeste}',     UpdatePedidoTesteController::class);

    // ✅ NOVAS ROTAS DO PEDIDOTESTECONTROLLER ADICIONADAS
    Route::get('/pedidos-teste/empresa/filtrados', [PedidoTesteController::class, 'indexEmpresa'])
         ->name('pedidos-teste.empresa.filtrados');
    
    // Rota para exportar PDF (PROTEGIDA) - adicional à rota pública existente
    Route::get('/pedidos-teste/{pedidoTeste}/exportar-pdf', [PedidoTesteController::class, 'exportPDF'])
         ->name('pedidos-teste.export-pdf.protected');

    // Rota adicional para listagem básica de pedidos por empresa
    Route::get('/pedidos-teste/empresa/lista', [PedidoTesteController::class, 'indexEmpresa'])
         ->name('pedidos-teste.empresa.lista');

    // Pedidos - Titulares
    Route::apiResource('pedidos-titulares', PedidoTitularController::class)->except(['store', 'update']);
    Route::post('pedidos-titulares',                 StorePedidoTitularController::class);
    Route::put('pedidos-titulares/{pedido_titular}', UpdatePedidoTitularController::class);
    Route::get('/form-dependencies/titular', [FormDependenciesController::class, 'getTitularDependencies']);

    // Pedidos - Dependentes, Serviços, Despesas
    Route::post('pedidos-dependentes',               StorePedidoDependenteController::class);

    Route::apiResource('pedidos-servicos', StorePedidoServicoController::class)->except(['store', 'update']);
    Route::post('pedidos-servicos',                    StorePedidoServicoController::class);
    Route::put('pedidos-servicos/{pedido_servico}',    UpdatePedidoServicoController::class);
    Route::get('/pedidos/por-empresa', [PedidoTesteController::class, 'indexEmpresa'])->name('pedidos.por-empresa');
    Route::post('pedidos-despesas',                    StorePedidoDespesaController::class);

    /* ===========================================
     * 🎯 CONTROLE DE PRAZOS - ROTAS EXISTENTES + NOVAS
     * =========================================== */
    
    Route::get('/prazos-controle', [PrazoController::class, 'index'])->name('prazos.controle');
Route::put('/prazos-controle/{id_servico}', [PrazoController::class, 'update'])->name('prazos.controle.update');
Route::get('/prazos-empresa', [PrazoController::class, 'indexPrazosEmpresas'])->name('prazos.empresa');
Route::put('/prazos/{id_titular}', [PrazoController::class, 'update'])->name('prazos.update');
Route::get('/prazos-renovacao',  [PrazoController::class, 'indexPrazosRenovacao']);
Route::get('/prazos-fora-prazo', [PrazoController::class, 'indexPrazosForaPrazo']);
Route::get('/pf-status-list', [PrazoController::class, 'getPfStatusList']);

// 🔹 Rotas de DEBUG (novas - para diagnóstico)
// Route::get('/prazos-controle/debug', [PrazoController::class, 'debugData']);
// Route::get('/prazos-controle/testar-conexao', [PrazoController::class, 'testarConexao']);



    // 🔹 Rotas EXISTENTES de suporte (mantidas)
    Route::get('/testar-invoices', [PrazoController::class, 'testarConexaoInvoices']);
    Route::get('/empresas-por-tipo', [PrazoController::class, 'listarEmpresasPorTipo']);
    Route::post('/atualizar-classificacoes-lote', [PrazoController::class, 'atualizarClassificacoesEmLote']);

    // 🆕 ROTAS NOVAS (adicionadas sem conflito)
    Route::post('/titulares/{id_pedido}/atualizar-classificacao', [PrazoController::class, 'atualizarClassificacaoTitular']);

    /* ---- Relatórios ---- */
    Route::get('/csl-relatorio-mensal', [CslRelatorioMensalController::class, 'index'])->name('relatorios.csl-mensal');
    Route::get('/relatorio/documentacao', [RelatorioController::class, 'documentacao'])->name('relatorios.documentacao');
    Route::get('/relatorio/emigracao', [RelatorioController::class, 'emigracao'])->name('relatorios.emigracao');
    Route::get('/relatorio/processual', [RelatorioController::class, 'processual'])->name('relatorios.processual');
    Route::get('/relatorio/relocation', [RelatorioController::class, 'relocation'])->name('relatorios.relocation');
    Route::get('/dashboard/resumo-pedidos-anual', [RelatorioController::class, 'resumoPedidosAnual'])->name('dashboard.resumo-pedidos-anual');
    Route::get('/dashboard/resumo-pedidos-anual-empresa', [RelatorioController::class, 'resumoPedidosAnualEmpresa'])->name('dashboard.resumo-pedidos-anual-empresa');
    
    /* ---- Consulados ---- */
    Route::get('/consulados', [ConsuladosController::class, 'index'])->name('consulados');

    /* ---- Form dependencies (mantidas) ---- */
    Route::get('/form-dependencies/pedido-os',        [FormDependenciesController::class, 'getPedidoOSDependencies']);
    Route::get('/form-dependencies/os-table-filters', [FormDependenciesController::class, 'getOsTableFilters']);

   

});