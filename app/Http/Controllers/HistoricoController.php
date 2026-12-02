<?php

namespace App\Http\Controllers;

use App\Models\Historico;
use App\Models\Ativo;
use Illuminate\Http\Request;
use App\Models\Local;

class HistoricoController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Busca somente os ativos da conta conectada
        $ativosDoUsuario = Ativo::where('user_id', $userId)
            ->pluck('id');

        // Busca somente o histórico desses ativos
        $historicos = Historico::with([
            'ativo',
            'localAnterior',
            'localNovo',
            'usuario'
        ])
        ->whereIn('ativo_id', $ativosDoUsuario)
        ->when($request->ativo_id, fn ($q, $v) => $q->where('ativo_id', $v))
        ->when($request->local_id, fn ($q, $v) => $q->where('local_novo_id', $v))
        ->when($request->data, fn ($q, $v) => $q->whereDate('data_movimentacao', $v))
        ->orderBy('data_movimentacao', 'desc')
        ->paginate(15)
        ->withQueryString();

        return view('historico', [
            'historicos' => $historicos,

            'movimentosHoje' => Historico::whereIn('ativo_id', $ativosDoUsuario)
                ->whereDate('data_movimentacao', today())
                ->count(),

            'movimentosMes' => Historico::whereIn('ativo_id', $ativosDoUsuario)
                ->whereMonth('data_movimentacao', now()->month)
                ->whereYear('data_movimentacao', now()->year)
                ->count(),

            'totalMovimentos' => Historico::whereIn('ativo_id', $ativosDoUsuario)
                ->count(),

            'ativos' => Ativo::where('user_id', $userId)
                ->orderBy('nome')
                ->get(),

            'locais' => Local::orderBy('nome')->get(),
        ]);
    }

    public function show($id)
    {
        // Busca somente ativos pertencentes ao usuário conectado
        $ativo = Ativo::where('user_id', auth()->id())
            ->findOrFail($id);

        // Busca o histórico completo do ativo
        $historicos = Historico::with([
            'localAnterior',
            'localNovo',
            'usuario'
        ])
        ->where('ativo_id', $ativo->id)
        ->orderBy('data_movimentacao', 'desc')
        ->get();

        // Abre a página visual do histórico
        return view('historico-ativo', compact('ativo', 'historicos'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'ativo_id' => ['required', 'exists:ativos,id'],
            'local_novo_id' => ['required', 'exists:locals,id'],
            'descricao' => ['nullable', 'string'],
        ]);

        // Impede movimentar ativos de outra conta
        $ativo = Ativo::where('user_id', $request->user()->id)
            ->findOrFail($dados['ativo_id']);

        $localAnterior = $ativo->local_id;

        $ativo->update([
            'local_id' => $dados['local_novo_id']
        ]);

        $historico = Historico::create([
            'ativo_id' => $ativo->id,
            'local_anterior_id' => $localAnterior,
            'local_novo_id' => $dados['local_novo_id'],
            'user_id' => $request->user()->id,
            'tipo' => 'movimentacao',
            'descricao' => $dados['descricao'] ?? 'Movimentação de equipamento',
            'data_movimentacao' => now(),
        ]);

        return response()->json([
            'mensagem' => 'Movimentação registrada com sucesso!',
            'historico' => $historico
        ], 201);
    }
}
