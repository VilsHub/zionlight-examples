<?php $user = $page->data["user"]; ?>
<h1>Hello <?= htmlspecialchars($user["name"]) ?></h1>
<p>You are signed in as <?= htmlspecialchars($user["email"]) ?>, a member since <?= date("j F Y", strtotime($user["created_at"])) ?>.</p>
