<?php
/**
 * Report Model - Handles all report database operations
 */

class Report {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create new report
     */
    public function create($data) {
        $reportId = $this->generateReportID();
        
        // Calculate credibility score
        if (class_exists('CredibilityScorer')) {
            $credibility = CredibilityScorer::calculateReportCredibility(
                $data['description'],
                $data['evidence_file'] ?? null,
                $data['evidence_path'] ?? null
            );
        } else {
            // Fallback if CredibilityScorer is missing
            $credibility = [
                'total_score' => 50,
                'evidence_score' => 20,
                'consistency_score' => 10,
                'corroboration_score' => 10,
                'detail_score' => 10
            ];
        }
        
        // Store as plain text (no encryption for easy access)
        $description = $data['description'];
        $agencyOffender = $data['agency_offender'];
        $evidencePath = $data['evidence_path'] ?? null;
        $location = $data['location'] ?? null;
        
        $sql = "INSERT INTO reports (
            report_id, category, agency_offender, description, evidence_path, location,
            report_credibility_score, evidence_score, consistency_score, 
            corroboration_score, detail_score, status, submitted_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW()
        )";
        
        $params = [
            $reportId,
            $data['category'],
            $agencyOffender,
            $description,
            $evidencePath,
            $location,
            $credibility['total_score'],
            $credibility['evidence_score'],
            $credibility['consistency_score'],
            $credibility['corroboration_score'],
            $credibility['detail_score']
        ];
        
        $result = $this->db->query($sql, $params);
        
        // Check if insert was successful
        if (!$result) {
            throw new Exception('Failed to save report to database');
        }
        
        // Add timeline entry
        $this->addTimeline($reportId, 'Pending', 'Report submitted successfully', 'system', 'Anonymous');
        
        return [
            'report_id' => $reportId,
            'credibility' => $credibility
        ];
    }
    
    /**
     * Generate unique report ID (16 characters with hyphens)
     * Format: RPT-XXXX-XXXX-XXXX
     */
    private function generateReportID() {
        $prefix = 'RPT';
        // Generate 12 random characters (3 groups of 4)
        $random = strtoupper(bin2hex(random_bytes(6))); // 12 characters
        return $prefix . '-' . substr($random, 0, 4) . '-' . substr($random, 4, 4) . '-' . substr($random, 8, 4);
    }
    
    /**
     * Get report by ID
     */
    public function getByReportId($reportId) {
        $sql = "SELECT * FROM reports WHERE report_id = ?";
        return $this->db->fetchOne($sql, [$reportId]);
    }
    
    /**
     * Get all reports (for admin)
     */
    public function getAll($filters = []) {
        $sql = "SELECT id, report_id, category, location, status, 
                       report_credibility_score, agency_action_credibility,
                       enforcement_escalation_level, assigned_to, submitted_at, updated_at
                FROM reports WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['category'])) {
            $sql .= " AND category = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['assigned_to'])) {
            $sql .= " AND assigned_to = ?";
            $params[] = $filters['assigned_to'];
        }
        
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = (int)$filters['limit'];
        }
        
        $sql .= " ORDER BY submitted_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Update report status
     */
    public function updateStatus($reportId, $newStatus, $note = null, $staffUsername = null) {
        $sql = "UPDATE reports SET status = ?, updated_at = NOW() WHERE report_id = ?";
        $this->db->execute($sql, [$newStatus, $reportId]);
        
        $createdBy = $staffUsername ?? 'System';
        $this->addTimeline($reportId, $newStatus, $note, 'staff', $createdBy);
    }
    
    /**
     * Assign report to staff
     */
    public function assign($reportId, $staffId, $assignedBy) {
        $sql = "UPDATE reports SET assigned_to = ?, assigned_by = ?, assigned_at = NOW(), 
                       status = 'Under_Review', updated_at = NOW() 
                WHERE report_id = ?";
        
        $this->db->execute($sql, [$staffId, $assignedBy, $reportId]);
        
        // Add timeline entry
        $this->addTimeline($reportId, 'Under_Review', 'Report assigned to staff member', 'staff', 'Admin');
    }
    
    /**
     * Add timeline entry
     */
    public function addTimeline($reportId, $status, $note, $noteType = 'staff', $createdBy = null) {
        $sql = "INSERT INTO report_timeline (report_id, status, note, note_type, created_by, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $this->db->execute($sql, [$reportId, $status, $note, $noteType, $createdBy]);
    }
    
    /**
     * Get report timeline
     */
    public function getTimeline($reportId) {
        $sql = "SELECT * FROM report_timeline WHERE report_id = ? ORDER BY created_at ASC";
        return $this->db->fetchAll($sql, [$reportId]);
    }
    
    /**
     * Get reports by status
     */
    public function getByStatus($status, $limit = 50) {
        $sql = "SELECT report_id, category, location, status, report_credibility_score, submitted_at 
                FROM reports 
                WHERE status = ? 
                ORDER BY submitted_at DESC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$status, $limit]);
    }
    
    /**
     * Get reports assigned to a specific staff
     */
    public function getAssignedToStaff($staffId, $limit = 50) {
        $sql = "SELECT report_id, category, location, status, report_credibility_score, submitted_at 
                FROM reports 
                WHERE assigned_to = ? 
                ORDER BY submitted_at DESC 
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$staffId, $limit]);
    }
    
    /**
     * Get dashboard statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total reports
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports");
        $stats['total'] = $result['total'] ?? 0;
        
        // Pending
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Pending'");
        $stats['pending'] = $result['total'] ?? 0;
        
        // Under Review
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Under_Review'");
        $stats['under_review'] = $result['total'] ?? 0;
        
        // Investigation
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Investigation'");
        $stats['investigation'] = $result['total'] ?? 0;
        
        // Awaiting Response
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Awaiting_Agency_Response'");
        $stats['awaiting_response'] = $result['total'] ?? 0;
        
        // Closed
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Closed'");
        $stats['closed'] = $result['total'] ?? 0;
        
        // Escalated
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Escalated'");
        $stats['escalated'] = $result['total'] ?? 0;
        
        // Average credibility
        $result = $this->db->fetchOne("SELECT AVG(report_credibility_score) as avg FROM reports WHERE report_credibility_score IS NOT NULL");
        $stats['avg_report_credibility'] = round($result['avg'] ?? 0);
        
        // This month
        $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE MONTH(submitted_at) = MONTH(NOW()) AND YEAR(submitted_at) = YEAR(NOW())");
        $stats['this_month'] = $result['total'] ?? 0;
        
        // Average resolution days
        $result = $this->db->fetchOne("SELECT AVG(DATEDIFF(updated_at, submitted_at)) as avg_days FROM reports WHERE status = 'Closed' AND updated_at IS NOT NULL");
        $stats['avg_resolution_days'] = round($result['avg_days'] ?? 0);
        
        return $stats;
    }
    
    /**
     * Escalate report to external oversight body
     */
    public function escalate($reportId, $reason, $escalateTo) {
        // Update report status and escalation level
        $this->db->execute(
            "UPDATE reports SET status = 'Escalated', enforcement_escalation_level = 'Escalated',
             escalated_at = NOW(), escalated_to = ?, updated_at = NOW() WHERE report_id = ?",
            [$escalateTo, $reportId]
        );

        // Insert into escalated_reports table
        $this->db->execute(
            "INSERT INTO escalated_reports (report_id, escalation_reason, escalated_to_agency, status, escalated_at)
             VALUES (?, ?, ?, 'pending', NOW())
             ON DUPLICATE KEY UPDATE escalation_reason = VALUES(escalation_reason),
             escalated_to_agency = VALUES(escalated_to_agency), status = 'pending', escalated_at = NOW()",
            [$reportId, $reason, $escalateTo]
        );

        // Log enforcement action
        $this->db->execute(
            "INSERT INTO enforcement_log (report_id, action_type, new_escalation_level, created_at)
             VALUES (?, 'escalated', 'Escalated', NOW())",
            [$reportId]
        );

        // Add timeline entry
        $this->addTimeline($reportId, 'Escalated', "Escalated to {$escalateTo}. Reason: {$reason}", 'escalation', 'System');
    }

    /**
     * Alias for getStats() - used by admin dashboard
     */
    public function getDashboardStats() {
        return $this->getStats();
    }

    /**
     * Delete report (admin only)
     */
    public function delete($reportId) {
        // First delete timeline entries
        $this->db->execute("DELETE FROM report_timeline WHERE report_id = ?", [$reportId]);
        
        // Then delete the report
        $result = $this->db->execute("DELETE FROM reports WHERE report_id = ?", [$reportId]);
        
        return $result > 0;
    }
    
    /**
     * Get report count by category
     */
    public function getCountByCategory() {
        $sql = "SELECT category, COUNT(*) as count FROM reports GROUP BY category ORDER BY count DESC";
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Get monthly report trend
     */
    public function getMonthlyTrend($months = 6) {
        $sql = "SELECT 
                    DATE_FORMAT(submitted_at, '%Y-%m') as month,
                    COUNT(*) as count
                FROM reports 
                WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
                GROUP BY DATE_FORMAT(submitted_at, '%Y-%m')
                ORDER BY month ASC";
        
        return $this->db->fetchAll($sql, [$months]);
    }
}
?>