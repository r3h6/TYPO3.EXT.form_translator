<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Tests\Unit\Controller;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\NullLogger;
use R3H6\FormTranslator\Controller\TranslationController;
use R3H6\FormTranslator\Service\TranslationServiceInterface;
use R3H6\FormTranslator\Service\TranslationServiceRegistry;
use R3H6\FormTranslator\Service\Typo3LanguageService;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;

class TranslationControllerTest extends TestCase
{
    #[Test]
    public function translateActionRejectsNonArrayRequestBody(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn((object)['text' => 'Hello']);

        $response = $this->createSubject()->translateAction($request);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(['error' => 'Invalid request body'], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionRejectsMissingText(): void
    {
        $response = $this->createSubject()->translateAction($this->createRequest(['target' => 'de']));

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(['error' => 'Missing text parameter'], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionRejectsMissingTarget(): void
    {
        $response = $this->createSubject()->translateAction($this->createRequest(['text' => 'Hello']));

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(['error' => 'Missing target parameter'], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionReturnsEmptyTranslationForBlankText(): void
    {
        $provider = $this->createMock(TranslationServiceInterface::class);
        $provider->expects($this->never())->method('isEnabled');
        $provider->expects($this->never())->method('translate');

        $subject = $this->createSubject($this->createRegistry($provider));

        $response = $subject->translateAction($this->createRequest(['text' => '   ', 'target' => 'de']));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['translation' => ''], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionReturnsTranslationFromRegistry(): void
    {
        $subject = $this->createSubject($this->createRegistry($this->createProvider(true, 'Hallo')));

        $response = $subject->translateAction($this->createRequest(['text' => 'Hello', 'target' => 'de']));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['translation' => 'Hallo'], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionReturnsEmptyTranslationWhenNoServiceIsEnabled(): void
    {
        $subject = $this->createSubject($this->createRegistry($this->createProvider(false)));

        $response = $subject->translateAction($this->createRequest(['text' => 'Hello', 'target' => 'de']));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['translation' => ''], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionFallsBackToNextService(): void
    {
        $failing = $this->createMock(TranslationServiceInterface::class);
        $failing->method('isEnabled')->willReturn(true);
        $failing->method('getName')->willReturn('Failing');
        $failing->method('translate')->willThrowException(new \RuntimeException('boom', 503));

        $subject = $this->createSubject($this->createRegistry(
            $failing,
            $this->createProvider(true, 'Hallo'),
        ));

        $response = $subject->translateAction($this->createRequest(['text' => 'Hello', 'target' => 'de']));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['translation' => 'Hallo'], $this->decodeBody($response));
    }

    #[Test]
    public function translateActionReturnsErrorWhenAllServicesThrow(): void
    {
        $provider = $this->createMock(TranslationServiceInterface::class);
        $provider->method('isEnabled')->willReturn(true);
        $provider->method('getName')->willReturn('DeepL');
        $provider->method('translate')->willThrowException(new \RuntimeException('boom', 503));

        $subject = $this->createSubject($this->createRegistry($provider));

        $response = $subject->translateAction($this->createRequest(['text' => 'Hello', 'target' => 'de']));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(['code' => 503, 'error' => 'boom'], $this->decodeBody($response));
    }

    private function createSubject(
        ?TranslationServiceRegistry $translationServiceRegistry = null,
        ?Typo3LanguageService $languageService = null,
    ): TranslationController {
        if ($languageService === null) {
            $languageService = $this->createMock(Typo3LanguageService::class);
            $languageService->method('find')->willReturn(new Typo3Language('de', 'German', 'de'));
        }

        return new TranslationController(
            $translationServiceRegistry ?? $this->createRegistry(),
            $languageService,
        );
    }

    private function createRegistry(TranslationServiceInterface ...$services): TranslationServiceRegistry
    {
        return new TranslationServiceRegistry($services, new NullLogger());
    }

    /**
     * @param array<string, mixed> $body
     */
    private function createRequest(array $body): ServerRequestInterface
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn($body);

        return $request;
    }

    private function createProvider(bool $enabled, string $translation = '', string $name = 'TestProvider'): TranslationServiceInterface
    {
        $provider = $this->createMock(TranslationServiceInterface::class);
        $provider->method('isEnabled')->willReturn($enabled);
        $provider->method('getName')->willReturn($name);
        $provider->method('translate')->willReturn($translation);

        return $provider;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeBody(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
