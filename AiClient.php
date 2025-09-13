<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
 
final class AiClient
{
    private const OPENAI_ENDPOINT = 'https://api.openai.com/v1/chat/completions';
    
    private static function apiKey(): ?string {
        if (defined('OPENAI_API_KEY') && OPENAI_API_KEY) return OPENAI_API_KEY;
        $env = getenv('OPENAI_API_KEY');
        return $env ?: null;
    }
    
    private static function model(): string {
        return defined('OPENAI_MODEL') && OPENAI_MODEL ? OPENAI_MODEL : 'gpt-4o-mini';
    }

    private static function callOpenAi(string $prompt, float $temperature = 0.2): ?string {
        $key = self::apiKey();
        if (!$key) return null;

        $payload = [
            'model' => self::model(),
            'temperature' => $temperature,
            'max_tokens' => 800,
            'messages' => [
                ['role' => 'system', 'content' => 'You are a professional nutritionist and food expert. Provide accurate, realistic nutrition data based on standard food databases. Never guess or hallucinate values. Use conservative estimates when uncertain.'],
                ['role' => 'user', 'content' => $prompt],
            ]
        ];

        $ch = curl_init(self::OPENAI_ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $key,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err || $code >= 400) {
            error_log("OpenAI API Error: Code $code, Error: $err");
            return null;
        }

        $j = json_decode((string)$resp, true);
        $content = trim($j['choices'][0]['message']['content'] ?? '');
        return $content !== '' ? $content : null;
    }

    /**
     * Enhanced JSON parsing with multiple fallback strategies
     */
    public static function chatJson(string $prompt, float $temperature = 0.2): array {
        $content = self::callOpenAi(
            "CRITICAL: You must return ONLY valid JSON. No markdown, no explanations, no text outside JSON.\n\n" . $prompt,
            $temperature
        );
        
        if (!$content) return [];

        // Remove common formatting issues
        $content = preg_replace('/```json\s*/', '', $content);
        $content = preg_replace('/```\s*/', '', $content);
        $content = trim($content);

        // Try direct decode
        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Try to extract JSON object
        if (preg_match('/\{[^{}]*(?:\{[^{}]*\}[^{}]*)*\}/', $content, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        // Log failed attempts for debugging
        error_log("JSON Parse Failed. Content: " . substr($content, 0, 200));
        return [];
    }

    /**
     * Enhanced JSON array parsing
     */
    public static function chatJsonArray(string $prompt, float $temperature = 0.2): array {
        $content = self::callOpenAi(
            "CRITICAL: You must return ONLY a valid JSON array. No markdown, no explanations.\n\n" . $prompt,
            $temperature
        );
        
        if (!$content) return [];

        // Clean formatting
        $content = preg_replace('/```json\s*/', '', $content);
        $content = preg_replace('/```\s*/', '', $content);
        $content = trim($content);

        // Try direct decode
        $decoded = json_decode($content, true);
        if (is_array($decoded) && array_is_list($decoded)) {
            return $decoded;
        }

        // Try to extract array
        if (preg_match('/\[.*\]/s', $content, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded) && array_is_list($decoded)) {
                return $decoded;
            }
        }

        error_log("JSON Array Parse Failed. Content: " . substr($content, 0, 200));
        return [];
    }

    /**
     * Numeric extraction with realistic validation
     */
    public static function numericOnly(string $prompt, float $default = 100.0): float {
        $content = self::callOpenAi(
            "CRITICAL: Return ONLY a number. No units, no text, no explanations. Just the numeric value.\n\n" . $prompt,
            0.0
        );
        
        if ($content !== null) {
            $content = trim($content);
            
            // Direct numeric check
            if (is_numeric($content)) {
                $val = (float)$content;
                if ($val >= 0.1 && $val <= 5000) return $val;
            }
            
            // Extract number
            if (preg_match('/(\d+(?:\.\d+)?)/', $content, $m)) {
                $val = (float)$m[0];
                if ($val >= 0.1 && $val <= 5000) return $val;
            }
        }

        return $default;
    }
}