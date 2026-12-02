
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AsseTrack - Histórico do Ativo</title>

    <link rel="stylesheet" href="{{ asset('css/ativos.css') }}">

    <style>
        .pagina-historico {
            display: flex;
            min-height: 100vh;
            background: #f4f7fb;
        }

        .pagina-historico .menu-lateral {
            position: sticky;
            top: 0;
            height: 100vh;
            flex-shrink: 0;
        }

        .conteudo-hist {
            flex: 1;
            min-width: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
        }

        .sub {
            color: #7a8aa0;
            font-size: 13px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .conteudo-hist h1 {
            margin: 5px 0;
            font-size: 29px;
            color: #0f1b2d;
        }

        .descricao {
            color: #7a8aa0;
            margin-bottom: 24px;
        }

        .dados-ativo {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 24px;
        }

        .card-ativo {
            flex: 1;
            min-width: 180px;
            background: #fff;
            padding: 18px;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .card-ativo span {
            color: #7a8aa0;
            font-size: 14px;
        }

        .card-ativo strong {
            display: block;
            margin-top: 8px;
            color: #0f1b2d;
            font-size: 19px;
        }

        .caixa-hist {
            background: #fff;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .caixa-hist h2 {
            margin-top: 0;
            color: #0f1b2d;
            font-size: 20px;
        }

        .tabela-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            text-align: left;
            padding: 13px 10px;
            background: #f4f7fb;
            color: #5b6b82;
            font-size: 14px;
        }

        td {
            padding: 15px 10px;
            border-bottom: 1px solid #edf1f7;
            color: #0f1b2d;
            font-size: 14px;
        }

        .vazio {
            text-align: center;
            padding: 30px;
            color: #7a8aa0;
        }

        .botao-voltar {
            display: inline-block;
            margin-bottom: 22px;
            padding: 10px 16px;
            background: #0b5ed7;
            color: white;
            border-radius: 8px;
            text-decoration: none;
        }

        @media (max-width: 650px) {
            .conteudo-hist {
                padding: 20px;
            }

            .conteudo-hist h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<div class="pagina-historico">

    @include('partials.sidebar')

    <main class="conteudo-hist">

        <a href="{{ route('ativos.show', $ativo->id) }}"
           class="botao-voltar">
            ← Voltar aos detalhes
        </a>

        <div class="sub">Gestão de equipamentos</div>

        <h1>Histórico do ativo</h1>

        <p class="descricao">
            Confira todas as movimentações registradas para este equipamento.
        </p>

        <div class="dados-ativo">

            <div class="card-ativo">
                <span>Nome do equipamento</span>
                <strong>{{ $ativo->nome }}</strong>
            </div>

            <div class="card-ativo">
                <span>Patrimônio</span>
                <strong>{{ $ativo->patrimonio ?? 'Não informado' }}</strong>
            </div>

            <div class="card-ativo">
                <span>Local atual</span>
                <strong>{{ $ativo->local?->nome ?? 'Não informado' }}</strong>
            </div>

            <div class="card-ativo">
                <span>Total de movimentações</span>
                <strong>{{ $historicos->count() }}</strong>
            </div>

        </div>

        <section class="caixa-hist">

            <h2>Movimentações registradas</h2>

            <div class="tabela-container">

                <table>
                    <thead>
                        <tr>
                            <th>Origem</th>
                            <th>Destino</th>
                            <th>Usuário</th>
                            <th>Observação</th>
                            <th>Data e hora</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse ($historicos as $h)

                        <tr>
                            <td>
                                {{ $h->localAnterior?->nome ?? 'Sem local' }}
                            </td>

                            <td>
                                {{ $h->localNovo?->nome ?? 'Sem local' }}
                            </td>

                            <td>
                                {{ $h->usuario?->name ?? 'Usuário removido' }}
                            </td>

                            <td>
                                {{ $h->descricao ?? 'Sem observação' }}
                            </td>

                            <td>
                                {{ $h->data_movimentacao
                                    ? \Carbon\Carbon::parse($h->data_movimentacao)->format('d/m/Y H:i')
                                    : 'Não informado' }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="vazio">
                                Nenhuma movimentação registrada para este ativo.
                            </td>
                        </tr>

                    @endforelse

                    </tbody>
                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
