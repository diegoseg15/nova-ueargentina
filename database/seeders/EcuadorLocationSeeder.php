<?php

namespace Database\Seeders;

use App\Models\EcuadorCanton;
use App\Models\EcuadorProvince;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class EcuadorLocationSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProvinces();
        $this->seedCantons();
    }

    private function seedProvinces(): void
    {
        $data = [
            ['code' => '01', 'name' => 'Azuay'],
            ['code' => '02', 'name' => 'Bolívar'],
            ['code' => '03', 'name' => 'Cañar'],
            ['code' => '04', 'name' => 'Carchi'],
            ['code' => '05', 'name' => 'Cotopaxi'],
            ['code' => '06', 'name' => 'Chimborazo'],
            ['code' => '07', 'name' => 'El Oro'],
            ['code' => '08', 'name' => 'Esmeraldas'],
            ['code' => '09', 'name' => 'Guayas'],
            ['code' => '10', 'name' => 'Imbabura'],
            ['code' => '11', 'name' => 'Loja'],
            ['code' => '12', 'name' => 'Los Ríos'],
            ['code' => '13', 'name' => 'Manabí'],
            ['code' => '14', 'name' => 'Morona Santiago'],
            ['code' => '15', 'name' => 'Napo'],
            ['code' => '16', 'name' => 'Pastaza'],
            ['code' => '17', 'name' => 'Pichincha'],
            ['code' => '18', 'name' => 'Tungurahua'],
            ['code' => '19', 'name' => 'Zamora Chinchipe'],
            ['code' => '20', 'name' => 'Galápagos'],
            ['code' => '21', 'name' => 'Sucumbíos'],
            ['code' => '22', 'name' => 'Orellana'],
            ['code' => '23', 'name' => 'Santo Domingo de los Tsáchilas'],
            ['code' => '24', 'name' => 'Santa Elena'],
        ];

        foreach ($data as $provinceData) {
            EcuadorProvince::query()->updateOrCreate(
                ['code' => $provinceData['code']],
                ['name' => $provinceData['name']]
            );
        }
    }

    private function seedCantons(): void
    {
        $path = resource_path('data/ecuador/cantons.json');

        if (! File::exists($path)) {
            return;
        }

        $cantons = json_decode(File::get($path), true);

        if (! is_array($cantons)) {
            return;
        }

        EcuadorCanton::query()->delete();

        foreach ($cantons as $cantonData) {
            $code = (string) ($cantonData['code'] ?? '');
            $provinceCode = Str::substr($code, 0, 2);

            $province = EcuadorProvince::query()
                ->where('code', $provinceCode)
                ->first();

            if (! $province) {
                continue;
            }

            $cantonName = $this->formatName($cantonData['canton_name'] ?? '');
            $cityName = $this->formatName($cantonData['city_name'] ?? '');

            $displayName = $cityName;

            if ($cantonName && $cityName && $cantonName !== $cityName) {
                $displayName = $cityName . ' — Cantón ' . $cantonName;
            }

            EcuadorCanton::query()->updateOrCreate(
                ['code' => $code],
                [
                    'ecuador_province_id' => $province->id,
                    'legacy_id' => $cantonData['legacy_id'] ?? null,
                    'legacy_province_id' => $cantonData['legacy_province_id'] ?? null,
                    'name' => $displayName,
                    'canton_name' => $cantonName,
                    'city_name' => $cityName,
                    'display_name' => $displayName,
                ]
            );
        }
    }

    private function formatName(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        return Str::of($value)
            ->lower()
            ->title()
            ->replace(' De ', ' de ')
            ->replace(' Del ', ' del ')
            ->replace(' La ', ' la ')
            ->replace(' Las ', ' las ')
            ->replace(' Los ', ' los ')
            ->replace(' Y ', ' y ')
            ->toString();
    }
}
