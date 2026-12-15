{{--
    Divider between two CMS sections (pages/cms.blade.php): an accent node,
    a hairline and a small registration mark. Once in view the line draws in
    from the node, then a faint accent pulse travels along it now and then
    (.section-divider in app.css, [data-section-divider] in app.js).
    Without JavaScript, or with reduced motion, it is a still line.
--}}
<div {{ $attributes->class('mx-auto max-w-7xl px-4 sm:px-6 lg:px-8') }} aria-hidden="true">
    <div class="section-divider" data-section-divider>
        <span class="section-divider-node"></span>
        <span class="section-divider-line"></span>
        <span class="section-divider-mark"></span>
    </div>
</div>
