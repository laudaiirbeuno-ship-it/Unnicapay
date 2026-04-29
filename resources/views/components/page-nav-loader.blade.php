{{-- Overlay de navegação: mostrado via resources/js/app.js ao mudar de página --}}
<div
    id="app-page-loader"
    class="app-page-loader fixed inset-0 z-[600] flex flex-col items-center justify-center gap-8 bg-slate-950/80 p-8 backdrop-blur-md opacity-0 invisible pointer-events-none transition-opacity duration-300 ease-out"
    aria-hidden="true"
    role="status"
    aria-live="polite"
    aria-busy="false"
>
    <div class="app-page-loader__glow pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(59,130,246,0.14)_0%,transparent_58%)]" aria-hidden="true"></div>
    <div class="relative flex flex-col items-center gap-6">
        <div class="relative h-16 w-16">
            <div class="app-page-loader__ring absolute inset-0 rounded-full border-[3px] border-white/[0.08] border-t-[color:var(--brand,#3b82f6)] shadow-[0_0_40px_-8px_var(--brand,#3b82f6)]"></div>
            <div class="app-page-loader__ring-inner absolute inset-2 rounded-full border-2 border-white/[0.06] border-r-white/25"></div>
        </div>
        <p class="app-page-loader__text text-center text-base font-semibold uppercase tracking-[0.45em] text-white drop-shadow-[0_2px_12px_rgba(0,0,0,0.45)]">
            Aguarde
        </p>
    </div>
</div>
