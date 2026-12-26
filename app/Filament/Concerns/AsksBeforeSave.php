<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * D512: an edit form whose "সংরক্ষণ" can do something that reaches people (publish a piece or an issue, take one
 * down, give someone the desk) asks first and names the consequence. The page says when, with saveQuestion().
 * Saving any other way (Enter in a text box, another button that saves the form) is held back with a line that
 * points to the button, so the question cannot be skipped.
 */
trait AsksBeforeSave
{
    /** Set by the confirmation, for this request only. */
    protected bool $saveConfirmed = false;

    /**
     * What to ask before this save, read from the form as it stands; null when the save changes nothing of that kind.
     *
     * @return array{0: string, 1: string, 2: string}|null the question, what will happen, the words on the button
     */
    abstract protected function saveQuestion(): ?array;

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->submit(null)
            ->requiresConfirmation(fn () => $this->saveQuestion() !== null)
            ->modalHeading(fn () => $this->saveQuestion()[0] ?? null)
            ->modalDescription(fn () => $this->saveQuestion()[1] ?? null)
            ->modalSubmitActionLabel(fn () => $this->saveQuestion()[2] ?? null)
            ->action(function () {
                $this->saveConfirmed = true;
                $this->save();
            });
    }

    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        if (! $this->saveConfirmed && $this->saveQuestion() !== null) {
            Notification::make()->title(__('এখনও সংরক্ষণ হয়নি'))->body(__('এই বদলটি নিশ্চিত করতে হয়: নিচের "সংরক্ষণ" বোতামটি টিপুন।'))->warning()->send();

            return;
        }
        parent::save($shouldRedirect, $shouldSendSavedNotification);
    }
}
