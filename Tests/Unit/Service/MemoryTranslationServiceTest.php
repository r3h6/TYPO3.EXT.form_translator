<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use R3H6\FormTranslator\Service\FormService;
use R3H6\FormTranslator\Service\MemoryTranslationService;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;
use R3H6\FormTranslator\Translation\Item;
use R3H6\FormTranslator\Translation\ItemCollection;

class MemoryTranslationServiceTest extends TestCase
{
    /**
     * @return array<string, array{string|bool|null, bool}>
     */
    public static function useMemoryConfiguration(): array
    {
        return [
            'string one' => ['1', true],
            'string zero' => ['0', false],
            'boolean true' => [true, true],
            'boolean false' => [false, false],
            'empty string' => ['', false],
            'null' => [null, true],
        ];
    }

    #[Test]
    #[DataProvider('useMemoryConfiguration')]
    public function isEnabledFollowsConfiguration(string|bool|null $useMemory, bool $expected): void
    {
        $subject = new MemoryTranslationService($this->createMock(FormService::class), $useMemory);

        self::assertSame($expected, $subject->isEnabled());
    }

    #[Test]
    public function isEnabledByDefault(): void
    {
        $subject = new MemoryTranslationService($this->createMock(FormService::class));

        self::assertTrue($subject->isEnabled());
    }

    #[Test]
    public function translateReturnsTargetOfMatchingSource(): void
    {
        $item = new Item('label');
        $item->setSource('Hello');
        $item->setTarget('Hallo');
        $items = new ItemCollection();
        $items->addItem($item);

        $formService = $this->createMock(FormService::class);
        $formService->method('getTranslations')->willReturn($items);

        $subject = new MemoryTranslationService($formService);
        $language = new Typo3Language('de', 'German', 'de');

        self::assertSame('Hallo', $subject->translate('Hello', $language));
        self::assertSame('', $subject->translate('Unknown', $language));
    }
}
