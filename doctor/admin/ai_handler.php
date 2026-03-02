<?php
namespace App\AI;

interface AIServiceInterface {
    public function generateResponse(string $prompt, string $context): string;
}

abstract class BaseAIProvider implements AIServiceInterface {
    protected $apiKey;
    protected $apiUrl;

    public function __construct(string $apiKey, string $apiUrl = '') {
        $this->apiKey = $apiKey;
        $this->apiUrl = $apiUrl;
    }

    abstract public function generateResponse(string $prompt, string $context): string;
}

/**
 * Example Implementation for OpenAI or Google Gemini
 * Note: This is an architectural structure. Real implementation requires curl to actual endpoints.
 */
class GeminiAIProvider extends BaseAIProvider {
    public function generateResponse(string $prompt, string $context): string {
        // Placeholder for real API call
        // In production, use curl to call Google Gemini API with $this->apiKey
        return "AI Response for: " . $prompt . " (Processed by Gemini)";
    }
}

class AIHelper {
    public static function logAIAction($pdo, $admin_id, $tool_type, $input, $output) {
        $stmt = $pdo->prepare("INSERT INTO ai_logs (admin_id, tool_type, input_prompt, output_response) VALUES (?, ?, ?, ?)");
        $stmt->execute([$admin_id, $tool_type, $input, $output]);
    }

    public static function generateSEOTitle($title) {
        return "Best Health Guide: $title | Dr. Shahila Ameer";
    }

    public static function generateMetaDesc($content) {
        $clean = strip_tags($content);
        return substr($clean, 0, 150) . "... Read more on Dr. Shahila's Blog.";
    }

    public static function performTriage($symptoms) {
        $score = 0;
        $priority = 'low';
        $urgent_keywords = ['bleeding', 'severe pain', 'emergency', 'intense', 'unbearable', 'fever', 'bleeding', 'accident', 'contraction'];
        $medium_keywords = ['pain', 'discomfort', 'swelling', 'nausea', 'vomiting', 'cramp'];
        
        $symptoms_lower = strtolower($symptoms);
        
        foreach ($urgent_keywords as $key) {
            if (strpos($symptoms_lower, $key) !== false) {
                $score += 40;
            }
        }
        
        foreach ($medium_keywords as $key) {
            if (strpos($symptoms_lower, $key) !== false) {
                $score += 10;
            }
        }
        
        if ($score >= 40) $priority = 'urgent';
        elseif ($score >= 20) $priority = 'high';
        elseif ($score >= 10) $priority = 'medium';
        
        return ['priority' => $priority, 'score' => min($score, 100), 'flag' => ($score > 0 ? 1 : 0)];
    }

    public static function getRecommendations($pdo, $current_id, $keyword, $category, $limit = 3) {
        $keyword = '%' . $keyword . '%';
        $stmt = $pdo->prepare("SELECT id, title, slug, meta_description, published_at FROM contents WHERE (focus_keyword LIKE ? OR category = ?) AND id != ? AND status = 'published' ORDER BY published_at DESC LIMIT ?");
        $stmt->bindValue(1, $keyword);
        $stmt->bindValue(2, $category);
        $stmt->bindValue(3, $current_id, \PDO::PARAM_INT);
        $stmt->bindValue(4, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}


