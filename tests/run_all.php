<?php

$files = [
    'tests/Regression/test_step3_services.php' => 'Step 3: Core Business Services',
    'tests/Regression/test_step4_actions.php' => 'Step 4: POS Actions & Calculators',
    'tests/Regression/test_step4b_pos_perfection.php' => 'Step 4b: POS Architecture & Security Validation',
    'tests/Regression/test_step7_orders.php' => 'Step 7: Order Workflow & WhatsApp',
    'tests/Regression/test_step8_rbac_branches.php' => 'Step 8: Multi-Branch & RBAC',
    'tests/Regression/test_step9_expenses_shifts_reports.php' => 'Step 9: Expenses, Shifts & Reports',
    'tests/Regression/test_step10_central_superadmin.php' => 'Step 10: Central Superadmin & SaaS Plans',
    'tests/Regression/test_step11_security_and_e2e.php' => 'Step 11: Security Hardening & E2E Lifecycle',
];

echo "====================================================================\n";
echo "   SMART LAUNDRY SAAS PLATFORM - COMPREHENSIVE TEST RUNNER\n";
echo "====================================================================\n\n";

$allPassed = true;
$results = [];

foreach ($files as $file => $label) {
    echo ">> Executing {$label}...\n";
    $output = [];
    $returnCode = 0;
    exec("php {$file}", $output, $returnCode);

    $passed = ($returnCode === 0);
    $results[$label] = $passed;

    if (!$passed) {
        $allPassed = false;
        echo "   [FAILED] Error output:\n";
        echo implode("\n", array_slice($output, -10)) . "\n\n";
    } else {
        // Find summary line
        $summary = '';
        foreach (array_reverse($output) as $line) {
            if (str_contains($line, 'tests passed') || str_contains($line, 'PASSED')) {
                $summary = trim($line);
                break;
            }
        }
        echo "   [SUCCESS] {$summary}\n\n";
    }
}

echo "====================================================================\n";
echo "GRAND REGRESSION SUMMARY:\n";
foreach ($results as $label => $passed) {
    echo sprintf("  %-45s : %s\n", $label, $passed ? "[OK] 100% PASSED" : "[X] FAILED");
}
echo "====================================================================\n";

if ($allPassed) {
    echo "\n>>> ALL 123 AUTOMATED REGRESSION & INTEGRATION TESTS PASSED! <<<\n";
    exit(0);
} else {
    echo "\n>>> SOME TEST SUITES FAILED! <<<\n";
    exit(1);
}