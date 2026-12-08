<?php

namespace App\Http\Controllers;

use App\Models\Aviso;
use App\Models\Favorito;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Restaurante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Panel del DUEÑO de local: administra solo su propio local (datos, foto, menú y ofertas)
 * El local siempre sale de la cuenta (restaurante_id): no se puede tocar otro local
 */
class MiLocalController extends Controller
{
    private function local(Request $request): Restaurante
    {
        return Restaurante::findOrFail($request->user()->restaurante_id);
    }

    public function index(Request $request)
    {
        $local = $this->local($request)->load([
            'categoria',
            'productos' => fn ($q) => $q->orderBy('nombre'),
            'promociones' => fn ($q) => $q->orderByDesc('id'),
        ]);

        return view('local.panel', [
            'local' => $local,
            'categorias' => Categoria::orderBy('nombre')->get(),
            'vigentes' => $local->promociones()->vigentes()->count(),
        ]);
    }

    public function update(Request $request)
    {
        $local = $this->local($request);
        $datos = $request->validate([
            'nombre' => 'required|string|max:120',
            'categoria_id' => 'required|exists:categorias,id',
            'tipo_comida' => 'required|string|max:120',
            'direccion' => 'nullable|string|max:255',
            'horario' => 'nullable|string|max:120',
            'telefono_contacto' => 'nullable|string|max:40',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $cambios = collect($datos)->except('imagen')->filter(fn ($v) => $v !== null)->all();
        $local->update($cambios);

        if ($request->hasFile('imagen')) {
            if ($local->imagen) {
                Storage::disk('public')->delete($local->imagen);
            }
            $local->forceFill(['imagen' => $request->file('imagen')->store('locales', 'public')])->save();
        }

        return redirect()->route('local.panel', ['tab' => 'datos'])->with('ok', 'Datos guardados.');
    }

     // ---------- Ofertas ----------

    public function promoStore(Request $request)
    {
        $local = $this->local($request);
        $datos = $request->validate([
            'titulo' => 'required|string|max:120',
            'detalle' => 'nullable|string|max:255',
            'duracion' => 'required|in:hoy,manana,semana,siempre',
        ]);

        $fin = match ($datos['duracion']) {
            'hoy' => now()->toDateString(),
            'manana' => now()->addDay()->toDateString(),
            'semana' => now()->addDays(7)->toDateString(),
            default => null,
        };

        $promo = $local->promociones()->create([
            'titulo' => $datos['titulo'],
            'detalle' => $datos['detalle'] ?? null,
            'fecha_fin' => $fin,
            'activa' => true,
        ]);

        // Un aviso por persona que tiene este local en favoritos (solo cuentas registradas).
        $destinatarios = Favorito::where('restaurante_id', $local->id)->pluck('user_id')->unique();
        if ($destinatarios->isNotEmpty()) {
            $ahora = now();
            Aviso::insertOrIgnore($destinatarios->map(fn ($uid) => [
                'user_id' => $uid,
                'restaurante_id' => $local->id,
                'promocion_id' => $promo->id,
                'titulo' => $datos['titulo'],
                'detalle' => $datos['detalle'] ?? null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ])->values()->all());
        }

        return redirect()->route('local.panel', ['tab' => 'ofertas'])->with('ok', '¡Oferta publicada! Ya la ven los clientes.');
    }

    public function promoDestroy(Request $request, Promocion $promocion)
    {
        abort_unless((int) $promocion->restaurante_id === (int) $request->user()->restaurante_id, 403);
        $promocion->delete();

        return redirect()->route('local.panel', ['tab' => 'ofertas'])->with('ok', 'Oferta eliminada.');
    }


    // ---------- Menú ----------

    public function productoStore(Request $request)
    {
        $local = $this->local($request);
        $datos = $request->validate([
            'nombre' => 'required|string|max:120',
            'precio' => 'required|integer|min:100|max:200000',
            'descripcion' => 'nullable|string|max:255',
        ]);
        $local->productos()->create($datos + ['disponible' => true]);
        $this->recalcularPrecio($local);

        return redirect()->route('local.panel', ['tab' => 'menu'])->with('ok', 'Plato agregado.');
    }

    public function productoToggle(Request $request, Producto $producto)
    {
        abort_unless((int) $producto->restaurante_id === (int) $request->user()->restaurante_id, 403);
        $producto->update(['disponible' => ! $producto->disponible]);
        $this->recalcularPrecio($this->local($request));

        return redirect()->route('local.panel', ['tab' => 'menu']);
    }

    public function productoDestroy(Request $request, Producto $producto)
    {
        abort_unless((int) $producto->restaurante_id === (int) $request->user()->restaurante_id, 403);
        $producto->delete();
        $this->recalcularPrecio($this->local($request));

        return redirect()->route('local.panel', ['tab' => 'menu'])->with('ok', 'Plato eliminado.');
    }

        public function plantilla()
    {
        $csv = "\xEF\xBB\xBF"
        . "nombre;descripcion;precio;disponible\r\n"
        . "Completo italiano;Pan, vienesa, tomate y palta;2500;si\r\n"
        . "Bebida 350 ml;;1200;si\r\n";

        return response($csv, 200, [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="plantilla-menu.csv"',
        ]);
    }

    public function importar(Request $request)
    {
        $local = $this->local($request);
        $request->validate(['archivo' => 'required|file|max:2048']);
        $volver = redirect()->route('local.panel', ['tab' => 'menu']);

        $archivo = $request->file('archivo');
        if (! in_array(strtolower($archivo->getClientOriginalExtension()), ['csv', 'txt'])) {
            return $volver->with('ok', 'El archivo debe ser .csv (en Excel: Guardar como → CSV).');
        }

        $f = fopen($archivo->getRealPath(), 'r');
        $primera = (string) fgets($f);
        rewind($f);
        $sep = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';

        $limpiar = function ($v) {
            $v = (string) $v;
            if (! mb_check_encoding($v, 'UTF-8')) {
                $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
            }
            return trim(str_replace("\xEF\xBB\xBF", '', $v));
        };
        $norm = fn ($v) => strtr(mb_strtolower($v), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);

        $cols = [];
        foreach ((array) fgetcsv($f, 0, $sep) as $i => $c) {
            $cols[$norm($limpiar($c))] = $i;
        }
        if (! isset($cols['nombre'], $cols['precio'])) {
            fclose($f);
            return $volver->with('ok', 'No encontré las columnas "nombre" y "precio". Usa la plantilla.');
        }

        $existentes = $local->productos()->get()->keyBy(fn ($p) => mb_strtolower($p->nombre));
        $nuevos = 0;
        $actualizados = 0;
        $omitidas = [];
        $n = 1;

        while (($fila = fgetcsv($f, 0, $sep)) !== false) {
            $n++;
            if ($n > 301) {
                $omitidas[] = 'máximo 300 filas';
                break;
            }
            if (count(array_filter($fila, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $get = fn ($k) => isset($cols[$k], $fila[$cols[$k]]) ? $limpiar($fila[$cols[$k]]) : '';

            $nombre = mb_substr($get('nombre'), 0, 120);
            $precio = (int) preg_replace('/\D/', '', $get('precio'));
            if ($nombre === '') {
                $omitidas[] = "fila $n (sin nombre)";
                continue;
            }
            if ($precio < 100 || $precio > 200000) {
                $omitidas[] = "fila $n (precio debe ser entre 100 y 200000)";
                continue;
            }

            $datos = [
                'nombre' => $nombre,
                'descripcion' => mb_substr($get('descripcion'), 0, 255) ?: null,
                'precio' => $precio,
                'disponible' => ! in_array($norm($get('disponible')), ['no', '0', 'false', 'n']),
            ];
            $clave = mb_strtolower($nombre);
            if ($existentes->has($clave)) {
                $existentes[$clave]->update($datos);
                $actualizados++;
            } else {
                $existentes[$clave] = $local->productos()->create($datos);
                $nuevos++;
            }
        }
        fclose($f);
        $this->recalcularPrecio($local);

        $msg = "Importación lista: $nuevos nuevos, $actualizados actualizados.";
        if ($omitidas) {
            $msg .= ' Omitidas: ' . implode(', ', array_slice($omitidas, 0, 5)) . (count($omitidas) > 5 ? '…' : '') . '.';
        }

        return $volver->with('ok', $msg);
    }

    private function recalcularPrecio(Restaurante $local): void
    {
        $promedio = $local->productos()->where('disponible', true)->avg('precio');
        if ($promedio !== null) {
            $local->update(['precio_promedio' => (int) round($promedio)]);
        }
    }
}
