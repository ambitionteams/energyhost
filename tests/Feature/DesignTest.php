<?php

namespace Tests\Feature;

use App\Http\Controllers\SeoController;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The EnergyHost design is locked (owner): the colours and layout come from the uploaded design in design/original.
 * Pages may get new content, never a new look.
 */
class DesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_stylesheet_and_images_are_the_original_design_files(): void
    {
        $this->assertFileEquals(base_path('design/original/assets/css/style.css'), public_path('assets/css/style.css'));
        foreach (File::files(base_path('design/original/assets/img')) as $img) {
            $this->assertFileEquals($img->getPathname(), public_path('assets/img/'.$img->getFilename()), $img->getFilename());
        }
    }

    public function test_extra_css_only_adds_classes_and_keeps_the_palette(): void
    {
        $css = File::get(resource_path('css/energyhost.css'));
        // The extra stylesheet never redefines the design tokens.
        $this->assertDoesNotMatchRegularExpression('/^\s*--(lime|forest|ink|mint|lavender|orange)\s*:/m', $css);
        $this->assertStringNotContainsString('@import "tailwindcss"', $css);
    }

    public function test_every_public_page_uses_the_energyhost_layout(): void
    {
        $this->seed(PricingSeeder::class);
        foreach (SeoController::publicRoutes() as $name) {
            $html = $this->get(route($name))->assertOk()->getContent();
            $this->assertStringContainsString(asset('assets/css/style.css'), $html, $name);
            $this->assertStringContainsString('<header class="site-header">', $html, $name);
            $this->assertStringContainsString('class="wrap footer-main"', $html, $name);
            $this->assertStringContainsString('data-currency-option', $html, $name);
        }
    }
}
