<?php
declare(strict_types=1);

function releasePaidAppointment(PDO $pdo, int $appointmentId): bool
{
    $q = $pdo->prepare(
        'SELECT a.id, a.status, a.patient_id, a.scheduled_at,
                patient.full_name AS patient_name, patient.email AS patient_email,
                doctor_profile.user_id AS doctor_user_id,
                doctor.full_name AS doctor_name, doctor.email AS doctor_email
         FROM appointments a
         JOIN patient_profiles p ON p.id = a.patient_id
         JOIN users patient ON patient.id = p.user_id
         JOIN doctor_profiles doctor_profile ON doctor_profile.id = a.doctor_id
         JOIN users doctor ON doctor.id = doctor_profile.user_id
         WHERE a.id = ?
         LIMIT 1'
    );
    $q->execute([$appointmentId]);
    $appointment = $q->fetch();

    if (!$appointment) {
        return false;
    }

    if ($appointment['status'] !== 'pending_payment') {
        return in_array($appointment['status'], ['pending', 'approved', 'completed', 'rejected'], true);
    }

    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare(
            "UPDATE appointments SET status = 'pending'
             WHERE id = ? AND status = 'pending_payment'"
        );
        $update->execute([$appointmentId]);

        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        $invoiceNumber = 'RPH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo->prepare(
            "INSERT IGNORE INTO invoices
                (invoice_number, appointment_id, patient_id, amount, status, paid_at)
             VALUES (?, ?, ?, 5.00, 'paid', NOW())"
        )->execute([$invoiceNumber, $appointmentId, $appointment['patient_id']]);

        $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)'
        )->execute([
            $appointment['doctor_user_id'],
            'New paid appointment request',
            $appointment['patient_name'] . ' paid the KES 5 booking fee and requested an appointment.',
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $when = date('M j, Y g:i A', strtotime($appointment['scheduled_at']));
    $safeWhen = htmlspecialchars($when, ENT_QUOTES, 'UTF-8');
    $safePatient = htmlspecialchars($appointment['patient_name'], ENT_QUOTES, 'UTF-8');

    sendAppEmail(
        $appointment['patient_email'],
        $appointment['patient_name'],
        'Appointment request sent to your doctor',
        '<p>Your KES 5 booking fee was verified. Your appointment request for ' .
        $safeWhen . ' has been sent to the doctor for approval.</p>'
    );
    sendAppEmail(
        $appointment['doctor_email'],
        $appointment['doctor_name'],
        'New paid appointment request',
        '<p>' . $safePatient .
        ' paid the KES 5 booking fee and requested an appointment for ' .
        $safeWhen . '.</p>'
    );

    return true;
}
