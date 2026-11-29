{{-- D342: shown only when the LinkedIn sign-in could not finish; otherwise the page sends the admin on at once. --}}
<x-filament-panels::page>
    @if ($error)
        <x-filament::section>
            <p>⚠ {{ $error }}</p>
            <p style="margin-top:.8rem"><x-filament::button tag="a" :href="\App\Filament\Pages\Marketing::getUrl()" color="gray">{{ __('মার্কেটিং পাতায় ফিরুন') }}</x-filament::button></p>
        </x-filament::section>
    @else
        <p>{{ __('LinkedIn-এ যাচ্ছে…') }}</p>
    @endif
</x-filament-panels::page>
