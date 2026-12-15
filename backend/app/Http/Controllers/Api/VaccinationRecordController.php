<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vaccination\StoreVaccinationRecordRequest;
use App\Http\Requests\Vaccination\UpdateVaccinationRecordRequest;
use App\Http\Resources\VaccinationRecordResource;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\VaccinationRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class VaccinationRecordController extends Controller
{
    private const RELATIONS = ['pet.owner', 'doctor', 'medicalRecord'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = VaccinationRecord::query()->with(self::RELATIONS);

        if ($request->filled('pet_id') && is_numeric($request->query('pet_id'))) {
            $query->where('pet_id', $request->integer('pet_id'));
        }

        if ($request->filled('owner_id') && is_numeric($request->query('owner_id'))) {
            $ownerId = $request->integer('owner_id');
            $query->whereHas('pet', fn ($q) => $q->where('owner_id', $ownerId));
        }

        if ($request->filled('doctor_id') && is_numeric($request->query('doctor_id'))) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        if ($request->has('upcoming_only') && $request->boolean('upcoming_only')) {
            $query->whereNotNull('next_due_date')
                ->whereDate('next_due_date', '>=', today());
        }

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('vaccine_name', 'like', "%{$escaped}%")
                    ->orWhere('batch_number', 'like', "%{$escaped}%")
                    ->orWhere('notes', 'like', "%{$escaped}%")
                    ->orWhereHas('pet', fn ($p) => $p->where('name', 'like', "%{$escaped}%"))
                    ->orWhereHas('doctor', fn ($d) => $d->where('name', 'like', "%{$escaped}%"));
            });
        }

        $records = $query
            ->orderByDesc('administered_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return VaccinationRecordResource::collection($records);
    }

    public function byPet(Request $request, Pet $pet): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $records = $pet->vaccinationRecords()
            ->with(['doctor', 'medicalRecord'])
            ->orderByDesc('administered_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return VaccinationRecordResource::collection($records);
    }

    public function show(VaccinationRecord $vaccinationRecord): JsonResponse
    {
        $vaccinationRecord->load(self::RELATIONS);

        return response()->json([
            'data' => new VaccinationRecordResource($vaccinationRecord),
        ]);
    }

    public function store(StoreVaccinationRecordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->assertMedicalRecordMatchesPet(
            isset($data['medical_record_id']) ? (int) $data['medical_record_id'] : null,
            (int) $data['pet_id'],
        );

        $record = VaccinationRecord::create([
            ...$data,
            'doctor_id' => $request->user()->id,
        ]);
        $record->load(self::RELATIONS);

        return response()->json([
            'message' => 'Catatan vaksinasi berhasil disimpan.',
            'data' => new VaccinationRecordResource($record),
        ], 201);
    }

    public function update(UpdateVaccinationRecordRequest $request, VaccinationRecord $vaccinationRecord): JsonResponse
    {
        if ((int) $vaccinationRecord->doctor_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Hanya dokter pencatat yang dapat mengubah catatan vaksinasi ini.',
            ], 403);
        }

        $data = $request->validated();
        $targetPetId = isset($data['pet_id']) ? (int) $data['pet_id'] : (int) $vaccinationRecord->pet_id;
        $targetMedicalRecordId = array_key_exists('medical_record_id', $data)
            ? ($data['medical_record_id'] !== null ? (int) $data['medical_record_id'] : null)
            : ($vaccinationRecord->medical_record_id !== null ? (int) $vaccinationRecord->medical_record_id : null);

        $this->assertMedicalRecordMatchesPet($targetMedicalRecordId, $targetPetId);

        $vaccinationRecord->update($data);
        $vaccinationRecord->refresh()->load(self::RELATIONS);

        return response()->json([
            'message' => 'Catatan vaksinasi berhasil diperbarui.',
            'data' => new VaccinationRecordResource($vaccinationRecord),
        ]);
    }

    public function destroy(VaccinationRecord $vaccinationRecord): JsonResponse
    {
        $vaccinationRecord->delete();

        return response()->json([
            'message' => 'Catatan vaksinasi berhasil dihapus.',
        ]);
    }

    private function assertMedicalRecordMatchesPet(?int $medicalRecordId, int $petId): void
    {
        if ($medicalRecordId === null) {
            return;
        }

        $medicalRecord = MedicalRecord::find($medicalRecordId);
        if ($medicalRecord !== null && (int) $medicalRecord->pet_id !== $petId) {
            throw ValidationException::withMessages([
                'medical_record_id' => ['Rekam medis yang dipilih tidak sesuai dengan hewan peliharaan terkait.'],
            ]);
        }
    }
}
