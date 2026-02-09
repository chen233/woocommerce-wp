<?php
// Simple syntax test
echo "PHP syntax test - if you see this, PHP is working";

// Test if the main plugin file has syntax errors
$file = 'woo-bulk-upload.php';
if (file_exists($file)) {
    echo "\nPlugin file exists: " . $file;
    
    // Try to include the file to test for syntax errors
    ob_start();
    $error = false;
    try {
        include_once $file;
        echo "\nPlugin file loaded successfully";
    } catch (ParseError $e) {
        $error = true;
        echo "\nParse Error: " . $e->getMessage();
        echo "\nLine: " . $e->getLine();
    } catch (Error $e) {
        $error = true;
        echo "\nFatal Error: " . $e->getMessage();
        echo "\nLine: " . $e->getLine();
    } catch (Exception $e) {
        $error = true;
        echo "\nException: " . $e->getMessage();
    }
    $output = ob_get_clean();
    echo $output;
    
    if (!$error) {
        echo "\nNo syntax errors detected!";
    }
} else {
    echo "\nPlugin file not found: " . $file;
}
?>