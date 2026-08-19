<?php

namespace App\Livewire\Clientes;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Modal Livewire (hijo de `App\Livewire\Clientes\Index`) para crear/editar
 * un cliente. Se monta con `clientId` (null = crear, int = editar) y se
 * remonta con un `wire:key` fresco cada vez que el padre lo abre (ver
 * `Index::$formNonce`), así que su estado de formulario nunca se arrastra
 * entre aperturas.
 *
 * ⚠️ Footgun de Fase 1 (ver brief Fase 4a): NUNCA escribir `Client::$status`
 * directamente al guardar el estado manual elegido en el dropdown — siempre
 * pasar por `Client::setManualStatus()`, que sincroniza `manual_status` y
 * decide `status` respetando la deuda actual del cliente.
 */
class ClienteModal extends Component
{
    use WithFileUploads;

    /**
     * Lista curada de países para el dropdown (en español). Si el cliente
     * editado ya tenía un país fuera de esta lista (p. ej. datos demo
     * sembrados en inglés por Faker en Fase 1), se agrega como opción extra
     * en `countryOptions()` para no perderlo/sobreescribirlo en silencio al
     * guardar sin tocar el campo.
     *
     * @var array<int, string>
     */
    private const COUNTRIES = [
        'Argentina', 'Bolivia', 'Brasil', 'Canadá', 'Chile', 'Colombia',
        'Costa Rica', 'Cuba', 'Ecuador', 'El Salvador', 'España',
        'Estados Unidos', 'Francia', 'Alemania', 'Guatemala', 'Honduras',
        'Italia', 'Japón', 'México', 'Nicaragua', 'Panamá', 'Paraguay',
        'Perú', 'Portugal', 'Puerto Rico', 'Reino Unido',
        'República Dominicana', 'Uruguay', 'Venezuela', 'Otro',
    ];

    public ?int $clientId = null;

    public string $name = '';

    public string $identificationNumber = '';

    public string $email = '';

    public string $phone = '';

    public string $country = '';

    /**
     * Dirección/ciudad del cliente — brief: "tampoco debe pedirme dirección
     * y ciudad al crear nueva factura... tomar el dato desde el registro
     * del cliente". Viven aquí para que FacturaModal tenga de dónde
     * tomarlas; opcionales, igual que el resto de campos de este form.
     */
    public string $address = '';

    public string $city = '';

    /**
     * Sentinel del <select> de país que revela el input de texto libre — ver
     * blade. Nunca se persiste tal cual: `guardar()` lo resuelve al nombre
     * escrito en `countryNuevoNombre` antes de validar.
     */
    public const COUNTRY_NUEVO = '__nuevo__';

    /**
     * Texto libre para un país que no está en la lista curada — solo se usa
     * cuando `country === self::COUNTRY_NUEVO`.
     */
    public string $countryNuevoNombre = '';

    public string $type = 'otro';

    /**
     * Estado manual elegido en el modal (activo/inactivo). "Con deuda" NO es
     * seleccionable manualmente: lo fuerza el sistema (ver
     * `Client::recalculateStatus()`), por eso no aparece como opción aquí.
     */
    public string $estado = 'activo';

    public bool $isVip = false;

    /**
     * Cliente que vuelve después de cierto tiempo (brief: "crear un filtro
     * de clientes recurrentes... agregar la opción de recurrentes en la
     * creación de nuevo cliente, también en editar cliente"). Es una
     * marca manual (no calculada), igual que `isVip`.
     */
    public bool $isRecurrente = false;

    /**
     * Cliente clasificado como moroso (brief: "agregar la opción de poner
     * como moroso" en el lápiz de editar cliente) — marca manual
     * independiente de `status` (que sigue siendo 100% automático, ver
     * footgun en el docblock de la clase): un cliente "con_deuda" se vuelve
     * "moroso" solo cuando un admin lo marca a mano, la deuda no lo marca
     * sola. Mismo patrón que `isVip`/`isRecurrente`, y misma columna
     * `Client::is_moroso` que ya usa la acción masiva "Marcar como moroso"
     * del listado (`App\Livewire\Clientes\Index`) — este toggle es la
     * segunda forma de llegar al mismo dato, por cliente individual.
     */
    public bool $isMoroso = false;

    public string $notes = '';

    /**
     * Foto de perfil nueva (opcional) — se sube al guardar. `existingPhotoPath`
     * es la que YA tiene el cliente (si edita y no sube una nueva, se
     * conserva tal cual).
     */
    public $photo = null;

    public ?string $existingPhotoPath = null;

    /**
     * Se marca en `quitarFoto()` — distingue "el usuario quitó la foto
     * existente" de "este cliente nunca tuvo foto", que de otro modo se ven
     * igual (`existingPhotoPath === null`) y causarían un intento de borrar
     * un path nulo en `guardar()`.
     */
    public bool $fotoEliminada = false;

    /**
     * Filas dinámicas de contactos del proyecto (brief: "debe haber una
     * opción para agregar más de uno") — mismo patrón que
     * `FacturaModal::$items`.
     *
     * @var array<int, array{id: int|null, name: string, email: string, phone: string}>
     */
    public array $contacts = [];

    public function mount(?int $clientId = null): void
    {
        $this->clientId = $clientId;
        $this->contacts = [$this->contactoVacio()];

        if ($clientId === null) {
            return;
        }

        $client = Client::findOrFail($clientId);

        $this->name = (string) $client->name;
        $this->identificationNumber = (string) $client->identification_number;
        $this->email = (string) $client->email;
        $this->phone = $client->phone;
        $this->country = $client->country;
        $this->address = (string) $client->address;
        $this->city = (string) $client->city;
        $this->type = $client->type;
        // El select siempre parte del último valor MANUAL, no del `status`
        // visible (que puede estar forzado a con_deuda por el sistema).
        $this->estado = $client->manual_status;
        $this->isVip = $client->is_vip;
        $this->isRecurrente = $client->is_recurrente;
        $this->isMoroso = $client->is_moroso;
        $this->notes = (string) $client->notes;
        $this->existingPhotoPath = $client->photo_path;

        $existentes = $client->contacts()->orderBy('id')->get();
        if ($existentes->isNotEmpty()) {
            $this->contacts = $existentes->map(fn (ClientContact $contact) => [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => (string) $contact->email,
                'phone' => (string) $contact->phone,
            ])->all();
        }
    }

    /**
     * @return array{id: int|null, name: string, email: string, phone: string}
     */
    private function contactoVacio(): array
    {
        return ['id' => null, 'name' => '', 'email' => '', 'phone' => ''];
    }

    public function agregarContacto(): void
    {
        $this->contacts[] = $this->contactoVacio();
    }

    public function quitarContacto(int $index): void
    {
        if (count($this->contacts) <= 1) {
            return;
        }

        unset($this->contacts[$index]);
        $this->contacts = array_values($this->contacts);
    }

    public function quitarFoto(): void
    {
        $this->photo = null;
        $this->existingPhotoPath = null;
        $this->fotoEliminada = true;
    }

    /**
     * @return array<int, string>
     */
    public function countryOptions(): array
    {
        if ($this->country !== '' && ! in_array($this->country, self::COUNTRIES, true)) {
            return [$this->country, ...self::COUNTRIES];
        }

        return self::COUNTRIES;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            // name/email dejan de ser obligatorios (brief: "no debería ser
            // obligatorio... que sea posible registrar sin esos datos") —
            // `Rule::unique(...)->ignore()` con `nullable` no valida la
            // unicidad de un valor vacío (Laravel omite `unique` cuando el
            // campo está en blanco y no lleva `sometimes`/`filled`).
            'name' => ['nullable', 'string', 'max:255'],
            'identificationNumber' => ['nullable', 'string', 'max:100'],
            'email' => [
                'nullable', 'email', 'max:255',
                Rule::unique('clients', 'email')->ignore($this->clientId),
            ],
            'phone' => ['required', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['corporativo', 'particular', 'otro'])],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
            'isVip' => ['boolean'],
            'isRecurrente' => ['boolean'],
            'isMoroso' => ['boolean'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'contacts' => ['nullable', 'array'],
            'contacts.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe un cliente con este correo electrónico.',
            'phone.required' => 'El teléfono es obligatorio.',
            'country.required' => 'Selecciona un país.',
            'type.required' => 'Selecciona el tipo de cliente.',
            'estado.required' => 'Selecciona el estado del cliente.',
            'photo.image' => 'La foto debe ser una imagen.',
            'photo.max' => 'La foto no puede pesar más de 2MB.',
            'contacts.*.email.email' => 'Ingresa un correo electrónico válido para el contacto.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'country' => 'país',
            'type' => 'tipo de cliente',
            'estado' => 'estado',
        ];
    }

    public function guardar(): void
    {
        // Resuelve el sentinel "+ Agregar nuevo país" al nombre escrito
        // ANTES de validar, para que las reglas de abajo (required/max)
        // apliquen sobre el valor real que se va a guardar, no sobre el
        // sentinel.
        if ($this->country === self::COUNTRY_NUEVO) {
            $this->country = trim($this->countryNuevoNombre);
        }

        $this->validate();

        $wasCreated = $this->clientId === null;
        $client = $wasCreated ? new Client() : Client::findOrFail($this->clientId);

        $photoPath = $this->existingPhotoPath;

        if ($this->photo) {
            if ($client->photo_path) {
                Storage::disk('public')->delete($client->photo_path);
            }

            $photoPath = $this->photo->store('client-photos', 'public');
        } elseif ($this->fotoEliminada && $client->photo_path) {
            // El usuario quitó la foto existente sin subir una nueva (ver
            // quitarFoto()) — se borra el archivo viejo del disco.
            Storage::disk('public')->delete($client->photo_path);
            $photoPath = null;
        }

        $client->fill([
            'name' => $this->name !== '' ? $this->name : null,
            'identification_number' => $this->identificationNumber !== '' ? $this->identificationNumber : null,
            'email' => $this->email !== '' ? $this->email : null,
            'phone' => $this->phone,
            'country' => $this->country,
            'address' => $this->address !== '' ? $this->address : null,
            'city' => $this->city !== '' ? $this->city : null,
            'type' => $this->type,
            'is_vip' => $this->isVip,
            'is_recurrente' => $this->isRecurrente,
            'is_moroso' => $this->isMoroso,
            'photo_path' => $photoPath,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        // Ver footgun en el docblock de la clase: jamás asignar
        // `$client->status` a mano aquí.
        $client->setManualStatus($this->estado);

        $client->save();

        // Reemplaza los contactos existentes por los del formulario — mismo
        // criterio simple que FacturaModal con sus items (más a salvo de
        // desincronización que diffear altas/bajas fila por fila).
        $client->contacts()->delete();
        foreach ($this->contacts as $contacto) {
            if (trim($contacto['name']) === '') {
                continue;
            }

            $client->contacts()->create([
                'name' => $contacto['name'],
                'email' => $contacto['email'] !== '' ? $contacto['email'] : null,
                'phone' => $contacto['phone'] !== '' ? $contacto['phone'] : null,
            ]);
        }

        $this->dispatch('cliente-guardado', clientId: $client->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-cliente');
    }

    /**
     * Últimos 3 proyectos (pedidos) del cliente, más reciente primero — solo
     * tiene sentido al editar (`$clientId` ya existe); al crear, el cliente
     * todavía no tiene ningún proyecto.
     *
     * @return Collection<int, Project>
     */
    public function ultimosProyectos(): Collection
    {
        if ($this->clientId === null) {
            return collect();
        }

        return Project::where('client_id', $this->clientId)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->take(3)
            ->get();
    }

    public function render()
    {
        return view('livewire.clientes.cliente-modal', [
            'countries' => $this->countryOptions(),
            'ultimosProyectos' => $this->ultimosProyectos(),
        ]);
    }
}
