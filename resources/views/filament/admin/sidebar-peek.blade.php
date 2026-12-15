{{--
    Admin navigation: the slim icon rail on the left is the only menu. On large screens
    it opens while the pointer is on it (or keyboard focus is in it) and closes when the
    pointer leaves. This only toggles body.dash-rail-open: theme.css animates the rail,
    the labels and the content margin. Phones keep Filament's own slide-in menu.
    Phones keep Filament's own slide-in menu.
--}}
<script nonce="{{ Vite::cspNonce() }}">
    (() => {
        const desktop = window.matchMedia('(min-width: 64rem)');
        const inRail = (node) => node instanceof Element && node.closest('.fi-main-sidebar') !== null;
        let timer = 0;
        let wanted = false;

        const set = (open, delay) => {
            if (open === wanted) return; // already open or opening, or closed or closing
            wanted = open;
            clearTimeout(timer);
            timer = setTimeout(() => {
                document.body.classList.toggle('dash-rail-open', open && desktop.matches);
            }, delay);
        };

        document.addEventListener('pointerover', (event) => {
            if (event.pointerType !== 'touch' && inRail(event.target)) set(true, 120);
        });
        document.addEventListener('pointerout', (event) => {
            if (inRail(event.target) && !inRail(event.relatedTarget)) set(false, 200);
        });
        document.addEventListener('focusin', (event) => inRail(event.target) && set(true, 0));
        document.addEventListener('focusout', (event) => {
            if (inRail(event.target) && !inRail(event.relatedTarget)) set(false, 0);
        });
        desktop.addEventListener('change', () => set(false, 0));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.body.classList.contains('dash-rail-open')) set(false, 0);
        });
    })();
</script>
