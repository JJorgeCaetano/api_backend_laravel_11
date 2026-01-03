<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Serviços</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { 
        border: 1px solid #ccc; 
        padding: 8px; 
        text-align: left; 
        color: #000; /* Adicione esta linha para texto preto */
    }
        h1 { text-align: center; }
    </style>
</head>
<body>
    <h1>Relatório de Serviços</h1>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Serviço</th>
                <th>Setor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($servicos as $servico)
            <tr>
                <td>{{ $servico->id_lst_servico }}</td>
                <td>{{ $servico->setor->nm_setor ?? 'N/A' }}</td>
                <td>{{ $servico->nm_lst_servico }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" style="text-align: center;">Nenhum serviço encontrado.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>