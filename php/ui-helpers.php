<?php
/**
 * Helpers de UI compartidos entre el panel de admin y el dashboard del
 * cliente (las dos áreas autenticadas con datos reales de personas).
 * El calendario PÚBLICO no usa estos helpers a propósito: no debe
 * mostrar iniciales ni avatares de clientes reales a visitantes anónimos
 * (decisión explícita, ver README) — solo cuenta plazas ocupadas.
 */

declare(strict_types=1);

function avatar_initials(string $nombre): string
{
    $partes = array_filter(preg_split('/\s+/', trim($nombre)) ?: []);
    $iniciales = array_map(static fn($p) => mb_strtoupper(mb_substr($p, 0, 1)), $partes);
    return implode('', array_slice($iniciales, 0, 2)) ?: '?';
}

const AVATAR_COLORES = [
    'bg-brand-500 text-ink',
    'bg-hyrox text-ink',
    'bg-ink text-white',
    'bg-brand-800 text-white',
    'bg-brand-300 text-ink',
    'bg-ink-soft text-white',
];

function avatar_color(string $seed): string
{
    return AVATAR_COLORES[crc32($seed) % count(AVATAR_COLORES)];
}

/** Etiqueta de color coherente con los badges de tipo de clase de la web pública. */
function badge_tipo_clase(string $tipo): string
{
    $estilos = [
        'Wod' => 'bg-brand-500 text-ink font-extrabold',
        'Funcional' => 'bg-brand-100 text-brand-700',
        'Open Box' => 'bg-ink/10 text-ink',
        'Hybrid' => 'bg-hyrox text-ink font-bold',
    ];
    $clase = $estilos[$tipo] ?? 'bg-ink/10 text-ink';
    return '<span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold ' . $clase . '">'
        . htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') . '</span>';
}

/** Etiqueta de color para el estado de una reserva. */
function badge_estado_reserva(string $estado): string
{
    $estilos = [
        'confirmada' => 'bg-hyrox/20 text-ink',
        'cancelada' => 'bg-ink/10 text-ink/50',
    ];
    $clase = $estilos[$estado] ?? 'bg-ink/10 text-ink';
    return '<span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold ' . $clase . '">'
        . htmlspecialchars(ucfirst($estado), ENT_QUOTES, 'UTF-8') . '</span>';
}

/**
 * La fila de "cuadraditos" de aforo, al estilo WodBuster: un cuadrado por
 * plaza. Ocupadas -> iniciales sobre color. Libres -> gris vacío.
 *
 * $mini=true da una versión compacta (para celdas de tabla, donde no cabe
 * la versión grande de la vista de calendario) — cuadraditos más pequeños.
 *
 * @param array<int, array{nombre:string, estado:string}> $reservas Ya sin las 'cancelada' (fíltralas antes de llamar).
 */
function render_aforo_squares(int $aforoMaximo, array $reservas, bool $mini = false): string
{
    $tamano = $mini ? 'w-5 h-5' : 'w-7 h-7';
    $texto = $mini ? 'text-[8px]' : 'text-[10px]';
    $gap = $mini ? 'gap-1' : 'gap-1.5';

    $html = '<div class="flex flex-wrap ' . $gap . '">';
    $ocupados = 0;

    foreach ($reservas as $r) {
        if ($ocupados >= $aforoMaximo) {
            break; // más reservas activas que aforo (no debería pasar, pero no rompemos el pintado)
        }
        $ocupados++;
        $color = avatar_color($r['nombre'] . '-' . $ocupados);

        $html .= '<div class="relative ' . $tamano . ' rounded ' . $color
            . ' flex items-center justify-center ' . $texto . ' font-bold shrink-0" title="'
            . htmlspecialchars($r['nombre'], ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars(avatar_initials($r['nombre']), ENT_QUOTES, 'UTF-8')
            . '</div>';
    }

    for ($i = $ocupados; $i < $aforoMaximo; $i++) {
        $html .= '<div class="' . $tamano . ' rounded bg-ink/5 border border-ink/10 shrink-0"></div>';
    }

    return $html . '</div>';
}

/**
 * Agrupa una lista plana de reservas (con clase_id) en un array indexado
 * por clase_id -> lista de ['nombre', 'estado']. Para pintar varias
 * filas de cuadraditos a partir de una sola consulta (evita N+1).
 */
function agrupar_reservas_por_clase(array $filas): array
{
    $agrupado = [];
    foreach ($filas as $fila) {
        $agrupado[(int) $fila['clase_id']][] = ['nombre' => $fila['nombre'], 'estado' => $fila['estado']];
    }
    return $agrupado;
}

/**
 * Regla de negocio (solo aplica a la reserva de clientes, nunca a la
 * gestión de clases del admin): las clases de una semana de lunes a
 * sábado no se pueden reservar hasta el domingo inmediatamente anterior,
 * a partir de las 00:00. Se calcula siempre a partir de la fecha de la
 * clase — nunca se guarda como campo fijo — así la regla sigue
 * funcionando sola semana tras semana sin mantenimiento.
 */
function fecha_apertura_semana(string $fechaClase): DateTime
{
    $fecha = new DateTime($fechaClase);
    $diaSemana = (int) $fecha->format('N'); // 1=lunes ... 6=sábado (el box no abre en domingo)
    $lunes = (clone $fecha)->modify('-' . ($diaSemana - 1) . ' days');
    return $lunes->modify('-1 day'); // domingo inmediatamente anterior
}

function reserva_semana_abierta(string $fechaClase): bool
{
    return date('Y-m-d') >= fecha_apertura_semana($fechaClase)->format('Y-m-d');
}

/** Mensaje para cuando el backend rechaza la reserva por semana aún no abierta. */
function mensaje_apertura_semana(string $fechaClase): string
{
    $domingo = fecha_apertura_semana($fechaClase);
    $lunes = (clone $domingo)->modify('+1 day');
    $sabado = (clone $lunes)->modify('+5 days');
    return sprintf(
        'Las reservas para la semana del %s al %s se abren el domingo %s.',
        $lunes->format('d'),
        $sabado->format('d/m'),
        $domingo->format('d/m')
    );
}

/** Etiqueta corta para el botón deshabilitado en el calendario. */
function etiqueta_apertura_semana(string $fechaClase): string
{
    return 'Se abre el domingo ' . fecha_apertura_semana($fechaClase)->format('d/m');
}
