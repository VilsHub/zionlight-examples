<?php
use vilshub\http\Request;

class Expenses extends Controller
{
    use JsonInputTrait;

    public function index(){
        ApiToken::check();
        echo json_encode($this->loader->loadModel("expenses")->all(ApiToken::user()));
    }

    public function create(){
        ApiToken::check();

        $cents = Request::data()->fromStream("cents");
        $note  = $this->text("note");
        $day   = $this->text("spent_on");

        $this->validator->validateInput("cents", [
            "callBack" => [fn($validator, $value) => is_int($value) && $value > 0 && $value <= 100000000, "Enter an amount in cents, as a whole number"]
        ], $cents);
        $this->validator->validateInput("note", [
            "required"      => "Say what it was for",
            "maxLength:120" => "Use 120 characters or fewer"
        ], $note);
        $this->validator->validateInput("spent_on", [
            "callBack" => [fn($validator, $value) => $this->isDay($value), "Enter a day, such as 2026-12-30"]
        ], $day);
        if(!$this->validator->status) return $this->invalid();

        http_response_code(201);
        echo json_encode($this->loader->loadModel("expenses")->add(ApiToken::user(), $cents, $note, $day));
    }

    public function remove($id){
        ApiToken::check();
        if(!$this->loader->loadModel("expenses")->remove($id, ApiToken::user())){
            ErrorHandler::respond(404, "Expense not found", 1003);
            return;
        }
        http_response_code(204);
    }

    private function isDay($text){
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $text, $part) && $part[1] >= 1000 && checkdate((int) $part[2], (int) $part[3], (int) $part[1]);
    }
}
