import { Chart, registerables } from 'chart.js';
import Sortable from 'sortablejs';

Chart.register(...registerables);

window.Chart = Chart;

// Tablero "Trello" (App\Livewire\Tablero\Index): drag & drop entre columnas
// vía SortableJS, inicializado desde x-init en la vista (soporte táctil
// incluido, a diferencia de la API nativa de drag & drop del navegador).
window.Sortable = Sortable;

// Colores de ejes/grid/leyenda de Chart.js según el tema activo. Los charts
// viven en nodos wire:ignore, así que al togglear el tema no se re-renderizan
// solos: cada `init()` de chart escucha el evento window `theme-changed` (lo
// dispara livewire/theme-toggle.blade.php) y se reconstruye leyendo esto.
window.esbozoChartTheme = () => document.documentElement.classList.contains('dark')
    ? { ticks: '#9CA3AF', grid: 'rgba(255, 255, 255, 0.08)', legend: '#D1D5DB' }
    : { ticks: '#666666', grid: 'rgba(0, 0, 0, 0.1)', legend: '#374151' };

// OJO: Alpine.js NO se importa/arranca aquí a propósito. Livewire 3 trae su
// propio Alpine empaquetado y lo expone en `window.Alpine`; si además
// importáramos e iniciáramos nuestra propia instancia, tendríamos DOS
// instancias de Alpine corriendo sobre el mismo DOM (doble inicialización de
// x-data, listeners duplicados) en cualquier página que combine Livewire con
// directivas Alpine sueltas. Por eso las páginas guest (login, recuperar
// contraseña) que usan x-data sin ningún componente Livewire fuerzan la carga
// de Alpine vía @livewireStyles/@livewireScripts en layouts/guest.blade.php,
// para que exista una única instancia de Alpine en toda la app.

/**
 * Recuperación silenciosa de "419 Page Expired" en peticiones Livewire
 * (brief: reportes de 419 al facturar/entrar a nómina en producción — no se
 * pudo aislar la causa raíz de fondo pese a probar sesión/CSRF/CDN
 * directamente contra el servidor, así que esto mitiga el síntoma en vez de
 * dejar el diálogo nativo `confirm()` de Livewire, que fuerza un
 * `window.location.reload()` y borra cualquier formulario a medio llenar —
 * justo lo que el usuario reportaba perder).
 *
 * `Livewire.hook('request', ...)` expone `fail()`, invocado si el fetch
 * responde con un status que no es 2xx (ver vendor/livewire/livewire/dist/livewire.js,
 * función `sendMessage`). `preventDefault()` ahí evita tanto el diálogo
 * nativo como el modal de error genérico que Livewire mostraría después.
 *
 * `getCsrfToken()` de Livewire (mismo archivo) lee el token SIEMPRE en vivo
 * del <meta name="csrf-token"> del DOM en cada request nueva — nunca lo
 * cachea en JS — así que basta con refrescar ese <meta> con un token válido
 * para que el PRÓXIMO clic del usuario ya funcione, sin recargar la página
 * ni perder lo que haya escrito.
 */
document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status !== 419) {
                return;
            }

            preventDefault();

            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((response) => response.text())
                .then((html) => {
                    const freshToken = new DOMParser()
                        .parseFromString(html, 'text/html')
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content');

                    if (freshToken) {
                        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', freshToken);
                    }
                })
                .finally(() => showSessionRenewedNotice());
        });
    });
});

function showSessionRenewedNotice() {
    const notice = document.createElement('div');
    notice.textContent = 'Tu sesión se renovó — vuelve a intentar la acción, no perdiste nada.';
    notice.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;max-width:320px;'
        + 'background:#1f2937;color:#fff;padding:12px 18px;border-radius:12px;'
        + 'font:600 13px/1.4 system-ui,sans-serif;box-shadow:0 10px 25px rgba(0,0,0,.25)';

    document.body.appendChild(notice);
    setTimeout(() => notice.remove(), 6000);
}
