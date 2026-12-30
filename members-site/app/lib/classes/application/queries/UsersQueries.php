<?php
class UsersQueries
{
    public static function find(){
        return "SELECT `id`, `name`, `email`, `created_at` FROM `users` WHERE `id` = ?";
    }
    public static function findByEmail(){
        return "SELECT `id`, `name`, `email`, `password` FROM `users` WHERE `email` = ?";
    }
    public static function add(){ //changes no row when the email is taken
        return "INSERT INTO `users` SET `name` = ?, `email` = ?, `password` = ? ON DUPLICATE KEY UPDATE `id` = `id`";
    }
}
