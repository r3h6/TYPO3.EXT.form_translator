<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use R3H6\FormTranslator\Service\FormPageCacheService;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Form\Service\DatabaseService;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class FormPageCacheServiceTest extends FunctionalTestCase
{
    private const PERSISTENCE_IDENTIFIER = 'EXT:form_translator/Tests/Unit/Fixtures/Form/example.form.yaml';

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/form_translator',
    ];

    protected array $coreExtensionsToLoad = [
        'form',
    ];

    protected array $configurationToUseInTestInstance = [
        'SYS' => [
            'caching' => [
                'cacheConfigurations' => [
                    'pages' => [
                        'backend' => Typo3DatabaseBackend::class,
                    ],
                ],
            ],
        ],
    ];

    private FrontendInterface $pageCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/form_page_cache.csv');
        $this->pageCache = $this->get(CacheManager::class)->getCache('pages');
        $this->pageCache->set('formPage', 'cached', ['pageId_1']);
        $this->pageCache->set('otherPage', 'cached', ['pageId_2']);
    }

    #[Test]
    public function flushesPagesReferencingTheForm(): void
    {
        $this->createService()->flush(self::PERSISTENCE_IDENTIFIER);

        self::assertFalse($this->pageCache->has('formPage'));
        self::assertTrue($this->pageCache->has('otherPage'));
    }

    #[Test]
    public function keepsPagesOfUnreferencedForm(): void
    {
        $this->createService()->flush('EXT:form_translator/Tests/Unit/Fixtures/Form/other.form.yaml');

        self::assertTrue($this->pageCache->has('formPage'));
        self::assertTrue($this->pageCache->has('otherPage'));
    }

    private function createService(): FormPageCacheService
    {
        return new FormPageCacheService(
            new DatabaseService(),
            $this->get(ConnectionPool::class),
            $this->get(CacheManager::class)
        );
    }
}
