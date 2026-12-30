<?php
class SendWelcomeJob extends Job
{
    public $tries   = 3;  //then it is a failed job, see php zlight show:jobs
    public $wait    = 60; //seconds before the second try, twice as long before the third
    public $timeout = 60;

    public function handle($data){
        $user = $this->loader->loadModel("users")->find($data["id"]);
        if($user === null) return; //the account was deleted in the meantime

        Mail::to($user["email"], $user["name"])
            ->subject("Welcome")
            ->view("welcome", ["name" => $user["name"], "link" => getAppEnv("APP_URL")."/login"])
            ->deliver();
    }
}
