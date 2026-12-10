<div class="lg:hidden" x-data="{
    open: false, previousOverflow: '', resizeHandler: null,
    init() {
        this.$watch('open', value => {
            if (value) {
                this.previousOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
                this.$nextTick(() => this.$refs.closeMenu.focus());
            } else {
                document.body.style.overflow = this.previousOverflow;
                this.$refs.menuToggle.focus();
            }
        });
        this.resizeHandler = () => { if (window.innerWidth >= 1024) this.open = false; };
        window.addEventListener('resize', this.resizeHandler);
    },
    destroy() {
        window.removeEventListener('resize', this.resizeHandler);
        if (this.open) document.body.style.overflow = this.previousOverflow;
    },
    trap(event) {
        const items = [...this.$refs.menuPanel.querySelectorAll('a[href],button:not([disabled]),summary')].filter(item => item.offsetParent !== null);
        if (!items.length) return;
        if (event.shiftKey &amp;&amp; document.activeElement === items[0]) { event.preventDefault(); items[items.length - 1].focus(); }
        else if (!event.shiftKey &amp;&amp; document.activeElement === items[items.length - 1]) { event.preventDefault(); items[0].focus(); }
    }
}" x-on:keydown.escape.window="open = false">
    <div class="flex items-center">
        <button type="button" x-ref="menuToggle" class="btn btn-ghost btn-square" style="min-width:44px;min-height:44px;"
            x-on:click="open = true" x-bind:aria-expanded="open" aria-controls="pharmacy-mobile-menu" aria-label="Open navigation">
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" /></svg>
        </button>
        <a href="{{ route('dashboard') }}" class="flex items-center" style="gap:8px;min-height:44px;padding:0 8px;" aria-label="Pharmacy home">
            <x-jet-application-mark class="block w-auto h-8" />
            <span class="font-semibold">Pharmacy</span>
        </a>
    </div>
    <div x-show="open" style="display:none;position:fixed;inset:0;z-index:10000;" x-on:keydown.tab="trap($event)">
        <button type="button" tabindex="-1" aria-label="Close navigation" x-on:click="open = false"
            style="position:absolute;inset:0;width:100%;height:100%;border:0;background:rgba(15,23,42,.3);"></button>
        <section id="pharmacy-mobile-menu" x-ref="menuPanel" role="dialog" aria-modal="true" aria-labelledby="pharmacy-mobile-title"
            class="flex flex-col bg-base-100 text-base-content"
            style="position:absolute;top:0;bottom:0;left:0;width:min(360px,92vw);padding-top:env(safe-area-inset-top);box-shadow:8px 0 36px rgba(15,23,42,.12);">
            <header class="flex items-center justify-between border-b border-base-300" style="padding:12px 16px;">
                <h2 id="pharmacy-mobile-title" class="text-lg font-semibold">Navigation</h2>
                <button type="button" x-ref="closeMenu" class="btn btn-ghost btn-square" style="min-width:44px;min-height:44px;"
                    aria-label="Close navigation" x-on:click="open = false">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" /></svg>
                </button>
            </header>
            <div style="overflow-y:auto;overscroll-behavior:contain;min-height:0;padding:12px 12px calc(20px + env(safe-area-inset-bottom));">
                @include('mobile-navigation-links')
            </div>
        </section>
    </div>
</div>
