<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Service;

use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Form\Service\DatabaseService;

/**
 * Flushes the page caches of pages that render a form through a plugin reference.
 * Forms rendered by other means (ViewHelper, TypoScript) are not found.
 */
class FormPageCacheService
{
    public function __construct(
        private readonly DatabaseService $databaseService,
        private readonly ConnectionPool $connectionPool,
        private readonly CacheManager $cacheManager,
    ) {}

    public function flush(string $persistenceIdentifier): void
    {
        $tags = array_map(
            static fn(int $pageId): string => 'pageId_' . $pageId,
            $this->findPageIds($persistenceIdentifier)
        );
        if ($tags !== []) {
            $this->cacheManager->flushCachesInGroupByTags('pages', $tags);
        }
    }

    /**
     * @return list<int>
     */
    private function findPageIds(string $persistenceIdentifier): array
    {
        $recordUidsByTable = [];
        foreach ($this->databaseService->getReferencesByPersistenceIdentifier($persistenceIdentifier) as $reference) {
            $recordUidsByTable[(string)$reference['tablename']][] = (int)$reference['recuid'];
        }

        $pageIds = [];
        foreach ($recordUidsByTable as $table => $recordUids) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $pids = $queryBuilder
                ->select('pid')
                ->from($table)
                ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($recordUids, Connection::PARAM_INT_ARRAY)))
                ->executeQuery()
                ->fetchFirstColumn();
            array_push($pageIds, ...array_map(intval(...), $pids));
        }

        return array_values(array_unique($pageIds));
    }
}
