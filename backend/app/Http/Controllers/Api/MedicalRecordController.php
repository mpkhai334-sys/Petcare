<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicalRecord\StoreMedicalRecordRequest;
use App\Http\Requests\MedicalRecord\UpdateMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Services\MedicalRecordService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MedicalRecordController extends Controller
{
    private const RELATIONS = ['pet.owner', 'doctor', 'booking.service'];

    public function __construct(
        private readonly MedicalRecordService $medicalRecordService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = MedicalRecord::query()->with(self::RELATIONS);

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

        if ($request->filled('booking_id') && is_numeric($request->query('booking_id'))) {
            $query->where('booking_id', $request->integer('booking_id'));
        }

        if (is_string($request->query('date_from')) && trim($request->query('date_from')) !== '') {
            $dateFrom = $this->parseDateTimeParam($request->query('date_from'), false);
            if ($dateFrom === null) {
                throw ValidationException::withMessages([
                    'date_from' => ['Format filter date_from tidak valid atau di luar rentang tahun 2000–2037.'],
                ]);
            }
            $query->where('created_at', '>=', $dateFrom->format('Y-m-d H:i:s'));
        }

        if (is_string($request->query('date_to')) && trim($request->query('date_to')) !== '') {
            $dateTo = $this->parseDateTimeParam($request->query('date_to'), true);
            if ($dateTo === null) {
                throw ValidationException::withMessages([
                    'date_to' => ['Format filter date_to tidak valid atau di luar rentang tahun 2000–2037.'],
                ]);
            }
            $query->where('created_at', '<=', $dateTo->format('Y-m-d H:i:s'));
        }

        if ($request->has('has_follow_up') && $request->query('has_follow_up') !== '') {
            $request->boolean('has_follow_up')
                ? $query->whereNotNull('follow_up_date')
                : $query->whereNull('follow_up_date');
        }

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('diagnosis', 'like', "%{$escaped}%")
                    ->orWhere('treatment', 'like', "%{$escaped}%")
                    ->orWhere('prescription', 'like', "%{$escaped}%")
                    ->orWhereHas('pet', fn ($p) => $p->where('name', 'like', "%{$escaped}%"))
                    ->orWhereHas('booking', fn ($b) => $b->where('code', 'like', "%{$escaped}%"))
                    ->orWhereHas('doctor', fn ($d) => $d->where('name', 'like', "%{$escaped}%"));
            });
        }

        return MedicalRecordResource::collection($query->latest('id')->paginate($perPage));
    }

    public function byPet(Request $request, Pet $pet): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $records = $pet->medicalRecords()
            ->with(['doctor', 'booking.service'])
            ->latest('id')
            ->paginate($perPage);

        return MedicalRecordResource::collection($records);
    }

    public function show(MedicalRecord $medicalRecord): JsonResponse
    {
        $medicalRecord->load(self::RELATIONS);

        return response()->json([
            'data' => new MedicalRecordResource($medicalRecord),
        ]);
    }

    public function store(StoreMedicalRecordRequest $request): JsonResponse
    {
        $uploadedFiles = $request->file('attachment_files', []);
        $files = is_array($uploadedFiles) ? $uploadedFiles : [$uploadedFiles];

        $record = $this->medicalRecordService->create(
            $request->validated(),
            $request->user(),
            $files,
        );
        $record->load(self::RELATIONS);

        return response()->json([
            'message' => 'Rekam medis berhasil disimpan.',
            'data' => new MedicalRecordResource($record),
        ], 201);
    }

    public function update(UpdateMedicalRecordRequest $request, MedicalRecord $medicalRecord): JsonResponse
    {
        $uploadedFiles = $request->file('attachment_files', []);
        $files = is_array($uploadedFiles) ? $uploadedFiles : [$uploadedFiles];

        $record = $this->medicalRecordService->update(
            $medicalRecord,
            $request->validated(),
            $request->user(),
            $files,
        );
        $record->load(self::RELATIONS);

        return response()->json([
            'message' => 'Rekam medis berhasil diperbarui.',
            'data' => new MedicalRecordResource($record),
        ]);
    }

    public function downloadAttachment(MedicalRecord $medicalRecord, int $index): StreamedResponse|JsonResponse
    {
        $attachments = array_values(array_filter(
            $medicalRecord->attachments ?? [],
            fn ($item) => is_string($item) && trim($item) !== '',
        ));

        if (! isset($attachments[$index])) {
            return response()->json(['message' => 'Lampiran rekam medis tidak ditemukan.'], 404);
        }

        $path = $attachments[$index];
        if (! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'File lampiran tidak ditemukan di penyimpanan.'], 404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    private function parseDateTimeParam(mixed $value, bool $endOfDayIfDateOnly): ?Carbon
    {
        if (! is_string($value) || ($trimmed = trim($value)) === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/', $trimmed, $m) !== 1) {
            return null;
        }

        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        try {
            $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
            $parsed = Carbon::parse($trimmed, $appTimezone)->timezone($appTimezone);

            if ($parsed->year < 2000 || $parsed->year > 2037) {
                return null;
            }

            if ($endOfDayIfDateOnly && strlen($trimmed) === 10) {
                return $parsed->endOfDay();
            }

            return $parsed;
        } catch (Throwable) {
            return null;
        }
    }
}
