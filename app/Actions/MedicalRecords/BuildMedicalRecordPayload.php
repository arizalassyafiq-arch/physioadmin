<?php

namespace App\Actions\MedicalRecords;

use App\Http\Requests\MedicalRecordRequest;
use App\Models\MedicalRecord;
use App\Models\Patient;

class BuildMedicalRecordPayload
{
    private const PEDIATRIC_FIELDS = [
        'nama_ibu_ayah',
        'umur_ibu',
        'umur_ayah',
        'diagnosis_medis',
        'icd',
        'riwayat_prenatal',
        'riwayat_natal',
        'riwayat_postnatal',
        'riwayat_nicu_picu',
        'riwayat_penyerta',
        'riwayat_imunisasi',
        'pemeriksaan_gerak_dasar',
        'lingkar_kepala',
        'tingkat_kesadaran',
        'pemeriksaan_khusus',
        'fisioterapis',
    ];

    public function execute(
        MedicalRecordRequest $request,
        Patient $patient,
        ?MedicalRecord $record = null,
    ): array {
        $payload = $request->safe()->except(['file_penunjang', 'interventions', 'pediatric_data']);
        $payload['patient_age_at_visit'] = $patient->ageAt($payload['examined_at']);
        $payload['patient_category_at_visit'] = $record?->categoryAtVisit() ?? $patient->kategori_pasien ?? 'dewasa';
        $payload['rencana_intervensi'] = collect($request->input('rencana_intervensi', []))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();

        $pediatricData = $request->validated('pediatric_data');
        if ($payload['patient_category_at_visit'] === 'anak' && is_array($pediatricData)) {
            $payload['pediatric_data'] = $this->cleanPediatricData(
                array_replace($record?->pediatric_data ?? [], $pediatricData)
            );
        }

        return $payload;
    }

    /**
     * Keep JSON compact so empty pediatric form fields do not look like saved clinical data.
     */
    private function cleanPediatricData(array $data): ?array
    {
        $cleaned = collect($data)
            ->only(self::PEDIATRIC_FIELDS)
            ->map(fn ($value) => is_string($value) ? trim($value) : $value)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        return $cleaned === [] ? null : $cleaned;
    }
}
