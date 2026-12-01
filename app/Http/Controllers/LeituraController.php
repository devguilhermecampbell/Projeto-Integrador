<?php

namespace App\Http\Controllers;

use App\Models\Ativo;
use Illuminate\Http\Request;

class LeituraController extends Controller
{
    public function index()
    {
        return view('leitura');
    }

    public function buscar(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|max:500'
        ]);

        $codigo = trim($request->codigo);

        // Se o QR trouxer uma URL, utiliza o último trecho dela.
        if (filter_var($codigo, FILTER_VALIDATE_URL)) {
            $caminho = parse_url($codigo, PHP_URL_PATH) ?? '';
            $codigo = trim(basename($caminho));
        }

        // Busca somente ativos cadastrados pelo usuário conectado.
        $ativo = Ativo::where('user_id', $request->user()->id)
            ->where(function ($query) use ($codigo) {
                $query->where('patrimonio', $codigo);

                if (ctype_digit($codigo)) {
                    $query->orWhere('id', $codigo);
                }
            })
            ->first();

        // Se pertencer a outra conta, não será encontrado.
        if (!$ativo) {
            return response()->json([
                'erro' => 'Nenhum ativo encontrado para este código na sua conta.'
            ], 404);
        }

        return response()->json([
            'id'           => $ativo->id,
            'nome'         => $ativo->nome,
            'patrimonio'   => $ativo->patrimonio,
            'numero_serie' => $ativo->numero_serie ?: 'Não informado',
            'qr_code'      => $ativo->qr_code ? 'Gerado' : 'Não gerado',
            'url'          => route('movimentar.create', $ativo->id),
        ]);
    }
}
