<?php

declare(strict_types=1);

function rate_limit_client_ip(): string
{
    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (filter_var($remoteAddress, FILTER_VALIDATE_IP) === false) {
        return 'unknown';
    }

    $trustedProxies = array_values(array_filter(
        array_map('trim', explode(',', (string) getenv('SMART_KAMPUS_RATE_LIMIT_TRUSTED_PROXIES'))),
        static fn (string $address): bool => filter_var($address, FILTER_VALIDATE_IP) !== false
    ));
    if (!in_array($remoteAddress, $trustedProxies, true)) {
        return $remoteAddress;
    }

    $forwardedHeader = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($forwardedHeader === '') {
        return $remoteAddress;
    }

    $forwardedAddresses = array_map('trim', explode(',', $forwardedHeader));
    foreach ($forwardedAddresses as $address) {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return $remoteAddress;
        }
    }

    $clientAddress = $remoteAddress;
    foreach (array_reverse($forwardedAddresses) as $address) {
        if (!in_array($clientAddress, $trustedProxies, true)) {
            break;
        }
        $clientAddress = $address;
    }

    return $clientAddress;
}

function consume_rate_limit(
    PDO $pdo,
    string $scope,
    string $identity,
    int $limit,
    int $windowSeconds
): int {
    if ($scope === '' || $limit < 1 || $windowSeconds < 1) {
        throw new InvalidArgumentException('Rate limit parameters must be positive.');
    }

    $rateKey = hash('sha256', "smart-kampus\0{$scope}\0{$identity}");
    $window = (int) $windowSeconds;
    $maximumAttempts = (int) $limit + 1;
    $upsert = $pdo->prepare(
        "INSERT INTO api_rate_limits (rate_key, window_started_at, attempts)
         VALUES (:rate_key, UTC_TIMESTAMP(), 1)
         ON DUPLICATE KEY UPDATE
             attempts = IF(
                 window_started_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$window} SECOND),
                 1,
                 LEAST(attempts + 1, {$maximumAttempts})
             ),
             window_started_at = IF(
                 window_started_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$window} SECOND),
                 UTC_TIMESTAMP(),
                 window_started_at
             )"
    );
    $upsert->execute(['rate_key' => $rateKey]);

    $select = $pdo->prepare(
        "SELECT attempts,
                GREATEST(
                    1,
                    TIMESTAMPDIFF(
                        SECOND,
                        UTC_TIMESTAMP(),
                        DATE_ADD(window_started_at, INTERVAL {$window} SECOND)
                    )
                ) AS retry_after
         FROM api_rate_limits
         WHERE rate_key = :rate_key"
    );
    $select->execute(['rate_key' => $rateKey]);
    $record = $select->fetch(PDO::FETCH_ASSOC);
    if ($record === false) {
        throw new RuntimeException('Rate limit record was not available after update.');
    }

    if (random_int(1, 100) === 1) {
        $pdo->exec(
            'DELETE FROM api_rate_limits
             WHERE window_started_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)
             LIMIT 1000'
        );
    }

    return (int) $record['attempts'] > $limit ? (int) $record['retry_after'] : 0;
}
