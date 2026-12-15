<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use R3H6\FormTranslator\Service\TranslationServiceRegistry;
use R3H6\FormTranslator\Service\Typo3LanguageService;
use TYPO3\CMS\Core\Http\JsonResponse;

class TranslationController
{
    public function __construct(protected TranslationServiceRegistry $translationServiceRegistry, protected Typo3LanguageService $languageService) {}

    public function translateAction(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getParsedBody();

        if (!is_array($params)) {
            return new JsonResponse(['error' => 'Invalid request body'], 400);
        }

        if (!isset($params['text'])) {
            return new JsonResponse(['error' => 'Missing text parameter'], 400);
        }

        if (!isset($params['target'])) {
            return new JsonResponse(['error' => 'Missing target parameter'], 400);
        }

        if (trim($params['text']) === '') {
            return new JsonResponse([
                'translation' => '',
            ]);
        }

        $language = $this->languageService->find($params['target']);

        try {
            $translation = $this->translationServiceRegistry->translate($params['text'], $language);
        } catch (\Throwable $exception) {
            return new JsonResponse([
                'code' => $exception->getCode(),
                'error' => $exception->getMessage(),
            ], 500);
        }

        return new JsonResponse([
            'translation' => $translation,
        ]);
    }
}
