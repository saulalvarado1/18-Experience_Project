<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Models\Destino;
use App\Modules\Catalogo\Models\ProductoTuristico;
use App\Modules\Catalogo\Models\Servicio;
use App\Modules\Seguridad\Models\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CatalogoService
{
    // --- DESTINOS (CU08) ---

    public function listarDestinos(?string $termino = null, ?string $estado = 'TODOS')
    {
        $query = Destino::query();

        if (!empty($termino)) {
            $t = '%' . trim($termino) . '%';
            $query->where(function ($q) use ($t) {
                $q->where('nombre', 'like', $t)
                  ->orWhere('ubicacion', 'like', $t)
                  ->orWhere('descripcion', 'like', $t);
            });
        }

        if ($estado === 'ACTIVOS') {
            $query->where('activo', 1);
        } elseif ($estado === 'INACTIVOS') {
            $query->where('activo', 0);
        }

        return $query->orderBy('nombre')->paginate(15);
    }

    public function crearDestino(array $datos, int $idUsuario): Destino
    {
        $nombre = trim($datos['nombre'] ?? '');
        if (empty($nombre)) {
            throw new \InvalidArgumentException('El nombre del destino es obligatorio.');
        }

        if (Destino::where('nombre', $nombre)->exists()) {
            throw new \InvalidArgumentException('Ya existe un destino registrado con ese nombre.');
        }

        $geo = $this->normalizarGeolocalizacion($datos);

        return DB::transaction(function () use ($datos, $nombre, $geo, $idUsuario) {
            $destino = Destino::create([
                'nombre' => $nombre,
                'descripcion' => $datos['descripcion'] ?? null,
                'ubicacion' => $datos['ubicacion'] ?? null,
                'altitud_msnm' => !empty($datos['altitud_msnm']) ? $datos['altitud_msnm'] : null,
                'como_llegar' => $datos['como_llegar'] ?? null,
                'temporada_recomendada' => $datos['temporada_recomendada'] ?? null,
                'recomendaciones' => $datos['recomendaciones'] ?? null,
                'latitud' => $geo['latitud'],
                'longitud' => $geo['longitud'],
                'radio_zona_m' => $geo['radio_zona_m'],
                'activo' => true,
            ]);

            Auditoria::registrar($idUsuario, 'CREAR_DESTINO', 'destino', $destino->id_destino, "Destino creado: {$nombre}");

            return $destino;
        });
    }

    public function actualizarDestino(int $id, array $datos, int $idUsuario): Destino
    {
        $destino = Destino::findOrFail($id);
        $nombre = trim($datos['nombre'] ?? '');

        if (empty($nombre)) {
            throw new \InvalidArgumentException('El nombre del destino es obligatorio.');
        }

        if (Destino::where('nombre', $nombre)->where('id_destino', '<>', $id)->exists()) {
            throw new \InvalidArgumentException('Ya existe otro destino con ese nombre.');
        }

        $geo = $this->normalizarGeolocalizacion($datos, $destino);

        return DB::transaction(function () use ($destino, $datos, $nombre, $geo, $idUsuario) {
            $destino->update([
                'nombre' => $nombre,
                'descripcion' => $datos['descripcion'] ?? null,
                'ubicacion' => $datos['ubicacion'] ?? null,
                'altitud_msnm' => !empty($datos['altitud_msnm']) ? $datos['altitud_msnm'] : null,
                'como_llegar' => $datos['como_llegar'] ?? null,
                'temporada_recomendada' => $datos['temporada_recomendada'] ?? null,
                'recomendaciones' => $datos['recomendaciones'] ?? null,
                'latitud' => $geo['latitud'],
                'longitud' => $geo['longitud'],
                'radio_zona_m' => $geo['radio_zona_m'],
            ]);

            Auditoria::registrar($idUsuario, 'EDITAR_DESTINO', 'destino', $destino->id_destino, "Destino actualizado: {$nombre}");

            return $destino;
        });
    }

    private function normalizarGeolocalizacion(array $datos, ?Destino $actual = null): array
    {
        $tieneLat = array_key_exists('latitud', $datos);
        $tieneLng = array_key_exists('longitud', $datos);
        $tieneRadio = array_key_exists('radio_zona_m', $datos);

        // Si el formulario/llamada no envió campos de geolocalización, preservar los existentes en edición
        if (!$tieneLat && !$tieneLng) {
            return [
                'latitud' => $actual?->latitud,
                'longitud' => $actual?->longitud,
                'radio_zona_m' => $tieneRadio && $datos['radio_zona_m'] !== '' && $datos['radio_zona_m'] !== null
                    ? (int) $datos['radio_zona_m']
                    : ($actual?->radio_zona_m ?? 1500),
            ];
        }

        $rawLat = isset($datos['latitud']) ? trim((string) $datos['latitud']) : '';
        $rawLng = isset($datos['longitud']) ? trim((string) $datos['longitud']) : '';

        if ($rawLat === '' && $rawLng === '') {
            $lat = null;
            $lng = null;
        } elseif ($rawLat === '' || $rawLng === '') {
            throw new \InvalidArgumentException('Si ingresa coordenadas del mapa, debe indicar tanto la latitud como la longitud.');
        } else {
            if (!is_numeric($rawLat) || !is_numeric($rawLng)) {
                throw new \InvalidArgumentException('La latitud y longitud deben ser valores numéricos válidos.');
            }
            $lat = round((float) $rawLat, 6);
            $lng = round((float) $rawLng, 6);

            if ($lat < -90 || $lat > 90) {
                throw new \InvalidArgumentException('La latitud debe estar entre -90 y 90 grados.');
            }
            if ($lng < -180 || $lng > 180) {
                throw new \InvalidArgumentException('La longitud debe estar entre -180 y 180 grados.');
            }
        }

        $rawRadio = isset($datos['radio_zona_m']) ? trim((string) $datos['radio_zona_m']) : '';
        if ($rawRadio === '') {
            $radio = $actual?->radio_zona_m ?? 1500;
        } else {
            if (!is_numeric($rawRadio)) {
                throw new \InvalidArgumentException('El radio de zona debe ser un número entero en metros.');
            }
            $radio = (int) $rawRadio;
            if ($radio < 200 || $radio > 50000) {
                throw new \InvalidArgumentException('El radio de zona debe estar entre 200 y 50,000 metros.');
            }
        }

        return [
            'latitud' => $lat,
            'longitud' => $lng,
            'radio_zona_m' => $radio,
        ];
    }

    public function cambiarEstadoDestino(int $id, bool $activo, int $idUsuario): Destino
    {
        $destino = Destino::findOrFail($id);
        $destino->activo = $activo;
        $destino->save();

        Auditoria::registrar(
            $idUsuario,
            $activo ? 'ACTIVAR_DESTINO' : 'DESACTIVAR_DESTINO',
            'destino',
            $destino->id_destino,
            $activo ? 'Destino activado.' : 'Destino desactivado.'
        );

        return $destino;
    }

    // --- TOURS Y PAQUETES (CU09 - CU11) ---

    public function listarProductos(?string $termino = null, ?string $tipo = 'TODOS', ?string $estado = 'TODOS')
    {
        $query = ProductoTuristico::with(['destinos', 'servicios']);

        if (!empty($termino)) {
            // CU09 1c: código, nombre, descripción o itinerario, sin distinguir mayúsculas
            $t = '%' . mb_strtolower(trim($termino)) . '%';
            $query->where(function ($q) use ($t) {
                $q->whereRaw('LOWER(codigo) LIKE ?', [$t])
                  ->orWhereRaw('LOWER(nombre) LIKE ?', [$t])
                  ->orWhereRaw('LOWER(COALESCE(descripcion, \'\')) LIKE ?', [$t])
                  ->orWhereRaw('LOWER(COALESCE(itinerario, \'\')) LIKE ?', [$t]);
            });
        }

        if (!empty($tipo) && $tipo !== 'TODOS') {
            $query->where('tipo_producto', $tipo);
        }

        if ($estado === 'ACTIVOS') {
            $query->where('activo', 1);
        } elseif ($estado === 'INACTIVOS') {
            $query->where('activo', 0);
        }

        return $query->orderBy('nombre')->paginate(15);
    }

    public function crearProducto(array $datos, int $idUsuario): ProductoTuristico
    {
        $datos = $this->validarProducto($datos + [
            'tipo_producto' => 'TOUR_LOCAL',
            'moneda' => 'PEN',
            'porcentaje_reserva' => 50,
            'minimo_pasajeros' => 1,
            'duracion_dias' => 1,
            'precio_base' => 0,
        ]);

        return DB::transaction(function () use ($datos, $idUsuario) {
            $producto = ProductoTuristico::create($datos + ['activo' => true]);
            Auditoria::registrar($idUsuario, 'CREAR_PRODUCTO', 'producto_turistico', $producto->id_producto,
                "Producto creado: [{$producto->codigo}] {$producto->nombre}");

            return $producto;
        });
    }

    public function actualizarProducto(int $id, array $datos, int $idUsuario): ProductoTuristico
    {
        $datos = $this->validarProducto($datos, $id);

        return DB::transaction(function () use ($id, $datos, $idUsuario) {
            $producto = ProductoTuristico::whereKey($id)->lockForUpdate()->firstOrFail();
            $producto->update($datos);
            Auditoria::registrar($idUsuario, 'EDITAR_PRODUCTO', 'producto_turistico', $producto->id_producto,
                "Producto editado: [{$producto->codigo}] {$producto->nombre}");

            return $producto;
        });
    }

    private function validarProducto(array $datos, ?int $id = null): array
    {
        foreach (['codigo', 'nombre', 'descripcion', 'itinerario'] as $campo) {
            if (is_string($datos[$campo] ?? null)) {
                $datos[$campo] = trim($datos[$campo]);
            }
        }
        if (is_string($datos['codigo'] ?? null)) {
            $datos['codigo'] = mb_strtoupper($datos['codigo']);
        }

        $codigoUnico = Rule::unique('producto_turistico', 'codigo');
        if ($id !== null) {
            $codigoUnico->ignore($id, 'id_producto');
        }

        $reglas = [
            'codigo' => ['required', 'string', 'max:30', $codigoUnico],
            'nombre' => 'required|string|max:150',
            'tipo_producto' => 'required|in:TOUR_LOCAL,PAQUETE_NACIONAL,PAQUETE_INTERNACIONAL',
            'moneda' => 'required|in:PEN,USD',
            'porcentaje_reserva' => 'required|numeric|between:1,100',
            'minimo_pasajeros' => 'required|integer|between:1,32767',
            'duracion_dias' => 'required|integer|between:1,32767',
            'descripcion' => 'nullable|string',
            'itinerario' => 'nullable|string',
        ];
        if ($id === null) {
            $reglas['precio_base'] = 'required|numeric|between:0,99999999.99';
        }

        $validacion = Validator::make($datos, $reglas, [
            'codigo.unique' => 'El código de tour ya se encuentra registrado.',
            'tipo_producto.in' => 'Seleccione un tipo de producto válido.',
            'moneda.in' => 'La moneda debe ser PEN o USD.',
            'porcentaje_reserva.between' => 'El porcentaje de reserva debe estar entre 1 y 100.',
            'minimo_pasajeros.between' => 'El mínimo de pasajeros debe estar entre 1 y 32767.',
            'duracion_dias.between' => 'La duración debe estar entre 1 y 32767 días.',
        ]);
        if ($validacion->fails()) {
            throw new \InvalidArgumentException($validacion->errors()->first());
        }

        $validados = $validacion->validated();
        if ($validados['tipo_producto'] === 'TOUR_LOCAL' && (float) $validados['porcentaje_reserva'] < 50) {
            throw new \InvalidArgumentException('Los tours locales exigen un porcentaje de anticipo mínimo del 50%.');
        }

        return $validados + ['descripcion' => null, 'itinerario' => null];
    }

    /**
     * CU09 flujo 1b – Activar o desactivar un producto (los inactivos no se ofrecen ni se cotizan).
     */
    public function cambiarEstadoProducto(int $id, int $idUsuario): ProductoTuristico
    {
        return DB::transaction(function () use ($id, $idUsuario) {
            $producto = ProductoTuristico::whereKey($id)->lockForUpdate()->firstOrFail();
            $producto->activo = !$producto->activo;
            $producto->save();

            Auditoria::registrar($idUsuario, $producto->activo ? 'ACTIVAR_PRODUCTO' : 'DESACTIVAR_PRODUCTO', 'producto_turistico',
                $producto->id_producto, "Producto [{$producto->codigo}] " . ($producto->activo ? 'activado' : 'desactivado') . '.');

            return $producto;
        });
    }

    public function cambiarPrecio(int $id, float $nuevoPrecio, string $motivo, int $idUsuario): ProductoTuristico
    {
        if ($nuevoPrecio < 0) {
            throw new \InvalidArgumentException('El nuevo precio debe ser mayor o igual a cero.');
        }

        if (empty(trim($motivo))) {
            throw new \InvalidArgumentException('Debe ingresar el motivo de la actualización de precio.');
        }

        $nuevoPrecio = round($nuevoPrecio, 2);

        return DB::transaction(function () use ($id, $nuevoPrecio, $motivo, $idUsuario) {
            $producto = ProductoTuristico::whereKey($id)->lockForUpdate()->firstOrFail();
            $precioAnterior = (float) $producto->precio_base;
            if ($precioAnterior === $nuevoPrecio) {
                throw new \InvalidArgumentException('El nuevo precio no puede ser igual al precio actual.');
            }

            $producto->precio_base = $nuevoPrecio;
            $producto->save();

            Auditoria::registrar(
                $idUsuario,
                'CAMBIO_PRECIO',
                'producto_turistico',
                $producto->id_producto,
                "Precio anterior: {$precioAnterior} | Nuevo precio: {$nuevoPrecio} | Motivo: {$motivo}"
            );

            return $producto;
        });
    }

    // --- COMPOSICIÓN DEL PRODUCTO (CU10) ---

    /**
     * Asigna un destino al producto con su orden de visita (CU10 pasos 1-3, flujo 3a).
     */
    public function asignarDestino(int $idProducto, int $idDestino, int $orden, ?string $observacion, int $idUsuario): void
    {
        if ($orden <= 0) {
            throw new \InvalidArgumentException('El orden de visita debe ser mayor que cero.');
        }

        DB::transaction(function () use ($idProducto, $idDestino, $orden, $observacion, $idUsuario) {
            $producto = ProductoTuristico::whereKey($idProducto)->lockForUpdate()->firstOrFail();
            $destino = Destino::where('activo', true)->find($idDestino);
            if (!$destino) {
                throw new \InvalidArgumentException('Seleccione un destino activo.');
            }
            if ($producto->destinos()->where('destino.id_destino', $idDestino)->exists()) {
                throw new \InvalidArgumentException("El destino {$destino->nombre} ya está asignado a este producto.");
            }

            $producto->destinos()->attach($idDestino, [
                'orden_visita' => $orden,
                'observacion' => $this->textoOpcional($observacion),
            ]);

            Auditoria::registrar($idUsuario, 'ASIGNAR_DESTINO', 'producto_turistico', $producto->id_producto,
                "Destino {$destino->nombre} asignado a [{$producto->codigo}] en el orden {$orden}.");
        });
    }

    public function quitarDestino(int $idProducto, int $idDestino, int $idUsuario): void
    {
        DB::transaction(function () use ($idProducto, $idDestino, $idUsuario) {
            $producto = ProductoTuristico::whereKey($idProducto)->lockForUpdate()->firstOrFail();
            $destino = $producto->destinos()->where('destino.id_destino', $idDestino)->first();
            if (!$destino) {
                throw new \InvalidArgumentException('El destino no está asignado a este producto.');
            }

            $producto->destinos()->detach($idDestino);

            Auditoria::registrar($idUsuario, 'QUITAR_DESTINO', 'producto_turistico', $producto->id_producto,
                "Destino {$destino->nombre} quitado de [{$producto->codigo}].");
        });
    }

    /**
     * Asigna un servicio incluido o adicional (CU10 paso 4, flujos 3a y 4a: incluido → precio adicional 0).
     */
    public function asignarServicio(int $idProducto, int $idServicio, bool $incluido, float $precioAdicional, ?string $observacion, int $idUsuario): void
    {
        $precioAdicional = $incluido ? 0.0 : round($precioAdicional, 2);
        if ($precioAdicional < 0) {
            throw new \InvalidArgumentException('El precio adicional no puede ser negativo.');
        }

        DB::transaction(function () use ($idProducto, $idServicio, $incluido, $precioAdicional, $observacion, $idUsuario) {
            $producto = ProductoTuristico::whereKey($idProducto)->lockForUpdate()->firstOrFail();
            $servicio = Servicio::where('activo', true)->find($idServicio);
            if (!$servicio) {
                throw new \InvalidArgumentException('Seleccione un servicio activo.');
            }
            if ($producto->servicios()->where('servicio.id_servicio', $idServicio)->exists()) {
                throw new \InvalidArgumentException("El servicio {$servicio->nombre} ya está asignado a este producto.");
            }

            $producto->servicios()->attach($idServicio, [
                'incluido' => $incluido,
                'precio_adicional' => $precioAdicional,
                'observacion' => $this->textoOpcional($observacion),
            ]);

            $detalle = $incluido ? 'incluido' : 'adicional por S/ ' . number_format($precioAdicional, 2);
            Auditoria::registrar($idUsuario, 'ASIGNAR_SERVICIO', 'producto_turistico', $producto->id_producto,
                "Servicio {$servicio->nombre} ({$detalle}) asignado a [{$producto->codigo}].");
        });
    }

    public function quitarServicio(int $idProducto, int $idServicio, int $idUsuario): void
    {
        DB::transaction(function () use ($idProducto, $idServicio, $idUsuario) {
            $producto = ProductoTuristico::whereKey($idProducto)->lockForUpdate()->firstOrFail();
            $servicio = $producto->servicios()->where('servicio.id_servicio', $idServicio)->first();
            if (!$servicio) {
                throw new \InvalidArgumentException('El servicio no está asignado a este producto.');
            }

            $producto->servicios()->detach($idServicio);

            Auditoria::registrar($idUsuario, 'QUITAR_SERVICIO', 'producto_turistico', $producto->id_producto,
                "Servicio {$servicio->nombre} quitado de [{$producto->codigo}].");
        });
    }

    private function textoOpcional(?string $texto): ?string
    {
        $texto = trim((string) $texto);
        if (mb_strlen($texto) > 500) {
            throw new \InvalidArgumentException('La observación no debe superar 500 caracteres.');
        }

        return $texto !== '' ? $texto : null;
    }
}
