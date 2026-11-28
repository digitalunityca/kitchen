<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Homework\CheckSheetPhoto;
use App\Modules\Homework\HomeworkModule;
use App\Modules\Homework\HomeworkStore;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SheetPhotoCheckTest extends TestCase
{
    private const DATE = '2026-11-25';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['dashboard.pin' => '4821', 'services.openai.key' => 'test-key']);
        $this->travelTo(CarbonImmutable::parse(self::DATE.' 17:00', HomeworkModule::TIMEZONE));
        Http::preventStrayRequests();

        app(HomeworkStore::class)->putTasks('theo', self::DATE, [
            ['id' => 't1', 'template' => 'multiplication', 'points' => 15, 'status' => 'done', 'seed' => 1, 'number' => 21, 'printedAt' => self::DATE.'T16:00:00-05:00', 'worksheet' => [
                ['question' => '676 × 8', 'answer' => '5408', 'top' => 676, 'bottom' => 8],
                ['question' => '952 × 4', 'answer' => '3808', 'top' => 952, 'bottom' => 4],
                ['question' => '818 × 7', 'answer' => '5726', 'top' => 818, 'bottom' => 7],
                ['question' => '356 × 4', 'answer' => '1424', 'top' => 356, 'bottom' => 4],
            ]],
            ['id' => 't2', 'template' => 'writing', 'points' => 10, 'status' => 'todo', 'seed' => 2, 'number' => 22, 'printedAt' => self::DATE.'T16:00:00-05:00', 'worksheet' => [
                ['question' => 'maison', 'answer' => 'maison', 'word' => true],
                ['question' => 'école', 'answer' => 'école', 'word' => true],
            ]],
        ]);
    }

    public function test_the_kid_shows_a_sheet_and_the_parent_gets_a_suggested_score(): void
    {
        // The model only transcribes math: it says "correct: true" for a wrong product, but the hub compares.
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->reply(21, [
            ['n' => 1, 'written' => '5 408', 'unreadable' => false, 'correct' => false, 'note' => ''],
            ['n' => 2, 'written' => '3808', 'unreadable' => false, 'correct' => false, 'note' => ''],
            ['n' => 3, 'written' => '5716', 'unreadable' => false, 'correct' => true, 'note' => 'Vérifie la retenue.'],
            ['n' => 4, 'written' => '1424', 'unreadable' => false, 'correct' => false, 'note' => ''],
        ], 'Beau travail, Theo!'))]);

        $this->post('/modules/homework/kids/theo/unlock', ['pin' => '4821'])->assertOk()->assertSee('Show my sheet');
        $this->get('/modules/homework/kids/theo/sheet?screen=scan')->assertOk()
            ->assertSee('data-screen="scan"', false)->assertSee('#0021')->assertSee('#0022')->assertSee('Take the photo');

        $this->post('/modules/homework/kids/theo/sheet-photo', ['photo' => UploadedFile::fake()->image('sheet.jpg', 800, 1000)])->assertOk()
            ->assertSee('<b>3</b> / 4', false)->assertSee('Beau travail, Theo!')
            ->assertSee('You wrote: 5716 · Vérifie la retenue.')
            ->assertSee('data-parent-suggest="erreurs"', false);

        // The model saw the questions but not the expected math answers, and both waiting sheets to pick from.
        Http::assertSent(function (Request $request): bool {
            $sheets = json_decode($request['input'][0]['content'][0]['text'], true)['sheets'];

            return $request['model'] === config('services.openai.vision_model')
                && str_starts_with($request['input'][0]['content'][1]['image_url'], 'data:image/jpeg;base64,')
                && array_column($sheets, 'number') === ['#0022', '#0021']
                && ! str_contains($request['input'][0]['content'][0]['text'], '5408')
                && $sheets[0]['items'][0]['expected'] === 'maison';
        });

        $task = collect(app(HomeworkStore::class)->tasks('theo', self::DATE))->firstWhere('id', 't1');
        $this->assertSame(['correct' => 3, 'total' => 4, 'unreadable' => 0, 'suggested' => 'erreurs'], array_intersect_key($task['photoCheck'], array_flip(['correct', 'total', 'unreadable', 'suggested'])));
        $this->assertSame([true, true, false, true], array_column($task['photoCheck']['items'], 'ok'));
        Storage::disk('local')->assertExists(CheckSheetPhoto::photoPath('theo', self::DATE, 't1'));

        // History offers the camera's suggestion on the parent's approval, and the correction with the photo.
        $this->get('/modules/homework/kids/theo/sheet?screen=history')->assertOk()
            ->assertSee('Camera: 3 / 4')->assertSee('data-parent-suggest="erreurs"', false)
            ->assertSee('/modules/homework/kids/theo/sheet-photo/'.self::DATE.'/t1', false);
        $this->get('/modules/homework/kids/theo/sheet-photo/'.self::DATE.'/t1')->assertOk()->assertSee('5716')->assertSee('5726');
        $this->get('/modules/homework/kids/theo/sheet-photo/'.self::DATE.'/t1/image')->assertOk();

        // The parent still confirms with the PIN; no points before that.
        $this->assertSame(0, app(HomeworkStore::class)->balance('theo'));
        $this->post('/modules/homework/kids/theo/check/'.self::DATE.'/t1', ['pin' => '4821', 'decision' => 'erreurs'])->assertOk();
        $this->assertSame(15, app(HomeworkStore::class)->balance('theo'));
    }

    public function test_writing_is_judged_by_the_model_and_showing_it_hands_it_in(): void
    {
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->reply(22, [
            ['n' => 1, 'written' => 'maison', 'unreadable' => false, 'correct' => true, 'note' => ''],
            ['n' => 2, 'written' => 'ecole', 'unreadable' => false, 'correct' => false, 'note' => 'N’oublie pas l’accent.'],
        ]))]);
        $this->post('/modules/homework/kids/theo/unlock', ['pin' => '4821']);

        $this->post('/modules/homework/kids/theo/sheet-photo', ['photo' => UploadedFile::fake()->image('sheet.jpg'), 'date' => self::DATE, 'task' => 't2'])->assertOk()
            ->assertSee('<b>1</b> / 2', false)->assertSee('data-parent-suggest="revoir"', false);

        // Asked for one sheet: only that one goes to the model.
        Http::assertSent(fn (Request $request): bool => count(json_decode($request['input'][0]['content'][0]['text'], true)['sheets']) === 1);
        $task = collect(app(HomeworkStore::class)->tasks('theo', self::DATE))->firstWhere('id', 't2');
        $this->assertSame('done', $task['status']);
    }

    public function test_a_wrong_or_unreadable_photo_says_so_and_saves_nothing(): void
    {
        Http::fake(['https://api.openai.com/v1/responses' => Http::sequence()
            ->push($this->reply(null, []))
            ->push($this->reply(21, [], ok: false))
            ->push('down', 503)]);
        $this->post('/modules/homework/kids/theo/unlock', ['pin' => '4821']);
        $photo = fn () => ['photo' => UploadedFile::fake()->image('sheet.jpg')];

        $this->post('/modules/homework/kids/theo/sheet-photo', $photo())->assertStatus(422)->assertJson(['error' => 'I can’t see the sheet number. Hold the whole sheet in the frame and try again.']);
        $this->post('/modules/homework/kids/theo/sheet-photo', $photo())->assertStatus(422)->assertJson(['error' => 'The photo is too blurry to read. Hold the sheet still, closer, and try again.']);
        $this->post('/modules/homework/kids/theo/sheet-photo', $photo())->assertStatus(422)->assertJson(['error' => 'Couldn’t reach the checker. Try again.']);
        $this->post('/modules/homework/kids/theo/sheet-photo', ['photo' => UploadedFile::fake()->create('notes.txt', 3, 'text/plain')])->assertStatus(422);

        $this->assertArrayNotHasKey('photoCheck', app(HomeworkStore::class)->tasks('theo', self::DATE)[0]);

        // Signed out: no camera check, no photos.
        $this->post('/modules/homework/kids/theo/lock');
        $this->post('/modules/homework/kids/theo/sheet-photo', $photo())->assertUnauthorized();
        $this->get('/modules/homework/kids/theo/sheet-photo/'.self::DATE.'/t1/image')->assertForbidden();
    }

    public function test_math_answers_compare_by_their_numbers(): void
    {
        $this->assertTrue(CheckSheetPhoto::exact('division', '12 reste 3'));
        $this->assertTrue(CheckSheetPhoto::exact('division', '24 ÷ 6 = 4'));
        $this->assertFalse(CheckSheetPhoto::exact('grammar', '4'));
        $this->assertFalse(CheckSheetPhoto::exact('division', 'Elle en a 4.'));
        $this->assertSame(CheckSheetPhoto::numbers('12 reste 3'), CheckSheetPhoto::numbers('12 r 3'));
        $this->assertSame(CheckSheetPhoto::numbers('3,50'), CheckSheetPhoto::numbers('3,5'));
        $this->assertSame(CheckSheetPhoto::numbers('12 345'), CheckSheetPhoto::numbers('12345'));
        $this->assertSame(CheckSheetPhoto::numbers('24 ÷ 6 = 4'), CheckSheetPhoto::numbers('4'));
        $this->assertSame(['bien', 'erreurs', 'revoir'], [CheckSheetPhoto::suggest(9, 10), CheckSheetPhoto::suggest(6, 10), CheckSheetPhoto::suggest(5, 10)]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function reply(?int $number, array $items, string $comment = '', bool $ok = true): array
    {
        return ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
            'sheet_number' => $number, 'photo_ok' => $ok, 'items' => $items, 'comment' => $comment,
        ])]]]]];
    }
}
