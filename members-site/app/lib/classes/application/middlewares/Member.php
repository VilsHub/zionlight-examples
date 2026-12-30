<?php
class Member extends Middleware
{
    //the guard of pages for members
    public function handle($page){
        if(!Session::exist("user_id")) redirectAndExit("/login");
        return true;
    }
}
