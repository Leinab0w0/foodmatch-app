@guest
<div id="invitar" style="margin:2px 0 10px;padding:14px;border:1px solid var(--line);border-radius:16px;background:var(--card2);position:relative">
    <button type="button" id="invitar-x" aria-label="Cerrar" style="position:absolute;top:6px;right:10px;border:0;background:transparent;color:var(--ink);font-size:18px;cursor:pointer">✕</button>
    <b>Estás como invitado 👋</b>
    <p style="margin:4px 0 10px;font-size:13px;color:var(--sub)">Crea una cuenta para guardar favoritos, recibir avisos de ofertas y poder registrar tu local.</p>
    <div style="display:flex;gap:8px">
        <a class="btn" style="flex:1;text-align:center" href="{{ route('register') }}">Crear cuenta</a>
        <a class="btn ghost" style="flex:1;text-align:center" href="{{ route('login') }}">Ya tengo cuenta</a>
    </div>
</div>
<script>
(function () {
    var c = document.getElementById('invitar');
    try { if (sessionStorage.getItem('fm_invitar_cerrado')) { c.style.display = 'none'; } } catch (e) {}
    document.getElementById('invitar-x').addEventListener('click', function () {
        c.style.display = 'none';
        try { sessionStorage.setItem('fm_invitar_cerrado', '1'); } catch (e) {}
    });
})();
</script>
@endguest