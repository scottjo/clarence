<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use App\Livewire\MembersArea;
use App\Models\Newsletter;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_a_docx_newsletter_that_members_can_download(): void
    {
        config(['media-library.disk_name' => 'public']);
        Storage::fake('public');
        view()->share('settings', Setting::factory()->create());

        $this->actingAs(User::factory()->create([
            'is_admin' => true,
            'roles' => [UserRole::SuperUser->value],
        ]));

        $file = UploadedFile::fake()->create(
            'newsletter.docx',
            100,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        Livewire::test(CreateNewsletter::class)
            ->fillForm([
                'title' => 'Word Newsletter',
                'type' => Newsletter::TYPE_NEWSLETTER,
                'issue_date' => '2026-04-01',
                'is_active' => true,
            ])
            ->set('data.newsletter_pdf', [$file])
            ->call('create')
            ->assertHasNoFormErrors();

        $newsletter = Newsletter::query()->sole();
        $media = $newsletter->getFirstMedia('newsletter_pdf');
        $this->assertNotNull($media);
        $this->assertSame('newsletter.docx', $media->file_name);
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());

        Livewire::actingAs(User::factory()->create())
            ->test(MembersArea::class)
            ->assertSee('Word Newsletter')
            ->assertSeeHtml('href="'.$media->getUrl().'"')
            ->assertSeeHtml('title="Download document"');
    }

    public function test_members_area_displays_newsletter_with_preview_placeholder(): void
    {
        config(['media-library.disk_name' => 'public']);
        Storage::fake('public');

        $newsletter = Newsletter::factory()->create([
            'title' => 'Test Newsletter',
            'issue_date' => '2026-04-01',
        ]);

        // Add a fake PDF
        $file = UploadedFile::fake()->create('newsletter.pdf', 100, 'application/pdf');
        $newsletter->addMedia($file)->toMediaCollection('newsletter_pdf');

        $settings = Setting::factory()->create();

        // Simulate middleware sharing
        config(['settings' => $settings]);
        view()->share('settings', $settings);

        Livewire::actingAs(User::factory()->create())
            ->test(MembersArea::class)
            ->assertSee('Test Newsletter')
            ->assertSee('April 2026')
            // Check for the presence of the blue background placeholder with newspaper icon
            ->assertSeeHtml('bg-blue-50 dark:bg-blue-900/20 rounded overflow-hidden shrink-0 border border-blue-100 dark:border-blue-800 flex items-center justify-center text-blue-600 dark:text-blue-400');
    }
}
