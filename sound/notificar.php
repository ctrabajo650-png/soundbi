<?php
/**
 * ==============================================================================
 * ARCHIVO DE INTEGRACIÓN PARA OTROS PROYECTOS
 * ==============================================================================
 * Incluye este archivo en tu otro proyecto PHP donde guardas los datos (INSERT).
 * 
 * Ejemplo de uso en tu archivo existente:
 * 
 *   // En local:
 *   require_once 'c:/xampp/htdocs/sound/notificar.php';
 *   // O en tu servidor/hosting de internet:
 *   require_once __DIR__ . '/sound/notificar.php';
 * 
 *   // Justo después de hacer tu $stmt->execute() o mysqli_query():
 *   notificarAlerta("Nuevo pedido #$id registrado", [
 *       'Cliente' => $nombreCliente,
 *       'Total'   => '$' . $montoTotal,
 *       'Estado'  => 'Pendiente'
 *   ]);
 */

require_once __DIR__ . '/api.php';

if (!function_exists('notificarAlerta')) {
    function notificarAlerta($mensaje, $detalles = []) {
        $cfg = getConfig();
        if (!empty($cfg['telegram']['enabled']) && !empty($cfg['telegram']['bot_token'])) {
            $texto = "🚨 <b>¡ALERTA DE TU PROYECTO!</b>\n\n";
            $texto .= "📢 " . htmlspecialchars($mensaje) . "\n\n";

            if (!empty($detalles) && is_array($detalles)) {
                $texto .= "📋 <b>Detalles:</b>\n";
                foreach ($detalles as $k => $v) {
                    $valClean = is_string($v) ? desencriptarDato($v) : (string)$v;
                    $texto .= "• <b>" . htmlspecialchars($k) . ":</b> <code>" . htmlspecialchars($valClean) . "</code>\n";
                }
                $texto .= "\n";
            }

            $texto .= "⏱ " . date('H:i:s d/m/Y');
            return sendTelegramMessage($texto);
        }
        return ['success' => false, 'message' => 'Telegram no configurado o deshabilitado en config.json'];
    }
}
