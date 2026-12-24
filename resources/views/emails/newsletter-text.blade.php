{{-- Plain-text part (text/plain, never shown as HTML): written unescaped, so & or quotes stay as typed --}}
{!! $newsletter->subject !!}

{!! $newsletter->intro !!}

@php($link = fn (string $l) => \App\Support\NewsletterLinks::tracked($newsletter, $deliveryId ?? null, $l))
@php($lay = \App\Support\LetterDesign::sections($newsletter))
@php($items = (array) $newsletter->items)
@if ($lay['lead'] !== null)
@php($it = $items[$lay['lead']])
== {!! $it['title'] !!}{!! ! empty($it['author']) ? ' — '.$it['author'] : '' !!} ==
@if (! empty($it['quote']))
  “{!! $it['quote'] !!}”
@endif
  {!! $it['line'] ?? '' !!}
  {!! $link((string) $lay['lead']) !!}

@endif
@php($pl = $newsletter->printables())
@php($en = $newsletter->englishChrome())
@if ($lay['serials'] && ! $en)
ধারাবাহিক: গল্প এখন যেখানে

@endif
@foreach (array_merge($lay['serials'], $lay['more']) as $i)
@php($it = $items[$i])
* {!! $it['title'] !!}{!! ! empty($it['author']) && ($it['kind'] ?? '') !== 'serial' ? ' — '.$it['author'] : '' !!}
  {!! $it['line'] ?? '' !!}
  {!! $link((string) $i) !!}

@endforeach
@foreach ((array) $newsletter->extras as $i => $it)
* {!! $it['title'] !!}
  {!! $it['line'] ?? '' !!}
  {!! $link('x'.$i) !!}

@endforeach
{!! $newsletter->closing !!}

{{ $newsletter->cta_label ?: ($en ? 'See the free printables' : ($pl ? 'ছাপার পাতা দেখুন' : 'হাতপাখা খুলুন')) }}: {!! $link('cta') !!}

@if (! $pl && ($sponsor = \App\Support\Sponsors::forLetter($newsletter->id)))
সৌজন্যে: {!! $sponsor->sponsor !!}: {!! $sponsor->text !!} {!! \App\Http\Controllers\SponsorController::goUrl($sponsor) !!}

@endif
@if ($pl)
{!! $en ? 'You are getting this e-mail because you asked for free printables at hatpakha.com.' : 'এই ই-মেল আপনি পাচ্ছেন কারণ hatpakha.com-এর ছাপার পাতায় আপনি ই-মেল দিয়েছিলেন।' !!}
{!! $en ? 'Your printables library' : 'ছাপার পাতার তালিকা' !!}: {!! ($libraryUrl ?? null) ?: \App\Support\PrintablesList::libraryUrl() !!}
@endif
@if (str_contains($unsubscribeUrl, 'unsubscribe'))
{!! $en ? 'Unsubscribe' : 'আর চিঠি চান না?' !!} {!! $unsubscribeUrl !!}
@endif
@if ($pl && filled(config('mail.postal_address')))
{!! trim((string) config('mail.postal_address')) !!}
@endif
