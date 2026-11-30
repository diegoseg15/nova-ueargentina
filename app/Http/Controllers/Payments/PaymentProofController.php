<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentProofController extends Controller
{
    public function show(
        StudentPayment $studentPayment
    ): BinaryFileResponse {
        $user = Auth::user();

        abort_unless(
            $user instanceof User,
            403,
            'Usuario no autenticado.'
        );

        /*
         * No revelar la existencia de pagos pertenecientes
         * a otra institución.
         */
        abort_if(
            ! $user->institution_id
            || $studentPayment->institution_id !== $user->institution_id,
            404
        );

        abort_if(
            ! $studentPayment->proof_path,
            404
        );

        $path = $studentPayment->proof_path;

        /*
         * Los comprobantes nuevos se guardan en "local".
         *
         * El fallback a "public" mantiene compatibilidad temporal
         * con comprobantes creados antes de cambiar el sistema
         * a almacenamiento privado.
         */
        if (Storage::disk('local')->exists($path)) {
            $disk = 'local';
        } elseif (Storage::disk('public')->exists($path)) {
            $disk = 'public';
        } else {
            abort(404);
        }

        $storage = Storage::disk($disk);

        $absolutePath = $storage->path($path);

        $extension = strtolower(
            pathinfo(
                $path,
                PATHINFO_EXTENSION
            )
        );

        $safeReceiptNumber = preg_replace(
            '/[^A-Za-z0-9\-_]/',
            '-',
            (string) (
                $studentPayment->receipt_number
                ?? $studentPayment->id
            )
        );

        $filename = sprintf(
            'comprobante-%s.%s',
            $safeReceiptNumber,
            $extension
        );

        $headers = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];

        /*
         * PDF:
         * se descarga para evitar incrustarlo accidentalmente
         * dentro de otras páginas.
         */
        if ($extension === 'pdf') {
            return response()->download(
                $absolutePath,
                $filename,
                $headers
            );
        }

        /*
         * Imágenes:
         * se muestran inline porque son utilizadas tanto
         * por el listado como por el informe imprimible.
         */
        return response()->file(
            $absolutePath,
            [
                ...$headers,

                'Content-Disposition' =>
                    'inline; filename="' . $filename . '"',
            ]
        );
    }
}