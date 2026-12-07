<?php
/**
 * DEMO DATA GENERATOR
 * Creates sample reports for testing the system
 * 
 * Usage: php generate_demo_data.php
 * 
 * WARNING: Only use in development/testing environments!
 */

require_once __DIR__ . '/config/config.php';

if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

echo "===========================================\n";
echo "DEMO DATA GENERATOR\n";
echo "===========================================\n\n";

$db = Database::getInstance();
$reportModel = new Report();

// Sample data sets
$categories = [
    'Bribery', 'Embezzlement', 'Procurement_Fraud', 'Nepotism', 
    'Extortion', 'Police_Misconduct', 'Healthcare_Corruption', 
    'Education_Corruption', 'Land_Grabbing', 'Other'
];

$locations = [
    'Lagos', 'Abuja', 'Kano', 'Ibadan', 'Port Harcourt', 
    'Benin City', 'Kaduna', 'Jos', 'Enugu', 'Calabar'
];

$agencies = [
    'Lagos State Ministry of Health',
    'Federal Road Safety Corps (FRSC)',
    'Nigerian Police Force - Zone 2',
    'Abuja Municipal Area Council',
    'Nigerian Customs Service - Port Harcourt',
    'State Universal Basic Education Board',
    'Federal Ministry of Works',
    'Nigerian Immigration Service',
    'State Water Corporation',
    'Local Government Primary Healthcare'
];

$descriptions = [
    "I was asked to pay N50,000 bribe to process my business license which should be free according to the law. The official said this was a 'processing fee' but there is no receipt. I have screenshots of the WhatsApp conversation where he requested the money. When I refused, my application was marked as 'pending documents' even though I submitted everything required.",
    
    "Contract was awarded to the minister's brother-in-law for N250 million for road construction. No competitive bidding process. The company was registered just 2 months before the contract award. I have copies of the company registration documents and the contract award letter. The road project has not started 6 months after the contract was signed.",
    
    "Police officers at checkpoint demand N2,000 from every commercial vehicle daily. They threaten to impound vehicles if drivers refuse. This has been happening for over 3 months at the Ojota checkpoint. I have video recordings of the officers collecting money and their badge numbers are visible. Multiple drivers are willing to testify.",
    
    "Hospital staff refused to attend to my mother in emergency unless we paid N15,000 'deposit' upfront. She was having a heart attack. When we said we didn't have cash, they made us wait 2 hours. I have the hospital's own records showing the delay. This violates the Patients' Bill of Rights.",
    
    "Teacher demands N20,000 per student for 'extra lessons' to pass the final exam. Students who don't pay are failed regardless of performance. I have bank transfer receipts and text messages from the teacher. My child scored 85% on practice tests but was marked 45% on the final exam after we refused to pay.",
    
    "Land allocation office sold the same plot to three different people. Each paid N5 million. The surveyor-general's office confirmed only one valid title. The other two are forgeries but the officials involved have not been disciplined. I have all three Certificate of Occupancy documents with sequential serial numbers but different names.",
    
    "Immigration officers at the airport demand $100 to 'fast-track' passport processing. The official processing time is 6 weeks but they promise 2 weeks if you pay. I recorded the conversation on my phone. The officer's name tag shows 'Inspector David Okon' and his office number.",
    
    "Water supply contract awarded for N180 million but no water is flowing. The contractor billed 100% completion but pipes are not even buried yet. I have photos showing exposed pipes stacked at the site. Project completion certificate was signed by the local government chairman who is the contractor's uncle.",
    
    "School feeding program allocated N45 million for 5,000 students. Children receive only bread and water twice a week. I calculated that the actual food cost is less than N8 million annually. Headmaster drives a new car purchased during the program. I have the school's food supplier invoices showing massive overpricing.",
    
    "Building permit approved for 12-story building on land zoned for maximum 4 stories. The developer paid N10 million 'facilitation fee' to the town planning officer. I have the zone classification map and the illegal approval letter. The building is now under construction and poses safety risk to the entire street."
];

echo "This will generate 10 sample corruption reports.\n";
echo "Continue? (yes/no): ";
$handle = fopen("php://stdin", "r");
$line = fgets($handle);
if (trim($line) != 'yes') {
    echo "Cancelled.\n";
    exit(0);
}

echo "\nGenerating demo reports...\n\n";

$createdReports = [];

for ($i = 0; $i < 10; $i++) {
    // Random report details
    $category = $categories[array_rand($categories)];
    $location = $locations[array_rand($locations)];
    $agency = $agencies[array_rand($agencies)];
    $description = $descriptions[$i % count($descriptions)];
    
    // Vary submission dates (some old, some recent)
    $daysAgo = rand(1, 45);
    
    try {
        $reportId = Security::generateReportID();
        
        // Calculate credibility
        $credibility = CredibilityScorer::calculateReportCredibility(
            $description,
            null,
            null
        );
        
        // Encrypt sensitive fields
        $encryptedDescription = Security::encrypt($description);
        $encryptedAgency = Security::encrypt($agency);
        
        // Insert with varied dates
        $sql = "INSERT INTO reports (
            report_id, category, agency_offender, description, evidence_path, location,
            report_credibility_score, evidence_score, consistency_score, 
            corroboration_score, detail_score, status, 
            submitted_at, updated_at
        ) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, 'Pending', 
                  DATE_SUB(NOW(), INTERVAL ? DAY), 
                  DATE_SUB(NOW(), INTERVAL ? DAY))";
        
        $db->execute($sql, [
            $reportId,
            $category,
            $encryptedAgency,
            $encryptedDescription,
            $location,
            $credibility['total_score'],
            $credibility['evidence_score'],
            $credibility['consistency_score'],
            $credibility['corroboration_score'],
            $credibility['detail_score'],
            $daysAgo,
            $daysAgo
        ]);
        
        // Add timeline
        $reportModel->addTimeline($reportId, 'Pending', 'Demo report created', 'system', 'Demo Generator');
        
        // Randomly acknowledge some reports
        if ($daysAgo > 3 && rand(0, 1) == 1) {
            $db->execute(
                "UPDATE reports SET 
                 agency_acknowledged_at = DATE_SUB(NOW(), INTERVAL ? DAY),
                 status = 'Under_Review'
                 WHERE report_id = ?",
                [$daysAgo - 2, $reportId]
            );
            $reportModel->addTimeline($reportId, 'Under_Review', 'Agency acknowledged', 'agency_response', 'Demo Agency');
        }
        
        // Randomly add interim findings to some
        if ($daysAgo > 15 && rand(0, 2) == 1) {
            $interimFinding = "Preliminary investigation underway. Witnesses being interviewed. Evidence being reviewed by legal team.";
            $db->execute(
                "UPDATE reports SET 
                 agency_interim_finding = ?
                 WHERE report_id = ?",
                [Security::encrypt($interimFinding), $reportId]
            );
            $reportModel->addTimeline($reportId, 'Investigation', 'Interim findings submitted', 'agency_response', 'Demo Agency');
        }
        
        // Randomly close some reports
        if ($daysAgo > 30 && rand(0, 3) == 1) {
            $disposition = "After thorough investigation, the officer has been suspended and will face disciplinary hearing. Refund of N50,000 processed to complainant. Policy changes implemented to prevent future occurrences.";
            
            $credibilityScore = CredibilityScorer::calculateAgencyCredibility(
                $disposition,
                date('Y-m-d H:i:s', strtotime("-{$daysAgo} days")),
                null
            );
            
            $db->execute(
                "UPDATE reports SET 
                 agency_final_disposition = ?,
                 agency_action_credibility = ?,
                 status = 'Closed'
                 WHERE report_id = ?",
                [Security::encrypt($disposition), $credibilityScore['total_score'], $reportId]
            );
            $reportModel->addTimeline($reportId, 'Closed', 'Final disposition submitted - case closed', 'agency_response', 'Demo Agency');
        }
        
        $createdReports[] = $reportId;
        
        echo "✓ Created report: {$reportId} - {$category} in {$location} ({$daysAgo} days ago)\n";
        
    } catch (Exception $e) {
        echo "✗ Error creating report: " . $e->getMessage() . "\n";
    }
}

echo "\n===========================================\n";
echo "DEMO DATA GENERATION COMPLETE\n";
echo "===========================================\n";
echo "Reports created: " . count($createdReports) . "\n\n";

echo "You can now:\n";
echo "1. Visit the public dashboard to see statistics\n";
echo "2. Track any report using these IDs:\n";
foreach (array_slice($createdReports, 0, 5) as $id) {
    echo "   - {$id}\n";
}
echo "\n3. Login to admin panel to see the dashboard\n";
echo "4. Run the escalation cron manually to test enforcement\n";
echo "\n===========================================\n";
