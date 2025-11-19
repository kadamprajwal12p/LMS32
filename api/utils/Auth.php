<?php

class Auth {
    public static function getUserId() {
        return '2A4F4B55-F9BD-4FEA-8418-22D4E96E26AE';
    }
    
    public static function getUser() {
        return [
            'id' => '2A4F4B55-F9BD-4FEA-8418-22D4E96E26AE',
            'email' => 'rohan.bhosale@cybaemtech.com',
            'role' => 'admin'
        ];
    }
    
    public static function isAuthenticated() {
        return true;
    }
}
