<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\PaymentConcept;
use Illuminate\Database\Seeder;

class PaymentConceptSeeder extends Seeder
{
    public function run(): void
    {
        $concepts = [
            [
                'code' => 'matricula',
                'name' => 'Matrícula',
                'description' => 'Pago correspondiente al proceso de matrícula.',
                'default_amount' => null,
                'sort_order' => 10,
            ],
            [
                'code' => 'pension',
                'name' => 'Pensión / mensualidad',
                'description' => 'Pago periódico correspondiente a la pensión estudiantil.',
                'default_amount' => null,
                'sort_order' => 20,
            ],
            // [
            //     'code' => 'examen',
            //     'name' => 'Derecho de examen',
            //     'description' => 'Pago asociado a derechos de evaluación o examen.',
            //     'default_amount' => null,
            //     'sort_order' => 30,
            // ],
            [
                'code' => 'certificado',
                'name' => 'Certificado',
                'description' => 'Pago por emisión de certificados o documentos académicos.',
                'default_amount' => null,
                'sort_order' => 40,
            ],
            [
                'code' => 'otro',
                'name' => 'Otro',
                'description' => 'Concepto de pago no contemplado en las categorías anteriores.',
                'default_amount' => null,
                'sort_order' => 50,
            ],
        ];

        Institution::query()
            ->where('is_active', true)
            ->each(function (Institution $institution) use ($concepts) {
                foreach ($concepts as $concept) {
                    PaymentConcept::query()->updateOrCreate(
                        [
                            'institution_id' => $institution->id,
                            'code' => $concept['code'],
                        ],
                        [
                            'name' => $concept['name'],
                            'description' => $concept['description'],
                            'default_amount' => $concept['default_amount'],
                            'sort_order' => $concept['sort_order'],
                            'is_active' => true,
                        ]
                    );
                }
            });
    }
}
