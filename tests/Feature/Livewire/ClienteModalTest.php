<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Clientes\ClienteModal;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ClienteModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_client_with_all_fields_and_dispatches_the_saved_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Estudio Paisajismo')
            ->set('email', 'contacto@estudio.com')
            ->set('phone', '555-0100')
            ->set('country', 'México')
            ->set('type', 'corporativo')
            ->set('estado', 'activo')
            ->set('isVip', true)
            ->set('notes', 'Cliente referido por Nova Labs.')
            ->call('guardar')
            ->assertDispatched('cliente-guardado', wasCreated: true);

        $client = Client::where('email', 'contacto@estudio.com')->firstOrFail();

        $this->assertSame('Estudio Paisajismo', $client->name);
        $this->assertSame('555-0100', $client->phone);
        $this->assertSame('México', $client->country);
        $this->assertSame('corporativo', $client->type);
        $this->assertSame('activo', $client->status);
        $this->assertSame('activo', $client->manual_status);
        $this->assertTrue($client->is_vip);
        $this->assertSame('Cliente referido por Nova Labs.', $client->notes);
    }

    public function test_it_requires_the_mandatory_fields(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', '')
            ->set('email', '')
            ->set('phone', '')
            ->set('country', '')
            ->call('guardar')
            ->assertHasErrors(['phone', 'country']);
    }

    public function test_it_can_be_saved_without_name_or_email(): void
    {
        // Brief: "no debería ser obligatorio... que sea posible registrar
        // sin esos datos".
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', '')
            ->set('email', '')
            ->set('phone', '555-0000')
            ->set('country', 'México')
            ->call('guardar')
            ->assertHasNoErrors();

        $client = Client::where('phone', '555-0000')->firstOrFail();
        $this->assertNull($client->name);
        $this->assertNull($client->email);
    }

    public function test_it_saves_the_identification_number(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('phone', '555-1111')
            ->set('country', 'México')
            ->set('identificationNumber', 'RFC-12345')
            ->call('guardar');

        $this->assertSame('RFC-12345', Client::where('phone', '555-1111')->firstOrFail()->identification_number);
    }

    public function test_it_saves_is_recurrente(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('phone', '555')
            ->set('country', 'México')
            ->set('isRecurrente', true)
            ->call('guardar');

        $this->assertTrue(Client::where('phone', '555')->firstOrFail()->is_recurrente);
    }

    public function test_it_saves_is_moroso(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('phone', '555')
            ->set('country', 'México')
            ->set('isMoroso', true)
            ->call('guardar');

        $this->assertTrue(Client::where('phone', '555')->firstOrFail()->is_moroso);
    }

    public function test_editar_precarga_el_estado_moroso_del_cliente(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['is_moroso' => true]);

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->assertSet('isMoroso', true);
    }

    public function test_it_uploads_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('cliente.jpg');

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('phone', '555')
            ->set('country', 'México')
            ->set('photo', $file)
            ->call('guardar');

        $client = Client::where('phone', '555')->firstOrFail();
        $this->assertNotNull($client->photo_path);
        Storage::disk('public')->assertExists($client->photo_path);
    }

    public function test_it_saves_multiple_contacts(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('phone', '555')
            ->set('country', 'México')
            ->set('contacts.0.name', 'Ana Contacto')
            ->set('contacts.0.email', 'ana@contacto.com')
            ->call('agregarContacto')
            ->set('contacts.1.name', 'Beto Contacto')
            ->call('guardar');

        $client = Client::where('phone', '555')->firstOrFail();
        $this->assertCount(2, $client->contacts);
        $this->assertSame('Ana Contacto', $client->contacts()->orderBy('id')->first()->name);
    }

    public function test_editing_prefills_existing_contacts(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        ClientContact::factory()->create(['client_id' => $client->id, 'name' => 'Contacto Existente']);

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->assertSet('contacts.0.name', 'Contacto Existente');
    }

    public function test_it_rejects_a_duplicate_email_on_create(): void
    {
        $user = User::factory()->create();
        Client::factory()->create(['email' => 'duplicado@example.com']);

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Otro Cliente')
            ->set('email', 'duplicado@example.com')
            ->set('phone', '123')
            ->set('country', 'España')
            ->call('guardar')
            ->assertHasErrors(['email']);
    }

    public function test_editing_prefills_the_form_from_the_manual_status_not_the_forced_status(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'status' => 'con_deuda',
            'manual_status' => 'activo',
        ]);

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->assertSet('name', $client->name)
            ->assertSet('estado', 'activo');
    }

    public function test_editing_a_client_without_debt_syncs_status_and_manual_status_to_the_chosen_value(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->set('estado', 'inactivo')
            ->call('guardar')
            ->assertDispatched('cliente-guardado', wasCreated: false);

        $fresh = $client->fresh();
        $this->assertSame('inactivo', $fresh->status);
        $this->assertSame('inactivo', $fresh->manual_status);
    }

    public function test_editing_a_client_with_active_debt_keeps_status_con_deuda_but_still_saves_the_manual_choice(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);
        Invoice::factory()->pendiente()->create(['client_id' => $client->id]);
        $this->assertSame('con_deuda', $client->fresh()->status);

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->set('estado', 'inactivo')
            ->call('guardar');

        $fresh = $client->fresh();
        // La deuda manda: el status visible sigue con_deuda...
        $this->assertSame('con_deuda', $fresh->status);
        // ...pero manual_status quedó guardado con la nueva elección, lista
        // para cuando la deuda se resuelva (footgun de Fase 1).
        $this->assertSame('inactivo', $fresh->manual_status);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-cliente');
    }

    public function test_selecting_agregar_nuevo_pais_saves_the_typed_country_name(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Cliente País Nuevo')
            ->set('email', 'pais-nuevo@example.com')
            ->set('phone', '555-3333')
            ->set('country', ClienteModal::COUNTRY_NUEVO)
            ->set('countryNuevoNombre', 'Andorra')
            ->set('type', 'particular')
            ->call('guardar')
            ->assertDispatched('cliente-guardado', wasCreated: true);

        $client = Client::where('email', 'pais-nuevo@example.com')->firstOrFail();
        $this->assertSame('Andorra', $client->country);
    }

    public function test_agregar_nuevo_pais_requires_a_name(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Cliente Sin País')
            ->set('email', 'sin-pais@example.com')
            ->set('phone', '555-4444')
            ->set('country', ClienteModal::COUNTRY_NUEVO)
            ->set('countryNuevoNombre', '')
            ->set('type', 'particular')
            ->call('guardar')
            ->assertHasErrors(['country']);
    }

    public function test_estado_field_is_not_shown_when_creating_a_client(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->assertDontSee('Estado del cliente');
    }

    public function test_estado_field_is_shown_when_editing_a_client(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->assertSee('Estado del cliente');
    }

    public function test_a_new_client_defaults_to_activo_without_showing_the_field(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Cliente Default')
            ->set('email', 'default@example.com')
            ->set('phone', '555-5555')
            ->set('country', 'México')
            ->set('type', 'particular')
            ->call('guardar')
            ->assertDispatched('cliente-guardado', wasCreated: true);

        $client = Client::where('email', 'default@example.com')->firstOrFail();
        $this->assertSame('activo', $client->manual_status);
    }

    public function test_shows_only_the_latest_3_projects_of_the_client_ordered_by_order_date(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        $viejo = Project::factory()->create(['client_id' => $client->id, 'name' => 'Proyecto Viejo', 'order_date' => now()->subMonths(4)]);
        $medio = Project::factory()->create(['client_id' => $client->id, 'name' => 'Proyecto Medio', 'order_date' => now()->subMonths(2)]);
        $reciente = Project::factory()->create(['client_id' => $client->id, 'name' => 'Proyecto Reciente', 'order_date' => now()->subDays(3)]);
        $masViejoAun = Project::factory()->create(['client_id' => $client->id, 'name' => 'Proyecto Más Viejo', 'order_date' => now()->subMonths(6)]);

        Livewire::actingAs($user)
            ->test(ClienteModal::class, ['clientId' => $client->id])
            ->assertViewHas('ultimosProyectos', function ($proyectos) use ($viejo, $medio, $reciente, $masViejoAun) {
                $ids = $proyectos->pluck('id')->all();

                return $proyectos->count() === 3
                    && $ids === [$reciente->id, $medio->id, $viejo->id]
                    && ! in_array($masViejoAun->id, $ids, true);
            });
    }

    public function test_no_history_section_data_when_creating_a_new_client(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->assertViewHas('ultimosProyectos', fn ($proyectos) => $proyectos->isEmpty());
    }
}
