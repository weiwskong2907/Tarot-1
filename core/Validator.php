<?php

namespace Core;

class Validator
{
    public static function required($arr, $key)
    {
        return isset($arr[$key]) && $arr[$key] !== '';
    }

    public static function int($val)
    {
        if (is_int($val)) return true;
        if (is_string($val) && preg_match('/^-?\d+$/', $val)) return true;
        return false;
    }

    public static function string($val)
    {
        return is_string($val) && $val !== '';
    }

    public static function enum($val, $allowed)
    {
        return in_array($val, $allowed, true);
    }
}
