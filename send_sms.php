<?php

function sendNotificationSms($recipientPhoneNumber, $message) {
    // Phone number formatting
    $recipientPhoneNumber = preg_replace('/[^0-9+]/', '', $recipientPhoneNumber);
    if (strlen($recipientPhoneNumber) == 10 && substr($recipientPhoneNumber, 0, 1) !== '+') {
        $recipientPhoneNumber = '+91' . $recipientPhoneNumber;
    } elseif (substr($recipientPhoneNumber, 0, 1) !== '+') {
         $recipientPhoneNumber = '+' . $recipientPhoneNumber;
    }

    // Securely prepare arguments for the command line
    $safeRecipient = escapeshellarg($recipientPhoneNumber);
    $safeMessage = escapeshellarg($message);

    // --- CRITICAL: ENSURE THIS IS YOUR CORRECT PYTHON PATH ---
    // Find this path by running `where python` in your cmd.
    // Remember to use double backslashes (\\).
    $pythonPath = 'C:\\Users\\Admin\\AppData\\Local\\Programs\\Python\\Python313\\python.exe'; // <-- DOUBLE-CHECK THIS PATH!

    // Get the full path to the python script
    $scriptPath = __DIR__ . DIRECTORY_SEPARATOR . "send_sms.py";

    // Build the final, robust command
    $command = $pythonPath . " " . $scriptPath . " " . $safeRecipient . " " . $safeMessage;

    // Execute the command and log any output to your server's log file for debugging.
    $output = shell_exec($command . ' 2>&1');
    if ($output) {
        // This will write to C:\xampp\apache\logs\error.log
        error_log("Python SMS Script Output: " . $output);
    }
}
?>