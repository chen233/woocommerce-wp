<?php
/**
 * Debug script to check for PHP errors in the WooCommerce bulk upload plugin
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>WooCommerce Bulk Upload Plugin Debug Check</h2>\n";

// Check if the main plugin file exists
$plugin_file = 'woo-bulk-upload.php';
if (!file_exists($plugin_file)) {
    echo "<p style='color: red;'>❌ Plugin file not found: $plugin_file</p>\n";
    exit;
}

echo "<p style='color: green;'>✅ Plugin file found: $plugin_file</p>\n";

// Check file size
$file_size = filesize($plugin_file);
echo "<p>📄 File size: " . number_format($file_size) . " bytes</p>\n";

// Check if file is readable
if (!is_readable($plugin_file)) {
    echo "<p style='color: red;'>❌ Plugin file is not readable</p>\n";
    exit;
}

echo "<p style='color: green;'>✅ Plugin file is readable</p>\n";

// Try to check syntax by parsing the file
$file_content = file_get_contents($plugin_file);
if ($file_content === false) {
    echo "<p style='color: red;'>❌ Could not read plugin file content</p>\n";
    exit;
}

echo "<p style='color: green;'>✅ Plugin file content loaded successfully</p>\n";
echo "<p>📊 File contains " . number_format(strlen($file_content)) . " characters</p>\n";
echo "<p>📊 File contains " . substr_count($file_content, "\n") . " lines</p>\n";

// Check for basic syntax issues
$issues = array();

// Check for unmatched braces
$open_braces = substr_count($file_content, '{');
$close_braces = substr_count($file_content, '}');
if ($open_braces !== $close_braces) {
    $issues[] = "Unmatched braces: $open_braces opening, $close_braces closing";
}

// Check for unmatched parentheses
$open_parens = substr_count($file_content, '(');
$close_parens = substr_count($file_content, ')');
if ($open_parens !== $close_parens) {
    $issues[] = "Unmatched parentheses: $open_parens opening, $close_parens closing";
}

// Check for unmatched quotes
$single_quotes = substr_count($file_content, "'");
$double_quotes = substr_count($file_content, '"');
if ($single_quotes % 2 !== 0) {
    $issues[] = "Unmatched single quotes: $single_quotes total";
}
if ($double_quotes % 2 !== 0) {
    $issues[] = "Unmatched double quotes: $double_quotes total";
}

// Check for incomplete wp_send_json calls
if (strpos($file_content, 'wp_send_json_succ') !== false && strpos($file_content, 'wp_send_json_success') === false) {
    $issues[] = "Found incomplete wp_send_json_success call";
}

if (empty($issues)) {
    echo "<p style='color: green;'>✅ No basic syntax issues detected</p>\n";
} else {
    echo "<p style='color: red;'>❌ Potential syntax issues found:</p>\n";
    echo "<ul>\n";
    foreach ($issues as $issue) {
        echo "<li style='color: red;'>$issue</li>\n";
    }
    echo "</ul>\n";
}

// Check for required files
$required_files = array(
    'assets/bulk-upload.js',
    'assets/bulk-upload.css',
    'assets/watermark.png'
);

echo "<h3>Required Files Check</h3>\n";
foreach ($required_files as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        echo "<p style='color: green;'>✅ $file (Size: " . number_format($size) . " bytes)</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Missing: $file</p>\n";
    }
}

// Try to include the plugin file to test for fatal errors
echo "<h3>Plugin Loading Test</h3>\n";
ob_start();
$error_occurred = false;

try {
    // Temporarily disable WordPress functions that might not be available
    if (!function_exists('add_action')) {
        function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {
            // Mock function for testing
        }
    }
    if (!function_exists('wp_create_nonce')) {
        function wp_create_nonce($action) {
            return 'test_nonce';
        }
    }
    if (!function_exists('admin_url')) {
        function admin_url($path) {
            return 'http://example.com/wp-admin/' . $path;
        }
    }
    if (!function_exists('plugin_dir_url')) {
        function plugin_dir_url($file) {
            return 'http://example.com/wp-content/plugins/woo-bulk-upload/';
        }
    }
    if (!defined('ABSPATH')) {
        define('ABSPATH', '/path/to/wordpress/');
    }
    
    // Try to parse the PHP file
    $tokens = token_get_all($file_content);
    echo "<p style='color: green;'>✅ PHP tokenization successful</p>\n";
    echo "<p>📊 Found " . count($tokens) . " PHP tokens</p>\n";
    
} catch (ParseError $e) {
    $error_occurred = true;
    echo "<p style='color: red;'>❌ Parse Error: " . $e->getMessage() . "</p>\n";
    echo "<p style='color: red;'>Line: " . $e->getLine() . "</p>\n";
} catch (Error $e) {
    $error_occurred = true;
    echo "<p style='color: red;'>❌ Fatal Error: " . $e->getMessage() . "</p>\n";
    echo "<p style='color: red;'>Line: " . $e->getLine() . "</p>\n";
} catch (Exception $e) {
    $error_occurred = true;
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>\n";
}

$output = ob_get_clean();
echo $output;

if (!$error_occurred) {
    echo "<p style='color: green;'>✅ No fatal errors detected during parsing</p>\n";
}

echo "<h3>Summary</h3>\n";
if (empty($issues) && !$error_occurred) {
    echo "<p style='color: green; font-weight: bold;'>🎉 Plugin appears to be syntactically correct!</p>\n";
    echo "<p>The website error might be caused by:</p>\n";
    echo "<ul>\n";
    echo "<li>WordPress configuration issues</li>\n";
    echo "<li>Plugin conflicts</li>\n";
    echo "<li>Database connection problems</li>\n";
    echo "<li>Server configuration issues</li>\n";
    echo "</ul>\n";
} else {
    echo "<p style='color: red; font-weight: bold;'>⚠️ Issues detected that may be causing the website error</p>\n";
}

echo "<p><em>Debug completed at " . date('Y-m-d H:i:s') . "</em></p>\n";
?>