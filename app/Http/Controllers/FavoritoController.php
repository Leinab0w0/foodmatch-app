<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Aviso;
use App\Models\Favorito;
use App\Models\Mensaje;
use App\Models\Restaurante;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FavoritoController extends Controller
{
    /** Lista de locales guardados por el usuario y sus avisos de ofertas vigentes */
    public function index(Request $request)
    {
        $favoritos = Favorito::where('user_id', $request->user()->id)
            ->with('restaurante.categoria')
            ->latest()
            ->get()
            ->filter(fn ($f) => $f->restaurante);

        // Avisos de ofertas que siguen vigentes: se quedan hasta que la oferta termine
        // Los que no estaban leídos se muestran como "Nueva" y se marcan como leídos (así el numerito se apaga)
        $avisos = Aviso::where('user_id', $request->user()->id)
            ->whereHas('promocion', fn ($q) => $q->vigentes())
            ->with('restaurante:id,nombre')
            ->latest()
            ->take(15)
            ->get()
            ->filter(fn ($a) => $a->restaurante)
            ->values();
        $nuevos = $avisos->whereNull('leido_at')->pluck('id');
        if ($nuevos->isNotEmpty()) {
            Aviso::whereIn('id', $nuevos)->update(['leido_at' => now()]);
        }

        return view('favoritos', compact('favoritos', 'avisos', 'nuevos'));
    }

    /** Botón ♥: si ya estaba guardado lo quita, si no lo guarda. Los dueños de local no pueden */
    public function toggle(Request $request, Restaurante $restaurante)
    {
        $usuario = $request->user();

        if (Roles::esDueno($usuario)) {
            return back()->with('ok', 'Las cuentas de local no pueden guardar favoritos.');
        }

        // Identificador anónimo del dispositivo (cookie): sirve para que cambiar de cuenta en el mismo aparato no infle los favoritos
        $dispositivo = $request->cookie('fm_dispositivo') ?: Str::random(40);

        $existente = Favorito::where('user_id', $usuario->id)
            ->where('restaurante_id', $restaurante->id);

        if ($existente->exists()) {
            $existente->delete();
            $mensaje = 'Quitado de favoritos.';
        } else {
            Favorito::create([
                'user_id' => $usuario->id,
                'restaurante_id' => $restaurante->id,
                'dispositivo' => $dispositivo,
            ]);
            $mensaje = 'Guardado en tus favoritos ♥';
        }

        return back()
            ->with('ok', $mensaje)
            ->withCookie(cookie()->forever('fm_dispositivo', $dispositivo));
    }

    /** Contadores para los numeritos de la barra de abajo (se consulta cada pocos segundos) */
    public function contadores(Request $request)
    {
        $u = $request->user();

        return response()->json([
            'favoritos' => Aviso::where('user_id', $u->id)
                ->whereNull('leido_at')
                ->whereHas('promocion', fn ($q) => $q->vigentes())
                ->count(),
            'perfil' => Roles::esSuperadmin($u)
                ? Mensaje::whereNull('respondido_at')->whereNull('leido_at')->count() + Actividad::pendientes()
                : 0,
        ]);
    }
}