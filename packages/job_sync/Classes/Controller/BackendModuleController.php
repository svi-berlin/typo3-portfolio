<?php

declare(strict_types=1);

namespace StephanVits\JobSync\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use StephanVits\JobSync\Service\JobImportService;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

#[AsController]
final readonly class BackendModuleController
{
    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private JobImportService $importService,
        private ConnectionPool $connectionPool,
        private FlashMessageService $flashMessageService,
        private UriBuilder $uriBuilder,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $pageId = (int)($request->getQueryParams()['id'] ?? 1);
        if ($pageId <= 0) {
            $pageId = 1;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_jobsync_domain_model_job');
        $jobs = $queryBuilder
            ->select('*')
            ->from('tx_jobsync_domain_model_job')
            ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pageId, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)))
            ->orderBy('tstamp', 'DESC')
            ->setMaxResults(25)
            ->executeQuery()
            ->fetchAllAssociative();

        $view = $this->moduleTemplateFactory->create($request);
        $view->assignMultiple([
            'pageId' => $pageId,
            'jobs' => $jobs,
            'syncUrl' => (string)$this->uriBuilder->buildUriFromRoute('web_jobsync.sync', ['id' => $pageId]),
        ]);

        return $view->renderResponse('Backend/Index');
    }


    public function syncAction(ServerRequestInterface $request): ResponseInterface
    {
        $pageId = (int)($request->getQueryParams()['id'] ?? 1);
        $parsedBody = $request->getParsedBody();
        $rawLimit = is_array($parsedBody) ? ($parsedBody['limit'] ?? 10) : 10;
        $limit = max(1, min(50, is_numeric($rawLimit) ? (int)$rawLimit : 10));

        try {
            $result = $this->importService->import($pageId, $limit);
            $this->addFlashMessage(
                sprintf('Sync completed: %d new jobs imported, %d updated.', $result['imported'], $result['updated']),
                'Import Successful',
                ContextualFeedbackSeverity::OK
            );
        } catch (\Throwable $e) {
            $this->addFlashMessage('Import failed: ' . $e->getMessage(), 'Error', ContextualFeedbackSeverity::ERROR);
        }

        $redirectUrl = (string)$this->uriBuilder->buildUriFromRoute('web_jobsync', ['id' => $pageId]);
        return new RedirectResponse($redirectUrl);
    }

    private function addFlashMessage(string $message, string $title, ContextualFeedbackSeverity $severity): void
    {
        $flashMessage = new FlashMessage($message, $title, $severity, true);
        $this->flashMessageService->getMessageQueueByIdentifier()->addMessage($flashMessage);
    }
}

