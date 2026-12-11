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
    ->setDeployPath('/var/www/virtual/vits/typo3-deploy')
    ->set('php_bin', 'php');

desc('Publish release to Uberspace html directory');
task('uberspace:publish', function () {
    run('rsync -a --delete --exclude="fileadmin" --exclude="typo3temp" {{release_path}}/public/ /var/www/virtual/vits/html/');
    run('ln -sfn /var/www/virtual/vits/typo3-deploy/shared/public/fileadmin /var/www/virtual/vits/html/fileadmin');
    run('ln -sfn {{release_path}}/public/typo3temp /var/www/virtual/vits/html/typo3temp');
    run('ln -sfn {{release_path}}/vendor /var/www/virtual/vits/vendor');
    run('ln -sfn {{release_path}}/config /var/www/virtual/vits/config');
    run('ln -sfn {{release_path}}/var /var/www/virtual/vits/var');
    run('sed -i "s/Options +FollowSymLinks/Options +SymLinksIfOwnerMatch/g" /var/www/virtual/vits/html/.htaccess');
})->onHosts('production');

after('deploy:symlink', 'uberspace:publish');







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

