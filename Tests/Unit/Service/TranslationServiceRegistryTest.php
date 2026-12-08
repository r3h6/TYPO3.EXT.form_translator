<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use R3H6\FormTranslator\Service\TranslationServiceInterface;
use R3H6\FormTranslator\Service\TranslationServiceRegistry;

class TranslationServiceRegistryTest extends TestCase
{
    #[Test]
    public function getPreferredReturnsFirstEnabledService(): void
    {
        $first = $this->createTranslationService(true);
        $second = $this->createTranslationService(true);

        $subject = new TranslationServiceRegistry([$first, $second]);

        self::assertSame($first, $subject->getPreferred());
    }

    #[Test]
    public function getPreferredSkipsDisabledServices(): void
    {
        $disabled = $this->createTranslationService(false);
        $enabled = $this->createTranslationService(true);

        $subject = new TranslationServiceRegistry([$disabled, $enabled]);

        self::assertSame($enabled, $subject->getPreferred());
    }

    #[Test]
    public function getPreferredReturnsNullWhenNoServiceIsEnabled(): void
    {
        $subject = new TranslationServiceRegistry([$this->createTranslationService(false)]);

        self::assertNull($subject->getPreferred());
    }

    #[Test]
    public function getPreferredAcceptsTraversableAndCanBeQueriedTwice(): void
    {
        $service = $this->createTranslationService(true);

        $subject = new TranslationServiceRegistry(new \ArrayIterator([$service]));

        $subject->getPreferred();

        self::assertSame($service, $subject->getPreferred());
    }

    private function createTranslationService(bool $enabled): TranslationServiceInterface
    {
        $service = $this->createMock(TranslationServiceInterface::class);
        $service->method('isEnabled')->willReturn($enabled);

        return $service;
    }
}
