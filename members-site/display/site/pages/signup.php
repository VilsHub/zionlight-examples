<?php
$form = Session::get("signup_form") ?? ["values" => [], "errors" => []];
Session::set("signup_form", null); //shown once
?>
<h1>Sign up</h1>
<form method="post" action="/api/signup">
  <?php CSRF::putNodeToken("signup_token"); ?>
  <p class="error"><?= htmlspecialchars($form["errors"]["form"] ?? "") ?></p>

  <label for="name">Name</label>
  <input id="name" name="name" autocomplete="name" value="<?= htmlspecialchars($form["values"]["name"] ?? "") ?>">
  <p class="error"><?= htmlspecialchars($form["errors"]["name"] ?? "") ?></p>

  <label for="email">Email</label>
  <input id="email" name="email" type="email" autocomplete="email" value="<?= htmlspecialchars($form["values"]["email"] ?? "") ?>">
  <p class="error"><?= htmlspecialchars($form["errors"]["email"] ?? "") ?></p>

  <label for="password">Password, at least 8 characters</label>
  <input id="password" name="password" type="password" autocomplete="new-password">
  <p class="error"><?= htmlspecialchars($form["errors"]["password"] ?? "") ?></p>

  <button>Create the account</button>
</form>
