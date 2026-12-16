<?php
if (!function_exists('e')) {
    function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('kg')) {
    function kg($w): string { return rtrim(rtrim(number_format((float)$w, 2, '.', ''), '0'), '.'); }
}
if (!function_exists('bmi_value')) {
    function bmi_value($weight, $height_cm) {
        if ($weight === null || $weight === '' || !$height_cm || $height_cm <= 0) return null;
        return round($weight / pow($height_cm / 100, 2), 1);
    }
}
if (!function_exists('bmi_label')) {
    function bmi_label($bmi): string {
        if ($bmi === null) return '';
        if ($bmi < 18.5) return 'Underweight';
        if ($bmi < 25)   return 'Normal range';
        if ($bmi < 30)   return 'Overweight';
        return 'Obese range';
    }
}