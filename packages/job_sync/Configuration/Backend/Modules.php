<?php

declare(strict_types=1);

use StephanVits\JobSync\Controller\BackendModuleController;

return [
    'web_jobsync' => [
        'parent' => 'web',
        'position' => ['after' => 'web_list'],
        'access' => 'user',
        'workspaces' => 'live',
        'path' => '/module/web/jobsync',
        'iconIdentifier' => 'module-jobsync',
        'labels' => [
            'title' => 'Job Sync',
            'description' => 'Manage and import external job listings',
        ],
        'routes' => [
            '_default' => [
                'target' => BackendModuleController::class . '::indexAction',
            ],
            'sync' => [
                'target' => BackendModuleController::class . '::syncAction',
                'methods' => ['POST'],
            ],
        ],
    ],
];

