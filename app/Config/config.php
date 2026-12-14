<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
define('VIEW_PATH', APP_PATH . DIRECTORY_SEPARATOR . 'Views');
// Les tests automatisés utilisent un dossier temporaire (variable PICKNGO_STORAGE), jamais storage/.
define('STORAGE_PATH', getenv('PICKNGO_STORAGE') ?: ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('DATABASE_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'pickngo.sqlite');

return [
    'app_name' => 'PICK-N-GO',
    'debug' => true,
];
