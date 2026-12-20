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
    'tests/Regression/test_step12_saas_plans_and_subscription.php' => 'Step 12: Dynamic Plans, Subscription & Audit',
    'tests/Regression/test_step13_promo_events.php' => 'Step 13: Promo Events & Snapshot Billing',
];

echo "====================================================================\n";
echo "   SMART LAUNDRY SAAS PLATFORM - COMPREHENSIVE TEST RUNNER\n";
echo "====================================================================\n\n";

$allPassed = true;
$results = [];
$totalAssertions = 0;

foreach ($files as $file => $label) {
    echo ">> Executing {$label}...\n";
    $output = [];
    $returnCode = 0;
    exec("php {$file} 2>&1", $output, $returnCode);

    // Extract valid summary line and verify zero [FAIL] / uncaught errors
    $summary = '';
    $hasFailLine = false;
    $suitePassedCount = 0;

    foreach ($output as $line) {
        if (str_contains($line, '[FAIL]')) {
            $hasFailLine = true;
        }
    }

    foreach (array_reverse($output) as $line) {
        $trimmed = trim($line);
        if (preg_match('/(\d+)\s+PASSED,\s+(\d+)\s+FAILED/i', $trimmed, $m)) {
            $suitePassedCount = (int) $m[1];
            if ((int) $m[2] > 0 || $suitePassedCount === 0) {
                $hasFailLine = true;
            }
            $summary = $trimmed;
            break;
        }
        if (preg_match('/SUMMARY:\s+(\d+)\s+\/\s+(\d+)\s+tests passed/i', $trimmed, $m)) {
            $suitePassedCount = (int) $m[1];
            if ((int) $m[1] !== (int) $m[2] || (int) $m[2] === 0) {
                $hasFailLine = true;
            }
            $summary = $trimmed;
            break;
        }
    }

    $passed = ($returnCode === 0 && !$hasFailLine && $summary !== '');
    $results[$label] = $passed;
    if ($passed) {
        $totalAssertions += $suitePassedCount;
    }

    if (!$passed) {
        $allPassed = false;
        echo "   [FAILED] Error output:\n";
        echo implode("\n", array_slice($output, -15)) . "\n\n";
    } else {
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
    echo "\n>>> ALL {$totalAssertions} AUTOMATED REGRESSION & INTEGRATION TESTS PASSED! <<<\n";
    exit(0);
} else {
    echo "\n>>> SOME TEST SUITES FAILED! <<<\n";
    exit(1);
}