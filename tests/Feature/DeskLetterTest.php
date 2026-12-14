<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Authors\Pages\EditAuthor;
use App\Filament\Resources\SentLetters\Pages\ListSentLetters;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Author;
use App\Models\User;
use App\Notifications\DeskLetter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** D430 (owner: "from desk we can send email to any writer or user"): one letter to one person, by the owner's click. */
class DeskLetterTest extends TestCase
{
    use RefreshDatabase;

    private function desk(Role $role = Role::Admin): User
    {
        $u = User::factory()->create(['role' => $role]);
        $this->actingAs($u);
        Filament::setCurrentPanel(Filament::getPanel('desk'));

        return $u;
    }

    public function test_the_owner_writes_to_a_reader_from_the_users_list(): void
    {
        Notification::fake();
        $admin = $this->desk();
        $reader = User::factory()->create(['role' => Role::Reader, 'name' => 'Mita Sen']);

        Livewire::test(ListUsers::class)
            ->callTableAction('mailPerson', $reader, ['subject' => 'আপনার প্রশ্ন', 'message' => "প্রথম লাইন\n\nদ্বিতীয় অনুচ্ছেদ", 'link' => 'https://hatpakha.com/janun/', 'button' => 'দেখুন'])
            ->assertHasNoTableActionErrors();

        Notification::assertSentTo($reader, DeskLetter::class, function (DeskLetter $n) use ($reader) {
            $html = (string) $n->toMail($reader)->render();

            return $n->subject === 'আপনার প্রশ্ন' && str_contains($html, 'নমস্কার, Mita Sen') && str_contains($html, 'দ্বিতীয় অনুচ্ছেদ') && $n->link === 'https://hatpakha.com/janun/';
        });
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.desk_letter', 'subject_id' => $reader->id, 'user_id' => $admin->id]);
    }

    public function test_a_writer_page_and_the_sent_letters_search_reach_the_person(): void
    {
        Notification::fake();
        $this->desk();
        $writer = User::factory()->create(['role' => Role::Writer, 'name' => 'Rupa Das', 'email' => 'rupa@example.org']);
        $author = Author::create(['display_name' => 'Rupa Das', 'slug' => 'rupa-das', 'user_id' => $writer->id]);
        $guest = Author::create(['display_name' => 'Old Byline', 'slug' => 'old-byline']);

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->callAction('mailPerson', ['subject' => 'লেখার কথা', 'message' => 'একটি কথা'])->assertHasNoActionErrors();
        Livewire::test(EditAuthor::class, ['record' => $guest->getRouteKey()])->assertActionHidden('mailPerson');   // no account, no address

        Livewire::test(ListSentLetters::class)
            ->callAction('newLetter', ['user' => $writer->id, 'subject' => 'আবার', 'message' => 'আরেকটি কথা'])->assertHasNoActionErrors();
        Notification::assertSentToTimes($writer, DeskLetter::class, 2);
    }

    public function test_only_the_owner_can_write_and_a_letter_is_kept_with_its_kind(): void
    {
        $this->desk(Role::Editor);
        Livewire::test(ListSentLetters::class)->assertActionHidden('newLetter');

        $this->assertSame('ডেস্ক থেকে চিঠি', \App\Support\WriterLetters::KINDS['desk_letter']);
        $u = User::factory()->create(['name' => 'Anu']);
        $headers = (new DeskLetter('বিষয়', 'কথা', 'javascript:alert(1)'))->toMail($u);
        $this->assertEmpty($headers->actionUrl ?? null, 'only a web address becomes a button');
        $this->assertSame('https://hatpakha.com/', (new DeskLetter('বিষয়', 'কথা', 'https://hatpakha.com/'))->toMail($u)->actionUrl);
    }
}
