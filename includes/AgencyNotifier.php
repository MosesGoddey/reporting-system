<?php
/**
 * AgencyNotifier - Formal compulsion mechanism
 * Creates mandatory SLA notifications logged against agencies
 * Addresses Proposal Objective 1: "compel agencies to acknowledge and respond within timeframes"
 */

class AgencyNotifier {

    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Notify agency of a newly escalated case (compulsory acknowledgement demand)
     */
    public function notifyNewEscalation($reportId, $agencyName, $category, $location) {
        $dueBy = date('Y-m-d H:i:s', time() + (SLA_ACKNOWLEDGEMENT_HOURS * 3600));
        $message = "MANDATORY NOTIFICATION: Case {$reportId} has been escalated to your agency for investigation. "
                 . "Category: " . str_replace('_', ' ', $category) . ". Location: {$location}. "
                 . "You are REQUIRED to acknowledge receipt within 48 hours. "
                 . "Failure to acknowledge will trigger an escalation warning and public notification on the transparency dashboard.";

        $this->db->execute(
            "INSERT INTO agency_notifications (report_id, agency_name, notification_type, message, sent_at, response_due_by)
             VALUES (?, ?, 'new_escalation', ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE message = VALUES(message), sent_at = NOW(), response_due_by = VALUES(response_due_by)",
            [$reportId, $agencyName, $message, $dueBy]
        );
    }

    /**
     * Notify agency that acknowledgement is overdue (first enforcement warning)
     */
    public function notifyAcknowledgementOverdue($reportId, $agencyName, $hoursOverdue) {
        $message = "ENFORCEMENT WARNING – ACKNOWLEDGEMENT OVERDUE: Case {$reportId} was escalated to your agency "
                 . "{$hoursOverdue} hours ago. Your 48-hour acknowledgement deadline has PASSED. "
                 . "This constitutes a SERVICE LEVEL AGREEMENT VIOLATION. "
                 . "You must acknowledge this case IMMEDIATELY. Continued non-compliance will result in escalation "
                 . "to the National Assembly Public Petitions Committee and public flagging on the transparency dashboard.";

        $this->db->execute(
            "INSERT INTO agency_notifications (report_id, agency_name, notification_type, message, sent_at)
             VALUES (?, ?, 'acknowledgement_overdue', ?, NOW())",
            [$reportId, $agencyName, $message]
        );
    }

    /**
     * Notify agency that interim finding is overdue
     */
    public function notifyInterimOverdue($reportId, $agencyName, $daysOverdue) {
        $message = "ENFORCEMENT WARNING – INTERIM FINDING OVERDUE: Case {$reportId} requires an interim finding. "
                 . "Your 14-day deadline has been exceeded by {$daysOverdue} day(s). "
                 . "This is your final warning before automatic escalation to the ICPC Oversight Board. "
                 . "Submit your interim investigation findings immediately.";

        $this->db->execute(
            "INSERT INTO agency_notifications (report_id, agency_name, notification_type, message, sent_at)
             VALUES (?, ?, 'interim_overdue', ?, NOW())",
            [$reportId, $agencyName, $message]
        );
    }

    /**
     * Notify agency that final disposition is overdue
     */
    public function notifyFinalOverdue($reportId, $agencyName, $daysOverdue) {
        $message = "CRITICAL ENFORCEMENT NOTICE – FINAL DISPOSITION OVERDUE: Case {$reportId} has exceeded the "
                 . "30-day final disposition deadline by {$daysOverdue} day(s). "
                 . "This case has been automatically flagged for escalation to the Economic and Financial Crimes "
                 . "Commission (EFCC) and the National Assembly. Your agency's response rate has been updated on "
                 . "the public transparency dashboard. Submit your final disposition IMMEDIATELY.";

        $this->db->execute(
            "INSERT INTO agency_notifications (report_id, agency_name, notification_type, message, sent_at)
             VALUES (?, ?, 'final_overdue', ?, NOW())",
            [$reportId, $agencyName, $message]
        );
    }

    /**
     * Run automated enforcement scan - call this from cron or admin trigger
     * Returns array of actions taken
     */
    public static function runEnforcementScan() {
        $notifier = new self();
        $db       = Database::getInstance();
        $actions  = [];

        // 1. Escalated cases with no acknowledgement (> 48 hours)
        $noAck = $db->fetchAll("
            SELECT r.report_id, r.agency_offender, r.category, r.location,
                   TIMESTAMPDIFF(HOUR, COALESCE(er.escalated_at, r.submitted_at), NOW()) as hours_since
            FROM reports r
            LEFT JOIN escalated_reports er ON r.report_id = er.report_id
            WHERE r.status = 'Escalated'
              AND r.agency_acknowledged_at IS NULL
              AND TIMESTAMPDIFF(HOUR, COALESCE(er.escalated_at, r.submitted_at), NOW()) > 48
        ");

        foreach ($noAck as $row) {
            $notifier->notifyAcknowledgementOverdue($row['report_id'], $row['agency_offender'], $row['hours_since']);
            $db->execute(
                "UPDATE reports SET enforcement_escalation_level = 'First_Warning' WHERE report_id = ? AND enforcement_escalation_level = 'None'",
                [$row['report_id']]
            );
            $db->execute(
                "INSERT INTO enforcement_log (report_id, action_type, new_escalation_level, notification_sent, created_at)
                 VALUES (?, 'acknowledgement_warning', 'First_Warning', 1, NOW())",
                [$row['report_id']]
            );
            $actions[] = "Ack overdue warning sent for {$row['report_id']}";
        }

        // 2. Cases with no interim finding (> 14 days since submission)
        $noInterim = $db->fetchAll("
            SELECT report_id, agency_offender,
                   DATEDIFF(NOW(), submitted_at) as days_since
            FROM reports
            WHERE agency_acknowledged_at IS NOT NULL
              AND agency_interim_finding IS NULL
              AND DATEDIFF(NOW(), submitted_at) > 14
              AND status NOT IN ('Closed', 'Escalated')
        ");

        foreach ($noInterim as $row) {
            $notifier->notifyInterimOverdue($row['report_id'], $row['agency_offender'], $row['days_since'] - 14);
            $db->execute(
                "UPDATE reports SET enforcement_escalation_level = 'Second_Warning',
                 status = 'Overdue_Interim', updated_at = NOW()
                 WHERE report_id = ? AND enforcement_escalation_level IN ('None','First_Warning')",
                [$row['report_id']]
            );
            $actions[] = "Interim overdue warning sent for {$row['report_id']}";
        }

        // 3. Cases with no final disposition (> 30 days since submission)
        $noFinal = $db->fetchAll("
            SELECT report_id, agency_offender,
                   DATEDIFF(NOW(), submitted_at) as days_since
            FROM reports
            WHERE agency_final_disposition IS NULL
              AND DATEDIFF(NOW(), submitted_at) > 30
              AND status NOT IN ('Closed', 'Escalated')
        ");

        foreach ($noFinal as $row) {
            $notifier->notifyFinalOverdue($row['report_id'], $row['agency_offender'], $row['days_since'] - 30);
            $db->execute(
                "UPDATE reports SET enforcement_escalation_level = 'Escalated',
                 status = 'Escalated', escalated_at = NOW(), updated_at = NOW()
                 WHERE report_id = ? AND enforcement_escalation_level != 'Escalated'",
                [$row['report_id']]
            );
            $actions[] = "Final overdue auto-escalation for {$row['report_id']}";
        }

        return $actions;
    }
}
