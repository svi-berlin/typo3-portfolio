<?php

declare(strict_types=1);

namespace Deployer;

require 'recipe/typo3.php';

set('application', 'typo3-portfolio');
set('repository', 'https://github.com/svi-berlin/typo3-portfolio.git');
set('keep_releases', 3);
set('writable_mode', 'chmod');
set('http_user', 'www-data');
set('http_group', 'www-data');



add('shared_files', [
    '.env',
    'config/system/settings.php',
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

set('writable_chmod_mode', '2775');


// Separater Ubuntu-Staging-Container via SSH (Port 2222)
host('staging')
    ->setHostname('host.docker.internal')
    ->setPort(2222)
    ->setRemoteUser('deploy')
    ->setDeployPath('/var/www/typo3-staging')
    ->set('php_bin', 'php');

// 2. Live-Hosting auf Uberspace
host('production')
    ->setHostname('lupus.uberspace.de')
    ->setRemoteUser('vits')
    ->setDeployPath('~/typo3-deploy')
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

