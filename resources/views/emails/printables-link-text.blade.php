{{-- D469: plain-text part (never shown as HTML): written unescaped --}}
{!! $title !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
{!! $button !!}: {!! $url !!}

{!! $bn ? 'মাসে মোটামুটি দু’বার নতুন ছাপার পাতার খবর এই ঠিকানায় যাবে। আপনি এটি না চেয়ে থাকলে কিছু করতে হবে না: লিংক না খুললে আর কোনও চিঠি যাবে না।' : 'New free printables will come to this address about twice a month. If you did not ask for this, do nothing: unless the link is opened, no more e-mail is sent.' !!}

{!! $bn ? 'ছাপার পাতার তালিকা' : 'Your printables library' !!}: {!! $libraryUrl !!}
{!! $bn ? 'বন্ধ করুন' : 'Unsubscribe' !!}: {!! $unsubscribeUrl !!}
@if ($postal !== '')
{!! $postal !!}
@endif
