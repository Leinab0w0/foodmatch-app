<?php

namespace App\Services;

use App\Models\Favorito;
use Illuminate\Support\Collection;

/**
 * Algoritmo de recomendación de FoodMatch (Sprint 5)
 *
 * Cada local recibe un puntaje de 0 a 100 combinando cinco criterios:
 *   - Precio       (35%): más barato = mejor, comparado con los otros candidatos
 *   - Distancia    (25%): más cerca = mejor, comparado con los otros candidatos
 *   - Presupuesto  (25%): 100% si el precio cabe en el presupuesto; baja mientras más se pasa
 *   - Promoción    (10%): bonus si tiene una oferta vigente
 *   - Favoritos     (5%): suma poco y con escala suave. Cuenta un voto por dispositivo
 *                    y solo de cuentas con correo verificado
 * Los pesos están en las constantes para poder ajustarlos al probar el algoritmo
 */
class Recomendador
{
    public const PESO_PRECIO = 0.35;
    public const PESO_DISTANCIA = 0.25;
    public const PESO_PRESUPUESTO = 0.25;
    public const PESO_PROMO = 0.10;
    public const PESO_FAVORITOS = 0.05;

    /**
     * Recibe locales que ya traen distancia y promo, y los devuelve
     * ordenados del mejor al peor con puntaje (0-100) y dentro_presupuesto
     */
    public static function puntuar(Collection $locales, int $presupuesto): Collection
    {
        if ($locales->isEmpty()) {
            return $locales;
        }

        $maxPrecio = max(1, $locales->max('precio_promedio'));
        $maxDist = max(1, $locales->max('distancia_m'));

        $favs = self::favoritosPorLocal($locales->pluck('id')->all());
        $maxFav = (int) ($favs->max() ?? 0);

        return $locales->map(function ($r) use ($presupuesto, $maxPrecio, $maxDist, $favs, $maxFav) {
            $precio = (int) $r->precio_promedio;

            $sPrecio = 1 - ($precio / $maxPrecio);
            $sDist = 1 - ($r->distancia_m / $maxDist);
            $sPres = $precio <= $presupuesto
                ? 1
                : max(0, 1 - (($precio - $presupuesto) / max(1, $presupuesto)));
            $sPromo = $r->promo ? 1 : 0;

            $n = (int) ($favs[$r->id] ?? 0);
            $sFav = $maxFav > 0 ? log(1 + $n) / log(1 + $maxFav) : 0;

            $r->favoritos_total = $n;
            $r->dentro_presupuesto = $precio <= $presupuesto;
            $r->puntaje = (int) round(100 * (
                self::PESO_PRECIO * $sPrecio
                + self::PESO_DISTANCIA * $sDist
                + self::PESO_PRESUPUESTO * $sPres
                + self::PESO_PROMO * $sPromo
                + self::PESO_FAVORITOS * $sFav
            ));

            return $r;
        })->sortByDesc('puntaje')->values();
    }

    /**
     * Cuántas personas distintas guardaron cada local (id del local => cantidad)
     * Reglas: solo cuentas con correo verificado y un voto por dispositivo
     */
    public static function favoritosPorLocal(array $ids): Collection
    {
        if (empty($ids)) {
            return collect();
        }

        return Favorito::whereIn('restaurante_id', $ids)
            ->whereHas('user', fn ($q) => $q->whereNotNull('email_verified_at'))
            ->get(['restaurante_id', 'dispositivo', 'user_id'])
            ->groupBy('restaurante_id')
            ->map(fn ($g) => $g->map(fn ($f) => $f->dispositivo ?: 'u' . $f->user_id)->unique()->count());
    }

    /** Distancia entre dos puntos (fórmula de Haversine), en metros */
    public static function distanciaMetros(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $radio = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round($radio * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    public static function textoDistancia(int $m): string
    {
        return $m < 1000 ? $m . 'm' : number_format($m / 1000, 1, ',', '') . 'km';
    }
}