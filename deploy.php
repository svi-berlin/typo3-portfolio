<?php

declare(strict_types=1);

namespace Deployer;

require 'recipe/typo3.php';

set('application', 'typo3-portfolio');
// Hinweis: Du kannst hier entweder deine GitHub-URL oder für Offline-Tests das lokale Repo '/var/www/html' eintragen
set('repository', '/var/www/html');
set('keep_releases', 3);

add('shared_files', [
    '.env',
    'config/system/additional.php',
]);
add('shared_dirs', [
    'public/fileadmin',
    'var/log',
]);
add('writable_dirs', [
    'public/fileadmin',
    'public/typo3temp',
    'var',
]);

// Lokaler Staging-Server im DDEV-Container
localhost('staging')
    ->setDeployPath('/var/www/html/.deploy-test')
    ->set('php_bin', 'php');

desc('Update TYPO3 database schema');
task('typo3:database:updateschema', function () {
    run('cd {{release_path}} && {{php_bin}} vendor/bin/typo3 database:updateschema');
});

desc('Flush TYPO3 caches');
task('typo3:cache:flush', function () {
    run('cd {{release_path}} && {{php_bin}} vendor/bin/typo3 cache:flush');
});

after('deploy:vendors', 'typo3:database:updateschema');
before('deploy:symlink', 'typo3:cache:flush');
after('deploy:failed', 'deploy:unlock');

