<?php

namespace App\Http\Controllers;

use App\Http\Services\ValidadorAtivo;
use App\Models\Ativo;
use App\Models\Categoria;
use App\Models\Historico;
use App\Models\Local;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AtivoController extends Controller
{
    // ABRIR TELA DE CADASTRO
    public function create()
    {
        $categorias = Categoria::orderBy('nome')->get();
        $locais = Local::orderBy('nome')->get();

        return view('cadastro', compact('categorias', 'locais'));
    }

    // LISTAR SOMENTE OS ATIVOS DO USUÁRIO LOGADO
    public function index(Request $request)
    {
        $consulta = Ativo::where('user_id', $request->user()->id)
            ->with(['categoria', 'local', 'usuario'])
            ->orderBy('nome');

        if ($request->filled('busca')) {
            $busca = $request->busca;

            $consulta->where(function ($query) use ($busca) {
                $query->where('nome', 'like', "%{$busca}%")
                    ->orWhere('patrimonio', 'like', "%{$busca}%")
                    ->orWhere('numero_serie', 'like', "%{$busca}%")
                    ->orWhereHas('usuario', function ($usuario) use ($busca) {
                        $usuario->where('name', 'like', "%{$busca}%");
                    });
            });
        }

        $limiteAtualizacao = now()->subHours(72);

        if ($request->status === 'sem_localizacao') {
            $consulta->whereNull('local_id');

        } elseif ($request->status === 'atualizacao') {
            $consulta->whereNotNull('local_id')
                ->where('updated_at', '<=', $limiteAtualizacao);

        } elseif ($request->status === 'localizado') {
            $consulta->whereNotNull('local_id')
                ->where('updated_at', '>', $limiteAtualizacao);
        }

        $ativos = $consulta->get();

        if ($request->expectsJson()) {
            return response()->json($ativos);
        }

        return view('ativos', compact('ativos', 'limiteAtualizacao'));
    }

    // CADASTRAR EQUIPAMENTO E GERAR QR CODE
    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],

            'patrimonio' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ativos', 'patrimonio')
                    ->where('user_id', $request->user()->id),
            ],

            'numero_serie' => ['nullable', 'string', 'max:255'],
            'categoria_id' => ['required', 'exists:categorias,id'],
            'local_id' => ['nullable', 'exists:locals,id'],
            'observacoes' => ['nullable', 'string'],
            'status' => ['nullable', 'in:ativo,inativo,manutencao'],
        ]);

        $categoria = Categoria::findOrFail($dados['categoria_id']);

        $local = !empty($dados['local_id'])
            ? Local::find($dados['local_id'])
            : null;

        $resultado = app(ValidadorAtivo::class)->analisar(
            $dados['nome'],
            $categoria->nome,
            $local?->nome
        );

        if (!empty($resultado['bloqueios'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'mensagem' => 'Não foi possível cadastrar esse ativo.',
                    'bloqueios' => $resultado['bloqueios'],
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['nome' => $resultado['bloqueios']]);
        }

        if (
            !empty($resultado['avisos']) &&
            !$request->boolean('confirmar_validacao')
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'mensagem' => 'Confira os avisos antes de continuar.',
                    'avisos' => $resultado['avisos'],
                    'confirmacao_necessaria' => true,
                ], 422);
            }

            return back()
                ->withInput()
                ->with('avisos_validacao', $resultado['avisos']);
        }

        // Vincula o ativo ao usuário que está cadastrado no sistema.
        $dados['user_id'] = $request->user()->id;
        $dados['status'] = $dados['status'] ?? 'ativo';

        $ativo = DB::transaction(function () use ($dados) {
            $ativo = Ativo::create($dados);

            if ($ativo->local_id !== null) {
                Historico::create([
                    'ativo_id' => $ativo->id,
                    'local_anterior_id' => null,
                    'local_novo_id' => $ativo->local_id,
                    'user_id' => $dados['user_id'],
                    'tipo' => 'cadastro',
                    'descricao' => 'Localização inicial do equipamento',
                    'data_movimentacao' => now(),
                ]);
            }

            return $ativo;
        });

        // Gera o QR Code.
        $url = route('leitura.qrcode', ['id' => $ativo->id]);

        $qrCode = QrCode::format('svg')
            ->size(300)
            ->generate($url);

        $caminhoQrCode = 'qrcodes/ativo-' . $ativo->id . '.svg';

        Storage::disk('public')->put($caminhoQrCode, $qrCode);

        $ativo->update([
            'qr_code' => $caminhoQrCode
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'mensagem' => 'Equipamento cadastrado com sucesso!',
                'ativo' => $ativo->fresh()
            ], 201);
        }

        return redirect()->route('ativos.create')
            ->with('sucesso', 'Equipamento cadastrado com sucesso!')
            ->with('qrCode', 'data:image/svg+xml;base64,' . base64_encode($qrCode))
            ->with('codigoEtiqueta', $ativo->patrimonio);
    }

    // EXIBIR DETALHES SOMENTE DOS ATIVOS DO USUÁRIO
    public function show(Request $request, $id)
    {
        $ativo = Ativo::where('user_id', $request->user()->id)
            ->with(['categoria', 'local', 'usuario'])
            ->findOrFail($id);

        $historicos = $ativo->historicos()
            ->with(['localNovo', 'usuario'])
            ->orderByDesc('data_movimentacao')
            ->take(3)
            ->get();

        return view('detalhes', compact('ativo', 'historicos'));
    }

    // ATUALIZAR SOMENTE OS PRÓPRIOS ATIVOS
    public function update(Request $request, $id)
    {
        $ativo = Ativo::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],

            'patrimonio' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ativos', 'patrimonio')
                    ->where('user_id', $request->user()->id)
                    ->ignore($ativo->id),
            ],

            'numero_serie' => ['nullable', 'string', 'max:255'],
            'categoria_id' => ['required', 'exists:categorias,id'],
            'local_id' => ['nullable', 'exists:locals,id'],
            'observacoes' => ['nullable', 'string'],
            'status' => ['required', 'in:ativo,inativo,manutencao'],
        ]);

        DB::transaction(function () use ($ativo, $dados, $request) {

            $localAnterior = $ativo->local_id;
            $novoLocal = $dados['local_id'] ?? null;

            $ativo->update($dados);

            if ($localAnterior != $novoLocal) {
                Historico::create([
                    'ativo_id' => $ativo->id,
                    'local_anterior_id' => $localAnterior,
                    'local_novo_id' => $novoLocal,
                    'user_id' => $request->user()->id,
                    'tipo' => 'movimentacao',
                    'descricao' => 'Localização do equipamento atualizada',
                    'data_movimentacao' => now(),
                ]);
            }
        });

        return response()->json([
            'mensagem' => 'Equipamento atualizado com sucesso!',
            'ativo' => $ativo->fresh(['categoria', 'local', 'usuario'])
        ]);
    }

    // EXCLUIR SOMENTE OS PRÓPRIOS ATIVOS
    public function destroy(Request $request, $id)
    {
        $ativo = Ativo::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($ativo->qr_code) {
            Storage::disk('public')->delete($ativo->qr_code);
        }

        $ativo->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'mensagem' => 'Equipamento excluído com sucesso!'
            ]);
        }

        return redirect()->route('ativos.index')
            ->with('sucesso', 'Ativo excluído com sucesso!');
    }
}
