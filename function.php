<?php
require_once 'config.php';

function generateJWT($payload) {
    $header = json_encode([
        'typ' => 'JWT',
        'alg' => JWT_ALGORITHM
    ]);
    
    $payload['iat'] = time();
    $payload['exp'] = time() + (60 * 60 * 24);
    
    $base64UrlHeader = str_replace(
        ['+', '/', '='],
        ['-', '_', ''],
        base64_encode($header)
    );
    
    $base64UrlPayload = str_replace(
        ['+', '/', '='],
        ['-', '_', ''],
        base64_encode(json_encode($payload))
    );
    
    $signature = hash_hmac(
        'sha256',
        $base64UrlHeader . "." . $base64UrlPayload,
        JWT_SECRET,
        true
    );
    
    $base64UrlSignature = str_replace(
        ['+', '/', '='],
        ['-', '_', ''],
        base64_encode($signature)
    );
    
    return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
}



function validateJWT($token) {
    try {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }
        
        $signature = hash_hmac(
            'sha256',
            $parts[0] . "." . $parts[1],
            JWT_SECRET,
            true
        );
        
        $base64UrlSignature = str_replace(
            ['+', '/', '='],
            ['-', '_', ''],
            base64_encode($signature)
        );
        
        if ($base64UrlSignature !== $parts[2]) {
            return false;
        }
        
        $payload = json_decode(
            base64_decode(
                str_replace(
                    ['-', '_'],
                    ['+', '/'],
                    $parts[1]
                )
            ),
            true
        );
        
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }
        
        return $payload;
    } catch (Exception $e) {
        return false;
    }
}

function logActivity($user_id, $action) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
    $stmt->close();
}

function sanitizeInput($data) {
    global $conn;
    return htmlspecialchars(stripslashes(trim($conn->real_escape_string($data))));
}
?>