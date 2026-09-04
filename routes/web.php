<?php

use App\Http\Controllers\CardAttachmentDownloadController;
use App\Http\Controllers\CardAttachmentPreviewController;
use App\Http\Controllers\ClientContractDownloadController;
use App\Http\Controllers\FinanzasReportePdfController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\MessageAttachmentDownloadController;
use App\Http\Controllers\MessageAttachmentPreviewController;
use App\Http\Controllers\PayrollPaymentPdfController;
use App\Http\Controllers\ProjectAttachmentDownloadController;
use App\Http\Controllers\ProjectAttachmentPreviewController;
use App\Http\Controllers\RecurringIncomesExportController;
use App\Http\Controllers\ReportesPdfController;
use App\Livewire\Archivo\Index as ArchivoIndex;
use App\Livewire\Calculadora\Index as CalculadoraIndex;
use App\Livewire\Clientes\Index as ClientesIndex;
use App\Livewire\Configuracion\Index as ConfiguracionIndex;
use App\Livewire\Contratos\Index as ContratosIndex;
use App\Livewire\Creditos\Index as CreditosIndex;
use App\Livewire\Cuentas\Index as CuentasIndex;
use App\Livewire\Dashboard;
use App\Livewire\Facturas\Index as FacturasIndex;
use App\Livewire\Nomina\Index as NominaIndex;
use App\Livewire\Nomina\MisPagos as NominaMisPagos;
use App\Livewire\Notificaciones\Index as NotificacionesIndex;
use App\Livewire\Proyectos\Ficha as ProyectosFicha;
use App\Livewire\Proyectos\Index as ProyectosIndex;
use App\Livewire\Proyectos\TableroAdmin as ProyectosTableroAdmin;
use App\Livewire\Reportes\Index as ReportesIndex;
use App\Livewire\Tablero\Galeria as TableroGaleria;
use App\Livewire\Tablero\Index as TableroIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('landing');

Route::get('/dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Rutas placeholder de los módulos del sidebar — el CRUD real de cada
    // uno llega en fases posteriores (Fase 4: Clientes/Proyectos, Fase 5:
    // Facturas, Fase 6: Reportes/Usuarios). Existen desde ya para que el
    // sidebar compartido pueda generar sus enlaces sin romper.
    // Admin-only (brief: "los empleados con rol de usuario no deben tener
    // acceso a la pantalla de clientes de ninguna manera"), mismo criterio
    // que /contratos.
    Route::get('/clientes', ClientesIndex::class)->middleware('admin')->name('clientes.index');

    Route::get('/proyectos', ProyectosIndex::class)->name('proyectos.index');
    // Rutas estáticas ANTES de la wildcard {project} (mismo footgun de orden
    // ya anotado en la ruta del reporte PDF de Finanzas).
    Route::get('/proyectos/tablero', ProyectosTableroAdmin::class)->middleware('admin')->name('proyectos.tablero');
    Route::get('/proyectos/adjuntos/{attachment}', ProjectAttachmentDownloadController::class)->name('proyectos.adjuntos.descargar');
    // Vista previa (inline, sin forzar descarga) del mismo adjunto — ver ProjectAttachmentPreviewController.
    Route::get('/proyectos/adjuntos/{attachment}/ver', ProjectAttachmentPreviewController::class)->name('proyectos.adjuntos.ver');
    Route::get('/proyectos/{project}', ProyectosFicha::class)->name('proyectos.show');

    // Finanzas (Ingresos/Egresos/Nómina) y Reportes: admin-only (brief: "los
    // usuarios no deben tener acceso a finanzas ni a ver las facturas
    // cobradas ni pendientes por cobrar").
    Route::get('/facturas', FacturasIndex::class)->middleware('admin')->name('facturas.index');
    // Ruta estática ANTES de la wildcard {invoice}: si quedara después,
    // Laravel intentaría resolver "reporte" como {invoice} (route model
    // binding) y devolvería 404 antes de llegar aquí.
    Route::get('/facturas/reporte/pdf', FinanzasReportePdfController::class)->middleware('admin')->name('facturas.reporte.pdf');
    Route::get('/facturas/{invoice}/pdf', InvoicePdfController::class)->middleware('admin')->name('facturas.pdf');
    // Pestaña "Clientes fijos" de Finanzas — exporta "Ingresos mensuales
    // fijos" a CSV.
    Route::get('/facturas/clientes-fijos/exportar', RecurringIncomesExportController::class)->middleware('admin')->name('facturas.clientes-fijos.exportar');

    Route::get('/reportes', ReportesIndex::class)->middleware('admin')->name('reportes.index');
    Route::get('/reportes/pdf', ReportesPdfController::class)->middleware('admin')->name('reportes.pdf');

    // Calculadora de costo de producción por empleado — sección propia del
    // sidebar (brief: "esa calculadora de gastos debe ser un apartado
    // diferente en el sidebar, así como finanzas, proyectos, etc"),
    // admin-only porque expone el salario de cada empleado.
    Route::get('/calculadora', CalculadoraIndex::class)->middleware('admin')->name('calculadora.index');

    // Fase 6b: reemplaza el flujo estándar de Breeze (`/profile`, en inglés)
    // — ver decisión de spec en `.superpowers/sdd/phase-6b-report.md`. La
    // autoeliminación de cuenta ya estaba bloqueada server-side desde Fase 6a
    // (Cuentas), así que el flujo de "Eliminar cuenta" de Breeze (que sí la
    // permitía) tampoco se re-expone aquí: sería inconsistente con esa regla.
    Route::get('/configuracion', ConfiguracionIndex::class)->name('configuracion.index');

    // Fase 6a: CRUD real de Cuentas (reemplaza el placeholder de Fase 2). El
    // middleware `admin` y el 403 real ya estaban listos desde entonces, no
    // se tocan aquí.
    Route::get('/usuarios', CuentasIndex::class)->middleware('admin')->name('usuarios.index');

    // Fase 6a: página completa "Resumen de alertas".
    Route::get('/notificaciones', NotificacionesIndex::class)->name('notificaciones.index');

    // Fase 3: apartado de Nómina dentro de Facturación y finanzas —
    // admin-only, igual que /usuarios (datos financieros/RRHH sensibles).
    Route::get('/nomina', NominaIndex::class)->middleware('admin')->name('nomina.index');

    // "Mis pagos": cada usuario ve/descarga SOLO sus propios comprobantes de
    // pago de nómina — sin middleware 'admin' (a propósito, es la vista
    // personal, no la de gestión). La autorización del PDF en sí vive en
    // PayrollPaymentPdfController (admin o dueño del pago).
    Route::get('/mis-pagos', NominaMisPagos::class)->name('nomina.mis-pagos');
    Route::get('/nomina/pagos/{payrollPayment}/pdf', PayrollPaymentPdfController::class)->name('nomina.pagos.pdf');

    // Galería de tableros por empleado (brief: "cada empleado cuente con
    // una tarjeta personalizada") — reemplaza "Mi tablero" en el sidebar
    // SOLO para admin (ver App\Livewire\Sidebar), admin-only porque lista a
    // todos los empleados.
    Route::get('/tableros', TableroGaleria::class)->middleware('admin')->name('tablero.galeria');

    // Fase 4: tablero "Trello" personal. Sin middleware 'admin' — cada
    // usuario ve el suyo por defecto; ver el de otro (parámetro {user})
    // requiere ser admin, verificado dentro de Tablero\Index::mount().
    Route::get('/tablero/{user?}', TableroIndex::class)->name('tablero.index');

    // Adjuntos de tarjeta (App\Models\CardAttachment) — mismo criterio de
    // acceso que los de proyecto (admin o responsable asignado a la
    // tarjeta), validado dentro de cada controlador.
    Route::get('/tablero/adjuntos/{attachment}', CardAttachmentDownloadController::class)->name('tablero.adjuntos.descargar');
    Route::get('/tablero/adjuntos/{attachment}/ver', CardAttachmentPreviewController::class)->name('tablero.adjuntos.ver');

    // Archivo de tareas completadas y archivadas, organizado por cliente
    // (brief: "un archivo de tareas... se deba buscar con un filtro"). Sin
    // middleware 'admin' — cada usuario ve las suyas, admin ve todas (ver
    // Archivo\Index::render()).
    Route::get('/archivo', ArchivoIndex::class)->name('archivo.index');

    // Contratos de clientes (brief: "sección de contratos de clientes solo
    // visible para el administrador") — la carpeta admin-only del middleware
    // cubre la Livewire; el controlador de descarga vuelve a validar el rol
    // por su cuenta (mismo criterio defensivo que ProjectAttachmentDownloadController).
    Route::get('/contratos', ContratosIndex::class)->middleware('admin')->name('contratos.index');
    Route::get('/contratos/{contract}', ClientContractDownloadController::class)->middleware('admin')->name('contratos.descargar');

    // Créditos/Deudas (brief: "registrar deudas y créditos pendientes...
    // Visualizar solo para administradores") — mismo criterio admin-only que
    // /contratos y /usuarios.
    Route::get('/creditos', CreditosIndex::class)->middleware('admin')->name('creditos.index');

    // Adjuntos de la burbuja de chat (App\Livewire\Chat\Widget) — solo el
    // emisor o el destinatario del mensaje pueden acceder, ver
    // MessageAttachmentDownloadController.
    Route::get('/chat/adjuntos/{message}', MessageAttachmentDownloadController::class)->name('chat.adjuntos.descargar');
    // Vista previa (inline) del mismo adjunto — ver MessageAttachmentPreviewController.
    Route::get('/chat/adjuntos/{message}/ver', MessageAttachmentPreviewController::class)->name('chat.adjuntos.ver');
});

// Páginas de footer estáticas (borrador para revisión de Will — ver
// resources/views/legal/pagina.blade.php).
Route::view('/derechos', 'legal.pagina', [
    'title' => 'Derechos de autor',
    'paragrafos' => [
        'Todo el contenido, diseño, marca y código de Esbozo App es propiedad de Esbozo y sus respectivos titulares.',
        'Queda prohibida la reproducción total o parcial de este material sin autorización previa por escrito.',
    ],
])->name('legal.derechos');

Route::view('/privacidad', 'legal.pagina', [
    'title' => 'Política de privacidad',
    'paragrafos' => [
        'Esbozo recopila únicamente la información necesaria para operar el servicio y gestionar la relación con sus clientes.',
        'Los datos personales no se comparten con terceros salvo obligación legal.',
    ],
])->name('legal.privacidad');

Route::view('/terminos', 'legal.pagina', [
    'title' => 'Términos de servicio',
    'paragrafos' => [
        'El uso de Esbozo App implica la aceptación de estos términos.',
        'Esbozo se reserva el derecho de modificar el servicio y estos términos en cualquier momento.',
    ],
])->name('legal.terminos');

Route::view('/cookies', 'legal.pagina', [
    'title' => 'Política de cookies',
    'paragrafos' => [
        'Esbozo App utiliza cookies estrictamente necesarias para el funcionamiento de la sesión y la seguridad.',
        'No se utilizan cookies de terceros con fines publicitarios.',
    ],
])->name('legal.cookies');

require __DIR__.'/auth.php';
