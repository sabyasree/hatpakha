<?php

namespace App\Filament\Resources\SentLetters\Pages;

use App\Filament\Resources\SentLetters\SentLetterResource;
use Filament\Resources\Pages\ListRecords;

class ListSentLetters extends ListRecords
{
    protected static string $resource = SentLetterResource::class;

    /** D430: write to anyone, found by name or e-mail. */
    protected function getHeaderActions(): array
    {
        return [\App\Filament\Support\DeskLetter::action('newLetter')->label(__('নতুন চিঠি লিখুন'))->color('primary')];
    }

    /** ?post=ID (from a piece's page) shows only that piece's letters. */
    public function mount(): void
    {
        parent::mount();
        if ($post = (int) request()->query('post')) {
            $this->tableFilters['post_id']['value'] = $post;
        }
    }
}
