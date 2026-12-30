<?php
$form = Session::get("login_form") ?? ["values" => [], "errors" => []];
Session::set("login_form", null); //shown once
?>
<h1>Sign in</h1>
<form method="post" action="/api/login">
  <?php CSRF::putNodeToken("login_token"); ?>
  <p class="error"><?= htmlspecialchars($form["errors"]["form"] ?? "") ?></p>

  <label for="email">Email</label>
  <input id="email" name="email" type="email" autocomplete="email" value="<?= htmlspecialchars($form["values"]["email"] ?? "") ?>">

  <label for="password">Password</label>
  <input id="password" name="password" type="password" autocomplete="current-password">

  <button>Sign in</button>
</form>
