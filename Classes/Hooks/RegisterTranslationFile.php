<?php

declare(strict_types=1);

namespace R3H6\FormTranslator\Hooks;

use Psr\Log\LoggerInterface;
use R3H6\FormTranslator\Exception\InvalidTranslationFilesDirectoryException;
use R3H6\FormTranslator\Service\TranslationFileService;
use TYPO3\CMS\Form\Domain\Model\FormDefinition;
use TYPO3\CMS\Form\Domain\Model\Renderable\AbstractRenderable;
use TYPO3\CMS\Form\Domain\Model\Renderable\RenderableInterface;

class RegisterTranslationFile
{
    public function __construct(
        private readonly TranslationFileService $translationFileService,
        private readonly LoggerInterface $logger,
    ) {}

    public function afterBuildingFinished(RenderableInterface $renderable): void
    {
        if (!$renderable instanceof AbstractRenderable) {
            return;
        }
        $this->register($renderable->getRootForm());
    }

    public function register(FormDefinition $form): void
    {
        try {
            $reference = $this->translationFileService->getReference();
        } catch (InvalidTranslationFilesDirectoryException $exception) {
            // Render the form untranslated instead of breaking every form on a configuration error.
            $this->logger->error('Form translations are not registered', [
                'form' => $form->getIdentifier(),
                'reason' => $exception->getMessage(),
            ]);
            return;
        }

        $translationFiles = $form->getRenderingOptions()['translation']['translationFiles'] ?? [];
        if (($translationFiles[TranslationFileService::TRANSLATION_FILE_KEY] ?? null) === $reference) {
            return;
        }
        if (!$this->translationFileService->exists()) {
            return;
        }
        $form->setRenderingOption('translation', [
            'translationFiles' => [
                TranslationFileService::TRANSLATION_FILE_KEY => $reference,
            ],
        ]);
    }
}
