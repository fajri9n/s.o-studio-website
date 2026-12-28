<?php
declare(strict_types=1);

/**
 * Menghitung daftar slot jam untuk barber, layanan, dan tanggal tertentu.
 */
function getAvailableSlots(PDO $pdo, int $barberId, int $serviceId, string $date): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return ['ok' => false, 'message' => 'Format tanggal tidak valid.', 'slots' => []];
    }

    $today = date('Y-m-d');
    if ($date < $today) {
        return ['ok' => false, 'message' => 'Tidak dapat memilih tanggal yang sudah lewat.', 'slots' => []];
    }

    $svcStmt = $pdo->prepare('SELECT id, duration_minutes FROM services WHERE id = ? AND is_active = 1 LIMIT 1');
    $svcStmt->execute([$serviceId]);
    $service = $svcStmt->fetch();
    if (!$service) {
        return ['ok' => false, 'message' => 'Layanan tidak ditemukan atau tidak aktif.', 'slots' => []];
    }

    $barberStmt = $pdo->prepare('SELECT id FROM barbers WHERE id = ? AND is_active = 1 LIMIT 1');
    $barberStmt->execute([$barberId]);
    if (!$barberStmt->fetch()) {
        return ['ok' => false, 'message' => 'Barber tidak ditemukan atau tidak aktif.', 'slots' => []];
    }

    $dayOfWeek = (int) date('N', strtotime($date));
    $schedStmt = $pdo->prepare(
        'SELECT start_time, end_time, slot_interval FROM schedules WHERE barber_id = ? AND day_of_week = ? AND is_active = 1 ORDER BY start_time ASC'
    );
    $schedStmt->execute([$barberId, $dayOfWeek]);
    $schedules = $schedStmt->fetchAll();

    if (empty($schedules)) {
        return [
            'ok'      => true,
            'message' => 'Barber tidak memiliki jadwal kerja pada hari ' . namaHariByNumber($dayOfWeek) . '.',
            'slots'   => [],
        ];
    }

    $bookStmt = $pdo->prepare(
        "SELECT start_time, end_time FROM bookings
         WHERE barber_id = ? AND booking_date = ? AND status NOT IN ('Dibatalkan', 'Ditolak')"
    );
    $bookStmt->execute([$barberId, $date]);
    $existingBookings = $bookStmt->fetchAll();

    $durationSec = max(15, (int) $service['duration_minutes']) * 60;
    $nowTs       = time();
    $slots       = [];
    $seenStarts  = [];

    foreach ($schedules as $sched) {
        $intervalSec = max(15, (int) $sched['slot_interval']) * 60;
        $blockStart  = strtotime($date . ' ' . $sched['start_time']);
        $blockEnd    = strtotime($date . ' ' . $sched['end_time']);

        for ($ts = $blockStart; ($ts + $durationSec) <= $blockEnd; $ts += $intervalSec) {
            $startStr = date('H:i:s', $ts);
            if (isset($seenStarts[$startStr])) {
                continue;
            }
            $seenStarts[$startStr] = true;

            $endStr = date('H:i:s', $ts + $durationSec);
            $available = true;
            $reason = '';

            if ($date === $today && $ts <= $nowTs) {
                $available = false;
                $reason = 'Lewat';
            } else {
                foreach ($existingBookings as $b) {
                    if ($startStr < $b['end_time'] && $endStr > $b['start_time']) {
                        $available = false;
                        $reason = 'Terisi';
                        break;
                    }
                }
            }

            $slots[] = [
                'time'      => substr($startStr, 0, 5),
                'end_time'  => substr($endStr, 0, 5),
                'available' => $available,
                'reason'    => $reason,
            ];
        }
    }

    usort($slots, fn($a, $b) => strcmp($a['time'], $b['time']));

    return [
        'ok'      => true,
        'message' => empty($slots) ? 'Tidak ada slot waktu yang mencukupi durasi layanan.' : '',
        'slots'   => $slots,
    ];
}

/**
 * Membuat booking secara atomik dalam transaksi database untuk mencegah double booking.
 */
function createBookingTransaction(
    PDO $pdo,
    int $userId,
    int $barberId,
    int $serviceId,
    string $date,
    string $startTime,
    string $paymentMethod,
    string $notes = ''
): array {
    $allowedMethods = ['Tunai', 'Transfer Bank', 'QRIS'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        return ['success' => false, 'error' => 'Metode pembayaran tidak valid.'];
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime)) {
        return ['success' => false, 'error' => 'Format tanggal atau jam booking tidak valid.'];
    }

    $normalizedStart = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
    $startTs = strtotime($date . ' ' . $normalizedStart);
    if ($startTs === false || $startTs <= time()) {
        return ['success' => false, 'error' => 'Waktu booking harus lebih dari waktu saat ini.'];
    }

    try {
        $pdo->beginTransaction();

        // Kunci baris barber untuk mencegah race condition double booking pada barber yang sama
        $barberLock = $pdo->prepare('SELECT id FROM barbers WHERE id = ? AND is_active = 1 FOR UPDATE');
        $barberLock->execute([$barberId]);
        if (!$barberLock->fetch()) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Barber tidak tersedia atau tidak aktif.'];
        }

        $svcStmt = $pdo->prepare('SELECT id, price, duration_minutes FROM services WHERE id = ? AND is_active = 1 LIMIT 1');
        $svcStmt->execute([$serviceId]);
        $service = $svcStmt->fetch();
        if (!$service) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Layanan tidak tersedia atau tidak aktif.'];
        }

        $durationSec = max(15, (int) $service['duration_minutes']) * 60;
        $endTime     = date('H:i:s', $startTs + $durationSec);
        $dayOfWeek   = (int) date('N', $startTs);

        // Pastikan jam berada di dalam jadwal kerja barber yang aktif
        $schedStmt = $pdo->prepare(
            'SELECT id FROM schedules WHERE barber_id = ? AND day_of_week = ? AND is_active = 1 AND start_time <= ? AND end_time >= ? LIMIT 1'
        );
        $schedStmt->execute([$barberId, $dayOfWeek, $normalizedStart, $endTime]);
        if (!$schedStmt->fetch()) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Jam yang dipilih berada di luar jadwal kerja barber.'];
        }

        // Cek bentrok waktu dengan booking aktif lainnya
        $overlapStmt = $pdo->prepare(
            "SELECT id FROM bookings
             WHERE barber_id = ? AND booking_date = ? AND status NOT IN ('Dibatalkan', 'Ditolak')
               AND start_time < ? AND end_time > ?
             LIMIT 1"
        );
        $overlapStmt->execute([$barberId, $date, $endTime, $normalizedStart]);
        if ($overlapStmt->fetch()) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Maaf, slot waktu tersebut baru saja dipesan pelanggan lain. Silakan pilih jam lain.'];
        }

        $bookingCode = 'BRB-' . date('Ymd', $startTs) . '-' . strtoupper(bin2hex(random_bytes(2)));

        $insBooking = $pdo->prepare(
            "INSERT INTO bookings (booking_code, user_id, barber_id, service_id, booking_date, start_time, end_time, total_price, notes, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
        );
        $insBooking->execute([
            $bookingCode,
            $userId,
            $barberId,
            $serviceId,
            $date,
            $normalizedStart,
            $endTime,
            $service['price'],
            $notes !== '' ? $notes : null,
        ]);
        $bookingId = (int) $pdo->lastInsertId();

        $insPayment = $pdo->prepare(
            "INSERT INTO payments (booking_id, method, amount, status) VALUES (?, ?, ?, 'Belum Dibayar')"
        );
        $insPayment->execute([$bookingId, $paymentMethod, $service['price']]);

        $pdo->commit();

        return [
            'success'      => true,
            'booking_id'   => $bookingId,
            'booking_code' => $bookingCode,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'error' => 'Terjadi kesalahan sistem saat menyimpan booking.'];
    }
}
