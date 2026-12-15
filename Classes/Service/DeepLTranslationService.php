<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Service;

use GuzzleHttp\RequestOptions;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;
use TYPO3\CMS\Core\Http\RequestFactory;

final class DeepLTranslationService implements TranslationServiceInterface
{
    private const API_HOST = 'https://api.deepl.com';
    private const API_HOST_FREE = 'https://api-free.deepl.com';
    private const TIMEOUT_SECONDS = 10;

    private readonly string $apiKey;

    public function __construct(
        private readonly RequestFactory $requestFactory,
        string $apiKey,
    ) {
        $this->apiKey = trim($apiKey);
    }

    public function getName(): string
    {
        return 'DeepL';
    }

    public function isEnabled(): bool
    {
        return $this->apiKey !== '';
    }

    public function translate(string $text, Typo3Language $targetLanguage): string
    {
        if (trim($text) === '') {
            throw new \RuntimeException('DeepL cannot translate empty text.');
        }

        $options = [
            RequestOptions::TIMEOUT => self::TIMEOUT_SECONDS,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::HEADERS => [
                'Authorization' => 'DeepL-Auth-Key ' . $this->apiKey,
            ],
            RequestOptions::JSON => [
                'text' => [$text],
                'target_lang' => $this->getTargetLanguage($targetLanguage),
            ],
        ];

        try {
            $response = $this->requestFactory->request($this->getApiHost() . '/v2/translate', 'POST', $options);
        } catch (\Throwable $exception) {
            throw new \RuntimeException($exception->getMessage(), (int)$exception->getCode(), $exception);
        }

        $statusCode = $response->getStatusCode();
        $data = json_decode((string)$response->getBody(), true);

        if ($statusCode !== 200) {
            throw new \RuntimeException($this->extractErrorMessage($data, $statusCode), $statusCode);
        }

        if (!is_array($data)) {
            throw new \RuntimeException('DeepL returned an invalid response.', $statusCode);
        }

        $translations = $data['translations'] ?? null;
        $translation = is_array($translations) && is_array($translations[0] ?? null)
            ? ($translations[0]['text'] ?? null)
            : null;

        if (!is_string($translation) || trim($translation) === '') {
            throw new \RuntimeException('DeepL returned an empty translation.', $statusCode);
        }

        return $translation;
    }

    private function getApiHost(): string
    {
        return str_ends_with(strtolower($this->apiKey), ':fx')
            ? self::API_HOST_FREE
            : self::API_HOST;
    }

    private function getTargetLanguage(Typo3Language $targetLanguage): string
    {
        $typo3Language = strtolower(str_replace('-', '_', $targetLanguage->getTypo3Language()));

        if (
            $typo3Language === 'ch'
            || str_starts_with($typo3Language, 'zh_hans')
            || in_array($typo3Language, ['zh_cn', 'zh_hk'], true)
        ) {
            return 'ZH-HANS';
        }
        if ($typo3Language === 'zh' || str_starts_with($typo3Language, 'zh_hant')) {
            return 'ZH-HANT';
        }

        $languageCode = strtoupper($targetLanguage->getLanguageCode());
        $countryCode = strtoupper((string)$targetLanguage->getCountryCode());

        return match ($languageCode) {
            'EN' => $countryCode === 'GB' ? 'EN-GB' : 'EN-US',
            'PT' => $countryCode === 'BR' ? 'PT-BR' : 'PT-PT',
            'NO' => 'NB',
            default => $languageCode,
        };
    }

    private function extractErrorMessage(mixed $data, int $statusCode): string
    {
        if (is_array($data)) {
            $message = $data['message'] ?? null;
            if ($message === null && is_array($data['error'] ?? null)) {
                $message = $data['error']['message'] ?? null;
            }
            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return sprintf('DeepL request failed with HTTP status %d.', $statusCode);
    }
}
