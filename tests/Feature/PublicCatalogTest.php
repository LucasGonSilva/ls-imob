<?php

namespace Tests\Feature;

use App\Enums\PropertyAvailability;
use App\Enums\PropertyCategory;
use App\Models\Lead;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalog_lists_only_published_available_properties(): void
    {
        $listed = $this->publish([
            'title' => 'Casa publicada',
            'slug' => 'casa-publicada',
            'city' => 'Campinas',
            'neighborhood' => 'Centro',
            'sale_price' => 480000,
        ]);
        $this->publish([
            'title' => 'Terreno em Paulínia',
            'slug' => 'terreno-paulinia',
            'code' => 'TR-9',
            'category' => PropertyCategory::Land,
            'city' => 'Paulínia',
            'neighborhood' => 'Rural',
            'sale_price' => 900000,
            'published_at' => now()->subDay(),
            'details' => ['total_area' => 1000],
        ]);
        Property::factory()->create(['title' => 'Rascunho oculto', 'slug' => 'rascunho-oculto']);
        $this->publish([
            'title' => 'Casa vendida',
            'slug' => 'casa-vendida',
            'availability' => PropertyAvailability::Sold,
        ]);

        $this->get('/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog')
                ->has('properties.data', 2)
                ->where('properties.data.0.title', 'Casa publicada'));

        $this->get('/imoveis?q=Centro')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('properties.data', 1)
                ->where('properties.data.0.slug', $listed->slug));

        $this->get('/imoveis?'.http_build_query([
            'city' => 'Paulínia',
            'category' => 'terreno',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('properties.data', 1)
                ->where('properties.data.0.slug', 'terreno-paulinia'));

        $this->get('/imoveis?price_min=400000&price_max=500000')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('properties.data', 1)
                ->where('properties.data.0.slug', 'casa-publicada'));

        $this->get('/imoveis?price_min=600000&price_max=100000')
            ->assertSessionHasErrors(['price_min' => 'O valor mínimo não pode ser maior que o máximo.']);
    }

    public function test_a_sold_property_keeps_its_page_and_a_draft_does_not(): void
    {
        $sold = $this->publish([
            'title' => 'Casa vendida',
            'slug' => 'casa-vendida',
            'availability' => PropertyAvailability::Sold,
        ]);
        $draft = Property::factory()->create(['slug' => 'rascunho-oculto']);

        $this->get('/imoveis/casa-vendida')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Property')
                ->where('property.isAvailable', false)
                ->where('property.title', $sold->title));

        $this->get('/imoveis/'.$draft->slug)->assertNotFound();
    }

    public function test_the_home_shows_published_properties(): void
    {
        $this->publish([
            'title' => 'Casa em destaque',
            'slug' => 'casa-em-destaque',
            'is_featured' => true,
        ]);
        Property::factory()->create(['title' => 'Casa que não pode vazar']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('heading', 'Destaques')
                ->has('properties', 1)
                ->where('properties.0.title', 'Casa em destaque'))
            ->assertDontSee('Casa que não pode vazar');
    }

    public function test_interest_messages_are_stored_for_a_published_property(): void
    {
        $property = $this->publish(['slug' => 'casa-publicada']);

        $this->post('/interesse', [
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'email' => 'ana@example.com',
            'message' => 'Quero visitar.',
            'property_id' => $property->id,
        ])->assertRedirect()->assertSessionHas('success', 'Recebemos sua mensagem. Sidney retorna o contato.');

        $this->assertDatabaseHas('leads', [
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'property_id' => $property->id,
            'origin' => 'site',
        ]);
    }

    public function test_interest_requires_a_name_and_a_published_property(): void
    {
        $draft = Property::factory()->create();

        $this->post('/interesse', ['phone' => '11988887777'])
            ->assertSessionHasErrors(['name' => 'Informe seu nome.']);

        $this->post('/interesse', [
            'name' => 'Ana Souza',
            'phone' => '11988887777',
            'property_id' => $draft->id,
        ])->assertSessionHasErrors(['property_id' => 'Esse imóvel não está publicado.']);

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_the_honeypot_does_not_store_a_lead(): void
    {
        $property = $this->publish();

        $this->post('/interesse', [
            'name' => 'Robô',
            'phone' => '11988887777',
            'property_id' => $property->id,
            'hp_field' => 'empresa',
        ])->assertRedirect()->assertSessionHas('success', 'Recebemos sua mensagem. Sidney retorna o contato.');

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_interest_is_throttled_after_six_attempts(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post('/interesse', [
                'name' => 'Ana Souza',
                'phone' => '11988887777',
            ])->assertRedirect();
        }

        $this->post('/interesse', [
            'name' => 'Ana Souza',
            'phone' => '11988887777',
        ])->assertTooManyRequests();
    }

    public function test_sitemap_and_robots_expose_only_the_public_site(): void
    {
        $this->publish(['slug' => 'casa-publicada']);
        $this->publish([
            'slug' => 'casa-vendida',
            'availability' => PropertyAvailability::Sold,
        ]);
        Property::factory()->create(['slug' => 'rascunho-oculto']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('casa-publicada', false)
            ->assertSee('casa-vendida', false)
            ->assertDontSee('rascunho-oculto', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Allow: /', false)
            ->assertSee('Disallow: /painel', false)
            ->assertSee('Disallow: /login', false)
            ->assertSee('/sitemap.xml', false);
    }

    public function test_the_city_list_refreshes_when_a_listing_changes(): void
    {
        $this->get('/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('cities', []));

        $property = $this->publish(['city' => 'Indaiatuba']);

        $this->get('/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('cities', ['Indaiatuba']));

        $property->update(['is_published' => false]);

        $this->get('/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('cities', []));
    }

    public function test_whatsapp_link_is_built_only_when_configured(): void
    {
        $this->publish(['slug' => 'casa-publicada', 'code' => 'CS-88', 'title' => 'Casa publicada']);

        $this->get('/imoveis/casa-publicada')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('property.whatsappUrl', null));

        config(['site.whatsapp' => '11999998888']);

        $this->get('/imoveis/casa-publicada')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('property.whatsappUrl', fn (string $url): bool => str_contains($url, 'https://wa.me/5511999998888?text=')
                    && str_contains(urldecode($url), 'CS-88')
                    && str_contains(urldecode($url), '/imoveis/casa-publicada')));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function publish(array $overrides = []): Property
    {
        return Property::factory()->create(array_merge([
            'is_published' => true,
            'published_at' => now(),
            'availability' => PropertyAvailability::Available,
        ], $overrides));
    }
}
