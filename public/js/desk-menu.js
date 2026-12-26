/*
 * /desk only (D512): a folded menu group opens itself when the page you are on is inside it,
 * and folds again when you leave, unless you opened it yourself. Filament keeps the folded
 * groups in localStorage and reads them when the menu starts; this runs just before that.
 */
(function () {
    var KEY = 'filament:sidebar:collapsed_groups';
    var MINE = 'hp-desk:auto-opened-group';
    try {
        var active = document.querySelector('.fi-sidebar-item.fi-active');
        var group = active ? active.closest('.fi-sidebar-group[data-group-label]') : null;
        var here = group ? group.dataset.groupLabel : null;
        var folded = JSON.parse(localStorage.getItem(KEY) || '[]') || [];
        var mine = sessionStorage.getItem(MINE);
        var show = function (el, open) {
            var items = el.querySelector('.fi-sidebar-group-items');
            if (items) items.style.display = open ? '' : 'none';
            el.classList.toggle('fi-collapsed', !open);
        };

        // Fold again the group this script opened on the page before, once you have left it.
        if (mine && mine !== here && folded.indexOf(mine) === -1) {
            folded.push(mine);
            document.querySelectorAll('.fi-sidebar-group[data-group-label]').forEach(function (el) {
                if (el.dataset.groupLabel === mine) show(el, false);
            });
        }
        if (mine && mine !== here) sessionStorage.removeItem(MINE);

        if (here && folded.indexOf(here) !== -1) {
            folded = folded.filter(function (label) { return label !== here; });
            show(group, true);
            sessionStorage.setItem(MINE, here);
        }
        localStorage.setItem(KEY, JSON.stringify(folded));
    } catch (e) { /* a private window without storage: the menu simply stays as Filament draws it */ }
})();
