<?php

declare(strict_types=1);

return [

    'machines' => [
        'navigation' => 'Stroje',
        'model' => 'stroj',
        'model_accusative' => 'stroj',
        'models' => 'stroje',
        'attributes' => [
            'name' => 'Název stroje',
            'type' => 'Druh stroje',
            'group' => 'Skupina',
            'parameters' => 'Parametry',
            'parameters_count' => 'Parametrů',
            'parameter_label' => 'Parametr',
            'parameter_value' => 'Hodnota',
            'photo' => 'Fotografie',
            'position' => 'Pořadí',
            'is_active' => 'Aktivní',
        ],
        'sections' => [
            'machine' => 'Stroj',
            'display' => 'Zobrazení',
        ],
        'actions' => [
            'add_parameter' => 'Přidat parametr',
        ],
        'helper' => [
            'parameters' => 'Technické údaje v pořadí, v jakém je web ukáže. Řádky přetáhnete za úchyt.',
            'photo_guidance' => 'Stroj zepředu, ideálně 1000 × 750 px na šířku (4:3).',
        ],
    ],

];
