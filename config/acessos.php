<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Catálogo de acessos
    |--------------------------------------------------------------------------
    |
    | Cada grupo reúne os itens que podem ser liberados individualmente. Os
    | itens de um grupo ligado a um módulo (chave "modulo") também definem se
    | o usuário enxerga aquele módulo. O grupo "cadastros" não é um módulo.
    |
    | "padrao" é a lista de papéis que recebem o item automaticamente. O campo
    | "Acessos permitidos" do usuário, quando preenchido, substitui o padrão.
    | Usuários sem nenhum papel recebem todos os itens.
    |
    */

    'chamados' => [
        'label' => 'Chamados',
        'modulo' => 'chamados',
        'itens' => [
            'chamados' => [
                'label' => 'Chamados',
                'descricao' => 'Abrir, listar e acompanhar chamados.',
                'rota' => 'chamados.index',
                'rotas' => ['chamados.*'],
                'padrao' => ['super_admin', 'admin', 'panel_user', 'tecnico', 'usuario'],
            ],
            'atendimentos' => [
                'label' => 'Atendimentos',
                'descricao' => 'Registrar o atendimento dos chamados.',
                'rota' => 'chamados.index',
                'rotas' => ['atendimentos.*', 'chamados.atendimento.iniciar'],
                'padrao' => ['super_admin', 'admin', 'panel_user', 'tecnico'],
            ],
            'interacoes' => [
                'label' => 'Interações em chamados',
                'descricao' => 'Visualizar chamados e registrar interações no histórico das áreas supervisionadas.',
                'rota' => 'chamados.index',
                'rotas' => ['chamados.index', 'chamados.show', 'chamados.interacoes.*'],
                'padrao' => ['supervisor'],
            ],
            'ativos' => [
                'label' => 'Ativos',
                'descricao' => 'Gerenciar ativos e tipos de ativo.',
                'rota' => 'ativos.index',
                'rotas' => ['ativos.*', 'tipos-ativos.*', 'areas.ativos', 'areas.tipos-ativos'],
                'padrao' => ['super_admin', 'admin'],
            ],
            'materiais' => [
                'label' => 'Materiais',
                'descricao' => 'Gerenciar materiais utilizados nos atendimentos.',
                'rota' => 'materiais.index',
                'rotas' => ['materiais.*'],
                'padrao' => ['super_admin', 'admin'],
            ],
            'definicoes' => [
                'label' => 'Definições',
                'descricao' => 'Gerenciar as definições de problema.',
                'rota' => 'definicoes.index',
                'rotas' => ['definicoes.*', 'areas.definicoes'],
                'padrao' => ['super_admin', 'admin'],
            ],
            'supervisao' => [
                'label' => 'Supervisão de chamados',
                'descricao' => 'Visualizar chamados e registrar interações nas áreas atribuídas.',
                'rota' => 'chamados.index',
                'rotas' => ['chamados.index', 'chamados.show', 'chamados.atendimento.iniciar', 'chamados.historicos.store'],
                'padrao' => ['supervisor'],
            ],
        ],
    ],

    'checklist' => [
        'label' => 'Checklists',
        'modulo' => 'checklist',
        'itens' => [
            'checklists' => [
                'label' => 'Checklists',
                'descricao' => 'Criar, editar e acompanhar checklists e tipos de checklist.',
                'rota' => 'checklists.index',
                'rotas' => ['checklists.*', 'tipos-checklists.*'],
                'padrao' => ['super_admin', 'admin', 'panel_user', 'tecnico'],
            ],
        ],
    ],

    'cadastros' => [
        'label' => 'Cadastros',
        'modulo' => null,
        'itens' => [
            'areas' => [
                'label' => 'Áreas',
                'descricao' => 'Gerenciar as áreas de atendimento.',
                'rota' => 'areas.index',
                'rotas' => ['areas.*'],
                'padrao' => ['super_admin', 'admin'],
            ],
            'unidades' => [
                'label' => 'Unidades',
                'descricao' => 'Gerenciar as unidades de atendimento.',
                'rota' => 'unidades.index',
                'rotas' => ['unidades.*'],
                'padrao' => ['super_admin', 'admin'],
            ],
            'setores' => [
                'label' => 'Setores',
                'descricao' => 'Gerenciar os setores das unidades.',
                'rota' => 'setores.index',
                'rotas' => ['setores.*'],
                'padrao' => ['super_admin', 'admin'],
            ],
        ],
    ],

];
