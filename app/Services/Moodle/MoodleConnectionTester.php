<?php

namespace App\Services\Moodle;

use App\Models\MoodleConnection;
use Illuminate\Support\Facades\Http;
use Throwable;

class MoodleConnectionTester
{
    public function test(MoodleConnection $connection): array
    {
        $endpoint = rtrim($connection->host, '/') . '/webservice/rest/server.php';

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->get($endpoint, [
                    'wstoken' => $connection->token,
                    'wsfunction' => 'core_webservice_get_site_info',
                    'moodlewsrestformat' => 'json',
                ]);

            if (! $response->ok()) {
                return [
                    'ok' => false,
                    'message' => 'Moodle respondió con HTTP ' . $response->status(),
                ];
            }

            $data = $response->json();

            if (isset($data['exception'])) {
                return [
                    'ok' => false,
                    'message' => $data['message'] ?? $data['errorcode'] ?? 'Error de Moodle.',
                ];
            }

            if (! isset($data['sitename']) && ! isset($data['siteurl'])) {
                return [
                    'ok' => false,
                    'message' => 'Moodle respondió, pero la respuesta no tiene el formato esperado.',
                ];
            }

            return [
                'ok' => true,
                'message' => 'Conexión correcta con Moodle.',
                'site_name' => $data['sitename'] ?? null,
                'site_url' => $data['siteurl'] ?? null,
            ];
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'message' => $exception->getMessage(),
            ];
        }
    }
}