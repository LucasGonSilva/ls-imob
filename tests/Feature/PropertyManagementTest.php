<?php

namespace Tests\Feature;

use App\Enums\PropertyCategory;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropertyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_the_property_list(): void
    {
        $this->get('/painel/imoveis')->assertRedirect(route('login'));
        $this->post('/painel/imoveis', $this->house())->assertRedirect(route('login'));
    }

    public function test_broker_and_admin_can_manage_properties(): void
    {
        $property = Property::factory()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->create()] as $user) {
            $this->assertTrue($user->can('viewAny', Property::class));
            $this->assertTrue($user->can('view', $property));
            $this->assertTrue($user->can('create', Property::class));
            $this->assertTrue($user->can('update', $property));
            $this->assertTrue($user->can('delete', $property));
        }
    }

    public function test_broker_can_register_a_house_with_photo_and_features(): void
    {
        Storage::fake('public');
        $broker = User::factory()->create();

        $response = $this->actingAs($broker)->post('/painel/imoveis', $this->house([
            'images' => [UploadedFile::fake()->image('frente.jpg')],
        ]));

        $property = Property::query()->where('code', 'CS-104')->firstOrFail();

        $response->assertRedirect(route('panel.properties.show', $property));
        $this->assertSame(PropertyCategory::House, $property->category);
        $this->assertSame(3, $property->details['bedrooms']);
        $this->assertFalse($property->is_published);
        $this->assertEqualsCanonicalizing(['Quintal', 'Piscina'], $property->features()->pluck('name')->all());

        $image = $property->images()->firstOrFail();
        $this->assertTrue($image->is_cover);
        $this->assertStringEndsWith('.jpg', $image->path);
        $this->assertStringStartsWith("\xFF\xD8\xFF", Storage::disk('public')->get($image->path));
    }

    public function test_empty_property_form_reports_the_required_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/painel/imoveis', [])
            ->assertSessionHasErrors([
                'code' => 'Informe o código do imóvel.',
                'title' => 'Informe o título.',
                'description' => 'Informe a descrição.',
                'category' => 'Selecione a categoria.',
                'purpose' => 'Selecione a finalidade.',
                'address' => 'Informe o endereço.',
                'neighborhood' => 'Informe o bairro ou a região.',
                'city' => 'Informe a cidade.',
                'state' => 'Selecione o estado.',
            ]);
    }

    public function test_a_house_requires_bedrooms_and_a_sale_price(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house(['details' => ['bathrooms' => 1]]))
            ->assertSessionHasErrors(['details.bedrooms' => 'Informe a quantidade de quartos.']);

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house(['sale_price' => '']))
            ->assertSessionHasErrors(['sale_price' => 'Informe o valor de venda.']);
    }

    public function test_land_asks_for_area_and_rejects_bedrooms(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->land(['details' => []]))
            ->assertSessionHasErrors(['details.total_area' => 'Informe a área total.']);

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->land([
                'details' => ['total_area' => '450', 'bedrooms' => '2'],
            ]))
            ->assertSessionHasErrors(['details.bedrooms' => 'Este dado não se aplica à categoria escolhida.']);
    }

    public function test_a_small_farm_requires_total_area_without_bedrooms(): void
    {
        $payload = $this->house([
            'code' => 'ST-1',
            'category' => 'sitio',
            'details' => ['total_area' => '12000,5'],
        ]);
        unset($payload['details']['bedrooms'], $payload['details']['bathrooms']);

        $this->actingAs(User::factory()->create())
            ->post('/painel/imoveis', $payload)
            ->assertRedirect();

        $property = Property::query()->where('code', 'ST-1')->firstOrFail();

        $this->assertSame(PropertyCategory::SmallFarm, $property->category);
        $this->assertSame(12000.5, $property->details['total_area']);
        $this->assertArrayNotHasKey('bedrooms', $property->details);
    }

    public function test_rent_price_is_required_for_rent_and_sale_price_is_cleared(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house([
                'purpose' => 'aluguel',
                'sale_price' => '1000',
                'rent_price' => '',
            ]))
            ->assertSessionHasErrors(['rent_price' => 'Informe o valor de aluguel.']);

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house([
                'purpose' => 'aluguel',
                'sale_price' => '1000',
                'rent_price' => '2500,50',
            ]))
            ->assertRedirect();

        $property = Property::query()->where('code', 'CS-104')->firstOrFail();

        $this->assertNull($property->sale_price);
        $this->assertSame('2500.50', $property->rent_price);
    }

    public function test_a_property_code_cannot_be_reused(): void
    {
        Property::factory()->create(['code' => 'CS-104']);

        $this->actingAs(User::factory()->create())
            ->post('/painel/imoveis', $this->house())
            ->assertSessionHasErrors(['code' => 'Este código já está em uso.']);
    }

    public function test_a_property_can_be_published_and_unpublished(): void
    {
        $broker = User::factory()->create();
        $property = Property::factory()->create(['code' => 'CS-104']);

        $this->actingAs($broker)
            ->put(route('panel.properties.update', $property), $this->house([
                'is_published' => true,
                'is_featured' => true,
            ]))
            ->assertRedirect(route('panel.properties.show', $property));

        $property->refresh();
        $this->assertTrue($property->is_published);
        $this->assertTrue($property->is_featured);
        $this->assertNotNull($property->published_at);

        $this->actingAs($broker)
            ->put(route('panel.properties.update', $property), $this->house([
                'is_published' => false,
            ]))
            ->assertRedirect(route('panel.properties.show', $property));

        $property->refresh();
        $this->assertFalse($property->is_published);
        $this->assertNull($property->published_at);
    }

    public function test_gallery_order_and_cover_can_change(): void
    {
        Storage::fake('public');
        $broker = User::factory()->create();

        $this->actingAs($broker)->post('/painel/imoveis', $this->house([
            'images' => [
                UploadedFile::fake()->image('frente.jpg'),
                UploadedFile::fake()->image('fundo.jpg'),
            ],
        ]))->assertRedirect();

        $property = Property::query()->where('code', 'CS-104')->firstOrFail();
        $images = $property->images()->orderBy('id')->get();
        $this->assertTrue($images[0]->is_cover);

        $this->actingAs($broker)->put(route('panel.properties.update', $property), $this->house([
            'image_order' => [$images[1]->id, $images[0]->id],
            'cover_image_id' => $images[1]->id,
        ]))->assertRedirect();

        $images[0]->refresh();
        $images[1]->refresh();
        $this->assertFalse($images[0]->is_cover);
        $this->assertTrue($images[1]->is_cover);
        $this->assertSame(2, $images[0]->position);
        $this->assertSame(1, $images[1]->position);
    }

    public function test_removed_photo_is_deleted_and_invalid_file_is_rejected(): void
    {
        Storage::fake('public');
        $broker = User::factory()->create();

        $this->actingAs($broker)->post('/painel/imoveis', $this->house([
            'images' => [UploadedFile::fake()->image('frente.jpg')],
        ]));

        $property = Property::query()->where('code', 'CS-104')->firstOrFail();
        $image = $property->images()->firstOrFail();

        $this->actingAs($broker)->put(route('panel.properties.update', $property), $this->house([
            'remove_image_ids' => [$image->id],
        ]))->assertRedirect();

        $this->assertSame(0, $property->images()->count());
        Storage::disk('public')->assertMissing($image->path);

        $this->actingAs($broker)
            ->post('/painel/imoveis', $this->house([
                'code' => 'CS-200',
                'images' => [UploadedFile::fake()->create('foto.jpg', 20, 'text/plain')],
            ]))
            ->assertSessionHasErrors('images.0');
    }

    public function test_property_search_and_soft_delete(): void
    {
        $broker = User::factory()->create();
        $kept = Property::factory()->create(['title' => 'Casa do lago', 'code' => 'LG-1']);
        $removed = Property::factory()->create(['title' => 'Apartamento centro', 'code' => 'AP-9']);

        $this->actingAs($broker)
            ->get('/painel/imoveis?q=lago')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Properties/Index')
                ->has('properties.data', 1)
                ->where('properties.data.0.code', 'LG-1'));

        $this->actingAs($broker)
            ->delete(route('panel.properties.destroy', $removed))
            ->assertRedirect(route('panel.properties.index'));

        $this->assertSoftDeleted($removed);
        $this->actingAs($broker)
            ->get(route('panel.properties.show', $removed))
            ->assertNotFound();
        $this->actingAs($broker)
            ->get('/painel/imoveis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('properties.data', 1)
                ->where('properties.data.0.id', $kept->id));
    }

    public function test_the_public_home_does_not_expose_properties(): void
    {
        Property::factory()->create(['title' => 'Casa que não pode vazar']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Casa que não pode vazar');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function house(array $overrides = []): array
    {
        return array_replace($this->base(), [
            'code' => 'CS-104',
            'category' => 'casa',
            'details' => [
                'bedrooms' => 3,
                'bathrooms' => 2,
            ],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function land(array $overrides = []): array
    {
        return array_replace($this->base(), [
            'code' => 'TR-10',
            'category' => 'terreno',
            'details' => [
                'total_area' => '450',
            ],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function base(): array
    {
        return [
            'title' => 'Imóvel de teste',
            'description' => 'Descrição do imóvel de teste.',
            'purpose' => 'venda',
            'availability' => 'disponivel',
            'sale_price' => '450000',
            'address' => 'Rua das Acácias, 120',
            'neighborhood' => 'Centro',
            'city' => 'Campinas',
            'state' => 'SP',
            'features' => ['Quintal'],
            'new_features' => 'Piscina',
        ];
    }
}
