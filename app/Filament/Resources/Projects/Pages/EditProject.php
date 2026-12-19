<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    /**
     * The submitted description of each image, keyed by media UUID.
     *
     * @var array<string, array<string, ?string>>
     */
    protected array $imageDescriptions = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['image_descriptions'] = $this->project()->images()
            ->mapWithKeys(fn (Media $image): array => [$image->uuid => $image->getCustomProperty('description', [])])
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->imageDescriptions = Arr::pull($data, 'image_descriptions') ?? [];

        return $data;
    }

    protected function afterSave(): void
    {
        $this->project()->load('media')->images()
            ->filter(fn (Media $image): bool => array_key_exists($image->uuid, $this->imageDescriptions))
            ->each(fn (Media $image) => $image
                ->setCustomProperty('description', array_filter($this->imageDescriptions[$image->uuid], filled(...)))
                ->save());
    }

    /**
     * Newly uploaded images get their description fields once the page reloads.
     */
    protected function getRedirectUrl(): ?string
    {
        $hasNewImages = $this->project()->images()
            ->contains(fn (Media $image): bool => ! array_key_exists($image->uuid, $this->imageDescriptions));

        return $hasNewImages ? static::getResource()::getUrl('edit', ['record' => $this->project()]) : null;
    }

    private function project(): Project
    {
        /** @var Project $project */
        $project = $this->getRecord();

        return $project;
    }
}
