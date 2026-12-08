<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Service;

use B13\Aim\Ai;
use B13\Aim\Response\TextResponse;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class AimTranslationService implements TranslationServiceInterface
{
    /** @var \Closure(string, string, string): TextResponse */
    private readonly \Closure $translate;

    /**
     * @param \Closure(string, string, string): TextResponse|null $translate
     */
    public function __construct(
        private readonly string|bool $useAim,
        ?\Closure $translate = null,
    ) {
        $this->translate = $translate ?? self::createTranslator();
    }

    /**
     * @return \Closure(string, string, string): TextResponse
     */
    private static function createTranslator(): \Closure
    {
        return static fn(string $text, string $sourceLanguage, string $targetLanguage) => GeneralUtility::makeInstance(Ai::class)->translate(
            text: $text,
            sourceLanguage: $sourceLanguage,
            targetLanguage: $targetLanguage,
            extensionKey: 'form_translator',
        );
    }

    public function getName(): string
    {
        return 'AiM';
    }

    public function isEnabled(): bool
    {
        return filter_var($this->useAim, FILTER_VALIDATE_BOOLEAN)
            && ExtensionManagementUtility::isLoaded('aim');
    }

    public function translate(string $text, Typo3Language $targetLanguage): string
    {
        try {
            $response = ($this->translate)($text, 'auto', $targetLanguage->getTitle());
        } catch (\Throwable $exception) {
            throw new \RuntimeException($exception->getMessage(), (int)$exception->getCode(), $exception);
        }

        $content = trim($response->content);
        if (!$response->isSuccessful() || $content === '') {
            $error = $response->errors[0] ?? 'AiM returned an empty translation.';
            throw new \RuntimeException(is_string($error) ? $error : 'AiM translation failed.');
        }

        return $content;
    }
}
