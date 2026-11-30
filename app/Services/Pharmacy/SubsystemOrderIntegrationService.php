<?php

namespace App\Services\Pharmacy;

use App\Models\PharmacyOrderRequest;

class SubsystemOrderIntegrationService
{
    /**
     * Optional subsystem integration callback for test simulation or future external integration.
     *
     * @var callable|null
     */
    protected static $transportHandler = null;

    public static function useTransport(?callable $handler): void
    {
        self::$transportHandler = $handler;
    }

    public static function useGateway(?callable $handler): void
    {
        self::$transportHandler = $handler;
    }

    public static function simulateSuccess(?string $externalRef = null): void
    {
        self::$transportHandler = function (PharmacyOrderRequest $order) use ($externalRef) {
            return [
                'success'            => true,
                'external_reference' => $externalRef ?: ('SUB-ACK-' . date('Ymd') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)),
            ];
        };
    }

    public static function simulateFailure(string $errorMessage = 'Destination subsystem integration endpoint unavailable.'): void
    {
        self::$transportHandler = function () use ($errorMessage) {
            return [
                'success' => false,
                'error'   => $errorMessage,
            ];
        };
    }

    public static function resetTransport(): void
    {
        self::$transportHandler = null;
    }

    /**
     * Attempt to transmit a submitted order request to the destination subsystem.
     * Never falsely marks the order as Received by Subsystem when no integration contract
     * exists or when transmission fails.
     */
    public function transmitOrder(PharmacyOrderRequest $order): PharmacyOrderRequest
    {
        if (self::$transportHandler === null) {
            $order->update([
                'status'               => PharmacyOrderRequest::STATUS_SUBMITTED,
                'integration_status'   => 'Pending Subsystem Integration',
                'integration_error'    => null,
                'submitted_at'         => $order->submitted_at ?: now(),
            ]);

            return $order->fresh();
        }

        try {
            $handler = self::$transportHandler;
            $result  = $handler($order);

            if (! empty($result['success'])) {
                $order->update([
                    'status'                       => PharmacyOrderRequest::STATUS_RECEIVED,
                    'integration_status'           => 'Delivered to Subsystem',
                    'external_subsystem_reference' => $result['external_reference'] ?? ('SUB-ACK-' . $order->id),
                    'integration_error'            => null,
                    'submitted_at'                 => $order->submitted_at ?: now(),
                ]);
            } else {
                // Failed integration MUST NOT falsely indicate successful receipt
                $order->update([
                    'status'             => PharmacyOrderRequest::STATUS_SUBMITTED,
                    'integration_status' => 'Integration Failed',
                    'integration_error'  => $result['error'] ?? 'Failed to transmit order to destination subsystem.',
                    'submitted_at'       => $order->submitted_at ?: now(),
                ]);
            }
        } catch (\Throwable $e) {
            $order->update([
                'status'             => PharmacyOrderRequest::STATUS_SUBMITTED,
                'integration_status' => 'Integration Failed',
                'integration_error'  => $e->getMessage(),
                'submitted_at'       => $order->submitted_at ?: now(),
            ]);
        }

        return $order->fresh();
    }
}

