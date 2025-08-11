<?php
function show_message($message, $type = 'info') {
    if ($message) {
        echo "\n        <div class='message-box $type' id='alertBox'>\n            $message\n        </div>\n        ";
    }
}
?> 