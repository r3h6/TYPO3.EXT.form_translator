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
    public function aimIsPreferredWhenEnabled(): void
    {
        $this->setExtensionConfiguration('1', 'http://libre.example');

        self::assertSame('AiM', $this->getPreferredName());
    }

    #[Test]
    public function libreTranslateIsPreferredWhenAimIsDisabled(): void
    {
        $this->setExtensionConfiguration('0', 'http://libre.example');

        self::assertSame('LibreTranslate', $this->getPreferredName());
    }

    #[Test]
    public function noProviderIsPreferredWhenNothingIsEnabled(): void
    {
        $this->setExtensionConfiguration('0', '');

        self::assertNull($this->getPreferredName());
    }

    #[Test]
    public function deepLIsPreferredWhenApiKeyIsConfigured(): void
    {
        $this->setExtensionConfiguration('1', 'http://libre.example', 'secret');

        self::assertSame('DeepL', $this->getPreferredName());
    }

    private function setExtensionConfiguration(string $useAim, string $libreTranslateHost, string $deepLApiKey = ''): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['form_translator'] = [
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
    }

    private function getPreferredName(): ?string
    {
        $registry = $this->get(TranslationServiceRegistry::class);

        return $registry->getPreferred()?->getName();
    }
}
