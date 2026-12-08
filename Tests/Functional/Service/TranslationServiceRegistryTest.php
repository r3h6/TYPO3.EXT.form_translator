<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use R3H6\FormTranslator\Service\TranslationServiceRegistry;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class TranslationServiceRegistryTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/form_translator',
        'b13/aim',
    ];

    protected array $coreExtensionsToLoad = [
        'form',
    ];

    #[Test]
    public function memoryIsEnabledByDefault(): void
    {
        $this->setExtensionConfiguration('0', '');

        self::assertTrue($this->hasEnabledService());
    }

    #[Test]
    public function memoryIsEnabledWhenSettingIsMissing(): void
    {
        $this->setExtensionConfiguration('0', '', '', null);

        self::assertTrue($this->hasEnabledService());
    }

    #[Test]
    public function memoryCanBeDisabled(): void
    {
        $this->setExtensionConfiguration('0', '', '', '0');

        self::assertFalse($this->hasEnabledService());
    }

    #[Test]
    public function libreTranslateCountsAsEnabledService(): void
    {
        $this->setExtensionConfiguration('0', 'http://libre.example', '', '0');

        self::assertTrue($this->hasEnabledService());
    }

    #[Test]
    public function aimCountsAsEnabledService(): void
    {
        $this->setExtensionConfiguration('1', '', '', '0');

        self::assertTrue($this->hasEnabledService());
    }

    #[Test]
    public function deepLCountsAsEnabledService(): void
    {
        $this->setExtensionConfiguration('0', '', 'secret', '0');

        self::assertTrue($this->hasEnabledService());
    }

    private function setExtensionConfiguration(
        string $useAim,
        string $libreTranslateHost,
        string $deepLApiKey = '',
        ?string $useMemory = '1',
    ): void {
        $configuration = [
            'useAim' => $useAim,
            'libreTranslate' => [
                'host' => $libreTranslateHost,
                'apiKey' => '',
            ],
            'deepL' => [
                'apiKey' => $deepLApiKey,
            ],
            'translationFilesDirectory' => '1:form_translations/',
            'typo3LanguageWhitelist' => '',
        ];

        if ($useMemory !== null) {
            $configuration['useMemory'] = $useMemory;
        }

        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['form_translator'] = $configuration;
    }

    private function hasEnabledService(): bool
    {
        return $this->get(TranslationServiceRegistry::class)->hasEnabledService();
    }
}
