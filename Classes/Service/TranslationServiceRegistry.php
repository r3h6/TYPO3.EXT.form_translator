<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Service;

use Psr\Log\LoggerInterface;
use R3H6\FormTranslator\Translation\Dto\Typo3Language;

final class TranslationServiceRegistry
{
    /** @var list<TranslationServiceInterface> */
    private readonly array $translationServices;

    /**
     * @param iterable<TranslationServiceInterface> $translationServices
     */
    public function __construct(
        iterable $translationServices,
        private readonly LoggerInterface $logger,
    ) {
        $this->translationServices = is_array($translationServices)
            ? array_values($translationServices)
            : iterator_to_array($translationServices, false);
    }

    public function hasEnabledService(): bool
    {
        foreach ($this->translationServices as $translationService) {
            if ($translationService->isEnabled()) {
                return true;
            }
        }

        return false;
    }

    public function translate(string $text, Typo3Language $targetLanguage): string
    {
        $lastException = null;

        foreach ($this->translationServices as $translationService) {
            if (!$translationService->isEnabled()) {
                continue;
            }

            try {
                $translation = $translationService->translate($text, $targetLanguage);
            } catch (\Throwable $exception) {
                $lastException = $exception;
                $this->logger->error('Translation service failure', [
                    'service' => $translationService->getName(),
                    'target' => $targetLanguage->getTypo3Language(),
                    'input' => $text,
                    'reason' => $exception->getMessage(),
                ]);
                continue;
            }

            $this->logger->debug('Translation service called', [
                'service' => $translationService->getName(),
                'target' => $targetLanguage->getTypo3Language(),
                'input' => $text,
                'output' => $translation,
            ]);

            if ($translation !== '') {
                return $translation;
            }
        }

        if ($lastException !== null) {
            throw $lastException;
        }

        return '';
    }
}
