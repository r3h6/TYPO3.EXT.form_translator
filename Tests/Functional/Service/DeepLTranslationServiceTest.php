<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use R3H6\FormTranslator\Service\DeepLTranslationService;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class DeepLTranslationServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/form_translator',
    ];

    protected array $coreExtensionsToLoad = [
        'form',
    ];

    #[Test]
    public function isEnabledWhenApiKeyIsConfigured(): void
    {
        $this->setExtensionConfiguration('secret:fx');

        $subject = $this->get(DeepLTranslationService::class);

        self::assertTrue($subject->isEnabled());
        self::assertSame('DeepL', $subject->getName());
    }

    #[Test]
    public function isDisabledWhenApiKeyIsEmpty(): void
    {
        $this->setExtensionConfiguration('');

        self::assertFalse($this->get(DeepLTranslationService::class)->isEnabled());
    }

    private function setExtensionConfiguration(string $deepLApiKey): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['form_translator'] = [
            'useAim' => '0',
            'libreTranslate' => [
                'host' => '',
                'apiKey' => '',
            ],
            'deepL' => [
                'apiKey' => $deepLApiKey,
            ],
            'translationFilesDirectory' => '1:form_translations/',
            'typo3LanguageWhitelist' => '',
        ];
    }
}
