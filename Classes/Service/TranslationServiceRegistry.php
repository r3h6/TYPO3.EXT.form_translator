<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Service;

final class TranslationServiceRegistry
{
    /** @var list<TranslationServiceInterface> */
    private readonly array $translationServices;

    /**
     * @param iterable<TranslationServiceInterface> $translationServices
     */
    public function __construct(iterable $translationServices)
    {
        $this->translationServices = is_array($translationServices)
            ? array_values($translationServices)
            : iterator_to_array($translationServices, false);
    }

    public function getPreferred(): ?TranslationServiceInterface
    {
        foreach ($this->translationServices as $translationService) {
            if ($translationService->isEnabled()) {
                return $translationService;
            }
        }

        return null;
    }
}
