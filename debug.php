<?php
// Fungsi untuk debugging
function debug_to_file($data, $clear = false) {
    $file = 'debug_log.txt';
    $mode = $clear ? 'w' : 'a';
    
    if (is_array($data) || is_object($data)) {
        $output = print_r($data, true);
    } else {
        $output = $data;
    }
    
    $output = "[" . date('Y-m-d H:i:s') . "] " . $output . "\n";
    file_put_contents($file, $output, FILE_APPEND);
}
?>