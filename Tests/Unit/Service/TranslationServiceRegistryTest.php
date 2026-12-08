<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use R3H6\FormTranslator\Service\TranslationServiceInterface;
use R3H6\FormTranslator\Service\TranslationServiceRegistry;
use R3H6\FormTranslator\Tests\Unit\Support\LoggerSpy;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;

class TranslationServiceRegistryTest extends TestCase
{
    private Typo3Language $language;

    private LoggerSpy $logger;

    protected function setUp(): void
    {
        $this->language = new Typo3Language('de', 'German', 'de');
        $this->logger = new LoggerSpy();
    }

    #[Test]
    public function translateReturnsFirstNonEmptyResult(): void
    {
        $first = $this->createTranslationService('First', 'Hallo');
        $second = $this->createMock(TranslationServiceInterface::class);
        $second->expects($this->never())->method('isEnabled');
        $second->expects($this->never())->method('translate');

        $subject = new TranslationServiceRegistry([$first, $second], $this->logger);

        self::assertSame('Hallo', $subject->translate('Hello', $this->language));
    }

    #[Test]
    public function translateSkipsDisabledServices(): void
    {
        $disabled = $this->createMock(TranslationServiceInterface::class);
        $disabled->method('isEnabled')->willReturn(false);
        $disabled->expects($this->never())->method('translate');
        $enabled = $this->createTranslationService('Enabled', 'Hallo');

        $subject = new TranslationServiceRegistry([$disabled, $enabled], $this->logger);

        self::assertSame('Hallo', $subject->translate('Hello', $this->language));
    }

    #[Test]
    public function translateFallsThroughEmptyResults(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('First'),
            $this->createTranslationService('Second', 'Hallo'),
        ], $this->logger);

        self::assertSame('Hallo', $subject->translate('Hello', $this->language));
    }

    #[Test]
    public function translateReturnsEmptyStringWhenAllEnabledServicesReturnEmpty(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('First'),
            $this->createTranslationService('Second'),
        ], $this->logger);

        self::assertSame('', $subject->translate('Hello', $this->language));
    }

    #[Test]
    public function translateReturnsEmptyStringWhenNoServiceIsEnabled(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('Disabled', 'Hallo', false),
        ], $this->logger);

        self::assertSame('', $subject->translate('Hello', $this->language));
    }

    #[Test]
    public function translateContinuesAfterServiceThrows(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('DeepL', '', true, new \RuntimeException('boom', 503)),
            $this->createTranslationService('LibreTranslate', 'Hallo'),
        ], $this->logger);

        self::assertSame('Hallo', $subject->translate('Hello', $this->language));

        $errorRecords = $this->logger->recordsFor(LogLevel::ERROR);
        self::assertCount(1, $errorRecords);
        self::assertSame('Translation service failure', $errorRecords[0]['message']);
        self::assertSame([
            'service' => 'DeepL',
            'target' => 'de',
            'input' => 'Hello',
            'reason' => 'boom',
        ], $errorRecords[0]['context']);
    }

    #[Test]
    public function translateThrowsLastExceptionWhenNoResultWasProduced(): void
    {
        $lastException = new \RuntimeException('last', 502);

        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('First', '', true, new \RuntimeException('first', 501)),
            $this->createTranslationService('Second', '', true, $lastException),
        ], $this->logger);

        $this->expectExceptionObject($lastException);

        $subject->translate('Hello', $this->language);
    }

    #[Test]
    public function translateLogsEveryCalledServiceAtDebugLevel(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('Memory'),
            $this->createTranslationService('DeepL', 'Hallo'),
        ], $this->logger);

        $subject->translate('Hello', $this->language);

        $debugRecords = $this->logger->recordsFor(LogLevel::DEBUG);
        self::assertCount(2, $debugRecords);
        self::assertSame('Translation service called', $debugRecords[0]['message']);
        self::assertSame([
            'service' => 'Memory',
            'target' => 'de',
            'input' => 'Hello',
            'output' => '',
        ], $debugRecords[0]['context']);
        self::assertSame('Translation service called', $debugRecords[1]['message']);
        self::assertSame([
            'service' => 'DeepL',
            'target' => 'de',
            'input' => 'Hello',
            'output' => 'Hallo',
        ], $debugRecords[1]['context']);
    }

    #[Test]
    public function translateDoesNotLogDisabledServices(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('Disabled', 'Servus', false),
            $this->createTranslationService('Enabled', 'Hallo'),
        ], $this->logger);

        $subject->translate('Hello', $this->language);

        $debugRecords = $this->logger->recordsFor(LogLevel::DEBUG);
        self::assertCount(1, $debugRecords);
        self::assertSame('Enabled', $debugRecords[0]['context']['service']);
    }

    #[Test]
    public function hasEnabledServiceReturnsTrueWhenAnyServiceIsEnabled(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('Disabled', '', false),
            $this->createTranslationService('Enabled'),
        ], $this->logger);

        self::assertTrue($subject->hasEnabledService());
    }

    #[Test]
    public function hasEnabledServiceReturnsFalseWhenNoServiceIsEnabled(): void
    {
        $subject = new TranslationServiceRegistry([
            $this->createTranslationService('Disabled', '', false),
        ], $this->logger);

        self::assertFalse($subject->hasEnabledService());
    }

    #[Test]
    public function acceptsTraversableAndCanBeQueriedTwice(): void
    {
        $service = $this->createTranslationService('Service', 'Hallo');

        $subject = new TranslationServiceRegistry(new \ArrayIterator([$service]), $this->logger);

        self::assertTrue($subject->hasEnabledService());
        self::assertSame('Hallo', $subject->translate('Hello', $this->language));
    }

    private function createTranslationService(
        string $name,
        string $result = '',
        bool $enabled = true,
        ?\Throwable $exception = null,
    ): TranslationServiceInterface {
        $service = $this->createMock(TranslationServiceInterface::class);
        $service->method('isEnabled')->willReturn($enabled);
        $service->method('getName')->willReturn($name);

        if ($exception === null) {
            $service->method('translate')->willReturn($result);
        } else {
            $service->method('translate')->willThrowException($exception);
        }

        return $service;
    }
}
