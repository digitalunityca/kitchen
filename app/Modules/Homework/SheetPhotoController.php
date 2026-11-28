<?php

declare(strict_types=1);

namespace App\Modules\Homework;

use App\Actions\Homework\CheckSheetPhoto;
use App\Dashboard\ModuleRegistry;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireSettingsPin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The camera check: the signed-in kid shows a finished sheet to the tablet's
 * camera, the hub reads and marks it (CheckSheetPhoto) and offers the parent a
 * score. The parent still approves it in History with the parent PIN.
 */
class SheetPhotoController extends Controller
{
    public function __construct(private readonly ModuleRegistry $modules, private readonly KidSession $session, private readonly HomeworkStore $store) {}

    /** POST …/kids/{kid}/sheet-photo (photo, optional date + task): read and mark the sheet; the result card, or {error}. */
    public function store(Request $request, string $kid, CheckSheetPhoto $checkSheetPhoto): Response|JsonResponse
    {
        $profile = $this->kidOrFail($kid);
        if (! $this->session->active($request, $profile['id'])) {
            return response()->json(['locked' => true], 401);
        }

        $validator = Validator::make($request->all(), [
            'photo' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:8192'],
            'date' => ['nullable', 'date_format:Y-m-d', 'required_with:task'],
            'task' => ['nullable', 'regex:/^t[0-9]+$/', 'required_with:date'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => __('The photo didn’t come through. Try again.')], 422);
        }

        $photo = $request->file('photo');

        try {
            $result = $checkSheetPhoto->handle($profile['id'], (string) $photo->get(), (string) $photo->getMimeType(), $request->input('date'), $request->input('task'));
        } catch (ValidationException $e) {
            return response()->json(['error' => collect($e->errors())->flatten()->first()], 422);
        }

        $task = collect($this->store->tasks($profile['id'], $result['date']) ?? [])->firstWhere('id', $result['task']);

        return response()->view('modules.homework.kid._photo-result', [
            'kid' => $profile,
            'date' => $result['date'],
            'task' => $task,
            'check' => $result['check'],
        ])->header('Cache-Control', 'no-store');
    }

    /** GET …/kids/{kid}/sheet-photo/{date}/{task}: the photo and each answer, right or wrong (for the parent, in the viewer). */
    public function show(Request $request, string $kid, string $date, string $task): Response
    {
        $profile = $this->kidOrFail($kid);
        $this->authorizeViewer($request, $profile['id']);

        $found = collect($this->store->tasks($profile['id'], $date) ?? [])->firstWhere('id', $task);
        abort_unless(isset($found['photoCheck']), 404);

        return response()->view('modules.homework.photo-check', [
            'kid' => $profile,
            'date' => $date,
            'task' => $found,
            'check' => $found['photoCheck'],
            'photo' => Storage::disk('local')->exists(CheckSheetPhoto::photoPath($profile['id'], $date, $task))
                ? route('modules.homework.sheet-photo.image', [$profile['id'], $date, $task], absolute: false) : null,
        ])->header('Cache-Control', 'no-store');
    }

    /** GET …/kids/{kid}/sheet-photo/{date}/{task}/image: the photo itself. */
    public function image(Request $request, string $kid, string $date, string $task): BinaryFileResponse
    {
        $profile = $this->kidOrFail($kid);
        $this->authorizeViewer($request, $profile['id']);

        $path = CheckSheetPhoto::photoPath($profile['id'], $date, $task);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    /** The signed-in kid, or a parent who unlocked Settings. */
    private function authorizeViewer(Request $request, string $kid): void
    {
        $parent = (int) $request->session()->get(RequireSettingsPin::SESSION_KEY, 0) >= now()->timestamp;
        abort_unless($parent || $this->session->active($request, $kid), 403);
    }

    /** @return array{id: string, name: string, badge: string, color: string, grade: int} */
    private function kidOrFail(string $id): array
    {
        $module = $this->modules->get('homework');
        $kid = $module instanceof HomeworkModule ? $module->kid($id) : null;
        abort_if($kid === null, 404);

        return $kid;
    }
}
