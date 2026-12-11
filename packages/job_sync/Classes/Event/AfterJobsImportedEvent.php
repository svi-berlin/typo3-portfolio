<?php

declare(strict_types=1);

namespace StephanVits\JobSync\Event;

final readonly class AfterJobsImportedEvent
{
    public function __construct(
        private int $importedCount,
        private int $updatedCount,
        private int $storagePid,
    ) {}

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getUpdatedCount(): int
    {
        return $this->updatedCount;
    }

    public function getStoragePid(): int
    {
        return $this->storagePid;
    }
}

