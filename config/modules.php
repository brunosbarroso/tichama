<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Módulos da aplicação
    |--------------------------------------------------------------------------
    |
    | Cada módulo possui um rótulo, uma descrição, a rota inicial, os papéis
    | que podem acessá-lo e os prefixos de rota que pertencem a ele. O campo
    | "Módulos permitidos" do usuário prevalece sobre os papéis. Sem módulos
    | explícitos, valem os papéis; usuários sem papel recebem todos.
    |
    */

    'chamados' => [
        'label' => 'Chamados',
        'descricao' => 'Solicitações de TI, Ar Condicionado e Manutenção, ativos e materiais.',
        'icone' => 'chamados',
        'home' => 'chamados.index',
        'roles' => ['super_admin', 'admin', 'panel_user', 'tecnico', 'usuario'],
        'rotas' => ['chamados', 'atendimentos', 'ativos', 'tipos-ativos', 'materiais', 'definicoes'],
    ],

    'checklist' => [
        'label' => 'Checklists',
        'descricao' => 'Listas de verificação para inspeções, rotinas e acompanhamento de serviços.',
        'icone' => 'checklist',
        'home' => 'checklists.index',
        'roles' => ['super_admin', 'admin', 'panel_user', 'tecnico'],
        'rotas' => ['checklists'],
    ],

];
