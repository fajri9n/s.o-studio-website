<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/booking_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Silakan login terlebih dahulu.', 'slots' => []]);
    exit;
}

$barberId  = (int) ($_GET['barber_id'] ?? 0);
$serviceId = (int) ($_GET['service_id'] ?? 0);
$date      = trim((string) ($_GET['date'] ?? ''));

if ($barberId <= 0 || $serviceId <= 0 || $date === '') {
    echo json_encode(['ok' => false, 'message' => 'Lengkapi layanan, barber, dan tanggal terlebih dahulu.', 'slots' => []]);
    exit;
}

$result = getAvailableSlots(getDB(), $barberId, $serviceId, $date);
echo json_encode($result);
