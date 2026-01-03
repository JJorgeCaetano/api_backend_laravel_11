<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>OS Nº {{ $pedido->id_pedido }}</title>
    <style>
    * {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt;
    }
    @page {
        margin: 100px 50px;
    }
    body {
        margin: 0;
        padding: 0;
    }
    hr {
        height: 1px;
        background: #000;
        border: none;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    .text-right {
        text-align: right;
    }
    .text-center {
        text-align: center;
    }
    .bold {
        font-weight: bold;
    }
    .header {
        position: fixed;
        top: -80px;
        left: 0;
        right: 0;
        width: 100%;
    }
    .header .logo {
        float: left;
    }
    .header .logo img {
        width: 50px;
    }
    .header .info {
        font-weight: bold;
        font-size: 10pt;
        margin-left: 60px;
    }
    .footer {
        position: fixed;
        bottom: -50px;
        left: 0;
        width: 100%;
        text-align: right;
    }
    .footer .page-number:after {
        content: "Página " counter(page);
    }
    .section {
        margin-bottom: 20px;
    }
    .section-title {
        background-color: #f0f0f0;
        padding: 5px;
        font-weight: bold;
        margin-bottom: 10px;
        text-align: center;
    }
    /* ✅ ALTERAÇÃO: Borda removida daqui */
    .details-table td {
        padding: 5px;
    }
    .items-table th, .items-table td {
        padding: 5px;
        vertical-align: top;
    }
    /* ✅ ALTERAÇÃO: Borda removida daqui */
    .items-table {
        /* border: 1px solid #ddd; -- Linha removida */
    }
    .items-table thead tr {
        background-color: #f0f0f0;
        border-bottom: 2px solid #ccc; /* Mantém uma linha só no cabeçalho */
    }
    /* ✅ ALTERAÇÃO: Borda removida daqui */
    .items-table td {
        /* border-bottom: 1px solid #eee; -- Linha removida */
    }
    .items-table tbody tr:last-child td {
        border-bottom: none;
    }
    .total-geral-table {
        margin-top: 25px;
    }
    .total-geral-table td {
        border: none;
        padding: 5px;
        font-size: 12pt;
    }

    


</style>
</head>
<body>

    <!-- CABEÇALHO FIXO -->
    <div class="header">
        <div class="logo">
          <img src="{{ public_path('logo/logo_mrs_1.jpg') }}" alt="Logo" style="width: 55px; height: 60px; padding-top: 2px">
        </div>
       
        <div class="info">
            <table class="info-table">
                {{-- Linha 1 --}}
                <tr>
                   <td>{{ $pedido->empresa?->tipoMrs?->nm_tp_mrs ?? 'Tipo não definido' }}</td>
                   <td>{{ $pedido->empresa?->tipoEmpresa?->nm_tp_empresa }}</td>
                    <td class="text-right">Nº: <strong>{{ $pedido->id_pedido }}</strong></td>
                    
                </tr>

{{-- Linha 2 --}}
                <tr>

                <td class="value ">Abertura:{{ $pedido->dt_abertura ? \Carbon\Carbon::parse($pedido->dt_abertura)->format('d/m/Y') : '' }}</td>
                 <td class="value"> {{ $pedido->divisao?->nm_divisao ?? 'N/A' }}</td>
                 <td class="value text-right ">{{ $pedido->mrsContato?->nm_mrs_contato ?? 'N/A' }}</td>
            </tr>
                
                
                {{-- Linha 3 --}}
                <tr>
                   <td class="value">Parceiro: {{ $pedido->parceiro?->nm_parceiro ?? 'N/A' }}</td>
                    <td class="value   ">{{ $pedido->situacao?->nm_situacao ?? 'N/A' }}</td>
                    
                 
                    <td class="value text-right">Data Situação: {{ $pedido->dt_situacao ? \Carbon\Carbon::parse($pedido->dt_situacao)->format('d/m/Y') : '' }}</td>
                </tr>
            </table>
        </div>
        
     <hr style="margin-top: 8px;">
    </div>

    <!-- RODAPÉ FIXO -->
    <div class="footer">
        <hr>
        <div class="page-number"></div>
    </div>

    <!-- CONTEÚDO PRINCIPAL -->
    <main>
        
    <div class="section details-table">
           <table>
    <tr>
        <!-- Informações da Empresa -->
       
        <td class="bold" style="padding-right: 30px;">{{ $pedido->empresa?->nm_empresa ?? '' }}</td>
        
        <!-- Informações do Grupo -->
        <td style="padding-right: 1px;">Grupo:</td>
        <td class="bold">{{ $pedido->grupo?->nm_grp_particular ?? 'N/A' }}</td>
    </tr>
</table>
        </div>

        <!-- Dentro de resources/views/pdfs/pedido.blade.php -->



        <table style="width: 100%; border: none;">
            <tr>
                
                <td style="width: 50%; vertical-align: top; padding-right: 10px;">
                    <div class="section">
                       
            <div class="section-title">Titulares</div>
            <table class="items-table">
              @forelse($pedido->titulares as $titular)
                <tr>
               <td>{{ $titular->nm_titular }}</td>
            </tr>
               @empty
          <tr>
              <td style="border: none; text-align:center;">-</td>
            </tr>
             @endforelse
            </table>

                    </div>
                </td>
                <td style="width: 50%; vertical-align: top; padding-left: 10px;">
                    <div class="section">
                        
                    <div class="section-title">Dependentes</div>
<table class="items-table">
    @forelse($pedido->dependentes as $dependente)
        <tr>
            <td>{{ $dependente->nm_dependente }}</td>
        </tr>
    @empty
        <tr>
            <td style="border: none; text-align:center;">-</td>
        </tr>
    @endforelse
</table>
                </td>
            </tr>
        </table>
        
        <!-- SEÇÃO DE SERVIÇOS ADAPTADA -->
        <div class="section servicos">
           
            <table class="items-table">
                <thead>
                    <tr>
                        <th width="45%">SERVIÇO</th>
                        <th>UF</th>
                        <th>CONSULADO</th>
                        <th class="text-right" width="30%">VAL R$</th>
                        <th class="text-center" width="15%">QNT</th>
                        <th class="text-right" width="90px">TOTAL R$</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalServicos = 0; @endphp
                    @forelse($pedido->pedidoServicos ?? [] as $pivot)
                        @php $linhaTotal = ($pivot->preco_serv ?? 0) * ($pivot->serv_quant ?? 0); @endphp
                        <tr>
                            <td>{{ $pivot->servico?->nm_lst_servico ?? 'N/A' }}</td>
                            <td class="text-center">{{ $pivot->estado?->sigla_estado ?? 'N/A' }}</td>
                            <td class="text-center">{{ $pivot->consulado?->nm_consulado ?? 'N/A' }}</td>
                            <td class="text-right"> {{ number_format(($pivot->preco_serv ?? 0) / 100, 2, ',', '.') }}</td>
                            <td class="text-center">{{ $pivot->serv_quant ?? 0 }}</td>
                            <td class="text-right"> {{ number_format($linhaTotal / 100, 2, ',', '.') }}</td>
                        </tr>
                        @php $totalServicos += $linhaTotal; @endphp
                    @empty
                        <tr><td colspan="6" class="text-center">- Sem serviços associados -</td></tr>
                    @endforelse
                </tbody>
                @if($totalServicos > 0)
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-right bold">TOTAL SERVIÇOS:</td>
                            <td class="text-right bold">R$ {{ number_format($totalServicos / 100, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
<br> 
        <!-- SEÇÃO DE DESPESAS ADAPTADA -->
        <div class="section despesas" style="margin-top: 20px">
           
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="text-center" width="15%">DATA</th>
                        <th width="20%">RECIBO</th>
                        <th width="30%">DESPESA</th>
                        <th class="text-right" width="15%">VAL R$</th>
                        <th class="text-center" width="5%">QNT</th>
                        <th class="text-right" width="20%">TOTAL R$</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalDespesas = 0; @endphp
                    @forelse($pedido->pedidoDespesas ?? [] as $pivot)
                        @php $linhaTotal = ($pivot->desp_v_unit ?? 0) * ($pivot->desp_quant ?? 0); @endphp
                        <tr>
                            <td class="text-center">{{ $pivot->dt_despesa ? \Carbon\Carbon::parse($pivot->dt_despesa)->format('d/m/Y') : '' }}</td>
                            <td>{{ $pivot->despesa_recibo }}</td>
                            <td>{{ $pivot->despesa?->nm_lst_despesa ?? 'N/A' }}</td>
                            <td class="text-right"> {{ number_format(($pivot->desp_v_unit ?? 0) / 100, 2, ',', '.') }}</td>
                            <td class="text-center">{{ $pivot->desp_quant ?? 0 }}</td>
                            <td class="text-right"> {{ number_format($linhaTotal / 100, 2, ',', '.') }}</td>
                        </tr>
                        @php $totalDespesas += $linhaTotal; @endphp
                    @empty
                        <tr><td class="text-center" colspan="6">- Sem despesas associadas -</td></tr>
                    @endforelse
                </tbody>
                @if($totalDespesas > 0)
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-right bold">TOTAL DESPESAS:</td>
                            <td class="text-right bold">R$ {{ number_format($totalDespesas / 100, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- BLOCO FINAL COM TOTAL GERAL -->
        <table class="total-geral-table">
            @php
                $totalGeral = $totalServicos + $totalDespesas;
            @endphp
            @if($totalGeral > 0)
                <tr>
                    <td class="text-right bold" style="font-size: 14pt;">TOTAL GERAL:</td>
                    <td class="text-right bold" style="font-size: 14pt; border-top: 2px solid #000; border-bottom: 2px double #000;" width="120px">
                        R$ {{ number_format($totalGeral / 100, 2, ',', '.') }}
                    </td>
                </tr>
            @endif
        </table>
    </main>

</body>
</html>
