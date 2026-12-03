<?php

namespace App\Http\Controllers;

use App\Models\Favorito;
use App\Models\Restaurante;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FavoritoController extends Controller
{
    /** Lista de locales guardados por el usuario */
    public function index(Request $request)
    {
        $favoritos = Favorito::where('user_id', $request->user()->id)
            ->with('restaurante.categoria')
            ->latest()
            ->get()
            ->filter(fn ($f) => $f->restaurante);

        return view('favoritos', compact('favoritos'));
    }

    /** Botón : si ya estaba guardado lo quita, si no lo guarda. Los dueños de local no pueden */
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
}