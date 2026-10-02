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

/** Corona, icono de la insignia de competidor superpuesta en la esquina del avatar (ver .insignia-competidor en style.css). */
const ICONO_COMPETIDOR_SVG = '<svg viewBox="0 0 24 24" fill="#2a1d00" aria-hidden="true">'
    . '<path d="M2.5 7.5l5 4.2L12 4l4.5 7.7 5-4.2-2 11H4.5z"/>'
    . '<rect x="4.5" y="19.5" width="15" height="2.5" rx="1"/>'
    . '</svg>';

/**
 * Avatar de un usuario: foto real si tiene (foto_perfil, ruta relativa a
 * la raíz del proyecto) o iniciales sobre color si no. Única función que
 * decide esto — cualquier sitio que pinte un avatar (perfil, cuadraditos
 * de aforo, etc.) debe llamar aquí en vez de repetir la lógica, para que
 * foto y fallback de iniciales salgan siempre iguales.
 *
 * $seedColor permite variar el color del fallback aunque el nombre se
 * repita (ej. varias reservas del mismo cliente en la fila de aforo).
 *
 * $esCompetidor añade el indicador visual de paquete de categoría
 * competidor: solo la insignia de corona superpuesta (clases
 * .insignia-competidor/.insignia-competidor-pequena en style.css) — ver
 * "Funcionalidad 2" en README. Ya no añade borde al avatar: la corona es
 * el único indicador, a propósito, para no duplicar la señal. Solo tiene
 * efecto donde se pasa explícitamente a true; el avatar de "Mi perfil"
 * nunca lo usa porque esa página es siempre sobre uno mismo, no un
 * listado de apuntados.
 *
 * $insigniaPequena usa la variante de 18px de la insignia en vez de la de
 * 28px — para los avatares "mini" (cuadraditos de aforo en celdas de tabla).
 */
function render_avatar(
    string $nombre,
    ?string $fotoPerfil,
    string $tamano,
    string $texto,
    string $forma,
    ?string $seedColor = null,
    string $claseExtra = '',
    bool $esCompetidor = false,
    bool $insigniaPequena = false
): string {
    $partesClase = array_filter([$tamano, $forma, $claseExtra]);
    $clases = implode(' ', $partesClase);
    $titulo = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . ($esCompetidor ? ' (Competidor)' : '');

    if ($fotoPerfil !== null) {
        $elemento = '<img src="../../' . htmlspecialchars($fotoPerfil, ENT_QUOTES, 'UTF-8') . '" alt="' . $titulo
            . '" title="' . $titulo . '" class="' . $clases . ' object-cover shrink-0">';
    } else {
        $elemento = '<div class="' . $clases . ' ' . avatar_color($seedColor ?? $nombre)
            . ' flex items-center justify-center ' . $texto . ' font-bold shrink-0" title="' . $titulo . '">'
            . htmlspecialchars(avatar_initials($nombre), ENT_QUOTES, 'UTF-8') . '</div>';
    }

    if (!$esCompetidor) {
        return $elemento;
    }

    // Envuelve en un contenedor "relative" propio (en vez de pedirle al
    // avatar que lo sea) porque <img> no puede tener hijos: el badge
    // tiene que ser hermano suyo dentro de un contenedor común.
    $claseInsignia = $insigniaPequena ? 'insignia-competidor-pequena' : 'insignia-competidor';

    return '<span class="relative inline-flex shrink-0">' . $elemento
        . '<span class="' . $claseInsignia . '" title="Competidor" aria-label="Competidor">'
        . ICONO_COMPETIDOR_SVG . '</span></span>';
}

/** Leyenda del indicador de competidor, para pintar una vez por página junto a los cuadraditos de aforo. */
function leyenda_competidor(): string
{
    return '<p class="inline-flex items-center gap-1.5 text-xs text-ink/50">'
        . '<span class="inline-flex items-center justify-center w-4 h-4 rounded-full p-0.5" style="background: linear-gradient(145deg, #FFE27A, #F2B705);">' . ICONO_COMPETIDOR_SVG . '</span>'
        . ' = Competidor</p>';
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
 * $mini=true da una versión compacta (20px, para celdas de tabla donde no
 * cabe la versión grande). La versión grande usa .avatar-plaza (44px,
 * 38px en móvil, ver style.css) — ambas usan la insignia de competidor
 * "pequeña" (18px/16px): la de 28px queda reservada para avatares de
 * 80px o más, que hoy no existen en ninguna vista.
 *
 * @param array<int, array{nombre:string, estado:string, foto_perfil?:string|null, categoria?:string|null}> $reservas Ya sin las 'cancelada' (fíltralas antes de llamar).
 */
function render_aforo_squares(int $aforoMaximo, array $reservas, bool $mini = false): string
{
    $tamano = $mini ? 'w-5 h-5' : 'avatar-plaza';
    $forma = $mini ? 'rounded' : ''; // avatar-plaza ya trae su propio border-radius
    $texto = $mini ? 'text-[8px]' : 'text-[14px]';
    $gap = $mini ? 'gap-1' : 'gap-2';

    $html = '<div class="flex flex-wrap ' . $gap . '">';
    $ocupados = 0;

    foreach ($reservas as $r) {
        if ($ocupados >= $aforoMaximo) {
            break; // más reservas activas que aforo (no debería pasar, pero no rompemos el pintado)
        }
        $ocupados++;

        $html .= render_avatar(
            $r['nombre'],
            $r['foto_perfil'] ?? null,
            $tamano,
            $texto,
            $forma,
            $r['nombre'] . '-' . $ocupados,
            '',
            ($r['categoria'] ?? null) === 'competidor',
            true
        );
    }

    for ($i = $ocupados; $i < $aforoMaximo; $i++) {
        $html .= '<div class="' . trim($tamano . ' ' . $forma) . ' bg-ink/5 border border-ink/10 shrink-0"></div>';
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
        $agrupado[(int) $fila['clase_id']][] = [
            'nombre' => $fila['nombre'],
            'estado' => $fila['estado'],
            'foto_perfil' => $fila['foto_perfil'] ?? null,
            'categoria' => $fila['categoria'] ?? null,
        ];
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

/** Lunes (00:00) de la semana lunes-sábado que contiene $fecha. */
function inicio_semana(string $fecha): DateTime
{
    $d = new DateTime($fecha);
    $diaSemana = (int) $d->format('N'); // 1=lunes ... 7=domingo
    return $d->modify('-' . ($diaSemana - 1) . ' days')->setTime(0, 0);
}

/**
 * Cupo semanal de un cliente según su paquete, con acumulación flexible:
 * el sobrante de una semana sin usar se suma a la siguiente, hasta un
 * tope de 2x la cuota semanal (para que no se acumule indefinidamente si
 * el cliente no viene durante un tiempo).
 *
 * El cupo de cada semana depende del sobrante de la anterior, así que no
 * hay forma de calcularlo sin recorrer semana a semana desde que se
 * asignó el paquete (igual de "recalculado sobre la marcha, no guardado"
 * que fecha_apertura_semana()) — pero solo hace una consulta: trae todas
 * las reservas confirmadas desde la asignación y las agrupa por semana en
 * PHP, así que el coste es una query + aritmética, no N queries.
 *
 * Devuelve null si el cliente no tiene paquete, o si su paquete es
 * ilimitado (sesiones_por_semana NULL) — en ambos casos no hay control de
 * cupo.
 *
 * @return array{cuota:int, disponibles:int, usadas_esta_semana:int}|null
 */
function cupo_semanal_paquete(
    PDO $pdo,
    int $usuarioId,
    ?int $sesionesPorSemana,
    ?string $fechaAsignacion,
    string $fechaReferencia
): ?array {
    if ($sesionesPorSemana === null || $fechaAsignacion === null) {
        return null;
    }

    $cuota = $sesionesPorSemana;
    $tope = $cuota * 2;

    $semanaAsignacion = inicio_semana($fechaAsignacion);
    $semanaObjetivo = inicio_semana($fechaReferencia);

    $stmt = $pdo->prepare(
        "SELECT c.fecha FROM reservas r
         JOIN clases c ON c.id = r.clase_id
         WHERE r.usuario_id = ? AND r.estado = 'confirmada' AND c.fecha >= ?"
    );
    $stmt->execute([$usuarioId, $semanaAsignacion->format('Y-m-d')]);

    $usadasPorSemana = [];
    foreach ($stmt->fetchAll() as $fila) {
        $clave = inicio_semana($fila['fecha'])->format('Y-m-d');
        $usadasPorSemana[$clave] = ($usadasPorSemana[$clave] ?? 0) + 1;
    }

    $disponiblesSemana = $cuota; // la semana de asignación arranca sin sobrante
    $semana = clone $semanaAsignacion;
    $usadasSemana = 0;

    while (true) {
        $usadasSemana = $usadasPorSemana[$semana->format('Y-m-d')] ?? 0;

        if ($semana->format('Y-m-d') === $semanaObjetivo->format('Y-m-d')) {
            break;
        }

        $sobrante = max(0, $disponiblesSemana - $usadasSemana);
        $disponiblesSemana = min($tope, $sobrante + $cuota);
        $semana->modify('+7 days');
    }

    return [
        'cuota' => $cuota,
        'disponibles' => max(0, $disponiblesSemana - $usadasSemana),
        'usadas_esta_semana' => $usadasSemana,
    ];
}
