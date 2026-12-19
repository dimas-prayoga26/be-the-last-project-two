<?php

namespace Tests\Feature\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Designer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EditProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_both_translations_of_the_title(): void
    {
        $project = $this->projectWithCover(
            Project::factory()->for(Designer::factory())->create(['title' => ['en' => 'Old', 'id' => 'Lama']]),
        );
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['title' => ['en' => 'Courtyard House', 'id' => 'Rumah Berhalaman']])
            ->call('save')
            ->assertHasNoFormErrors();

        $project->refresh();
        $this->assertSame('Courtyard House', $project->getTranslation('title', 'en'));
        $this->assertSame('Rumah Berhalaman', $project->getTranslation('title', 'id'));
    }

    public function test_admin_must_choose_one_artist_for_a_legacy_work(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $work = $this->projectWithCover(Project::factory()->create(['designer_id' => null]));
        $artists = Designer::factory()->count(2)->create();
        $work->previousDesigners()->attach($artists->modelKeys());

        Livewire::test(EditProject::class, ['record' => $work->getRouteKey()])
            ->call('save')
            ->assertHasFormErrors(['designer_id' => 'required'])
            ->fillForm(['designer_id' => $artists[1]->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($artists[1]->id, $work->refresh()->designer_id);
        $this->assertFalse($artists[0]->projects()->whereKey($work)->exists());
    }

    public function test_designer_cannot_transfer_their_work(): void
    {
        $designer = Designer::factory()->create();
        $collaborator = Designer::factory()->create();
        $project = $this->projectWithCover(Project::factory()->for($designer)->create());
        $this->actingAs(User::factory()->designer($designer)->create());

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->set('data.designer_id', $collaborator->id)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($designer->id, $project->refresh()->designer_id);
    }

    public function test_saves_a_description_for_each_image(): void
    {
        $designer = Designer::factory()->create();
        $project = $this->projectWithCover(Project::factory()->for($designer)->create());
        $project->addMedia(UploadedFile::fake()->image('hall.jpg', 1200, 800))->toMediaCollection('gallery');
        [$cover, $hall] = $project->refresh()->images()->all();
        $this->actingAs(User::factory()->designer($designer)->create());

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['image_descriptions' => [
                $cover->uuid => ['en' => 'The street side.', 'id' => null],
                $hall->uuid => ['en' => 'The hall.', 'id' => 'Aula.'],
            ]])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNoRedirect();

        $this->assertSame(['en' => 'The street side.'], $cover->refresh()->getCustomProperty('description'));
        $this->assertSame(['en' => 'The hall.', 'id' => 'Aula.'], $hall->refresh()->getCustomProperty('description'));
        $this->assertSame(1200, $hall->getCustomProperty('width'));
    }

    public function test_designer_gets_404_on_a_work_they_are_not_credited_on(): void
    {
        $project = Project::factory()->for(Designer::factory())->create();
        $this->actingAs(User::factory()->designer()->create());

        $response = $this->get(route('filament.admin.resources.projects.edit', $project));

        $response->assertNotFound();
    }

    /**
     * The edit form requires a cover image.
     */
    private function projectWithCover(Project $project): Project
    {
        Storage::fake('public');
        $project->addMedia(UploadedFile::fake()->image('cover.jpg', 800, 1000))->toMediaCollection('cover');

        return $project;
    }
}
