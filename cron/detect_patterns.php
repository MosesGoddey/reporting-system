<?php
/**
 * PATTERN DETECTION CRON JOB
 * Run weekly: 0 3 * * 0 php /path/to/cron/detect_patterns.php
 * 
 * Analyzes reports to detect:
 * - Repeat offenders (same individual/agency in 3+ reports)
 * - Corruption hotspots (same location with 5+ reports)
 * - Systemic failures (same category with 10+ unresolved reports)
 * - Agency patterns (single agency with 20+ reports and low credibility)
 */

require_once __DIR__ . '/../config/config.php';

// Ensure script runs only from CLI
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

echo "===========================================\n";
echo "PATTERN DETECTION ANALYSIS\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n";
echo "===========================================\n\n";

try {
    $db = Database::getInstance();
    
    $patternsDetected = 0;
    
    // =====================================================
    // PATTERN 1: Repeat Offenders
    // Same agency_offender mentioned in 3+ reports within 12 months
    // =====================================================
    echo "Pattern 1: Detecting repeat offenders...\n";
    
    $sql = "SELECT agency_offender, COUNT(*) as report_count, 
                   MIN(submitted_at) as first_report, MAX(submitted_at) as last_report
            FROM reports
            WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY agency_offender
            HAVING report_count >= ?";
    
    $repeatOffenders = $db->fetchAll($sql, [PATTERN_REPEAT_OFFENDER_THRESHOLD]);
    
    foreach ($repeatOffenders as $offender) {
        // Decrypt agency_offender name
        $offenderName = Security::decrypt($offender['agency_offender']);
        
        // Check if pattern already exists and is active
        $existingPattern = $db->fetchOne(
            "SELECT id FROM pattern_alerts 
             WHERE pattern_type = 'repeat_offender' 
             AND entity_name = ? 
             AND status = 'active'",
            [$offenderName]
        );
        
        if (!$existingPattern) {
            // Determine severity
            $severity = 'medium';
            if ($offender['report_count'] >= 10) $severity = 'critical';
            elseif ($offender['report_count'] >= 5) $severity = 'high';
            
            // Insert new pattern alert
            $db->execute(
                "INSERT INTO pattern_alerts 
                 (pattern_type, entity_name, entity_type, report_count, first_report_date, last_report_date, severity, status, created_at) 
                 VALUES ('repeat_offender', ?, 'individual/agency', ?, ?, ?, ?, 'active', NOW())",
                [
                    $offenderName,
                    $offender['report_count'],
                    date('Y-m-d', strtotime($offender['first_report'])),
                    date('Y-m-d', strtotime($offender['last_report'])),
                    $severity
                ]
            );
            
            $patternsDetected++;
            echo "  → REPEAT OFFENDER DETECTED: {$offenderName} ({$offender['report_count']} reports) - Severity: {$severity}\n";
        }
    }
    
    echo "  Repeat offenders found: " . count($repeatOffenders) . "\n\n";
    
    // =====================================================
    // PATTERN 2: Corruption Hotspots
    // Same location with 5+ reports in 6 months
    // =====================================================
    echo "Pattern 2: Detecting corruption hotspots...\n";
    
    $sql = "SELECT location, COUNT(*) as report_count,
                   MIN(submitted_at) as first_report, MAX(submitted_at) as last_report
            FROM reports
            WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            AND location IS NOT NULL
            GROUP BY location
            HAVING report_count >= ?";
    
    $hotspots = $db->fetchAll($sql, [PATTERN_HOTSPOT_THRESHOLD]);
    
    foreach ($hotspots as $hotspot) {
        // Check if pattern already exists
        $existingPattern = $db->fetchOne(
            "SELECT id FROM pattern_alerts 
             WHERE pattern_type = 'hotspot' 
             AND entity_name = ? 
             AND status = 'active'",
            [$hotspot['location']]
        );
        
        if (!$existingPattern) {
            // Determine severity
            $severity = 'medium';
            if ($hotspot['report_count'] >= 20) $severity = 'critical';
            elseif ($hotspot['report_count'] >= 10) $severity = 'high';
            
            // Insert new pattern alert
            $db->execute(
                "INSERT INTO pattern_alerts 
                 (pattern_type, entity_name, entity_type, report_count, first_report_date, last_report_date, severity, status, created_at) 
                 VALUES ('hotspot', ?, 'location', ?, ?, ?, ?, 'active', NOW())",
                [
                    $hotspot['location'],
                    $hotspot['report_count'],
                    date('Y-m-d', strtotime($hotspot['first_report'])),
                    date('Y-m-d', strtotime($hotspot['last_report'])),
                    $severity
                ]
            );
            
            $patternsDetected++;
            echo "  → HOTSPOT DETECTED: {$hotspot['location']} ({$hotspot['report_count']} reports) - Severity: {$severity}\n";
        }
    }
    
    echo "  Hotspots found: " . count($hotspots) . "\n\n";
    
    // =====================================================
    // PATTERN 3: Systemic Failures
    // Same category with 10+ unresolved reports (not closed within 60 days)
    // =====================================================
    echo "Pattern 3: Detecting systemic failures...\n";
    
    $sql = "SELECT category, COUNT(*) as report_count,
                   MIN(submitted_at) as first_report, MAX(submitted_at) as last_report
            FROM reports
            WHERE submitted_at <= DATE_SUB(NOW(), INTERVAL 60 DAY)
            AND status NOT IN ('Closed')
            GROUP BY category
            HAVING report_count >= ?";
    
    $systemicFailures = $db->fetchAll($sql, [PATTERN_SYSTEMIC_FAILURE_THRESHOLD]);
    
    foreach ($systemicFailures as $failure) {
        // Check if pattern already exists
        $existingPattern = $db->fetchOne(
            "SELECT id FROM pattern_alerts 
             WHERE pattern_type = 'systemic_failure' 
             AND entity_name = ? 
             AND status = 'active'",
            [$failure['category']]
        );
        
        if (!$existingPattern) {
            // Determine severity
            $severity = 'high'; // Systemic failures are always high or critical
            if ($failure['report_count'] >= 50) $severity = 'critical';
            
            // Insert new pattern alert
            $db->execute(
                "INSERT INTO pattern_alerts 
                 (pattern_type, entity_name, entity_type, report_count, first_report_date, last_report_date, severity, status, created_at) 
                 VALUES ('systemic_failure', ?, 'category', ?, ?, ?, ?, 'active', NOW())",
                [
                    $failure['category'],
                    $failure['report_count'],
                    date('Y-m-d', strtotime($failure['first_report'])),
                    date('Y-m-d', strtotime($failure['last_report'])),
                    $severity
                ]
            );
            
            $patternsDetected++;
            echo "  → SYSTEMIC FAILURE DETECTED: {$failure['category']} ({$failure['report_count']} unresolved reports) - Severity: {$severity}\n";
        }
    }
    
    echo "  Systemic failures found: " . count($systemicFailures) . "\n\n";
    
    // =====================================================
    // PATTERN 4: Agency Patterns
    // Single agency with 20+ reports and avg credibility < 30
    // =====================================================
    echo "Pattern 4: Detecting problematic agencies...\n";
    
    $sql = "SELECT agency_offender, COUNT(*) as report_count,
                   AVG(report_credibility_score) as avg_credibility,
                   MIN(submitted_at) as first_report, MAX(submitted_at) as last_report
            FROM reports
            WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY agency_offender
            HAVING report_count >= ? AND avg_credibility < 30";
    
    $agencyPatterns = $db->fetchAll($sql, [PATTERN_AGENCY_THRESHOLD]);
    
    foreach ($agencyPatterns as $agency) {
        $agencyName = Security::decrypt($agency['agency_offender']);
        
        // Check if pattern already exists
        $existingPattern = $db->fetchOne(
            "SELECT id FROM pattern_alerts 
             WHERE pattern_type = 'agency_pattern' 
             AND entity_name = ? 
             AND status = 'active'",
            [$agencyName]
        );
        
        if (!$existingPattern) {
            $severity = 'critical'; // Always critical if many reports with low credibility
            
            // Insert new pattern alert
            $db->execute(
                "INSERT INTO pattern_alerts 
                 (pattern_type, entity_name, entity_type, report_count, first_report_date, last_report_date, severity, status, created_at) 
                 VALUES ('agency_pattern', ?, 'agency', ?, ?, ?, ?, 'active', NOW())",
                [
                    $agencyName,
                    $agency['report_count'],
                    date('Y-m-d', strtotime($agency['first_report'])),
                    date('Y-m-d', strtotime($agency['last_report'])),
                    $severity
                ]
            );
            
            $patternsDetected++;
            echo "  → AGENCY PATTERN DETECTED: {$agencyName} ({$agency['report_count']} reports, avg credibility: " . 
                 round($agency['avg_credibility']) . ") - Severity: {$severity}\n";
        }
    }
    
    echo "  Agency patterns found: " . count($agencyPatterns) . "\n\n";
    
    // =====================================================
    // SUMMARY
    // =====================================================
    echo "===========================================\n";
    echo "PATTERN DETECTION COMPLETED\n";
    echo "Completed at: " . date('Y-m-d H:i:s') . "\n";
    echo "===========================================\n";
    echo "New patterns detected: {$patternsDetected}\n";
    echo "Total active alerts: " . $db->fetchOne("SELECT COUNT(*) as c FROM pattern_alerts WHERE status = 'active'")['c'] . "\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
