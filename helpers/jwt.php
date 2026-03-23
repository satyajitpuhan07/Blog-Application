<?php
class JWT {

    // Step 1 - Encode data to base64 URL format
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    // Step 2 - Decode base64 URL format back to data
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    // Generate a new JWT token
    public static function generate(array $payload): string {
        $header = self::base64UrlEncode(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]));

        $payload['iat'] = time();                  // when token was created
        $payload['exp'] = time() + JWT_EXPIRY;     // when token expires

        $payload = self::base64UrlEncode(json_encode($payload));

        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", JWT_SECRET, true)
        );

        return "$header.$payload.$signature";
    }

    // Verify a JWT token and return the data inside it
    public static function verify(string $token): array {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return ['valid' => false, 'message' => 'Invalid token format.'];
        }

        [$header, $payload, $signature] = $parts;

        // Recompute signature and compare
        $expectedSig = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", JWT_SECRET, true)
        );

        if (!hash_equals($expectedSig, $signature)) {
            return ['valid' => false, 'message' => 'Invalid token signature.'];
        }

        $data = json_decode(self::base64UrlDecode($payload), true);

        // Check if token has expired
        if (isset($data['exp']) && time() > $data['exp']) {
            return ['valid' => false, 'message' => 'Token has expired.'];
        }

        return ['valid' => true, 'payload' => $data];
    }
}