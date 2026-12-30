<?php
use vilshub\http\Request;

trait JsonInputTrait
{
    private function text($field){
        $value = Request::data()->fromStream($field);
        return is_string($value) ? trim($value) : ""; //JSON may hold a number or a list
    }
    private function invalid(){
        http_response_code(422);
        echo $this->validator->errors;
    }
}
