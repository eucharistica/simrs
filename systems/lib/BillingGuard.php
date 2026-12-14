<?php

namespace Systems\Lib;

/**
 * Central guard for clinical/billing mutations after a visit is closed.
 */
final class BillingGuard
{
    private const LOCKED_STATUS = 'Sudah Bayar';

    /**
     * Stops the current request when its visit billing has been closed.
     * The visit may be supplied directly or resolved from a prescription/order.
     */
    public static function enforceOpen($noRawat = '', array $references = [])
    {
        $noRawat = trim((string) $noRawat);
        $pdo = QueryWrapper::pdo();

        if ($noRawat === '' && !empty($references['no_resep'])) {
            $statement = $pdo->prepare('SELECT no_rawat FROM resep_obat WHERE no_resep = ? LIMIT 1');
            $statement->execute([(string) $references['no_resep']]);
            $noRawat = (string) $statement->fetchColumn();
        }

        if ($noRawat === '' && !empty($references['noorder'])) {
            foreach (['permintaan_lab', 'permintaan_radiologi'] as $table) {
                $statement = $pdo->prepare("SELECT no_rawat FROM {$table} WHERE noorder = ? LIMIT 1");
                $statement->execute([(string) $references['noorder']]);
                $noRawat = (string) $statement->fetchColumn();
                if ($noRawat !== '') {
                    break;
                }
            }
        }

        if ($noRawat === '') {
            return;
        }

        $statement = $pdo->prepare('SELECT status_bayar FROM reg_periksa WHERE no_rawat = ? LIMIT 1');
        $statement->execute([$noRawat]);
        if ((string) $statement->fetchColumn() !== self::LOCKED_STATUS) {
            return;
        }

        http_response_code(409);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'billing_locked' => true,
            'message' => 'Billing sudah ditutup. Buka kembali billing melalui Kasir terlebih dahulu.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}
