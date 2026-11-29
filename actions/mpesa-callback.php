<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/config/mailer.php';
require_once dirname(__DIR__).'/includes/booking.php';

header('Content-Type: application/json');

try {
    $body = json_decode(file_get_contents('php://input'), true);
    $callback = $body['Body']['stkCallback'] ?? null;
    if (!$callback) {
        throw new RuntimeException('Invalid Daraja callback.');
    }

    $checkoutId = (string)($callback['CheckoutRequestID'] ?? '');
    $resultCode = (int)($callback['ResultCode'] ?? -1);
    $q = $pdo->prepare(
        "SELECT p.id, p.appointment_id, p.reference, p.amount, p.status,
                u.email, u.full_name
         FROM payments p
         JOIN patient_profiles x ON x.id = p.patient_id
         JOIN users u ON u.id = x.user_id
         WHERE p.method = 'mpesa' AND p.gateway_reference = ?
         LIMIT 1"
    );
    $q->execute([$checkoutId]);
    $payment = $q->fetch();

    if ($payment && in_array($payment['status'], ['pending', 'successful'], true) && $resultCode === 0) {
        $metadata = [];
        foreach (($callback['CallbackMetadata']['Item'] ?? []) as $item) {
            $metadata[$item['Name']] = $item['Value'] ?? null;
        }

        $paidAmount = (float)($metadata['Amount'] ?? 0);
        $receipt = (string)($metadata['MpesaReceiptNumber'] ?? '');

        if ($receipt !== '' && abs($paidAmount - 5.00) < 0.01 && (float)$payment['amount'] === 5.0) {
            if ($payment['status'] === 'pending') {
                $pdo->prepare(
                    "UPDATE payments SET status = 'successful', verified_at = NOW()
                     WHERE id = ? AND status = 'pending'"
                )->execute([$payment['id']]);

                sendAppEmail(
                    $payment['email'],
                    $payment['full_name'],
                    'KES 5 M-Pesa booking fee received',
                    '<p>Your KES 5 M-Pesa booking fee was confirmed. Receipt: ' .
                    htmlspecialchars($receipt, ENT_QUOTES, 'UTF-8') . '.</p>'
                );
            }

            releasePaidAppointment($pdo, (int)$payment['appointment_id']);
        } elseif ($payment['status'] === 'pending') {
            $pdo->prepare("UPDATE payments SET status = 'failed' WHERE id = ?")
                ->execute([$payment['id']]);
        }
    } elseif ($payment && $payment['status'] === 'pending' && $resultCode !== 0) {
        $pdo->prepare("UPDATE payments SET status = 'failed' WHERE id = ?")
            ->execute([$payment['id']]);
    }

    http_response_code(200);
    echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
} catch (Throwable $e) {
    error_log('Daraja callback: ' . $e->getMessage());
    http_response_code(200);
    echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Received']);
}
