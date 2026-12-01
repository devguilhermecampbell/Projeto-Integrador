<?php

namespace App\Http\Controllers;

use App\Models\Ativo;
use App\Models\Historico;
use App\Models\Local;
use Illuminate\Http\Request;

class MapaController extends Controller
{
    public function index(Request $request)
    {
        return view('mapa', [
            'dados' => $this->montarDados($request->user()->id),
            'configMapa' => [
                'centro' => config('mapa.centro'),
                'zoom' => config('mapa.zoom'),
                'atualizacaoSegundos' => config('mapa.atualizacao_segundos'),
            ],
        ]);
    }

    // JSON consultado pelo mapa a cada alguns segundos
    public function dados(Request $request)
    {
        return response()->json(
            $this->montarDados($request->user()->id)
        );
    }

    private function montarDados(int $userId): array
    {
        $limite = now()->subHours(72);

        // Busca somente os ativos cadastrados pelo usuário conectado
        $ativos = Ativo::where('user_id', $userId)
            ->with('local')
            ->orderBy('nome')
            ->get();

        $idsAtivos = $ativos->pluck('id');

        // Busca somente o histórico dos ativos desse usuário
        $ultimos = Historico::with('usuario')
            ->whereIn('ativo_id', $idsAtivos)
            ->orderByDesc('data_movimentacao')
            ->get()
            ->unique('ativo_id')
            ->keyBy('ativo_id');

        // Monta os dados dos ativos para o mapa
        $listaAtivos = $ativos->map(function (Ativo $ativo) use ($limite, $ultimos) {

            if (!$ativo->local_id) {
                $status = 'sem-localizacao';
                $texto = 'Sem localização';

            } elseif ($ativo->updated_at && $ativo->updated_at->lte($limite)) {
                $status = 'sem-atualizacao';
                $texto = 'Sem atualização';

            } else {
                $status = 'localizado';
                $texto = 'Localizado';
            }

            $local = $ativo->local;

            return [
                'id' => $ativo->id,
                'nome' => $ativo->nome,
                'patrimonio' => $ativo->patrimonio,
                'status' => $status,
                'status_texto' => $texto,

                'local' => $local ? [
                    'id' => $local->id,
                    'nome' => $local->nome,
                    'lat' => $local->latitude,
                    'lng' => $local->longitude,
                ] : null,

                'ultimo_usuario' => $ultimos->get($ativo->id)?->usuario?->name,
                'atualizado_em' => $ativo->updated_at?->format('d/m/Y H:i'),
                'url' => route('ativos.show', $ativo->id),
            ];

        })->values();

        // Mostra somente os locais utilizados pelos ativos dessa conta
        $idsLocais = $ativos->pluck('local_id')
            ->filter()
            ->unique()
            ->values();

        $locais = Local::whereIn('id', $idsLocais)
            ->orderBy('nome')
            ->get()
            ->map(fn (Local $local) => [
                'id' => $local->id,
                'nome' => $local->nome,
                'lat' => $local->latitude,
                'lng' => $local->longitude,
            ])
            ->values();

        return [
            'ativos' => $listaAtivos,
            'locais' => $locais,
        ];
    }
}
