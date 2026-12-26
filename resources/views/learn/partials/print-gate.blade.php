{{-- D491: a বাংলা শিখি print page (a worksheet, a teacher's set, a chart) has no layout, so it draws the box of D480
     itself: the press on its Print button is held, the box asks, and the sheet prints once an address is given (D511). The box is a closed
     <dialog>: never on paper and never in the saved PDF. Staff and programs are not asked (the same two flags as the
     layout sets). $plLang: 'bn' or 'en'; $plPathAs: the page this sheet belongs to, which the box is counted under. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    window.hpBot = navigator.webdriver === true || /HeadlessChrome|PhantomJS|Puppeteer|Playwright/i.test(navigator.userAgent) || (screen.width === screen.height && screen.width >= 1000);
    window.hpStaff = @json(\App\Support\Analytics::staff()) || (() => { try { return localStorage.getItem('hp.staff') === '1'; } catch (e) { return false; } })();
</script>
@include('printables.partials.gate', ['plLang' => $plLang, 'plPathAs' => $plPathAs])
@vite('resources/js/learn-gate.js')
