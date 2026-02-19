<?php

namespace Tests\Feature;

use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Jobs\NotifyGalleryWebhookJob;
use App\Models\Gallery;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);
    }

    public function test_can_create_gallery_and_attach_excel_file(): void
    {
        Livewire::test(CreateGallery::class)
            ->fillForm([
                'name' => 'Anillos de Oro',
                'excel_file' => UploadedFile::fake()->create(
                    'prices.xlsx',
                    64,
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $gallery = Gallery::query()->where('name', 'Anillos de Oro')->first();

        $this->assertNotNull($gallery);
        $this->assertNotNull($gallery->getExcelFile());
        $this->assertTrue(Str::endsWith((string) $gallery->getExcelFile()?->file_name, '.xlsx'));
    }

    public function test_can_edit_gallery_and_attach_multiple_images(): void
    {
        $gallery = Gallery::factory()->create();

        Livewire::test(EditGallery::class, ['record' => $gallery->id])
            ->fillForm([
                'name' => $gallery->name,
                'images' => [
                    UploadedFile::fake()->image('ring-front.jpg'),
                    UploadedFile::fake()->image('ring-side.jpg'),
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertCount(2, $gallery->fresh()->getImages());
    }

    public function test_name_is_required_when_creating_gallery(): void
    {
        Livewire::test(CreateGallery::class)
            ->fillForm([
                'name' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'required',
            ]);
    }

    public function test_send_to_n8n_action_dispatches_webhook_job(): void
    {
        Bus::fake([NotifyGalleryWebhookJob::class]);

        $gallery = Gallery::factory()->create();

        Livewire::test(ListGalleries::class)
            ->callAction(TestAction::make('send_to_n8n')->table($gallery))
            ->assertNotified();

        Bus::assertDispatched(NotifyGalleryWebhookJob::class, function (NotifyGalleryWebhookJob $job) use ($gallery): bool {
            return $job->gallery->is($gallery);
        });
    }

    public function test_notify_gallery_webhook_job_sends_expected_payload(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response([], 200),
        ]);

        $gallery = Gallery::factory()->create([
            'name' => 'Collares',
        ]);

        $gallery
            ->addMedia(UploadedFile::fake()->create(
                'prices.xlsx',
                64,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ))
            ->toMediaCollection('gallery_files');

        $gallery
            ->addMedia(UploadedFile::fake()->image('ring-front.jpg'))
            ->toMediaCollection('gallery_images');

        $gallery
            ->addMedia(UploadedFile::fake()->image('ring-side.jpg'))
            ->toMediaCollection('gallery_images');

        $job = new NotifyGalleryWebhookJob($gallery);
        $job->handle();

        Http::assertSent(function ($request) use ($gallery): bool {
            $images = $request['images'];

            return $request->url() === 'https://n8n.hwa-company.com/webhook/joyeria-sol/gallery'
                && $request['id'] === $gallery->id
                && $request['name'] === 'Collares'
                && $request['excel']['original_filename'] === 'prices.xlsx'
                && is_array($images)
                && count($images) === 2
                && $images[0]['original_filename'] === 'ring-front.jpg'
                && $images[1]['original_filename'] === 'ring-side.jpg';
        });
    }

    public function test_notify_gallery_webhook_job_has_retry_configuration(): void
    {
        $gallery = Gallery::factory()->create();

        $job = new NotifyGalleryWebhookJob($gallery);

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 60], $job->backoff);
    }

    public function test_notify_gallery_webhook_job_throws_on_http_failure(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response('Server Error', 500),
        ]);

        $gallery = Gallery::factory()->create();
        $job = new NotifyGalleryWebhookJob($gallery);

        $this->expectException(RequestException::class);

        $job->handle();
    }
}
