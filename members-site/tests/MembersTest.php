<?php
class MembersTest extends AppTest
{
    private const ADA = ["name" => "Ada", "email" => "ada@example.com", "password" => "correct horse"];

    protected function setUp(): void {
        $this->emptyTables("users", "queuedjobs");
        Cache::clean(); //the counts of the rate limits
    }

    private function signUp($change = []){
        $token = $this->get("/signup")->field("signup_token");
        return $this->post("/api/signup", $change + self::ADA + ["signup_token" => $token]);
    }
    private function signIn($email, $password){
        $token = $this->get("/login")->field("login_token");
        return $this->post("/api/login", ["email" => $email, "password" => $password, "login_token" => $token]);
    }
    private function signOut(){
        $token = $this->get("/account")->field("logout_token");
        return $this->post("/api/logout", ["logout_token" => $token]);
    }

    public function testAVisitorSignsUpAndGetsAWelcome(){
        $this->signUp()->assertRedirect("/account");
        $this->get("/account")->assertStatus(200)->assertSee("Hello Ada");
        $this->assertCount(0, $this->mails()); //nobody waited for it

        $this->command("work --until-empty");
        $mail = $this->mails()[0];
        $this->assertSame(["ada@example.com"], $mail["to"]);
        $this->assertSame("Welcome", $mail["subject"]);
        $this->assertStringContainsString("Hello Ada", $mail["text"]);
    }

    public function testThePasswordIsStoredAsAHash(){
        $this->signUp();
        $row = $this->db()->getRecord("SELECT `password` FROM `users`");
        $this->assertTrue(password_verify("correct horse", $row["password"]));
    }

    public function testMistakesComeBackWithTheForm(){
        $this->signUp(["name" => "", "email" => "nobody", "password" => "short"])->assertRedirect("/signup");
        $this->get("/signup")->assertSee("Enter your name")->assertSee("That is not an email address")->assertSee("Use at least 8 characters")->assertSee('value="nobody"');
        $this->get("/signup")->assertDontSee("Enter your name"); //shown once
        $this->assertNoRow("users");
        $this->assertNoRow("queuedjobs");
    }

    public function testAnEmailHasOneAccount(){
        $this->signUp();
        $this->signOut();
        $this->signUp(["email" => "ADA@example.com"])->assertRedirect("/signup");
        $this->get("/signup")->assertSee("already has an account");
        $this->assertSame(1, $this->countRows("users"));
    }

    public function testWhatAVisitorTypesIsNotRunAsHtml(){
        $this->signUp(["name" => "<script>x</script>"]);
        $source = $this->get("/account")->body; //assertSee() reads the page as a visitor does
        $this->assertStringContainsString("Hello &lt;script&gt;", $source);
        $this->assertStringNotContainsString("<script>", $source);
    }

    public function testAMemberSignsOutAndIn(){
        $this->signUp();
        $this->signOut()->assertRedirect("/");
        $this->get("/account")->assertRedirect("/login");

        $this->signIn("ada@example.com", "wrong")->assertRedirect("/login");
        $this->get("/login")->assertSee("Wrong email or password");
        $this->get("/account")->assertRedirect("/login");

        $this->signIn("ada@example.com", "correct horse")->assertRedirect("/account");
        $this->get("/account")->assertStatus(200);
        $this->get("/login")->assertRedirect("/account");
    }

    public function testSigningInGivesANewSession(){
        $id    = fn($answer) => $answer->cookies["ZLight_MembersSite"] ?? null;
        $given = [$id($this->get("/signup")), $id($this->signUp())];
        $this->signOut();
        $given[] = $id($this->signIn("ada@example.com", "correct horse"));
        $this->assertCount(3, array_unique(array_filter($given))); //a new one each time
    }

    public function testGuessingPasswordsIsStopped(){
        $this->signUp();
        $this->signOut();
        //the same account for MySQL, however it is written
        foreach (["ada@example.com", "ADA@example.com", "adá@example.com", "àda@example.com", "ada@exämple.com"] as $email) $this->signIn($email, "guess");
        $this->get("/login")->assertSee("Wrong email or password");
        $this->signIn("ada@example.com", "correct horse")->assertRedirect("/login");
        $this->get("/login")->assertSee("Too many tries");
        $this->signIn("grace@example.com", "guess");
        $this->get("/login")->assertSee("Wrong email or password"); //another account
    }

    public function testTheRightPasswordClearsTheCount(){
        $this->signUp();
        for ($round = 0; $round < 2; $round++) {
            $this->signOut();
            for ($n = 0; $n < 4; $n++) $this->signIn("ada@example.com", "guess");
            $this->signIn("ada@example.com", "correct horse")->assertRedirect("/account");
        }
    }

    public function testAVisitorCannotTryManyAccounts(){
        for ($n = 0; $n < 20; $n++) $this->signIn("user{$n}@example.com", "guess");
        $this->get("/login")->assertSee("Wrong email or password");
        $this->signIn("another@example.com", "guess");
        $this->get("/login")->assertSee("Too many tries");
    }

    public function testAFormWithoutItsTokenIsRefused(){
        $this->get("/signup");
        $this->post("/api/signup", self::ADA)->assertRedirect("/error/419");
        $this->assertNoRow("users");

        $this->signUp();
        $this->post("/api/logout")->assertRedirect("/error/419");
        $this->get("/account")->assertStatus(200); //still signed in
        $this->signOut();
        $this->post("/api/login", self::ADA)->assertRedirect("/error/419");
        $this->get("/account")->assertRedirect("/login");
    }

    public function testADeletedAccountIsSignedOut(){
        $this->signUp();
        $this->emptyTables("users");
        $this->get("/account")->assertRedirect("/login");
        $this->get("/login")->assertStatus(200);
    }
}
