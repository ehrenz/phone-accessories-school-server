<?php

# function: contains all helper functions for the project

if(!function_exists('e')) {
    function e($value) {
        # if the value is null, return an empty string to prevent PHP 8.x warnings
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

# function to format the price and amount (for example, 1000 becomes 1,000 TWD)
if (!function_exists('format_money')) {
    function format_money($amount) {
        return number_format($amount, 0, ',', ',') . ' TWD';
    }
}

# function to quicly debug data by printing it in a readable format
if(!function_exists('dd')) {
    function dd($data) {
        echo '<pre style="background-color: #111; padding: 15px; border: 1px solid #0f0; border-radius: 5px;">';
        print_r($data);
        echo '</pre>';
        die();
    }
}