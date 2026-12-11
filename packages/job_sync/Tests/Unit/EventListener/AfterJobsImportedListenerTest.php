<?php

declare(strict_types=1);

namespace StephanVits\JobSync\Tests\Unit\EventListener;

use PHPUnit\Framework\Attributes\Test;
use Psr\Log\LoggerInterface;
use StephanVits\JobSync\Event\AfterJobsImportedEvent;
use StephanVits\JobSync\EventListener\AfterJobsImportedListener;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class AfterJobsImportedListenerTest extends UnitTestCase
{
    #[Test]
    public function flushesPageCacheWhenRecordsWereChanged(): void
    {
        $cacheManagerMock = $this->createMock(CacheManager::class);
        $cacheManagerMock
            ->expects(self::once())
            ->method('flushCachesInGroupByTags')
            ->with('pages', ['pageId_1']);

        $loggerMock = $this->createMock(LoggerInterface::class);
        $loggerMock->expects(self::once())->method('info');

        $listener = new AfterJobsImportedListener($cacheManagerMock, $loggerMock);
        $listener(new AfterJobsImportedEvent(importedCount: 3, updatedCount: 0, storagePid: 1));
    }

    #[Test]
    public function doesNotFlushCacheWhenNoRecordsChanged(): void
    {
        $cacheManagerMock = $this->createMock(CacheManager::class);
        $cacheManagerMock->expects(self::never())->method('flushCachesInGroupByTags');

        $loggerMock = $this->createMock(LoggerInterface::class);

        $listener = new AfterJobsImportedListener($cacheManagerMock, $loggerMock);
        $listener(new AfterJobsImportedEvent(importedCount: 0, updatedCount: 0, storagePid: 1));
    }
}

