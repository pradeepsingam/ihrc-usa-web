<?php

namespace Tests\Feature;

use App\Models\FormDefinition;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContentRouteTest extends TestCase
{
    use RefreshDatabase;

    private string $frontend;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->frontend = Storage::disk('public')->path('frontend');
        mkdir($this->frontend, 0755, true);
        file_put_contents($this->frontend.'/index.html', '<html><div id="root"></div></html>');
        $this->app->usePublicPath($this->frontend);
    }

    public function test_new_published_admin_page_opens_directly_before_a_static_build_exists(): void
    {
        $page = Page::create(['slug' => 'Award-Nomination-Form', 'title' => 'Award Nomination Form', 'sections' => [], 'form_slug' => 'award-nomination', 'is_published' => true]);
        $response = $this->get('/Award-Nomination-Form')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->assertSame($this->frontend.'/index.html', $response->baseResponse->getFile()->getPathname());
        $this->get('/Award-Nomination-Form/')->assertOk();
        $page->update(['is_published' => false]);
        $this->get('/Award-Nomination-Form')->assertNotFound();
        $this->get('/nonexistent-page')->assertNotFound();
    }

    public function test_form_links_open_before_building_and_use_the_rendered_page_when_available(): void
    {
        $form = FormDefinition::create(['slug' => 'new-award-form', 'name' => 'New award form', 'title' => 'Award nomination', 'sections' => [], 'is_published' => true]);
        $response = $this->get('/forms/new-award-form')->assertOk();
        $this->assertSame($this->frontend.'/index.html', $response->baseResponse->getFile()->getPathname());
        mkdir($this->frontend.'/forms/new-award-form', 0755, true);
        file_put_contents($this->frontend.'/forms/new-award-form/index.html', '<h1>Award nomination</h1>');
        $response = $this->get('/forms/new-award-form/')->assertOk();
        $this->assertSame($this->frontend.'/forms/new-award-form/index.html', $response->baseResponse->getFile()->getPathname());
        $form->update(['is_published' => false]);
        $this->get('/forms/new-award-form')->assertNotFound();
        $this->get('/forms/missing')->assertNotFound();
        $this->get('/forms/new-award-form/extra')->assertNotFound();
    }
}
