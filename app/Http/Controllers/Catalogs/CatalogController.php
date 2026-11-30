<?php

namespace App\Http\Controllers\Catalogs;

use App\Http\Controllers\Controller;
use App\Models\EcuadorCanton;
use App\Models\EcuadorProvince;
use App\Services\Catalogs\CountryCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function countries(CountryCatalog $countryCatalog): JsonResponse
    {
        return response()->json([
            'data' => $countryCatalog->all()->values(),
        ]);
    }

    public function ecuadorProvinces(): JsonResponse
    {
        $provinces = EcuadorProvince::query()
            ->orderBy('name')
            ->get(['code', 'name']);

        return response()->json([
            'data' => $provinces,
        ]);
    }

    public function ecuadorCantons(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'province_code' => ['required', 'string', 'max:2'],
        ]);

        $province = EcuadorProvince::query()
            ->where('code', $validated['province_code'])
            ->first();

        if (! $province) {
            return response()->json([
                'data' => [],
            ]);
        }

        $cantons = EcuadorCanton::query()
            ->where('ecuador_province_id', $province->id)
            ->orderBy('city_name')
            ->get([
                'code',
                'name',
                'canton_name',
                'city_name',
                'display_name',
            ]);

        return response()->json([
            'data' => $cantons,
        ]);
    }
}
