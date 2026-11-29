<?php

namespace App\Http\Services;

use Illuminate\Support\Str;

class ValidadorAtivo
{
    public function analisar(string $nome, string $categoria, ?string $local): array
    {
        $nome = $this->normalizar($nome);
        $categoria = $this->normalizar($categoria);
        $local = $this->normalizar($local ?? '');

        $bloqueios = [];
        $avisos = [];

        // Materiais consumíveis que não devem ser cadastrados como ativos.
        $consumiveis = [
            'detergente',
            'sabao',
            'desinfetante',
            'agua sanitaria',
            'papel toalha',
            'papel higienico',
            'alcool',
            'esponja',
            'pano de limpeza',
        ];

        foreach ($consumiveis as $item) {
            if ($this->contemTermo($nome, $item)) {
                $bloqueios[] = 'Esse item parece ser um material consumível, e não um equipamento ou patrimônio.';
                break;
            }
        }

        // Nomes genéricos demais.
        $nomesGenericos = [
            'lata',
            'coisa',
            'item',
            'produto',
            'equipamento',
            'material',
            'objeto',
        ];

        if (in_array($nome, $nomesGenericos, true)) {
            $bloqueios[] = 'O nome informado é muito genérico. Digite o nome específico do equipamento.';
        }

        // Exemplos de equipamentos conhecidos por categoria.
        $equipamentos = [
            'equipamentos de oficina' => [
                'elevador automotivo',
                'compressor de ar',
                'macaco hidraulico',
                'prensa hidraulica',
                'bancada de trabalho',
                'torno mecanico',
            ],

            'ferramentas' => [
                'torquimetro',
                'chave de impacto',
                'jogo de soquetes',
                'chave de fenda',
                'alicate',
                'furadeira',
            ],

            'diagnostico automotivo' => [
                'scanner automotivo',
                'multimetro',
                'osciloscopio',
                'testador de bateria',
                'analisador automotivo',
            ],

            'informatica e ti' => [
                'notebook',
                'computador',
                'desktop',
                'monitor',
                'impressora',
                'roteador',
                'switch de rede',
            ],

            'equipamentos administrativos' => [
                'mesa de escritorio',
                'cadeira de escritorio',
                'armario',
                'arquivo de aco',
            ],

            'equipamentos de lavagem' => [
                'lavadora de alta pressao',
                'aspirador industrial',
                'extratora',
                'lavadora industrial',
            ],

            'equipamentos de seguranca' => [
                'camera de seguranca',
                'gravador dvr',
                'gravador nvr',
                'alarme',
                'extintor',
            ],

            'equipamentos de movimentacao' => [
                'empilhadeira',
                'paleteira',
                'carrinho hidraulico',
                'plataforma elevatoria',
            ],

            'equipamentos de preparacao automotiva' => [
                'politriz',
                'lixadeira',
                'pistola de pintura',
                'cabine de pintura',
            ],

            'telefonia e comunicacao' => [
                'telefone',
                'celular corporativo',
                'radio comunicador',
                'headset',
            ],
        ];

        $categoriaEncontrada = null;

        foreach ($equipamentos as $categoriaEquipamento => $nomes) {
            foreach ($nomes as $termo) {
                if ($this->contemTermo($nome, $termo)) {
                    $categoriaEncontrada = $categoriaEquipamento;
                    break 2;
                }
            }
        }

        // Confere se o equipamento conhecido combina com a categoria escolhida.
        if ($categoriaEncontrada !== null && $categoriaEncontrada !== $categoria) {
            $avisos[] = 'O nome informado normalmente pertence à categoria "' .
                ucfirst($categoriaEncontrada) .
                '". Confira se a categoria selecionada está correta.';
        }

        // Equipamento não encontrado no catálogo: permite continuar após confirmação.
        if ($categoriaEncontrada === null && empty($bloqueios)) {
            $avisos[] = 'Esse equipamento não está no catálogo de exemplos do sistema. Confira o nome e confirme se é um bem durável da concessionária.';
        }

        // Locais normalmente utilizados por cada categoria.
        $locaisEsperados = [
            'equipamentos de oficina' => [
                'oficina mecanica',
                'diagnostico e revisao',
            ],
            'ferramentas' => [
                'oficina mecanica',
                'estoque de pecas',
            ],
            'diagnostico automotivo' => [
                'diagnostico e revisao',
                'oficina mecanica',
            ],
            'informatica e ti' => [
                'escritorio de vendas',
                'recepcao',
            ],
            'equipamentos administrativos' => [
                'escritorio de vendas',
                'recepcao',
            ],
            'equipamentos de lavagem' => [
                'lavagem',
            ],
            'equipamentos de seguranca' => [
                'recepcao',
                'showroom',
                'oficina mecanica',
            ],
            'equipamentos de movimentacao' => [
                'oficina mecanica',
                'patio de veiculos',
                'estoque de pecas',
            ],
            'equipamentos de preparacao automotiva' => [
                'preparacao e estetica automotiva',
                'funilaria e pintura',
            ],
            'telefonia e comunicacao' => [
                'recepcao',
                'escritorio de vendas',
                'oficina mecanica',
            ],
        ];

        if (
            $local !== '' &&
            isset($locaisEsperados[$categoria]) &&
            !in_array($local, $locaisEsperados[$categoria], true)
        ) {
            $avisos[] = 'A localização selecionada não é comum para essa categoria. Confira se o equipamento está realmente nesse local.';
        }

        return [
            'bloqueios' => $bloqueios,
            'avisos' => $avisos,
        ];
    }

    private function normalizar(string $texto): string
    {
        $texto = Str::lower(Str::ascii($texto));
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto);

        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    private function contemTermo(string $texto, string $termo): bool
    {
        return preg_match(
            '/(^| )' . preg_quote($termo, '/') . '( |$)/',
            $texto
        ) === 1;
    }
}
