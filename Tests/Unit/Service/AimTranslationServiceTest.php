<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Unit\Service;

use B13\Aim\Response\TextResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use R3H6\FormTranslator\Service\AimTranslationService;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;

class AimTranslationServiceTest extends TestCase
{
    #[Test]
    public function isDisabledWhenUseAimSettingIsOff(): void
    {
        $subject = new AimTranslationService('0', $this->createTranslator(new TextResponse('')));

        self::assertFalse($subject->isEnabled());
    }

    #[Test]
    public function isDisabledWhenUseAimSettingIsBooleanFalse(): void
    {
        $subject = new AimTranslationService(false, $this->createTranslator(new TextResponse('')));

        self::assertFalse($subject->isEnabled());
    }

    #[Test]
    public function translatePassesTextAndTargetLanguageToAi(): void
    {
        $arguments = [];
        $subject = new AimTranslationService(
            '1',
            static function (string $text, string $sourceLanguage, string $targetLanguage) use (&$arguments): TextResponse {
                $arguments = [$text, $sourceLanguage, $targetLanguage];
                return new TextResponse('Hallo');
            }
        );

        self::assertSame('Hallo', $subject->translate('Hello', $this->createLanguage()));
        self::assertSame(['Hello', 'auto', 'German'], $arguments);
    }

    #[Test]
    public function translateTrimsTheReturnedContent(): void
    {
        $subject = new AimTranslationService('1', $this->createTranslator(new TextResponse('  Hallo  ')));

        self::assertSame('Hallo', $subject->translate('Hello', $this->createLanguage()));
    }

    #[Test]
    public function translateThrowsWhenAiReportsErrors(): void
    {
        $subject = new AimTranslationService(
            '1',
            $this->createTranslator(new TextResponse('', errors: ['provider down']))
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('provider down');
        $subject->translate('Hello', $this->createLanguage());
    }

    #[Test]
    public function translateThrowsWhenAiReportsANonStringError(): void
    {
        $subject = new AimTranslationService(
            '1',
            $this->createTranslator(new TextResponse('', errors: [['code' => 1]]))
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('AiM translation failed.');
        $subject->translate('Hello', $this->createLanguage());
    }

    #[Test]
    public function translateThrowsWhenAiReturnsEmptyContent(): void
    {
        $subject = new AimTranslationService('1', $this->createTranslator(new TextResponse('')));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('AiM returned an empty translation.');
        $subject->translate('Hello', $this->createLanguage());
    }

    #[Test]
    public function translateWrapsThrowablesFromAi(): void
    {
        $subject = new AimTranslationService(
            '1',
            static function (string $text, string $sourceLanguage, string $targetLanguage): TextResponse {
                throw new \RuntimeException('provider exploded', 503);
            }
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('provider exploded');
        $this->expectExceptionCode(503);
        $subject->translate('Hello', $this->createLanguage());
    }

    private function createTranslator(TextResponse $response): \Closure
    {
        return static fn(string $text, string $sourceLanguage, string $targetLanguage): TextResponse => $response;
    }

    private function createLanguage(): Typo3Language
    {
        return new Typo3Language('de', 'German', 'de');
    }
}
