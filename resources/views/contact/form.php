<?php $this->layout('layouts/main',['title'=>'Contact Us']) ?>

<h1>Contact Us</h1>

<?php if (!empty($_GET['sent'])): ?>
  <p style="color:green;">Thanks! We have received your message.</p>
<?php endif; ?>

<form action="/contact" method="post" style="max-width:500px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>

  <label>Name</label>
  <input type="text" name="name" required style="width:100%; padding:8px;">

  <label>Email</label>
  <input type="email" name="email" required style="width:100%; padding:8px;">

  <label>Subject</label>
  <input type="text" name="subject" required style="width:100%; padding:8px;">

  <label>Message</label>
  <textarea name="message" required style="width:100%; height:150px; padding:8px;"></textarea>

  <button style="margin-top:10px; padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">
    Send Message
  </button>
</form>
