<?php

return [
    // Prazo de conclusão em horas corridas desde a abertura. Zero desativa a prioridade.
    'sla' => [
        'alta' => (int) env('SLA_ALTA_HORAS', 0),
        'media' => (int) env('SLA_MEDIA_HORAS', 0),
        'baixa' => (int) env('SLA_BAIXA_HORAS', 0),
    ],
];
