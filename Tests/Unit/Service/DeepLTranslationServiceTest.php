<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Unit\Service;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use R3H6\FormTranslator\Service\DeepLTranslationService;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;
use TYPO3\CMS\Core\Http\RequestFactory;

class DeepLTranslationServiceTest extends TestCase
{
    #[Test]
    public function getNameReturnsDeepL(): void
    {
        self::assertSame('DeepL', $this->createSubject()->getName());
    }

    #[Test]
    public function isEnabledWithApiKey(): void
    {
        self::assertTrue($this->createSubject('secret')->isEnabled());
    }

    #[Test]
    public function isDisabledWithoutApiKey(): void
    {
        self::assertFalse($this->createSubject('')->isEnabled());
    }

    #[Test]
    public function isDisabledForWhitespaceOnlyApiKey(): void
    {
        self::assertFalse($this->createSubject('   ')->isEnabled());
    }

    #[Test]
    public function translatePostsTextAndTargetLanguageToDeepLApi(): void
    {
        $captured = [];
        $subject = $this->createSubjectWithResponse(
            $this->createTranslationResponse('Hallo'),
            $captured,
            ' secret ',
        );

        self::assertSame('Hallo', $subject->translate('Hello', $this->createLanguage('de')));

        self::assertSame('https://api.deepl.com/v2/translate', $captured['uri']);
        self::assertSame('POST', $captured['method']);
        self::assertSame('DeepL-Auth-Key secret', $captured['options'][RequestOptions::HEADERS]['Authorization']);
        self::assertSame(['Hello'], $captured['options'][RequestOptions::JSON]['text']);
        self::assertSame('DE', $captured['options'][RequestOptions::JSON]['target_lang']);
        self::assertFalse($captured['options'][RequestOptions::HTTP_ERRORS]);
        self::assertSame(10, $captured['options'][RequestOptions::TIMEOUT]);
    }

    #[Test]
    public function translateOmitsSourceLanguage(): void
    {
        $captured = [];
        $subject = $this->createSubjectWithResponse($this->createTranslationResponse('Hallo'), $captured);

        $subject->translate('Hello', $this->createLanguage('de'));

        self::assertArrayNotHasKey('source_lang', $captured['options'][RequestOptions::JSON]);
    }

    #[Test]
    public function translateUsesFreeApiForKeysEndingInFx(): void
    {
        $captured = [];
        $subject = $this->createSubjectWithResponse(
            $this->createTranslationResponse('Hallo'),
            $captured,
            'SECRET:FX',
        );

        $subject->translate('Hello', $this->createLanguage('de'));

        self::assertSame('https://api-free.deepl.com/v2/translate', $captured['uri']);
    }

    #[Test]
    public function translateUsesProApiForKeysNotEndingInFx(): void
    {
        $captured = [];
        $subject = $this->createSubjectWithResponse($this->createTranslationResponse('Hallo'), $captured, 'secret');

        $subject->translate('Hello', $this->createLanguage('de'));

        self::assertSame('https://api.deepl.com/v2/translate', $captured['uri']);
    }

    #[DataProvider('targetLanguageProvider')]
    #[Test]
    public function translateMapsTypo3LanguageToDeepLTargetLanguage(string $typo3Language, string $expectedTargetLanguage): void
    {
        $captured = [];
        $subject = $this->createSubjectWithResponse($this->createTranslationResponse('Translated'), $captured);

        $subject->translate('Hello', $this->createLanguage($typo3Language));

        self::assertSame($expectedTargetLanguage, $captured['options'][RequestOptions::JSON]['target_lang']);
    }

    public static function targetLanguageProvider(): iterable
    {
        yield 'default' => ['default', 'EN-US'];
        yield 'en' => ['en', 'EN-US'];
        yield 'en_US' => ['en_US', 'EN-US'];
        yield 'en_GB' => ['en_GB', 'EN-GB'];
        yield 'pt' => ['pt', 'PT-PT'];
        yield 'pt_PT' => ['pt_PT', 'PT-PT'];
        yield 'pt_BR' => ['pt_BR', 'PT-BR'];
        yield 'ch' => ['ch', 'ZH-HANS'];
        yield 'zh' => ['zh', 'ZH-HANT'];
        yield 'zh_CN' => ['zh_CN', 'ZH-HANS'];
        yield 'zh_HK' => ['zh_HK', 'ZH-HANS'];
        yield 'zh_Hans_CN' => ['zh_Hans_CN', 'ZH-HANS'];
        yield 'zh-Hant whitelisted tag' => ['zh-Hant', 'ZH-HANT'];
        yield 'zh-Hant-TW whitelisted tag' => ['zh-Hant-TW', 'ZH-HANT'];
        yield 'zh-Hans-CN whitelisted tag' => ['zh-Hans-CN', 'ZH-HANS'];
        yield 'de' => ['de', 'DE'];
        yield 'de_CH' => ['de_CH', 'DE'];
        yield 'fr' => ['fr', 'FR'];
        yield 'no' => ['no', 'NB'];
        yield 'nb' => ['nb', 'NB'];
        yield 'ja' => ['ja', 'JA'];
    }

    #[Test]
    public function translateReturnsTranslatedTextUnchanged(): void
    {
        $subject = $this->createSubjectWithResponse($this->createTranslationResponse('  Hallo  '));

        self::assertSame('  Hallo  ', $subject->translate('Hello', $this->createLanguage('de')));
    }

    #[Test]
    public function translateRejectsEmptyInputWithoutRequest(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects($this->never())->method('request');
        $subject = new DeepLTranslationService($requestFactory, 'secret');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DeepL cannot translate empty text.');
        $subject->translate('   ', $this->createLanguage('de'));
    }

    #[Test]
    public function translateThrowsWithTopLevelDeepLErrorMessage(): void
    {
        $subject = $this->createSubjectWithResponse(
            new Response(456, [], json_encode(['message' => 'Quota exceeded', 'code' => 'Quota exceeded'], JSON_THROW_ON_ERROR)),
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Quota exceeded');
        $this->expectExceptionCode(456);
        $subject->translate('Hello', $this->createLanguage('de'));
    }

    #[Test]
    public function translateThrowsWithNestedDeepLErrorMessage(): void
    {
        $subject = $this->createSubjectWithResponse(
            new Response(403, [], json_encode(['error' => ['message' => 'Wrong key']], JSON_THROW_ON_ERROR)),
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Wrong key');
        $this->expectExceptionCode(403);
        $subject->translate('Hello', $this->createLanguage('de'));
    }

    #[Test]
    public function translateThrowsWithFallbackMessageForNonJsonError(): void
    {
        $subject = $this->createSubjectWithResponse(new Response(500, [], 'oops'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DeepL request failed with HTTP status 500.');
        $this->expectExceptionCode(500);
        $subject->translate('Hello', $this->createLanguage('de'));
    }

    #[Test]
    public function translateThrowsForInvalidJsonSuccessResponse(): void
    {
        $subject = $this->createSubjectWithResponse(new Response(200, [], 'not json'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DeepL returned an invalid response.');
        $subject->translate('Hello', $this->createLanguage('de'));
    }

    #[Test]
    public function translateThrowsWhenTranslationsAreMissing(): void
    {
        $subject = $this->createSubjectWithResponse(new Response(200, [], '{}'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DeepL returned an empty translation.');
        $subject->translate('Hello', $this->createLanguage('de'));
    }

    #[Test]
    public function translateThrowsWhenTranslationTextIsEmpty(): void
    {
        $subject = $this->createSubjectWithResponse(
            new Response(200, [], json_encode(['translations' => [['text' => '   ']]], JSON_THROW_ON_ERROR)),
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DeepL returned an empty translation.');
        $subject->translate('Hello', $this->createLanguage('de'));
    }

    #[Test]
    public function translateWrapsTransportExceptions(): void
    {
        $previous = new \RuntimeException('Connection refused', 503);
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects($this->once())
            ->method('request')
            ->willThrowException($previous);
        $subject = new DeepLTranslationService($requestFactory, 'secret');

        try {
            $subject->translate('Hello', $this->createLanguage('de'));
            self::fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Connection refused', $exception->getMessage());
            self::assertSame(503, $exception->getCode());
            self::assertSame($previous, $exception->getPrevious());
        }
    }

    private function createSubject(string $apiKey = 'secret'): DeepLTranslationService
    {
        return new DeepLTranslationService($this->createMock(RequestFactory::class), $apiKey);
    }

    /**
     * @param array<string, mixed>|null $captured
     */
    private function createSubjectWithResponse(
        ResponseInterface $response,
        ?array &$captured = null,
        string $apiKey = 'secret',
    ): DeepLTranslationService {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects($this->once())
            ->method('request')
            ->willReturnCallback(
                static function (string $uri, string $method, array $options) use ($response, &$captured): ResponseInterface {
                    $captured = ['uri' => $uri, 'method' => $method, 'options' => $options];
                    return $response;
                }
            );

        return new DeepLTranslationService($requestFactory, $apiKey);
    }

    private function createTranslationResponse(string $text): ResponseInterface
    {
        return new Response(200, [], json_encode(['translations' => [['text' => $text]]], JSON_THROW_ON_ERROR));
    }

    private function createLanguage(string $typo3Language): Typo3Language
    {
        return new Typo3Language($typo3Language, 'Language', 'xx');
    }
}
