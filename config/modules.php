<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Módulos da aplicação
    |--------------------------------------------------------------------------
    |
    | Cada módulo possui um rótulo, uma descrição, a rota inicial e os prefixos
    | de rota que pertencem a ele. Quem pode abrir o módulo é definido pelos
    | itens de acesso (config/acessos.php) ligados ao módulo; um usuário
    | enxerga o módulo quando possui pelo menos um item dele.
    |
    */

    'chamados' => [
        'label' => 'Chamados',
        'descricao' => 'Solicitações de TI, Ar Condicionado e Manutenção, ativos e materiais.',
        'icone' => 'chamados',
        'home' => 'chamados.index',
        'rotas' => ['chamados', 'atendimentos', 'ativos', 'tipos-ativos', 'materiais', 'definicoes'],
    ],

    'checklist' => [
        'label' => 'Checklists',
        'descricao' => 'Listas de verificação para inspeções, rotinas e acompanhamento de serviços.',
        'icone' => 'checklist',
        'home' => 'checklists.index',
        'rotas' => ['checklists', 'tipos-checklists'],
    ],

];
