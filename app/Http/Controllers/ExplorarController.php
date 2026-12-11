<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Restaurante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ExplorarController extends Controller
{
    // Punto de referencia (centro de Melipilla) si el navegador no nos da la ubicación real.
    private const LAT = -33.6881;
    private const LNG = -71.2153;

    /**
     * Pantalla de filtros: solo necesita la lista de categorías para dibujar los chips.
     */
    public function filtros(Request $request)
    {
        return view('filtros', [
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function index(Request $request)
    {
        // 1) Ubicación: si la URL trae ?lat=...&lng=... (los manda el navegador) la usamos.
        $lat = self::LAT;
        $lng = self::LNG;
        $ubicacionReal = false;

        $qLat = $request->query('lat');
        $qLng = $request->query('lng');
        if (is_numeric($qLat) && is_numeric($qLng) && abs((float) $qLat) <= 90 && abs((float) $qLng) <= 180) {
            $lat = (float) $qLat;
            $lng = (float) $qLng;
            $ubicacionReal = true;
        }

        // 2) Filtros que vienen de la pantalla de filtros (todos opcionales).
        $presupuesto = is_numeric($request->query('presupuesto')) ? (int) $request->query('presupuesto') : null;
        $radioKm = is_numeric($request->query('radio')) ? (float) $request->query('radio') : null;
        $slugs = array_values(array_filter(array_map('strval', (array) $request->query('categorias', []))));
        $soloOferta = $request->boolean('oferta');
        // Texto de la barra de búsqueda (ej: "sushi", "pizza", "churrasco")
        $texto = trim((string) $request->query('q', ''));

        // Nota: las preferencias del perfil NO se aplican solas. Cada vez que entras a Explorar
        // parte limpio (todos los locales); los filtros solo valen para esa búsqueda.

        // 3) Consulta a la base de datos aplicando los filtros.
        $consulta = Restaurante::withCount('productos')->with([
            'categoria',
            'promociones' => function ($q) {
                $q->vigentes();
            },
        ]);

        if ($presupuesto !== null) {
            $consulta->where('precio_promedio', '<=', $presupuesto);
        }
        if ($texto !== '') {
            // Busca por nombre del local, por categoría o por productos del menú.
            $consulta->where(function ($q) use ($texto) {
                $q->where('nombre', 'like', '%' . $texto . '%')
                  ->orWhereHas('categoria', function ($c) use ($texto) {
                      $c->where('nombre', 'like', '%' . $texto . '%');
                  });
                if (method_exists(Restaurante::class, 'productos')) {
                    $q->orWhereHas('productos', function ($p) use ($texto) {
                        $p->where('nombre', 'like', '%' . $texto . '%');
                    });
                }
            });
        }
        if (! empty($slugs)) {
            $consulta->whereHas('categoria', function ($q) use ($slugs) {
                $q->whereIn('slug', $slugs);
            });
        }
        if ($soloOferta) {
            $consulta->whereHas('promociones', function ($q) {
                $q->vigentes();
            });
        }

        $restaurantes = $consulta->get();

        // 4) Distancia desde la ubicación, promo vigente y texto de la distancia.
        $restaurantes = $restaurantes->map(function ($r) use ($lat, $lng) {
            $r->distancia_m = $this->distanciaEnMetros($lat, $lng, (float) $r->latitud, (float) $r->longitud);
            $r->distancia_texto = $r->distancia_m < 1000
                ? $r->distancia_m . 'm'
                : number_format($r->distancia_m / 1000, 1, ',', '') . 'km';
            $r->promo = $r->promociones->first();
            return $r;
        });

        // 5) Filtro de distancia máxima (en km) y orden de más cerca a más lejos.
        if ($radioKm !== null) {
            $restaurantes = $restaurantes->filter(function ($r) use ($radioKm) {
                return $r->distancia_m <= $radioKm * 1000;
            });
        }
        $restaurantes = $restaurantes->sortBy('distancia_m')->values();

        // 6) Lista para la hoja deslizable (todos los que cumplen, hasta 60; el scroll hace el resto).
        $cercanos = $restaurantes->take(60);
        $total = $restaurantes->count();

        // 7) Datos livianos para dibujar los pines en el mapa.
                $pines = $restaurantes->map(function ($r) use ($request) {
            return [
                'id' => $r->id,
                'url' => route('ficha', array_merge(['restaurante' => $r->id], array_filter($request->only(['lat', 'lng'])))),
                'nombre' => $r->nombre,
                'lat' => (float) $r->latitud,
                'lng' => (float) $r->longitud,
                'color' => $r->categoria ? $r->categoria->color : '#6b6862',
                'promo' => $r->promo ? $r->promo->titulo : null,
                'distancia' => $r->distancia_texto,
                'imagen' => $r->imagen ? asset('storage/' . $r->imagen) : null,
            ];
        })->values();

        // Si vienes de una ficha con "Cómo llegar", ese local debe estar en el mapa aunque los filtros lo dejen fuera
        $rutaId = (int) $request->query('ruta');
        if ($rutaId && ! $pines->contains('id', $rutaId)) {
            $extra = Restaurante::with('categoria')->find($rutaId);
            if ($extra && $extra->latitud && $extra->longitud) {
                $pines->push([
                    'id' => $extra->id,
                    'url' => route('ficha', array_merge(['restaurante' => $extra->id], array_filter($request->only(['lat', 'lng'])))),
                    'nombre' => $extra->nombre,
                    'lat' => (float) $extra->latitud,
                    'lng' => (float) $extra->longitud,
                    'color' => $extra->categoria ? $extra->categoria->color : '#6b6862',
                    'promo' => null,
                    'distancia' => '',
                    'imagen' => $extra->imagen ? asset('storage/' . $extra->imagen) : null,
                ]);
            }
        }

        // 8) Texto de los filtros activos (chips de arriba).
        $resumen = [];
        if ($texto !== '') {
            $resumen[] = '🔎 ' . $texto;
        }
        if ($presupuesto !== null) {
            $resumen[] = '💰 hasta $' . number_format($presupuesto, 0, ',', '.');
        }
        if ($radioKm !== null) {
            $resumen[] = '📍 ' . rtrim(rtrim(number_format($radioKm, 1, ',', ''), '0'), ',') . ' km';
        }
        if (! empty($slugs)) {
            $resumen[] = '🍽 ' . Categoria::whereIn('slug', $slugs)->pluck('nombre')->implode(', ');
        }
        if ($soloOferta) {
            $resumen[] = '🔥 Con oferta';
        }
        $hayFiltros = ! empty($resumen);
        
        return view('explorar', [
            'cercanos' => $cercanos,
            'total' => $total,
            'pines' => $pines,
            'centro' => ['lat' => $lat, 'lng' => $lng],
            'ubicacionReal' => $ubicacionReal,
            'resumen' => $resumen,
            'hayFiltros' => $hayFiltros,
            'texto' => $texto,
            'rutaId' => $rutaId ?: null,
        ]);
    }

    /**
     * Distancia entre dos puntos de la Tierra (fórmula de Haversine), en metros.
     */
    private function distanciaEnMetros(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $radioTierra = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round(2 * $radioTierra * asin(sqrt($a)));
    }

    
    /** Convierte una dirección escrita en coordenadas (OpenStreetMap / Nominatim), con preferencia por Melipilla. */
    public function geocodificar(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }
        if (stripos($q, 'melipilla') === false) {
            $q .= ', Melipilla';
        }

        try {
            $respuesta = Http::withHeaders(['User-Agent' => 'FoodMatch-Capstone/1.0 (proyecto academico DUOC UC)'])
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $q,
                    'format' => 'json',
                    'limit' => 5,
                    'countrycodes' => 'cl',
                    'viewbox' => '-71.40,-33.55,-71.03,-33.82',
                    'bounded' => 0,
                    'accept-language' => 'es',
                ]);
            if (! $respuesta->ok()) {
                return response()->json([], 502);
            }

            return response()->json(collect($respuesta->json())->map(fn ($d) => [
                'nombre' => implode(', ', array_slice(explode(', ', $d['display_name'] ?? ''), 0, 3)),
                'lat' => (float) $d['lat'],
                'lng' => (float) $d['lon'],
            ])->values());
        } catch (\Throwable $e) {
            return response()->json([], 502);
        }
    }
    
}
