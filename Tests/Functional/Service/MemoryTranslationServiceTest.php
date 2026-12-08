<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use R3H6\FormTranslator\Service\MemoryTranslationService;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class MemoryTranslationServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/form_translator',
    ];

    protected array $coreExtensionsToLoad = [
        'form',
    ];

    #[Test]
    public function isDisabledWhenConfigurationIsOff(): void
    {
        $this->setExtensionConfiguration('0');

        self::assertFalse($this->get(MemoryTranslationService::class)->isEnabled());
    }

    #[Test]
    public function isEnabledWhenConfigurationIsOn(): void
    {
        $this->setExtensionConfiguration('1');

        self::assertTrue($this->get(MemoryTranslationService::class)->isEnabled());
    }

    #[Test]
    public function isEnabledWhenConfigurationIsMissing(): void
    {
        $this->setExtensionConfiguration(null);

        self::assertTrue($this->get(MemoryTranslationService::class)->isEnabled());
    }

    private function setExtensionConfiguration(?string $useMemory): void
    {
        $configuration = [
            'useAim' => '0',
            'libreTranslate' => [
                'host' => '',
                'apiKey' => '',
            ],
            'deepL' => [
                'apiKey' => '',
            ],
            'translationFilesDirectory' => '1:form_translations/',
            'typo3LanguageWhitelist' => '',
        ];

        if ($useMemory !== null) {
            $configuration['useMemory'] = $useMemory;
        }

        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['form_translator'] = $configuration;
    }
}
