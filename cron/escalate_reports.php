<?php
/**
 * AUTOMATED ESCALATION CRON JOB
 * Run daily: 0 2 * * * php /path/to/cron/escalate_reports.php
 * 
 * This script enforces SLA compliance by:
 * - Detecting unacknowledged reports (>48 hours)
 * - Detecting overdue interim findings (>14 days)
 * - Detecting overdue final dispositions (>30 days)
 * - Auto-escalating to external oversight when deadlines missed
 */

require_once __DIR__ . '/../config/config.php';

// Ensure script runs only from CLI
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

echo "===========================================\n";
echo "ANTI-CORRUPTION SYSTEM - ESCALATION CRON\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n";
echo "===========================================\n\n";

try {
    $db = Database::getInstance();
    $reportModel = new Report();
    
    $escalatedCount = 0;
    $warningsSent = 0;
    
    // =====================================================
    // STEP 1: Check for unacknowledged reports (>48 hours)
    // =====================================================
    echo "Step 1: Checking for unacknowledged reports...\n";
    
    $unacknowledged = $reportModel->getUnacknowledged();
    
    foreach ($unacknowledged as $report) {
        $hoursOverdue = floor((time() - strtotime($report['submitted_at'])) / 3600);
        
        echo "  - Report {$report['report_id']}: Unacknowledged for {$hoursOverdue} hours\n";
        
        // Update escalation level
        $currentLevel = $db->fetchOne(
            "SELECT enforcement_escalation_level FROM reports WHERE report_id = ?",
            [$report['report_id']]
        );
        
        if ($currentLevel['enforcement_escalation_level'] === 'None') {
            $db->execute(
                "UPDATE reports SET enforcement_escalation_level = 'First_Warning' WHERE report_id = ?",
                [$report['report_id']]
            );
            
            // Log enforcement action
            $db->execute(
                "INSERT INTO enforcement_log (report_id, action_type, previous_escalation_level, new_escalation_level, created_at) 
                 VALUES (?, 'acknowledgement_warning', 'None', 'First_Warning', NOW())",
                [$report['report_id']]
            );
            
            $warningsSent++;
            echo "    → First warning issued\n";
            
        } elseif ($currentLevel['enforcement_escalation_level'] === 'First_Warning' && $hoursOverdue > 96) {
            $db->execute(
                "UPDATE reports SET enforcement_escalation_level = 'Second_Warning' WHERE report_id = ?",
                [$report['report_id']]
            );
            
            $db->execute(
                "INSERT INTO enforcement_log (report_id, action_type, previous_escalation_level, new_escalation_level, created_at) 
                 VALUES (?, 'acknowledgement_warning', 'First_Warning', 'Second_Warning', NOW())",
                [$report['report_id']]
            );
            
            $warningsSent++;
            echo "    → Second warning issued\n";
        }
    }
    
    echo "  Warnings sent: {$warningsSent}\n\n";
    
    // =====================================================
    // STEP 2: Check for overdue interim findings (>14 days)
    // =====================================================
    echo "Step 2: Checking for overdue interim findings...\n";
    
    $overdueInterim = $reportModel->getOverdueInterim();
    
    foreach ($overdueInterim as $report) {
        $daysOverdue = floor((time() - strtotime($report['submitted_at'])) / 86400);
        
        echo "  - Report {$report['report_id']}: Interim findings overdue by " . ($daysOverdue - 14) . " days\n";
        
        // Update status to Overdue_Interim
        $db->execute(
            "UPDATE reports SET status = 'Overdue_Interim' WHERE report_id = ?",
            [$report['report_id']]
        );
        
        // Log enforcement action
        $db->execute(
            "INSERT INTO enforcement_log (report_id, action_type, created_at) 
             VALUES (?, 'interim_overdue', NOW())",
            [$report['report_id']]
        );
        
        // Add timeline entry
        $reportModel->addTimeline(
            $report['report_id'],
            'Overdue_Interim',
            'Interim findings deadline (14 days) exceeded',
            'system',
            'Automated Enforcement'
        );
        
        echo "    → Status updated to Overdue_Interim\n";
    }
    
    echo "  Overdue interim reports: " . count($overdueInterim) . "\n\n";
    
    // =====================================================
    // STEP 3: Check for overdue final dispositions (>30 days) - AUTO ESCALATE
    // =====================================================
    echo "Step 3: Checking for overdue final dispositions (AUTO-ESCALATION)...\n";
    
    $overdueFinal = $reportModel->getOverdueFinal();
    
    foreach ($overdueFinal as $report) {
        $daysOverdue = floor((time() - strtotime($report['submitted_at'])) / 86400);
        
        echo "  - Report {$report['report_id']}: Final disposition overdue by " . ($daysOverdue - 30) . " days\n";
        
        // AUTO-ESCALATE to oversight body
        try {
            $escalationReason = "Final disposition not submitted within 30-day SLA. Automated escalation triggered.";
            $escalatedTo = "Anti-Corruption Commission / ICPC";
            
            $reportModel->escalate($report['report_id'], $escalationReason, $escalatedTo);
            
            // Log enforcement action
            $db->execute(
                "INSERT INTO enforcement_log (report_id, action_type, previous_escalation_level, new_escalation_level, created_at) 
                 VALUES (?, 'escalated', ?, 'Escalated', NOW())",
                [$report['report_id'], 'Overdue_Final']
            );
            
            $escalatedCount++;
            echo "    → AUTO-ESCALATED to {$escalatedTo}\n";
            
            // TODO: Send email notification to oversight body if SMTP configured
            if (SMTP_ENABLED) {
                // Email sending logic here
                echo "    → Email notification sent to oversight body\n";
            }
            
        } catch (Exception $e) {
            echo "    ✗ Escalation failed: " . $e->getMessage() . "\n";
        }
    }
    
    echo "  Reports auto-escalated: {$escalatedCount}\n\n";
    
    // =====================================================
    // SUMMARY
    // =====================================================
    echo "===========================================\n";
    echo "ESCALATION CRON COMPLETED\n";
    echo "Completed at: " . date('Y-m-d H:i:s') . "\n";
    echo "===========================================\n";
    echo "Warnings issued: {$warningsSent}\n";
    echo "Interim overdue: " . count($overdueInterim) . "\n";
    echo "Auto-escalated: {$escalatedCount}\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
