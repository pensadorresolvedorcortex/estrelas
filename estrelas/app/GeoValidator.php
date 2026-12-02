<?php
// app/GeoValidator.php
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/ProxyManager.php'; // Reutilizamos a conexão DB

class GeoValidator {
    
    public static function validateLocation(string $ip, float $targetLat, float $targetLng, int $maxDistanceKm = 50): bool {
        // 1. Obter localização do IP (usando uma API gratuita ou banco local)
        $geo = self::getIpLocation($ip);
        
        if (!$geo) return false;

        // 2. Calcular distância Haversine
        $distance = self::calculateDistance(
            $geo['lat'], $geo['lng'], 
            $targetLat, $targetLng
        );

        return $distance <= $maxDistanceKm;
    }

    private static function getIpLocation(string $ip): ?array {
        // Exemplo simplificado usando MaxMind ou API externa. 
        // Aqui simulamos a lógica:
        /*
        $db = db();
        $stmt = $db->prepare("SELECT lat, lng FROM ip_geo_table WHERE ip_range LIKE ?");
        // Lógica real dependerá do seu provider de GeoIP
        */
       
        // Mock para exemplo:
        return ['lat' => -23.5505, 'lng' => -46.6333]; // São Paulo hardcoded para teste
    }

    private static function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadiusKm * $c;
    }
}