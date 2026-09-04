<?php

namespace App\Livewire\Cuentas;

use App\Models\Card;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Cuentas\Index`) para crear/editar una
 * cuenta. Se monta con `userId` (null = crear, int = editar) y se remonta
 * con un `wire:key` fresco cada vez que el padre lo abre (ver
 * `Index::$formNonce`), igual que `Clientes\ClienteModal`.
 *
 * La contraseña NUNCA se prellena al editar (el hash no se puede revertir a
 * texto plano) — el campo queda vacío y solo se actualiza si el admin
 * escribe una nueva.
 *
 * "Tarjetas asignadas" (brief: "elimina el campo de responsables [de la
 * tarjeta]... agrega esa opción al perfil del empleado/persona para no
 * perder la funcionalidad") — reemplaza el checklist de responsables que
 * antes vivía en `App\Livewire\Tablero\TarjetaModal`: ahora se asigna desde
 * ACÁ, sobre el perfil de la persona, no sobre la tarjeta. Solo tiene
 * sentido editando una cuenta ya existente (`$userId` no null) — un usuario
 * recién creado, mismo criterio que `ClienteModal::ultimosProyectos()`.
 */
class CuentaModal extends Component
{
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'user';

    public string $estado = 'activo';

    /** @var array<int, int> */
    public array $selectedCardIds = [];

    public function mount(?int $userId = null): void
    {
        $this->userId = $userId;

        if ($userId === null) {
            return;
        }

        $user = User::findOrFail($userId);

        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->estado = $user->status;
        // Password se deja vacío a propósito: nunca se prellena un hash.
        $this->selectedCardIds = $user->assignedCards()->pluck('cards.id')->all();
    }

    /**
     * Tarjetas activas (no archivadas) disponibles para asignar — con su
     * columna, para que el checklist tenga contexto de en qué tablero vive
     * cada una.
     *
     * @return Collection<int, Card>
     */
    public function tarjetasDisponibles(): Collection
    {
        return Card::whereNull('archived_at')->with('boardColumn')->orderBy('title')->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->userId),
            ],
            'password' => [$this->userId === null ? 'required' : 'nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'estado' => ['required', Rule::in(['activo', 'inactivo', 'suspendido'])],
        ];
    }

    /**
     * `nullable` en Laravel solo salta el resto de reglas cuando el valor es
     * EXACTAMENTE `null`, no un string vacío `''` — así que dejar el campo
     * de contraseña vacío al editar (= "no cambiar") seguiría fallando
     * contra `min:8` si no se excluye la regla explícitamente aquí antes de
     * validar. Ver `guardar()`.
     *
     * @return array<string, mixed>
     */
    private function rulesParaGuardar(): array
    {
        $rules = $this->rules();

        if ($this->userId !== null && $this->password === '') {
            unset($rules['password']);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe una cuenta con este correo electrónico.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'role.required' => 'Selecciona un rol.',
            'estado.required' => 'Selecciona el estado de la cuenta.',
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
            'password' => 'contraseña',
            'role' => 'rol',
            'estado' => 'estado',
        ];
    }

    public function guardar(): void
    {
        $this->validate($this->rulesParaGuardar(), $this->messages(), $this->validationAttributes());

        $wasCreated = $this->userId === null;
        $user = $wasCreated ? new User : User::findOrFail($this->userId);

        $user->fill([
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'status' => $this->estado,
        ]);

        // El cast 'hashed' de User::$password hashea automáticamente al
        // asignar texto plano — nunca se reasigna si el campo quedó vacío en
        // edición (mantiene el hash existente intacto).
        if ($this->password !== '') {
            $user->password = $this->password;
        }

        $user->save();

        // Solo editando (ver docblock de la clase) — un usuario recién
        // creado no tiene tarjetas que reasignar todavía.
        if (! $wasCreated) {
            $user->assignedCards()->sync($this->selectedCardIds);
        }

        $this->dispatch('cuenta-guardada', userId: $user->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-cuenta');
    }

    public function render()
    {
        return view('livewire.cuentas.cuenta-modal');
    }
}
