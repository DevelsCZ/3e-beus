<?php

declare(strict_types=1);

return [

    'machines' => [
        'navigation' => 'Machines',
        'model' => 'machine',
        'model_accusative' => 'machine',
        'models' => 'machines',
        'attributes' => [
            'name' => 'Machine name',
            'type' => 'Kind of machine',
            'group' => 'Group',
            'parameters' => 'Parameters',
            'parameters_count' => 'Parameters',
            'parameter_label' => 'Parameter',
            'parameter_value' => 'Value',
            'photo' => 'Photo',
            'position' => 'Order',
            'is_active' => 'Active',
        ],
        'sections' => [
            'machine' => 'Machine',
            'display' => 'Display',
        ],
        'actions' => [
            'add_parameter' => 'Add a parameter',
        ],
        'helper' => [
            'parameters' => 'The figures in the order the site shows them. Drag a row by its handle.',
            'photo_guidance' => 'The machine from the front, ideally 1000 × 750 px landscape (4:3).',
        ],
    ],

];
