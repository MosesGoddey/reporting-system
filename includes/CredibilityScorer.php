<?php
/**
 * Credibility Scorer - Auto-calculates credibility scores for reports and agency actions
 */

class CredibilityScorer {
    
    /**
     * Calculate report credibility score
     * Formula: (Evidence × 0.4) + (Consistency × 0.3) + (Corroboration × 0.2) + (Detail × 0.1)
     */
    public static function calculateReportCredibility($description, $evidenceFile, $evidencePath = null) {
        $evidenceScore = self::calculateEvidenceScore($evidenceFile, $evidencePath);
        $consistencyScore = self::calculateConsistencyScore($description, $evidenceFile);
        $corroborationScore = self::calculateCorroborationScore($description);
        $detailScore = self::calculateDetailScore($description);
        
        $totalScore = round(
            ($evidenceScore * 0.4) +
            ($consistencyScore * 0.3) +
            ($corroborationScore * 0.2) +
            ($detailScore * 0.1)
        );
        
        return [
            'total_score' => $totalScore,
            'evidence_score' => $evidenceScore,
            'consistency_score' => $consistencyScore,
            'corroboration_score' => $corroborationScore,
            'detail_score' => $detailScore
        ];
    }
    
    /**
     * Calculate evidence score
     * 0 = no file, 25 = text only, 50 = single photo, 75 = multiple photos/doc, 100 = multiple types
     */
    private static function calculateEvidenceScore($evidenceFile, $evidencePath) {
        // No file uploaded
        if (!$evidenceFile || $evidenceFile['error'] === UPLOAD_ERR_NO_FILE) {
            return 0;
        }
        
        // If we have a path, analyze the file
        if ($evidencePath) {
            $fileExt = strtolower(pathinfo($evidencePath, PATHINFO_EXTENSION));
            
            // Document types (PDF, DOC, XLS) with metadata = 100
            if (in_array($fileExt, ['pdf', 'doc', 'docx', 'xls', 'xlsx'])) {
                return 100;
            }
            
            // Video evidence = 75
            if (in_array($fileExt, ['mp4', 'mov', 'avi'])) {
                return 75;
            }
            
            // Image evidence = 50
            if (in_array($fileExt, ['jpg', 'jpeg', 'png'])) {
                return 50;
            }
        }
        
        // Default if file exists but type unknown
        return 25;
    }
    
    /**
     * Calculate consistency score
     * Checks for internal contradictions using keyword matching
     */
    private static function calculateConsistencyScore($description, $evidenceFile) {
        $score = 100; // Start with perfect score
        
        // Extract potential dates from description
        $datePattern = '/\b\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}\b/';
        preg_match_all($datePattern, $description, $dates);
        
        // Extract potential amounts/numbers
        $amountPattern = '/\b\d{1,3}(?:,\d{3})*(?:\.\d{2})?\b/';
        preg_match_all($amountPattern, $description, $amounts);
        
        // Check for contradictory statements (simple heuristics)
        $contradictions = [
            // Check for conflicting dates mentioned
            'multiple_dates' => count(array_unique($dates[0])) > 3,
            
            // Check for conflicting amounts
            'multiple_amounts' => count(array_unique($amounts[0])) > 5,
            
            // Check for vague language indicating uncertainty
            'vague_language' => (
                preg_match('/\b(maybe|perhaps|possibly|not sure|around|approximately)\b/i', $description) > 2
            )
        ];
        
        // Deduct points for contradictions
        if ($contradictions['multiple_dates']) {
            $score -= 25;
        }
        if ($contradictions['multiple_amounts']) {
            $score -= 15;
        }
        if ($contradictions['vague_language']) {
            $score -= 10;
        }
        
        return max(0, $score);
    }
    
    /**
     * Calculate corroboration score
     * Detects keywords that indicate supporting evidence
     */
    private static function calculateCorroborationScore($description) {
        $score = 0;
        $descLower = strtolower($description);
        
        $keywords = [
            'witness' => 20,
            'witnesses' => 20,
            'receipt' => 20,
            'transaction id' => 20,
            'reference number' => 20,
            'bank slip' => 20,
            'bank statement' => 20,
            'cctv' => 20,
            'camera' => 15,
            'recorded' => 20,
            'recording' => 20,
            'screenshot' => 15,
            'photo' => 15,
            'email' => 15,
            'text message' => 15,
            'sms' => 15,
            'whatsapp' => 15,
            'document' => 10,
            'evidence' => 10,
            'proof' => 10,
            'signed' => 15,
            'signature' => 15,
            'stamp' => 10,
            'official' => 10
        ];
        
        foreach ($keywords as $keyword => $points) {
            if (strpos($descLower, $keyword) !== false) {
                $score += $points;
                if ($score >= 100) {
                    return 100;
                }
            }
        }
        
        return $score;
    }
    
    /**
     * Calculate detail score based on description length
     * >2000 chars = 100, 1000-1999 = 75, 500-999 = 50, 200-499 = 25, <200 = 10
     */
    private static function calculateDetailScore($description) {
        $length = strlen($description);
        
        if ($length >= 2000) return 100;
        if ($length >= 1000) return 75;
        if ($length >= 500) return 50;
        if ($length >= 200) return 25;
        return 10;
    }
    
    /**
     * Calculate agency action credibility score
     * Formula: (Action_Taken × 0.5) + (Timeliness × 0.2) + (Transparency × 0.3)
     */
    public static function calculateAgencyCredibility($finalDisposition, $submittedAt, $agencyEvidencePath) {
        $actionScore = self::calculateActionTakenScore($finalDisposition);
        $timelinessScore = self::calculateTimelinessScore($submittedAt);
        $transparencyScore = self::calculateTransparencyScore($agencyEvidencePath, $finalDisposition);
        
        $totalScore = round(
            ($actionScore * 0.5) +
            ($timelinessScore * 0.2) +
            ($transparencyScore * 0.3)
        );
        
        return [
            'total_score' => $totalScore,
            'action_score' => $actionScore,
            'timeliness_score' => $timelinessScore,
            'transparency_score' => $transparencyScore
        ];
    }
    
    /**
     * Calculate action taken score
     */
    private static function calculateActionTakenScore($finalDisposition) {
        $dispLower = strtolower($finalDisposition);
        
        // 100 = prosecution referral + policy change
        if (
            (strpos($dispLower, 'prosecution') !== false || strpos($dispLower, 'prosecute') !== false) &&
            (strpos($dispLower, 'policy') !== false || strpos($dispLower, 'reform') !== false)
        ) {
            return 100;
        }
        
        // 75 = formal disciplinary action or recovery of funds
        if (
            strpos($dispLower, 'disciplinary') !== false ||
            strpos($dispLower, 'suspension') !== false ||
            strpos($dispLower, 'terminated') !== false ||
            strpos($dispLower, 'dismissed') !== false ||
            strpos($dispLower, 'recovered') !== false ||
            strpos($dispLower, 'refund') !== false ||
            strpos($dispLower, 'reimbursed') !== false
        ) {
            return 75;
        }
        
        // 50 = verbal warning issued
        if (
            strpos($dispLower, 'warning') !== false ||
            strpos($dispLower, 'cautioned') !== false ||
            strpos($dispLower, 'reprimand') !== false
        ) {
            return 50;
        }
        
        // 25 = admitted but no action
        if (
            strpos($dispLower, 'acknowledge') !== false ||
            strpos($dispLower, 'noted') !== false ||
            strpos($dispLower, 'aware') !== false
        ) {
            return 25;
        }
        
        // 0 = dismissed with no evidence
        if (
            strpos($dispLower, 'dismiss') !== false ||
            strpos($dispLower, 'unfounded') !== false ||
            strpos($dispLower, 'no evidence') !== false ||
            strpos($dispLower, 'unsubstantiated') !== false
        ) {
            return 0;
        }
        
        // Default moderate score
        return 40;
    }
    
    /**
     * Calculate timeliness score
     * 100 if within 30 days, minus 2 points per day overdue
     */
    private static function calculateTimelinessScore($submittedAt) {
        $submitted = strtotime($submittedAt);
        $now = time();
        $daysElapsed = floor(($now - $submitted) / 86400);
        
        if ($daysElapsed <= 30) {
            return 100;
        }
        
        $daysOverdue = $daysElapsed - 30;
        $score = 100 - ($daysOverdue * 2);
        
        return max(0, $score);
    }
    
    /**
     * Calculate transparency score
     * Based on evidence provided
     */
    private static function calculateTransparencyScore($agencyEvidencePath, $finalDisposition) {
        // No evidence uploaded = 0
        if (empty($agencyEvidencePath)) {
            return 0;
        }
        
        // Check if disposition mentions redacted/partial info
        $dispLower = strtolower($finalDisposition);
        if (strpos($dispLower, 'redacted') !== false || strpos($dispLower, 'partial') !== false) {
            return 50;
        }
        
        // Full investigation report + evidence = 100
        return 100;
    }
}
