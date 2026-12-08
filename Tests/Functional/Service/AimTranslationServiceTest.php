<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use R3H6\FormTranslator\Service\AimTranslationService;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class AimTranslationServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/form_translator',
    ];

    protected array $coreExtensionsToLoad = [
        'form',
    ];

    #[Test]
    public function isDisabledWhenAimIsNotLoaded(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['form_translator'] = [
            'useAim' => '1',
            'libreTranslate' => [
                'host' => '',
                'apiKey' => '',
            ],
            'translationFilesDirectory' => '1:form_translations/',
            'typo3LanguageWhitelist' => '',
        ];

        $subject = $this->get(AimTranslationService::class);

        self::assertFalse($subject->isEnabled());
    }
}
