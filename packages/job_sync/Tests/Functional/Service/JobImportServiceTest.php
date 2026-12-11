<?php

declare(strict_types=1);

namespace StephanVits\JobSync\Tests\Functional\Service;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use StephanVits\JobSync\Service\JobImportService;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\EventDispatcher\NoopEventDispatcher;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class JobImportServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'stephanvits/job-sync',
    ];

    #[Test]
    public function importInsertsNewJobsAndUpdatesExistingOnes(): void
    {
        $jsonPayload = json_encode([
            'data' => [
                [
                    'slug' => 'senior-typo3-developer-123',
                    'title' => 'Senior TYPO3 Developer',
                    'company_name' => 'Acme Agency',
                    'location' => 'Berlin',
                    'remote' => true,
                    'description' => 'Build great TYPO3 extensions.',
                    'url' => 'https://example.com',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $requestFactoryMock = $this->createMock(RequestFactory::class);
        $requestFactoryMock
            ->method('request')
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], $jsonPayload));

        $service = new JobImportService(
            $requestFactoryMock,
            $this->get(ConnectionPool::class),
            new NoopEventDispatcher(),
        );

        // 1. Durchlauf: Insert
        $firstRun = $service->import(storagePid: 1, limit: 10);
        self::assertSame(['imported' => 1, 'updated' => 0], $firstRun);

        // 2. Durchlauf: Update (Idempotenz prüfen!)
        $secondRun = $service->import(storagePid: 1, limit: 10);
        self::assertSame(['imported' => 0, 'updated' => 1], $secondRun);

        $count = $this->getConnectionPool()
            ->getConnectionForTable('tx_jobsync_domain_model_job')
            ->count('*', 'tx_jobsync_domain_model_job', ['pid' => 1]);
        self::assertSame(1, $count);
    }
}

