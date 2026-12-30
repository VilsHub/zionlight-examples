<?php
use vilshub\http\Request;

class Accounts extends Controller
{
    use JsonInputTrait;

    private const DAYS = 90; //then the app asks for the password again

    public function signUp(){
        RateLimit::check("signup", 10, 3600);

        $name     = $this->text("name");
        $email    = $this->text("email");
        $password = $this->password();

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
        if(!$this->validator->status) return $this->invalid();

        $id = $this->loader->loadModel("users")->add($name, $email, $password);
        if($id === null){
            $this->validator->error("email", "This email already has an account");
            return $this->invalid();
        }

        http_response_code(201);
        $this->giveToken($id);
    }

    public function signIn(){
        $email = $this->text("email");
        RateLimit::check("login", 20, 900);

        //Counted by the account that was found: MySQL finds ada@example.com for ADÁ@example.com too
        $user = $this->loader->loadModel("users")->findByEmail($email);
        $who  = $user === null ? "email ".strtolower($email) : "id ".$user["id"];
        RateLimit::check("login-account", 5, 900, $who);

        if($user === null) password_hash("nobody", PASSWORD_DEFAULT); //takes as long as a check, so the time tells nothing
        if($user === null || !password_verify($this->password(), $user["password"])){
            ErrorHandler::respond(401, "Wrong email or password", 1001);
            return;
        }

        RateLimit::clear("login-account", $who);
        $this->giveToken($user["id"]);
    }

    public function me(){
        ApiToken::check();
        echo json_encode($this->loader->loadModel("users")->find(ApiToken::user()));
    }

    public function signOut(){
        ApiToken::check();
        ApiToken::remove(ApiToken::current()["id"], ApiToken::user());
        http_response_code(204);
    }

    private function giveToken($user){
        $device = mb_substr($this->text("device"), 0, 25) ?: "Unknown device"; //a name holds 100 bytes
        echo json_encode(["token" => ApiToken::create((int) $user, $device, ["*"], self::DAYS)]);
    }
    private function password(){
        $password = Request::data()->fromStream("password");
        return is_string($password) ? $password : ""; //not trimmed, a space can be part of it
    }
}
