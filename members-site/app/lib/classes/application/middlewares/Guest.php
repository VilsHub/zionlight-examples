<?php
class Guest extends Middleware
{
    //the guard of the sign-up and sign-in pages, of no use to someone who is signed in
    public function handle($page){
        if(Session::exist("user_id")) redirectAndExit("/account");
        return true;
    }
}
