<?php

if (!function_exists('dashboard_icon')) {
    function dashboard_icon(string $name): string
    {
        static $render;
        $render ??= require APPPATH . 'Views/layouts/dashboard_icons.php';
        return $render($name);
    }
}
