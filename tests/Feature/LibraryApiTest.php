<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\Tracker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class LibraryApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach ([
            '2026_12_02_000000_create_trackers_table.php',
            '2026_12_02_000001_create_entries_table.php',
            '2026_12_02_000002_add_covers_and_reviews_to_trackers_and_entries.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        Storage::fake('local');
    }

    public function test_tracker_crud_reuses_covers_and_preserves_settings_on_patch(): void
    {
        $response = $this->post('/api/trackers', $this->trackerInput([
            'fields' => [['label' => 'Formato', 'type' => 'select', 'options' => "TV\nBlu-ray"]],
        ]))->assertCreated()->assertJsonPath('data.entries_count', 0);
        $tracker = Tracker::findOrFail($response->json('data.id'));
        $path = "/api/trackers/{$tracker->id}";
        $initialCover = $tracker->cover_path;
        $settings = $tracker->fields_config;
        Storage::disk('local')->assertExists($initialCover);
        $response->assertHeader('Location', route('api.trackers.show', $tracker));

        $this->getJson('/api/trackers')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($path)->assertOk()->assertJsonPath('data.template_key', 'series');
        $this->patchJson($path, ['name' => 'Mi biblioteca'])->assertOk()->assertJsonPath('data.name', 'Mi biblioteca');
        $this->assertSame($settings, $tracker->fresh()->fields_config);
        $this->assertSame($initialCover, $tracker->fresh()->cover_path);

        $this->post($path, ['_method' => 'PATCH', 'cover' => $this->cover()])->assertOk();
        $replacement = $tracker->fresh()->cover_path;
        $this->assertNotSame($initialCover, $replacement);
        Storage::disk('local')->assertMissing($initialCover);
        Storage::disk('local')->assertExists($replacement);

        $this->putJson($path, ['name' => 'Nuevo nombre'])->assertUnprocessable()->assertJsonValidationErrors(['template_key', 'progress_enabled']);
        $this->patchJson($path)->assertUnprocessable()->assertJsonValidationErrors('request');
        $this->call('PATCH', $path, [], [], [], ['CONTENT_TYPE' => 'multipart/form-data; boundary=demo'], '--demo--')
            ->assertUnprocessable()->assertJsonValidationErrors('cover');
        $this->putJson($path, ['name' => 'Películas', 'template_key' => 'movies', 'progress_enabled' => true])
            ->assertOk()->assertJsonPath('data.template_key', 'movies');

        $this->deleteJson($path)->assertNoContent();
        Storage::disk('local')->assertMissing($replacement);
        $this->get($path)->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado.']);
    }

    public function test_entry_crud_scopes_reads_and_updates_progress_and_portada(): void
    {
        $tracker = $this->newTracker();
        $other = $this->newTracker();
        $collection = "/api/trackers/{$tracker->id}/entries";
        $response = $this->post($collection, [
            'title' => 'Mi serie', 'status' => 'auto', 'cover' => $this->cover(), 'rating' => '8', 'review' => 'Excelente',
            'template' => ['seasons' => '3', 'progress_current' => '4', 'progress_target' => '6', 'creator' => 'Eva'],
        ])->assertCreated()->assertJsonPath('data.status', 'in_progress')->assertJsonPath('data.seasons', 3);
        $entry = Entry::findOrFail($response->json('data.id'));
        $path = "/api/entries/{$entry->id}";
        $initialCover = $entry->cover_path;
        $response->assertHeader('Location', route('api.entries.show', $entry));

        $this->getJson($collection)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $entry->id);
        $this->getJson("/api/trackers/{$other->id}/entries")->assertOk()->assertExactJson(['data' => []]);
        $this->getJson($path)->assertOk()->assertJsonPath('data.review', 'Excelente')
            ->assertJsonPath('data.metadata._zmytrack.template.series.creator', 'Eva');

        $this->patchJson($path, ['template' => ['progress_current' => 6]])->assertOk()->assertJsonPath('data.status', 'completed');
        $this->patchJson($path, ['status' => 'paused'])->assertOk();
        $this->patchJson($path, ['template' => ['progress_current' => 7]])->assertOk()->assertJsonPath('data.status', 'paused');
        $this->assertSame(8, $entry->fresh()->rating);

        $this->putJson($path, ['title' => 'Nombre editado', 'status' => 'abandoned'])
            ->assertOk()->assertJsonPath('data.title', 'Nombre editado');
        $this->post($path, ['_method' => 'PUT', 'title' => 'Nombre editado', 'status' => 'paused', 'cover' => $this->cover()])->assertOk();
        $replacement = $entry->fresh()->cover_path;
        Storage::disk('local')->assertMissing($initialCover);
        Storage::disk('local')->assertExists($replacement);

        $this->deleteJson($path)->assertNoContent();
        Storage::disk('local')->assertMissing($replacement);
        $this->getJson($path)->assertNotFound();
    }

    public function test_validation_rejects_invalid_rules_relationships_and_unexpected_fields(): void
    {
        $tracker = $this->newTracker();
        $other = $this->newTracker(['template_key' => 'movies']);
        $collection = "/api/trackers/{$tracker->id}/entries";
        $entry = $tracker->entries()->create(['title' => 'Una serie', 'status' => 'pending']);
        $path = "/api/entries/{$entry->id}";

        $this->post('/api/trackers', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'template_key', 'progress_enabled', 'cover']);
        $this->post('/api/trackers', $this->trackerInput(['cover' => UploadedFile::fake()->create('portada.txt', 5)]))
            ->assertUnprocessable()->assertJsonValidationErrors('cover');
        $this->post('/api/trackers', $this->trackerInput(['cover' => $this->cover()->size(2049)]))
            ->assertUnprocessable()->assertJsonValidationErrors('cover');
        $this->post($collection)->assertUnprocessable()->assertJsonValidationErrors(['title', 'status', 'cover']);
        $this->post($collection, ['title' => 'Invalid', 'status' => 'invalid', 'rating' => '11', 'cover' => $this->cover()])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'rating']);
        $this->post($collection, ['tracker_id' => $other->id])->assertUnprocessable()->assertJsonValidationErrors('tracker_id');
        $this->patchJson($path, ['tracker_id' => $other->id])->assertUnprocessable()->assertJsonValidationErrors('tracker_id');
        $this->assertSame($tracker->id, $entry->fresh()->tracker_id);
        $this->patchJson("/api/trackers/{$tracker->id}", ['review' => 'No corresponde', 'fields_config' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['review', 'fields_config']);
        $this->post("/api/trackers/{$other->id}/entries", [
            'title' => 'Película', 'status' => 'pending', 'cover' => $this->cover(), 'template' => ['seasons' => 3],
        ])->assertUnprocessable()->assertJsonValidationErrors('template');
        $this->post('/api/trackers/9999/entries')->assertNotFound();
        $this->deleteJson('/api/trackers/9999')->assertNotFound();
        $this->putJson('/api/entries/9999')->assertNotFound();
    }

    public function test_tracker_deletion_cascades_without_removing_shared_covers(): void
    {
        $tracker = $this->newTracker();
        $entryCover = $this->cover()->store('covers', 'local');
        $entry = $tracker->entries()->create(['title' => 'Una serie', 'status' => 'pending', 'cover_path' => $entryCover]);
        $other = $this->newTracker();
        $other->update(['cover_path' => $tracker->cover_path]);

        $this->deleteJson("/api/trackers/{$tracker->id}")->assertNoContent();
        $this->assertModelMissing($entry);
        Storage::disk('local')->assertMissing($entryCover);
        Storage::disk('local')->assertExists($tracker->cover_path);

        $this->deleteJson("/api/trackers/{$other->id}")->assertNoContent();
        Storage::disk('local')->assertMissing($tracker->cover_path);
    }

    public function test_custom_values_and_movie_fields_are_validated_by_the_tracker_schema(): void
    {
        $tracker = $this->newTracker([
            'template_key' => 'movies',
            'fields' => [['label' => 'Vista', 'type' => 'checkbox']],
        ]);
        $field = array_key_first($tracker->fields_config['_zmytrack']['fields']);
        $collection = "/api/trackers/{$tracker->id}/entries";
        $movie = ['title' => 'Película', 'status' => 'completed', 'cover' => $this->cover(), 'template' => ['director' => 'Eva', 'duration' => 90, 'year' => 2026, 'genre' => 'Drama']];

        $this->post($collection, $movie + ['custom' => [$field => 'no es booleano']])
            ->assertUnprocessable()->assertJsonValidationErrors("custom.$field");
        $this->post($collection, $movie + ['custom' => [$field => '1']])->assertCreated()
            ->assertJsonPath('data.metadata._zmytrack.template.movies.director', 'Eva')
            ->assertJsonPath('data.metadata._zmytrack.template.movies.duration', 90)
            ->assertJsonPath("data.metadata._zmytrack.custom.$field", true);
    }

    public function test_api_errors_are_json_without_internal_details_and_blade_still_works(): void
    {
        config(['app.debug' => true, 'logging.default' => 'null']);
        Route::get('/api/test-error', fn () => throw new RuntimeException('private-path-or-secret'));
        $this->get('/api/test-error')->assertInternalServerError()->assertExactJson(['message' => 'Ocurrió un error interno.']);
        $this->delete('/api/trackers')->assertStatus(405)->assertJsonPath('message', 'Método no permitido.');
        $this->get('/')->assertRedirectToRoute('trackers.index');
        $this->get('/trackers')->assertOk()->assertSee('Biblioteca');

        $this->post('/trackers', $this->trackerInput(['name' => 'Creado desde Blade']))->assertRedirectToRoute('trackers.index');
        $tracker = Tracker::firstOrFail();
        $this->put("/trackers/{$tracker->id}", ['name' => 'Editado desde Blade', 'template_key' => 'series', 'progress_enabled' => '1'])
            ->assertRedirectToRoute('trackers.index');
        $this->assertSame('Editado desde Blade', $tracker->fresh()->name);
        $this->post("/trackers/{$tracker->id}/entries", ['title' => 'Desde Blade', 'status' => 'pending', 'cover' => $this->cover()])
            ->assertRedirectToRoute('trackers.show', $tracker);
        $entry = $tracker->entries()->firstOrFail();
        $this->put("/trackers/{$tracker->id}/entries/{$entry->id}", ['title' => 'Entrada editada', 'status' => 'paused'])
            ->assertRedirectToRoute('trackers.entries.show', [$tracker, $entry]);
        $this->get("/trackers/{$tracker->id}")->assertOk()->assertSee('Entrada editada');
        $this->delete("/trackers/{$tracker->id}/entries/{$entry->id}")->assertRedirectToRoute('trackers.show', $tracker);
        $this->delete("/trackers/{$tracker->id}")->assertRedirectToRoute('trackers.index');
        $this->assertModelMissing($tracker);
        $this->get('/trackers/9999')->assertNotFound()->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_storage_is_cleaned_up_when_saving_the_record_fails(): void
    {
        config(['app.debug' => true, 'logging.default' => 'null']);
        Tracker::creating(fn () => throw new RuntimeException('internal failure'));

        $this->post('/api/trackers', $this->trackerInput())->assertInternalServerError()
            ->assertExactJson(['message' => 'Ocurrió un error interno.']);
        $this->assertDatabaseCount('trackers', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('covers'));
    }

    private function trackerInput(array $overrides = []): array
    {
        return $overrides + ['name' => 'Series', 'template_key' => 'series', 'progress_enabled' => '1', 'cover' => $this->cover()];
    }

    private function newTracker(array $overrides = []): Tracker
    {
        $id = $this->post('/api/trackers', $this->trackerInput($overrides))->assertCreated()->json('data.id');

        return Tracker::findOrFail($id);
    }

    private function cover(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('portada.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a5ioAAAAASUVORK5CYII='));
    }
}
