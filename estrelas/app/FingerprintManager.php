<?php
// app/FingerprintManager.php
require_once __DIR__ . '/core.php';

class FingerprintManager {
    
    /**
     * Gera um hash único baseado nos dados do navegador enviados via JS
     */
    public static function generateHash(array $data): string {
        // Ordena as chaves para garantir consistência
        ksort($data);
        return hash('sha256', json_encode($data));
    }

    /**
     * Salva ou atualiza o fingerprint da sessão atual
     */
    public static function registerFingerprint(string $sessionId, array $fingerprintData): bool {
        try {
            $hash = self::generateHash($fingerprintData);
            $ua = $fingerprintData['user_agent'] ?? '';
            $res = $fingerprintData['resolution'] ?? '';
            
            db()->prepare("
                INSERT INTO device_fingerprints (session_id, fingerprint_hash, user_agent, screen_resolution, last_seen)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE last_seen = NOW()
            ")->execute([$sessionId, $hash, $ua, $res]);
            
            return true;
        } catch (Exception $e) {
            error_log("Fingerprint Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Valida se o fingerprint atual bate com os históricos da conta
     */
    public static function validateSession(string $sessionId, array $currentFingerprintData): bool {
        $stmt = db()->prepare("SELECT fingerprint_hash FROM device_fingerprints WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $history = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($history)) {
            // Primeiro acesso, permite e salva
            return true; 
        }

        $currentHash = self::generateHash($currentFingerprintData);
        
        // Se o hash atual estiver na lista de históricos, é considerado confiável
        return in_array($currentHash, $history);
    }
}