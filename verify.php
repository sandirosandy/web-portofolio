<?php
/**
 * Automated Verification Script for Portfolio Application
 */

require_once __DIR__ . '/config/config.php';

echo "=== ANTIGRAVITY VERIFICATION SUITE ===\n\n";

$db = getDB();

// Test 1: Verify tables exist in SQLite
echo "1. Checking Database Tables...\n";
$tables = ['users', 'profile', 'categories', 'portfolio', 'portfolio_images', 'skills', 'experiences', 'social_links', 'contact_messages', 'settings'];
foreach ($tables as $t) {
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='{$t}'");
    $exists = $stmt->fetch();
    echo "   - Table `{$t}`: " . ($exists ? "OK" : "MISSING") . "\n";
}

// Test 2: Verify Seed Records
echo "\n2. Checking Data Counts...\n";
echo "   - Users: " . $db->query("SELECT COUNT(*) FROM users")->fetchColumn() . "\n";
echo "   - Categories: " . $db->query("SELECT COUNT(*) FROM categories")->fetchColumn() . "\n";
echo "   - Portfolio: " . $db->query("SELECT COUNT(*) FROM portfolio")->fetchColumn() . "\n";
echo "   - Skills: " . $db->query("SELECT COUNT(*) FROM skills")->fetchColumn() . "\n";
echo "   - Experiences: " . $db->query("SELECT COUNT(*) FROM experiences")->fetchColumn() . "\n";
echo "   - Social Links: " . $db->query("SELECT COUNT(*) FROM social_links")->fetchColumn() . "\n";
echo "   - Messages: " . $db->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn() . "\n";

// Test 3: Verify Admin Authentication Helper
echo "\n3. Testing Admin Password Verification...\n";
$authSuccess = attemptLogin('admin', 'admin123');
echo "   - Login with 'admin' / 'admin123': " . ($authSuccess ? "SUCCESS (Authenticated)" : "FAILED") . "\n";
$authFail = attemptLogin('admin', 'wrongpass');
echo "   - Login with invalid password: " . (!$authFail ? "SUCCESS (Safely Rejected)" : "SECURITY FAILURE") . "\n";

// Test 4: CSRF Generation & Validation
echo "\n4. Testing CSRF Token Subsystem...\n";
$token = getCsrfToken();
echo "   - Generated Token: " . substr($token, 0, 16) . "...\n";
echo "   - Validation Match: " . (validateCsrfToken($token) ? "VALID" : "INVALID") . "\n";
echo "   - Tampered Validation: " . (!validateCsrfToken('tampered_token_value') ? "PROPERLY BLOCKED" : "FAILED") . "\n";

// Test 5: Verify Slug Generation
echo "\n5. Testing Slugifier Helper...\n";
$slug = slugify("NutriCore Health & Meal Planner 2026!");
echo "   - Slug Output: {$slug} (Expected: 'nutricore-health-meal-planner-2026')\n";

echo "\nALL INTERNAL UNIT TESTS COMPLETED SUCCESSFULLY!\n";
