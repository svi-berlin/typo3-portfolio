<?php

declare(strict_types=1);

namespace StephanVits\JobSync\Service;

use Psr\EventDispatcher\EventDispatcherInterface;
use StephanVits\JobSync\Event\AfterJobsImportedEvent;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\SlugHelper;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class JobImportService
{
    private const API_URL = 'https://www.arbeitnow.com/api/job-board-api';

    private const TABLE_NAME = 'tx_jobsync_domain_model_job';

    public function __construct(
        private RequestFactory $requestFactory,
        private ConnectionPool $connectionPool,
        private EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @return array{imported: int, updated: int}
     */
    public function import(int $storagePid, int $limit = 15): array
    {
        $response = $this->requestFactory->request(self::API_URL, 'GET', [
            'headers' => ['Accept' => 'application/json'],
            'timeout' => 15,
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(sprintf('API returned status %d', $response->getStatusCode()));
        }

        $payload = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $jobs = array_slice($payload['data'] ?? [], 0, $limit);

        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_NAME);
        $slugHelper = GeneralUtility::makeInstance(
            SlugHelper::class,
            self::TABLE_NAME,
            'slug',
            $GLOBALS['TCA'][self::TABLE_NAME]['columns']['slug']['config'] ?? []
        );

        $imported = 0;
        $updated = 0;
        $now = time();

        foreach ($jobs as $job) {
            $externalId = (string)($job['slug'] ?? '');
            if ($externalId === '') {
                continue;
            }

            $existing = $connection->select(
                ['uid'],
                self::TABLE_NAME,
                ['external_id' => $externalId, 'pid' => $storagePid, 'deleted' => 0]
            )->fetchAssociative();

            $recordData = [
                'title' => (string)($job['title'] ?? 'Untitled'),
                'company' => (string)($job['company_name'] ?? 'Unknown'),
                'location' => (string)($job['location'] ?? ''),
                'remote' => !empty($job['remote']) ? 1 : 0,
                'description' => (string)($job['description'] ?? ''),
                'apply_url' => (string)($job['url'] ?? ''),
                'tstamp' => $now,
            ];

            if ($existing !== false) {
                $connection->update(self::TABLE_NAME, $recordData, ['uid' => (int)$existing['uid']]);
                $updated++;
            } else {
                $recordData['pid'] = $storagePid;
                $recordData['external_id'] = $externalId;
                $recordData['crdate'] = $now;
                $recordData['slug'] = $slugHelper->generate($recordData, $storagePid);

                $connection->insert(self::TABLE_NAME, $recordData);
                $imported++;
            }
        }

        $this->eventDispatcher->dispatch(new AfterJobsImportedEvent($imported, $updated, $storagePid));

        return ['imported' => $imported, 'updated' => $updated];
    }
}

