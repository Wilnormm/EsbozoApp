<?php

namespace App\Livewire;

use App\Models\Alert;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class NotificationsDropdown extends Component
{
    public bool $open = false;

    /**
     * Línea base de no leídas para detectar alerts NUEVAS entre un render
     * y el siguiente (brief: "agregar un sonido de notificación cuando
     * llega una notificación") — se inicializa en `mount()` con el conteo
     * actual para no sonar por no leídas que ya existían al cargar la
     * página. Este componente se monta dentro de `x-page-header` en cada
     * página (persiste entre navegaciones dentro de la SPA de Livewire) y
     * ahora hace poll cada 30s (ver la vista) para poder detectar alerts
     * nuevas sin depender de una recarga de página.
     */
    public int $noLeidasConocidas = 0;

    public function mount(): void
    {
        $this->noLeidasConocidas = $this->unreadCount();
    }

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    /**
     * Alertas relevantes para el usuario autenticado: las suyas + las
     * globales (user_id null).
     */
    protected function alertsQuery()
    {
        $userId = auth()->id();

        return Alert::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')->orWhere('user_id', $userId);
            });
    }

    /**
     * Marca la alert como leída y navega al recurso relacionado (Fase 6a) —
     * misma lógica que la página completa "Resumen de alertas", ver
     * `Alert::marcarLeidaYObtenerUrl()` (único punto de esta regla, evita
     * duplicarla entre el dropdown y la página completa).
     */
    public function abrir(int $alertId)
    {
        $alert = $this->alertsQuery()->find($alertId);

        if (! $alert) {
            return null;
        }

        $url = $alert->marcarLeidaYObtenerUrl();

        if ($url) {
            $this->open = false;

            return $this->redirect($url);
        }

        return null;
    }

    /**
     * Elimina (soft delete) una alert visible para este usuario desde el
     * dropdown, sin marcarla como leída ni navegar.
     */
    public function eliminar(int $alertId): void
    {
        $alert = $this->alertsQuery()->find($alertId);

        $alert?->delete();
    }

    private function unreadCount(): int
    {
        return (clone $this->alertsQuery())->whereNull('read_at')->count();
    }

    public function render()
    {
        /** @var Collection<int, Alert> $alerts */
        // Últimas 5 (brief Fase 6a: "mostrar solo las últimas 5").
        $alerts = $this->alertsQuery()->latest()->limit(5)->get();
        $unreadCount = $this->unreadCount();

        // Una alert nueva es la única forma en que este conteo puede subir
        // entre un render y el siguiente — dispara el sonido global (ver
        // layouts.app) solo cuando efectivamente sube, no en cada poll.
        if ($unreadCount > $this->noLeidasConocidas) {
            $this->dispatch('sonido-notificacion');
        }

        $this->noLeidasConocidas = $unreadCount;

        return view('livewire.notifications-dropdown', [
            'alerts' => $alerts,
            'unreadCount' => $unreadCount,
        ]);
    }
}
