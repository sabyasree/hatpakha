{{-- D480 (owner, 2026-12-24): when a visitor presses Print or Download on a printable page, this box asks for an e-mail
     first. D511 (owner, 2026-12-26: "right now email is optional, make those mandatory"): there is no "No thanks": the
     press goes on only after the server has taken an address; × or Esc closes the box and nothing prints. Sent from the
     page (resources/js/tools/printables-list.js). Asked once: never again in a browser that gave an address or holds a
     pack's key. Staff and programs are not asked. Never on paper. --}}
@php
    $plLang = in_array($plLang ?? null, \App\Support\PrintablesList::LANGS, true) ? $plLang : 'en';
    $plW = \App\Support\PrintablesList::gateWords($plLang);
    // D491: a print page too deep for the counter says which page it belongs to ($plPathAs, an address of this site)
    $plPathAs = \App\Support\PrintablesList::path(parse_url((string) ($plPathAs ?? ''), PHP_URL_PATH) ?: null);
    $plJson = json_encode(\Illuminate\Support\Arr::only($plW, ['h', 'go', 'wait', 'error']), JSON_UNESCAPED_UNICODE);
@endphp
<dialog class="pl-gate" lang="{{ $plLang }}" data-pl-gate aria-labelledby="pl-gate-h" data-words="{{ $plJson }}" @if ($plPathAs) data-pl-path="{{ $plPathAs }}" @endif>
    <form method="dialog" class="pl-gate-x"><button aria-label="{{ $plW['close'] }}">×</button></form>
    <h2 id="pl-gate-h">{{ $plW['h']['print'] }}</h2>
    <p class="pl-gate-p">{{ \App\Support\PrintablesList::forAll($plLang) ? \App\Support\PrintablesList::FOR_ALL['gate'] : $plW['p'] }}</p>
    @include('printables.partials.list-form', ['plKind' => 'gate', 'plLang' => $plLang, 'plId' => 'pl-gate', 'plButton' => $plW['go']['print'], 'plToken' => false, 'plQuiet' => true, 'plPathAs' => $plPathAs])
    <p class="pl-gate-error" role="alert" data-pl-gate-error hidden></p>
</dialog>
