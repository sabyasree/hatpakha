{{-- D520: the hashtags of what this page shares, for the scripts that build a share text in the browser. The list comes
     from App\Support\ShareTags (the one place that decides it); no script keeps its own. hpTag(text) puts the tags on the
     last line unless the text has them; hpTag.fb(address) is Facebook's share window with its one hashtag; hpTag.x(text,
     address) is an X post with as many tags as fit in 280 (a link counts 23). $line: this page's own tags, or null. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function () {
    var line = @json($line ?: \App\Support\ShareTags::line());
    var missing = function (t, g) {
        var has = String(t).toLowerCase().match(/#[\p{L}\p{M}\p{N}_]+/gu) || [];
        return (g || line).split(' ').filter(function (x) { return x && has.indexOf(x.toLowerCase()) < 0; });
    };
    var len = function (t) {
        var n = 0;
        Array.from(String(t)).forEach(function (ch) { var c = ch.codePointAt(0); n += (c <= 0x10FF || (c >= 0x2000 && c <= 0x200D) || (c >= 0x2010 && c <= 0x201F) || (c >= 0x2032 && c <= 0x2037)) ? 1 : 2; });
        return n;
    };
    var tag = function (t, g) {
        var m = missing(t, g);
        t = String(t).replace(/\s+$/, '');
        return m.length ? (t ? t + '\n\n' : '') + m.join(' ') : t;
    };
    tag.line = line;
    tag.fb = function (u) { return 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(u) + '&hashtag=' + encodeURIComponent(line.split(' ')[0]); };
    tag.x = function (t, u, g) {
        var used = len(t) + 24, fit = [];
        missing(t, g).every(function (x) { used += 1 + len(x); if (used > 280) return false; fit.push(x.slice(1)); return true; });
        return 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(t) + '&url=' + encodeURIComponent(u) + (fit.length ? '&hashtags=' + encodeURIComponent(fit.join(',')) : '');
    };
    window.hpTag = tag;
})();
</script>
