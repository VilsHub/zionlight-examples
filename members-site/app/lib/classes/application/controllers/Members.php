<?php
use vilshub\http\Request;

class Members extends Controller
{
    //the account page
    public function account($page){
        $user = $this->loader->loadModel("users")->find(Session::get("user_id"));
        if($user === null){ //the account was deleted while its owner was signed in
            Session::clean();
            redirectAndExit("/login");
        }
        return ["user" => $user];
    }

    public function signUp(){
        CSRF::validateToken($this->appConfig->CSRFName, "signup_token");

        $name     = trim($this->text("name"));
        $email    = trim($this->text("email"));
        $password = $this->text("password");
        $typed    = ["name" => $name, "email" => $email];

        if(!RateLimit::allow("signup", 10, 3600)) return $this->back("signup", $typed, ["form" => "Too many tries. Wait an hour"]);

        $this->validator->validateInput("name", [
            "required"     => "Enter your name",
            "maxLength:80" => "Use 80 characters or fewer"
        ], $name);
        $this->validator->validateInput("email", [
            "required"      => "Enter your email",
            "email"         => "That is not an email address",
            "maxLength:190" => "Use 190 characters or fewer"
        ], $email);
        $this->validator->validateInput("password", [
            "required"    => "Choose a password",
            "minLength:8" => "Use at least 8 characters",
            "callBack"    => [fn($validator, $value) => strlen($value) <= 72, "Use a shorter password"] //password_hash() reads no further
        ], $password);
        if(!$this->validator->status){
            return $this->back("signup", $typed, array_column(json_decode($this->validator->errors, true)["log"], "message", "name"));
        }

        $id = $this->loader->loadModel("users")->register($name, $email, $password);
        if($id === null) return $this->back("signup", $typed, ["email" => "This email already has an account"]);

        $this->remember($id);
        redirect("/account");
    }

    public function signIn(){
        CSRF::validateToken($this->appConfig->CSRFName, "login_token");

        $email    = trim($this->text("email"));
        $password = $this->text("password");
        $typed    = ["email" => $email];
        $tooMany  = ["form" => "Too many tries. Wait 15 minutes"];

        if(!RateLimit::allow("login", 20, 900)) return $this->back("login", $typed, $tooMany);

        //Counted by the account that was found: MySQL finds ada@example.com for ADÁ@example.com too
        $user = $this->loader->loadModel("users")->findByEmail($email);
        $who  = $user === null ? "email ".strtolower($email) : "id ".$user["id"];
        if(!RateLimit::allow("login-account", 5, 900, $who)) return $this->back("login", $typed, $tooMany);

        if($user === null) password_hash("nobody", PASSWORD_DEFAULT); //takes as long as a check, so the time tells nothing
        if($user === null || !password_verify($password, $user["password"])){
            return $this->back("login", $typed, ["form" => "Wrong email or password"]);
        }

        RateLimit::clear("login-account", $who);
        $this->remember($user["id"]);
        redirect("/account");
    }

    public function signOut(){
        CSRF::validateToken($this->appConfig->CSRFName, "logout_token");
        Session::clean();
        redirect("/");
    }

    //shows the form again, with what was typed and what is wrong with it
    private function back($form, $values, $errors){
        Session::set($form."_form", ["values" => $values, "errors" => $errors]);
        redirect("/".$form);
    }
    private function remember($id){
        session_regenerate_id(true); //an id planted before the sign-in is useless now
        Session::set("user_id", (int) $id);
    }
    private function text($field){
        $value = Request::data()->fromPost($field);
        return is_string($value) ? $value : ""; //a field can be sent as a list
    }
}
