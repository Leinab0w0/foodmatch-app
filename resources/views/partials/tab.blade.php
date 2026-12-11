{{-- Barra inferior. Uso: @include('partials.tab', ['activo' => 'explorar', 'q' => []]) --}}
@php
    $u = Auth::user();
    $activo = $activo ?? '';
    $q = $q ?? [];
    $esDueno = ! empty($u->restaurante_id);
    $sinLeer = ($u && \App\Support\Roles::esSuperadmin($u))
        ? \App\Models\Mensaje::whereNull('respondido_at')->whereNull('leido_at')->count() + \App\Models\Actividad::pendientes() : 0;
    $avisosSinLeer = $u
        ? \App\Models\Aviso::where('user_id', $u->id)->whereNull('leido_at')->whereHas('promocion', fn ($q2) => $q2->vigentes())->count()
        : 0;
@endphp
<nav class="tab" aria-label="Navegación">
    <a class="{{ $activo === 'explorar' ? 'on' : '' }}" href="{{ route('explorar', $q) }}"><b>🧭</b>Explorar</a>
    @if ($u)
        <a class="punto {{ $activo === 'favoritos' ? 'on' : '' }}" href="{{ route('favoritos') }}"><b>♥</b>Favoritos <i data-badge="favoritos" @if (! $avisosSinLeer) style="display:none" @endif>{{ $avisosSinLeer }}</i></a>
        @if ($esDueno)
            <a class="{{ $activo === 'local' ? 'on' : '' }}" href="{{ route('local.panel') }}"><b>🏪</b>Mi local</a>
        @endif
        <a class="punto {{ $activo === 'perfil' ? 'on' : '' }}" href="{{ route('perfil') }}"><b>👤</b>Perfil <i data-badge="perfil" @if (! $sinLeer) style="display:none" @endif>{{ $sinLeer }}</i></a>
    @else
        {{-- Invitado: puede explorar, pero favoritos y perfil piden iniciar sesión --}}
        <a href="{{ route('login') }}"><b>♥</b>Favoritos</a>
        <a href="{{ route('login') }}"><b>🔑</b>Ingresar</a>
    @endif
</nav>
@if ($u)
<script>
(function () {
    var url = "{{ route('avisos.contadores') }}";
    function pintar(d) {
        ['favoritos', 'perfil'].forEach(function (k) {
            var el = document.querySelector('[data-badge="' + k + '"]');
            if (!el) return;
            var n = d[k] || 0;
            el.textContent = n;
            el.style.display = n > 0 ? '' : 'none';
        });
    }
    function consultar() {
        if (document.hidden) return;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) { if (d) pintar(d); })
            .catch(function () {});
    }
    setInterval(consultar, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) consultar(); });
})();
</script>
@endif