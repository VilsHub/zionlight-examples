<?php
class ExpensesQueries
{
    //every statement asks for the user too, so nobody reaches the rows of someone else
    public static function all(){
        return "SELECT `id`, `cents`, `note`, `spent_on` FROM `expenses` WHERE `user_id` = ? ORDER BY `spent_on` DESC, `id` DESC";
    }
    public static function find(){
        return "SELECT `id`, `cents`, `note`, `spent_on` FROM `expenses` WHERE `id` = ? AND `user_id` = ?";
    }
    public static function add(){
        return "INSERT INTO `expenses` SET `user_id` = ?, `cents` = ?, `note` = ?, `spent_on` = ?";
    }
    public static function remove(){
        return "DELETE FROM `expenses` WHERE `id` = ? AND `user_id` = ?";
    }
}
