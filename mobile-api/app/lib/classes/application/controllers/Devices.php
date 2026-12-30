<?php
class Devices extends Controller
{
    public function index(){
        ApiToken::check();
        $devices = array_map(fn($token) => [
            "id"        => $token["id"],
            "name"      => $token["name"],
            "last_used" => $token["used"] === null ? null : gmdate("Y-m-d\TH:i:s\Z", $token["used"]),
            "this_one"  => $token["id"] === ApiToken::current()["id"]
        ], ApiToken::all(ApiToken::user()));
        echo json_encode(["devices" => $devices]);
    }

    //a lost phone is signed out from another one
    public function remove($id){
        ApiToken::check();
        if(!ApiToken::remove($id, ApiToken::user())){
            ErrorHandler::respond(404, "Device not found", 1002);
            return;
        }
        http_response_code(204);
    }
}
