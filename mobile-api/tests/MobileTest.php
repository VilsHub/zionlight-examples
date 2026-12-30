<?php
class MobileTest extends AppTest
{
    protected function setUp(): void {
        $this->emptyTables("users", "expenses", "apitokens");
        Cache::clean(); //the counts of the rate limits
    }

    //Returns the header an app sends with every request after it signed up
    private function signUp($email = "ada@example.com"){
        $answer = $this->json("POST", "/api/users", ["name" => "Ada", "email" => $email, "password" => "correct horse", "device" => "Ada's phone"])->assertStatus(201);
        return ["Authorization" => "Bearer ".$answer->json()["token"]];
    }
    private function spend($as, $change = []){
        return $this->json("POST", "/api/expenses", $change + ["cents" => 450, "note" => "Coffee", "spent_on" => "2026-12-30"], $as);
    }

    public function testAnAppSignsUpAndIsKnown(){
        $ada = $this->signUp();
        $me  = $this->get("/api/me", $ada)->assertStatus(200)->assertJson(["name" => "Ada", "email" => "ada@example.com"]);
        $this->assertArrayNotHasKey("password", $me->json());
    }

    public function testMistakesAreListed(){
        $answer = $this->json("POST", "/api/users", ["name" => ["x"], "email" => "nobody", "password" => "short"])->assertStatus(422);
        $this->assertSame(["name", "email", "password"], array_column($answer->json()["log"], "name"));
        $this->signUp();
        $this->json("POST", "/api/users", ["name" => "B", "email" => "ADA@example.com", "password" => "correct horse"])->assertStatus(422)->assertSee("already has an account");
    }

    public function testNothingOpensWithoutAToken(){
        foreach (["/api/me", "/api/devices", "/api/expenses"] as $path) $this->get($path)->assertStatus(401);
        $this->spend([])->assertStatus(401);
        $this->json("DELETE", "/api/expenses/1", [])->assertStatus(401);
        $this->json("DELETE", "/api/devices/1", [])->assertStatus(401);
        $this->json("POST", "/api/logout", [])->assertStatus(401);
        $this->get("/api/me", ["Authorization" => "Bearer zl_1_".str_repeat("a", 64)])->assertStatus(401);
    }

    public function testSigningInGivesASecondToken(){
        $this->signUp();
        $this->json("POST", "/api/login", ["email" => "ada@example.com", "password" => "wrong"])->assertStatus(401)->assertJson(["code" => 1001]);
        $token = $this->json("POST", "/api/login", ["email" => "ada@example.com", "password" => "correct horse", "device" => "Tablet"])->assertStatus(200)->json()["token"];
        $names = array_column($this->get("/api/devices", ["Authorization" => "Bearer {$token}"])->json()["devices"], "this_one", "name");
        $this->assertSame(["Tablet" => true, "Ada's phone" => false], $names);
    }

    public function testGuessingPasswordsIsStopped(){
        $this->signUp();
        $signIn = fn($email, $password) => $this->json("POST", "/api/login", ["email" => $email, "password" => $password]);
        //the same account for MySQL, however it is written
        foreach (["ada@example.com", "ADA@example.com", "adá@example.com", "àda@example.com", "ada@exämple.com"] as $email) $signIn($email, "guess")->assertStatus(401);
        $signIn("ada@example.com", "correct horse")->assertStatus(429);
        $signIn("grace@example.com", "guess")->assertStatus(401); //another account
    }

    public function testTheRightPasswordClearsTheCount(){
        $this->signUp();
        for ($round = 0; $round < 2; $round++) {
            for ($n = 0; $n < 4; $n++) $this->json("POST", "/api/login", ["email" => "ada@example.com", "password" => "guess"])->assertStatus(401);
            $this->json("POST", "/api/login", ["email" => "ada@example.com", "password" => "correct horse"])->assertStatus(200);
        }
    }

    public function testAVisitorCannotTryManyAccounts(){
        for ($n = 0; $n < 20; $n++) $this->json("POST", "/api/login", ["email" => "user{$n}@example.com", "password" => "guess"])->assertStatus(401);
        $this->json("POST", "/api/login", ["email" => "another@example.com", "password" => "guess"])->assertStatus(429);
    }

    public function testEveryRequestIsCounted(){
        for ($n = 0; $n < 120; $n++) $answer = $this->get("/api/me");
        $answer->assertStatus(401);
        $this->get("/api/me")->assertStatus(429);
    }

    public function testATokenEndsAfter90Days(){
        $ada = $this->signUp();
        $row = $this->db()->getRecord("SELECT `ends_at` FROM `apitokens`");
        $this->assertEqualsWithDelta(time() + 90 * 86400, $row["ends_at"], 60);
        $this->db()->run("UPDATE `apitokens` SET `ends_at` = ?", [time() - 1]);
        $this->get("/api/me", $ada)->assertStatus(401);
    }

    public function testSigningOutEndsTheToken(){
        $ada = $this->signUp();
        $this->json("POST", "/api/logout", [], $ada)->assertStatus(204);
        $this->get("/api/me", $ada)->assertStatus(401);
    }

    public function testALostPhoneIsSignedOut(){
        $phone  = $this->signUp();
        $tablet = ["Authorization" => "Bearer ".$this->json("POST", "/api/login", ["email" => "ada@example.com", "password" => "correct horse"])->json()["token"]];
        $id     = array_column($this->get("/api/devices", $tablet)->json()["devices"], "id", "name")["Ada's phone"];

        $grace = $this->signUp("grace@example.com");
        $this->json("DELETE", "/api/devices/{$id}", [], $grace)->assertStatus(404); //not hers
        $this->json("DELETE", "/api/devices/{$id}", [], $tablet)->assertStatus(204);
        $this->get("/api/me", $phone)->assertStatus(401);
        $this->get("/api/me", $tablet)->assertStatus(200);
    }

    public function testExpensesAreAddedListedAndRemoved(){
        $ada = $this->signUp();
        $id  = $this->spend($ada)->assertStatus(201)->assertJson(["cents" => 450, "note" => "Coffee", "spent_on" => "2026-12-30"])->json()["id"];
        $this->get("/api/expenses", $ada)->assertStatus(200)->assertJson(["total" => 1, "pages" => 1]);
        $this->json("DELETE", "/api/expenses/{$id}", [], $ada)->assertStatus(204);
        $this->json("DELETE", "/api/expenses/{$id}", [], $ada)->assertStatus(404);
    }

    public function testAnExpenseIsChecked(){
        $ada = $this->signUp();
        foreach ([["cents" => 4.5], ["cents" => "450"], ["cents" => 0], ["note" => " "], ["spent_on" => "2026-02-30"], ["spent_on" => "yesterday"]] as $wrong) {
            $this->spend($ada, $wrong)->assertStatus(422);
        }
        $this->assertNoRow("expenses");
    }

    public function testEveryoneSeesOnlyTheirOwn(){
        $ada   = $this->signUp();
        $grace = $this->signUp("grace@example.com");
        $id    = $this->spend($ada)->json()["id"];

        $this->get("/api/expenses", $grace)->assertJson(["total" => 0]);
        $this->json("DELETE", "/api/expenses/{$id}", [], $grace)->assertStatus(404);
        $this->assertSame(1, $this->countRows("expenses"));
    }

    public function testALongListComesInPages(){
        $ada = $this->signUp();
        for ($n = 1; $n <= 21; $n++) $this->spend($ada, ["cents" => $n]);
        $this->assertCount(20, $this->get("/api/expenses", $ada)->json()["data"]);
        $this->assertSame(1, $this->get("/api/expenses?page=2", $ada)->json()["data"][0]["cents"]);
    }
}
