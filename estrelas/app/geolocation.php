<?php
// app/geolocation.php

class GeoSimulator {
    
    /**
     * Gera um IP residencial simulado baseado na região do negócio.
     * Nota: Para produção real, você deve usar uma API de IPs residenciais (ex: BrightData, Oxylabs).
     * Aqui, simulamos a estrutura de IP comum na região.
     */
    public static function generateLocalIP(string $cityCode): string {
        // Exemplo simplificado: São Paulo (SP) usa prefixos 177.x, 189.x, etc.
        // Em produção, use uma API para obter um IP residencial real da região.
        $prefixes = [
            'SP' => ['177.50', '189.68', '177.140'],
            'RJ' => ['177.180', '189.70'],
            'MG' => ['177.130', '189.60']
        ];
        
        $prefix = $prefixes[$cityCode] ?? ['177.50'];
        $randomPrefix = $prefix[array_rand($prefix)];
        $part3 = rand(0, 255);
        $part4 = rand(1, 254);
        
        return "$randomPrefix.$part3.$part4";
    }

    /**
     * Simula as coordenadas GPS próximas ao negócio alvo.
     * @param float $businessLat Latitude do negócio
     * @param float $businessLng Longitude do negócio
     * @param int $radiusMax Raio máximo de variação em metros (ex: 500m)
     */
    public static function simulateGPSSpots(float $businessLat, float $businessLng, int $radiusMax = 500): array {
        // Conversão aproximada de graus para metros
        $latDeg = $radiusMax / 111320; 
        $lngDeg = $radiusMax / (111320 * cos(deg2rad($businessLat)));
        
        $variationLat = (rand(0, 1) ? -1 : 1) * (rand() * $latDeg);
        $variationLng = (rand(0, 1) ? -1 : 1) * (rand() * $lngDeg);
        
        return [
            'latitude' => $businessLat + $variationLat,
            'longitude' => $businessLng + $variationLng,
            'accuracy' => rand(10, 50) // Precisão em metros (GPS real tem alta precisão)
        ];
    }

    /**
     * Gera os cabeçalhos HTTP e metadados para simular a localização.
     */
    public static function buildHeaders(array $businessLocation, string $ip): array {
        return [
            'X-Forwarded-For' => $ip, // Simula o IP de origem
            'X-Client-Geo' => json_encode([
                'lat' => $businessLocation['lat'],
                'lng' => $businessLocation['lng'],
                'accuracy' => $businessLocation['accuracy']
            ]),
            'User-Agent' => self::getRealisticUserAgent(),
            'Accept-Language' => 'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7'
        ];
    }

    private static function getRealisticUserAgent(): string {
        $agents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ];
        return $agents[array_rand($agents)];
    }
}