<?php

namespace App\Services;

use App\Models\PeruDevsConfig;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PeruDevsDni
{
    public function configuracion(): array
    {
        $config = $this->configModel();
        $token = $config?->token ?: config('perudevs.token');

        return [
            'base_url' => $config?->base_url ?: config('perudevs.url', 'https://api.perudevs.com'),
            'timeout' => $config?->timeout ?: (int) config('perudevs.timeout', 8),
            'habilitado' => $config?->habilitado ?? true,
            'token_configurado' => filled($token),
            'token_value' => (string) $token,
            'origen' => $config?->token ? 'Configuración de la empresa' : (filled(config('perudevs.token')) ? 'Archivo de entorno' : 'Sin configurar'),
        ];
    }

    public function guardarConfiguracion(array $data): PeruDevsConfig
    {
        $user = auth()->user();
        $config = PeruDevsConfig::firstOrNew(['empresa_id' => $user->empresa_id]);
        $config->base_url = rtrim($data['base_url'], '/');
        $config->timeout = (int) $data['timeout'];
        $config->habilitado = (bool) ($data['habilitado'] ?? false);

        if (array_key_exists('token', $data) && filled($data['token'])) {
            $config->token = trim($data['token']);
        }

        $config->save();

        return $config;
    }

    public function consultar(string $dni): array
    {
        $settings = $this->settings();

        if (! $settings['habilitado']) {
            throw new RuntimeException('La consulta DNI está deshabilitada desde su configuración.', 503);
        }

        try {
            $payload = $this->solicitud($dni, $settings);
        } catch (ConnectionException) {
            throw new RuntimeException('No fue posible conectar con el servicio de consulta DNI. Intenta nuevamente.', 503);
        }
        $response = $payload['response'];
        $data = $payload['data'];

        if ($response->successful() && data_get($data, 'estado') === true && is_array(data_get($data, 'resultado'))) {
            $result = $data['resultado'];
            $apellidos = trim(implode(' ', array_filter([
                data_get($result, 'apellido_paterno'),
                data_get($result, 'apellido_materno'),
            ])));

            return [
                'numero' => (string) (data_get($result, 'id') ?: $dni),
                'nombres' => $this->formatearNombre((string) data_get($result, 'nombres')),
                'apellidos' => $this->formatearNombre($apellidos),
                'nombre_completo' => $this->formatearNombre((string) data_get($result, 'nombre_completo')),
                'direccion' => '',
                'codigo_verificacion' => data_get($result, 'codigo_verificacion'),
            ];
        }

        throw $this->providerException($response->status(), $data);
    }

    public function probar(?string $dni = null): array
    {
        $settings = $this->settings();
        $dniIngresado = filled($dni) ? (string) $dni : null;
        $dniConsulta = $dniIngresado ?: '00000000';

        if (! $settings['token']) {
            return ['ok' => false, 'mensaje' => 'Agrega un token antes de probar la conexión.'];
        }

        try {
            $payload = $this->solicitud($dniConsulta, $settings);
        } catch (ConnectionException) {
            return ['ok' => false, 'mensaje' => 'No fue posible conectar con PeruDevs. Revisa la URL y tu conexión.'];
        }

        $response = $payload['response'];
        $data = $payload['data'];
        $message = mb_strtolower(trim((string) data_get($data, 'mensaje')), 'UTF-8');

        if ($this->esErrorCredencial($message) || in_array($response->status(), [401, 403], true)) {
            return ['ok' => false, 'mensaje' => 'El token de PeruDevs no es válido o está mal configurado. Verifica que esté completo, sin espacios, que tenga acceso a Consulta DNI Simple y vuelve a guardar antes de probar.'];
        }

        if ($response->status() === 400) {
            return ['ok' => false, 'mensaje' => 'PeruDevs rechazó la solicitud (HTTP 400). Lo más frecuente es que el token sea incorrecto. Verifica que esté completo, sin espacios, y que la URL sea https://api.perudevs.com.'];
        }

        if ($response->successful()) {
            $resultado = data_get($data, 'resultado');

            if ($dniIngresado && data_get($data, 'estado') === true && is_array($resultado)) {
                $apellidos = trim(implode(' ', array_filter([
                    data_get($resultado, 'apellido_paterno'),
                    data_get($resultado, 'apellido_materno'),
                ])));
                $nombres = $this->formatearNombre((string) data_get($resultado, 'nombres'));
                $apellidoNombre = $this->formatearNombre($apellidos);
                $nombreCompleto = $this->formatearNombre((string) data_get($resultado, 'nombre_completo')) ?: trim($nombres.' '.$apellidoNombre);

                return [
                    'ok' => true,
                    'mensaje' => 'Conexión correcta. El DNI fue consultado sin registrar ningún huésped.',
                    'dni' => $dniIngresado,
                    'persona' => [
                        'nombre_completo' => $nombreCompleto,
                        'nombres' => $nombres,
                        'apellidos' => $apellidoNombre,
                    ],
                ];
            }

            return [
                'ok' => true,
                'mensaje' => $dniIngresado
                    ? 'Conexión correcta, pero no se encontraron datos para ese DNI.'
                    : 'Conexión correcta. PeruDevs respondió correctamente; la API está lista para consultar DNI.',
                'dni' => $dniIngresado,
            ];
        }

        return ['ok' => false, 'mensaje' => 'PeruDevs respondió con HTTP '.$response->status().'. Revisa la URL y el token.'];
    }

    private function settings(): array
    {
        $config = $this->configModel();

        return [
            'url' => rtrim((string) ($config?->base_url ?: config('perudevs.url', 'https://api.perudevs.com')), '/'),
            'token' => trim((string) ($config?->token ?: config('perudevs.token'))),
            'timeout' => max(3, (int) ($config?->timeout ?: config('perudevs.timeout', 8))),
            'habilitado' => $config?->habilitado ?? true,
        ];
    }

    private function solicitud(string $dni, array $settings): array
    {
        if ($settings['token'] === '') {
            throw new RuntimeException('La consulta DNI todavía no está configurada. Agrega el token de PeruDevs.', 503);
        }

        try {
            $response = Http::baseUrl($settings['url'])
                ->acceptJson()
                ->timeout($settings['timeout'])
                ->connectTimeout(min(4, $settings['timeout']))
                ->get('/api/v1/dni/simple', [
                    'document' => $dni,
                    'key' => $settings['token'],
                ]);
        } catch (ConnectionException $exception) {
            throw $exception;
        }

        return ['response' => $response, 'data' => $response->json() ?: []];
    }

    private function providerException(int $status, array $payload): RuntimeException
    {
        if ($status === 200 && data_get($payload, 'estado') === false) {
            $providerMessage = trim((string) data_get($payload, 'mensaje'));
            $normalized = mb_strtolower($providerMessage, 'UTF-8');

            if ($this->esErrorCredencial($normalized)) {
                return new RuntimeException('El token de PeruDevs no es válido o está mal configurado. Verifica que esté completo y tenga acceso a Consulta DNI Simple.', 503);
            }

            return new RuntimeException($providerMessage ?: 'No se encontraron datos para ese DNI.', 404);
        }

        $code = match ($status) {
            401, 403 => 503,
            404 => 404,
            422 => 422,
            429 => 429,
            default => 503,
        };

        $message = match ($status) {
            401, 403 => 'El token de PeruDevs no es válido o no tiene acceso a la consulta DNI.',
            400 => 'PeruDevs rechazó la solicitud. Revisa la URL base y el token de Consulta DNI Simple.',
            404 => 'No se encontraron datos para ese DNI.',
            429 => 'Se alcanzó el límite temporal de consultas. Intenta nuevamente en unos minutos.',
            default => (string) (data_get($payload, 'mensaje') ?: 'El servicio de consulta DNI no está disponible en este momento.'),
        };

        return new RuntimeException($message, $code);
    }

    private function esErrorCredencial(string $message): bool
    {
        return str_contains($message, 'token')
            || str_contains($message, 'key')
            || str_contains($message, 'api') && str_contains($message, 'invalid')
            || str_contains($message, 'credencial')
            || str_contains($message, 'autoriz');
    }

    private function configModel(): ?PeruDevsConfig
    {
        if (! auth()->check() || ! auth()->user()->empresa_id) {
            return null;
        }

        return PeruDevsConfig::first();
    }

    private function formatearNombre(string $value): string
    {
        return Str::title(mb_strtolower(trim($value), 'UTF-8'));
    }
}
