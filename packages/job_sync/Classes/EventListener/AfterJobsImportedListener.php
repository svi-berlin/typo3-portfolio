<?php

declare(strict_types=1);

namespace StephanVits\JobSync\EventListener;

use Psr\Log\LoggerInterface;
use StephanVits\JobSync\Event\AfterJobsImportedEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Cache\CacheManager;

#[AsEventListener(identifier: 'job-sync/after-jobs-imported')]
final readonly class AfterJobsImportedListener
{
    public function __construct(
        private CacheManager $cacheManager,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(AfterJobsImportedEvent $event): void
    {
        $totalChanges = $event->getImportedCount() + $event->getUpdatedCount();

        if ($totalChanges > 0) {
            // Cache für betroffene Seite invalidieren (Cache-Tag "pageId_<PID>")
            $this->cacheManager->flushCachesInGroupByTags(
                'pages',
                ['pageId_' . $event->getStoragePid()]
            );
        }

        $this->logger->info('JobSync import finished', [
            'imported' => $event->getImportedCount(),
            'updated' => $event->getUpdatedCount(),
            'storagePid' => $event->getStoragePid(),
        ]);
    }
}

