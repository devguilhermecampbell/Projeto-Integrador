<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Local;
use Illuminate\Database\Seeder;

class DadosIniciaisSeeder extends Seeder
{
    public function run(): void
    {
        // Categorias de equipamentos e patrimônios
        $categorias = [
            'Equipamentos de oficina',
            'Ferramentas',
            'Diagnóstico automotivo',
            'Informática e TI',
            'Equipamentos administrativos',
            'Equipamentos de lavagem',
            'Equipamentos de segurança',
            'Equipamentos de movimentação',
            'Equipamentos de preparação automotiva',
            'Telefonia e comunicação',
        ];

        foreach ($categorias as $nome) {
            Categoria::firstOrCreate(['nome' => $nome]);
        }

        // Localizações da FMC Center Car
        $locais = [
            [
                'nome' => 'Showroom',
                'setor' => 'Vendas',
                'descricao' => 'Área de exposição dos veículos novos e disponíveis para venda.',
            ],
            [
                'nome' => 'Pátio de veículos',
                'setor' => 'Estoque de veículos',
                'descricao' => 'Área de armazenamento dos veículos novos.',
            ],
            [
                'nome' => 'Pátio de seminovos',
                'setor' => 'Seminovos',
                'descricao' => 'Área destinada aos veículos seminovos.',
            ],
            [
                'nome' => 'Oficina mecânica',
                'setor' => 'Pós-venda',
                'descricao' => 'Local onde são realizados reparos e serviços mecânicos.',
            ],
            [
                'nome' => 'Diagnóstico e revisão',
                'setor' => 'Pós-venda',
                'descricao' => 'Área de diagnóstico eletrônico e revisão dos veículos.',
            ],
            [
                'nome' => 'Funilaria e pintura',
                'setor' => 'Reparação',
                'descricao' => 'Área destinada aos serviços de funilaria e pintura.',
            ],
            [
                'nome' => 'Lavagem',
                'setor' => 'Preparação',
                'descricao' => 'Local de lavagem e higienização dos veículos.',
            ],
            [
                'nome' => 'Preparação e estética automotiva',
                'setor' => 'Preparação',
                'descricao' => 'Área de preparação e acabamento dos veículos.',
            ],
            [
                'nome' => 'Área de entrega de veículos',
                'setor' => 'Entrega',
                'descricao' => 'Local onde os veículos são preparados para entrega aos clientes.',
            ],
            [
                'nome' => 'Estacionamento de clientes',
                'setor' => 'Estacionamento',
                'descricao' => 'Vagas destinadas aos veículos dos clientes.',
            ],
            [
                'nome' => 'Estacionamento interno',
                'setor' => 'Estacionamento',
                'descricao' => 'Área de estacionamento dos veículos da concessionária.',
            ],
            [
                'nome' => 'Recepção',
                'setor' => 'Atendimento',
                'descricao' => 'Área de recepção e atendimento da concessionária.',
            ],
            [
                'nome' => 'Escritório de vendas',
                'setor' => 'Vendas',
                'descricao' => 'Área administrativa e comercial de vendas.',
            ],
            [
                'nome' => 'Estoque de peças',
                'setor' => 'Peças',
                'descricao' => 'Área de armazenamento de peças e componentes.',
            ],
            [
                'nome' => 'Test-drive (em rota)',
                'setor' => 'Vendas',
                'descricao' => 'Veículo em deslocamento durante um teste-drive.',
            ],
        ];

        foreach ($locais as $dados) {
            Local::updateOrCreate(
                ['nome' => $dados['nome']],
                [
                    'setor' => $dados['setor'],
                    'descricao' => $dados['descricao'],
                ]
            );
        }

        // Remove locais que não fazem parte da operação.
        Local::whereIn('nome', [
            'Sala de TI',
            'Almoxarifado',
        ])->delete();
    }
}
