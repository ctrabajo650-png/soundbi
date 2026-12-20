<?php
/**
 * Monitor de Base de Datos en Segundo Plano (Daemon / Servicio)
 * Ejecuta este script para vigilar la base de datos sin necesidad de tener el navegador abierto.
 * Comando: c:\xampp\php\php.exe daemon.php
 */

require_once __DIR__ . '/api.php';

echo "=========================================================\n";
echo "   SISTEMA DE ALERTA DE SONIDO Y PUSH - BASE DE DATOS    \n";
echo "=========================================================\n";
echo "Iniciando vigilancia continua con auto-desencriptación...\n";

$cfg = getConfig();
echo "Host BD: " . $cfg['db']['host'] . ":" . $cfg['db']['port'] . "\n";
echo "Base de datos: " . $cfg['db']['database'] . "\n";
echo "Tabla vigilada: " . $cfg['db']['table'] . " (Columna: " . $cfg['db']['id_column'] . ")\n";
echo "Intervalo de sondeo: " . $cfg['monitor']['interval_seconds'] . " segundos\n";
echo "Telegram habilitado: " . ($cfg['telegram']['enabled'] ? 'SI' : 'NO') . "\n";
echo "Desencriptación AES-256: " . (!empty($cfg['security']['auto_decrypt']) ? 'ACTIVA (Credenciales limpias)' : 'DESACTIVADA') . "\n";
echo "---------------------------------------------------------\n";
echo "Presiona Ctrl + C en cualquier momento para detener.\n\n";

$consecutiveErrors = 0;

while (true) {
    try {
        $cfg = getConfig();
        $db = $cfg['db'];
        $table = $db['table'];
        $idCol = $db['id_column'];
        $lastSeenId = (int)($cfg['monitor']['last_seen_id'] ?? 0);
        $lastSeenTime = $cfg['monitor']['last_seen_time'] ?? '';
        $notifiedOtps = $cfg['monitor']['notified_otps'] ?? [];
        if (!is_array($notifiedOtps)) $notifiedOtps = [];
        $tgNotifiedIds = $cfg['monitor']['tg_notified_ids'] ?? [];
        if (!is_array($tgNotifiedIds)) $tgNotifiedIds = [];
        $rowSnapshots = $cfg['monitor']['row_snapshots'] ?? null;
        $snapshotsUninitialized = !is_array($rowSnapshots);
        if ($snapshotsUninitialized) $rowSnapshots = [];
        $interval = max(1, (int)($cfg['monitor']['interval_seconds'] ?? 1));

        $pdo = getDbConnection();

        // Detectar columnas de la tabla
        $colsInfo = getTableColumnsInfo($pdo, $table);
        $cols = array_map(function($ci) { return $ci['Field']; }, $colsInfo);

        // Detectar columna de OTP / Clave dinámica
        $otpCol = null;
        foreach (['clave_dinamica', 'clave2', 'otp', 'dinamica', 'token'] as $cand) {
            if (in_array($cand, $cols, true)) {
                $otpCol = $cand;
                break;
            }
        }

        // Detectar columna de fecha DATETIME/TIMESTAMP
        $dateCol = detectTimestampDateColumn($colsInfo);

        // Obtener el ID máximo actual en la tabla
        $maxStmt = $pdo->query("SELECT COALESCE(MAX(`{$idCol}`), 0) as max_id FROM `{$table}`");
        $currentMaxId = (int)$maxStmt->fetch()['max_id'];

        // Últimas 25 filas para detectar movimientos en cualquier campo
        $recentStmt = $pdo->query("SELECT * FROM `{$table}` ORDER BY `{$idCol}` DESC LIMIT 25");
        $rawRecentRows = $recentStmt->fetchAll();
        $recentRows = [];
        foreach ($rawRecentRows as $rr) {
            $recentRows[] = desencriptarFila($rr);
        }

        if ($lastSeenId <= 0 || $snapshotsUninitialized) {
            if ($lastSeenId <= 0) {
                $lastSeenId = $currentMaxId;
                $cfg['monitor']['last_seen_id'] = $currentMaxId;
            }

            if ($dateCol && empty($cfg['monitor']['last_seen_time'])) {
                $timeStmt = $pdo->query("SELECT COALESCE(MAX(`{$dateCol}`), NOW()) as max_time FROM `{$table}`");
                $cfg['monitor']['last_seen_time'] = (string)$timeStmt->fetch()['max_time'];
            }

            if ($otpCol) {
                $existingOtpStmt = $pdo->query("SELECT `{$idCol}`, `{$otpCol}` FROM `{$table}` WHERE `{$otpCol}` IS NOT NULL AND `{$otpCol}` != ''");
                while ($eR = $existingOtpStmt->fetch()) {
                    $eKey = $eR[$idCol] . ':' . trim((string)$eR[$otpCol]);
                    if (!in_array($eKey, $notifiedOtps, true)) {
                        $notifiedOtps[] = $eKey;
                    }
                }
                $cfg['monitor']['notified_otps'] = array_slice($notifiedOtps, -300);
            }

            foreach ($recentRows as $rr) {
                $rrId = (string)($rr[$idCol] ?? '');
                if ($rrId !== '' && !isset($rowSnapshots[$rrId])) {
                    $rowSnapshots[$rrId] = computeRowFieldHashes($rr, $idCol);
                }
            }
            $cfg['monitor']['row_snapshots'] = $rowSnapshots;

            saveConfig($cfg);
            echo "[" . date('H:i:s') . "] Puntero inicializado al ID: {$currentMaxId}. Esperando nuevos registros y movimientos...\n";
            sleep($interval);
            continue;
        }

        // AUTO-RECUPERACIÓN: Si la tabla fue vaciada o reiniciada
        if ($currentMaxId < $lastSeenId) {
            $lastSeenId = $currentMaxId;
            $cfg['monitor']['last_seen_id'] = $currentMaxId;
            $cfg['monitor']['row_snapshots'] = [];
            $rowSnapshots = [];
            saveConfig($cfg);
            echo "[" . date('H:i:s') . "] 🔄 Detectado reinicio/vaciado de tabla. Puntero auto-sincronizado al ID #{$currentMaxId}.\n";
        }

        // 1. Buscar nuevos registros
        $newRecords = [];
        $newRecordIds = [];
        $highestId = $lastSeenId;
        $newSeenTime = $lastSeenTime;

        $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE `{$idCol}` > ? ORDER BY `{$idCol}` ASC LIMIT 50");
        $stmt->execute([$lastSeenId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $r) {
            $rId = (int)($r[$idCol] ?? 0);
            if ($rId > $highestId) $highestId = $rId;
            $decrypted = desencriptarFila($r);
            $newRecords[] = $decrypted;
            $newRecordIds[] = (string)$rId;

            if ($dateCol && !empty($r[$dateCol])) {
                if (empty($newSeenTime) || $r[$dateCol] > $newSeenTime) {
                    $newSeenTime = $r[$dateCol];
                }
            }

            if ($otpCol && !isFieldEmpty($r[$otpCol] ?? '')) {
                $k = $rId . ':' . trim((string)$r[$otpCol]);
                if (!in_array($k, $notifiedOtps, true)) {
                    $notifiedOtps[] = $k;
                }
            }
        }

        // 2. Buscar movimientos/actualizaciones en cualquier campo de registros recientes
        $fieldUpdates = [];
        $snapshotsChanged = false;
        foreach ($recentRows as $r) {
            $rId = $r[$idCol] ?? 0;
            $rIdKey = (string)$rId;
            if ($rIdKey === '' || in_array($rIdKey, $newRecordIds, true)) {
                continue;
            }
            $currHashes = computeRowFieldHashes($r, $idCol);
            if (!isset($rowSnapshots[$rIdKey])) {
                $rowSnapshots[$rIdKey] = $currHashes;
                $snapshotsChanged = true;
                continue;
            }
            $changedCols = detectChangedColumns($rowSnapshots[$rIdKey], $currHashes);
            if (!empty($changedCols)) {
                $fieldUpdates[] = ['row' => $r, 'changed_cols' => $changedCols];
                $rowSnapshots[$rIdKey] = $currHashes;
                $snapshotsChanged = true;
                if ($otpCol && !isFieldEmpty($r[$otpCol] ?? '')) {
                    $otpKey = $rId . ':' . trim((string)$r[$otpCol]);
                    if (!in_array($otpKey, $notifiedOtps, true)) {
                        $notifiedOtps[] = $otpKey;
                    }
                }
            }
        }

        // 3. Procesar alertas de nuevos registros
        $tgEnabled = !empty($cfg['telegram']['enabled']) && !empty($cfg['telegram']['bot_token']);
        $tgChanged = false;
        if (count($newRecords) > 0) {
            $newCount = count($newRecords);
            echo "🚨 [" . date('H:i:s') . "] ¡NUEVO REGISTRO DETECTADO! {$newCount} fila(s). Último ID: #{$highestId}\n";

            foreach ($newRecords as $idx => $r) {
                $rId = $r[$idCol] ?? 0;
                $rowSnapshots[(string)$rId] = computeRowFieldHashes($r, $idCol);
                $snapshotsChanged = true;

                if ($idx < 5 && $tgEnabled && !in_array($rId, $tgNotifiedIds)) {
                    $text = formatTelegramAlert($r, $table, $idCol, false, []);
                    sendTelegramMessage($text);
                    $tgNotifiedIds[] = $rId;
                    $tgChanged = true;
                    echo "   -> Alerta enviada a Telegram [ID #{$rId}]\n";
                }
            }
        }

        // 4. Procesar alertas de movimientos en campos
        if (count($fieldUpdates) > 0) {
            $updCount = count($fieldUpdates);
            echo "🔄 [" . date('H:i:s') . "] ¡MOVIMIENTO DETECTADO! {$updCount} fila(s) actualizada(s).\n";

            foreach ($fieldUpdates as $idx => $upd) {
                $r = $upd['row'];
                $changedCols = $upd['changed_cols'];
                $rId = $r[$idCol] ?? 0;
                if ($idx < 5 && $tgEnabled) {
                    $text = formatTelegramAlert($r, $table, $idCol, true, $changedCols);
                    sendTelegramMessage($text);
                    echo "   -> Movimiento enviado a Telegram [ID #{$rId} | Campos: " . implode(', ', $changedCols) . "]\n";
                }
            }
        }

        // Guardar configuración si hubo cambios
        $cfgChanged = $snapshotsChanged || $tgChanged;
        if ($highestId > $lastSeenId) {
            $cfg['monitor']['last_seen_id'] = $highestId;
            $cfgChanged = true;
        }
        if (!empty($newSeenTime) && $newSeenTime !== $lastSeenTime) {
            $cfg['monitor']['last_seen_time'] = $newSeenTime;
            $cfgChanged = true;
        }
        if ($tgChanged) {
            $cfg['monitor']['tg_notified_ids'] = array_slice($tgNotifiedIds, -300);
        }
        if (count($notifiedOtps) !== count($cfg['monitor']['notified_otps'] ?? [])) {
            $cfg['monitor']['notified_otps'] = array_slice($notifiedOtps, -300);
            $cfgChanged = true;
        }
        if ($snapshotsChanged) {
            if (count($rowSnapshots) > 60) {
                $rowSnapshots = array_slice($rowSnapshots, -60, null, true);
            }
            $cfg['monitor']['row_snapshots'] = $rowSnapshots;
        }
        if ($cfgChanged) {
            saveConfig($cfg);
        }

        $consecutiveErrors = 0;
    } catch (Exception $e) {
        $consecutiveErrors++;
        echo "[" . date('H:i:s') . "] Error: " . $e->getMessage() . "\n";
        if ($consecutiveErrors >= 5) {
            echo "Demasiados errores seguidos. Esperando 10 segundos antes de reintentar...\n";
            sleep(10);
            $consecutiveErrors = 0;
            continue;
        }
    }

    sleep($interval);
}
