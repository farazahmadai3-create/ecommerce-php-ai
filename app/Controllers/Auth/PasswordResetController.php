<?php

namespace App\Controllers\Auth;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\SMTPMailer;

class PasswordResetController
{
    private \PDO $db;
    private $views;

    public function __construct(array $app)
    {
        $this->db = $app['db'];
        $this->views = $app['views'];
    }

    public function forgotForm(Request $req): Response
    {
        return new Response(
            $this->views->render('auth/forgot')
        );
    }

    public function sendLink(Request $req): Response
    {
        $email = trim($req->request->get('email', ''));

        // Rate limit (avoid abuse)
        if (\App\Middlewares\RateLimiter::tooManyRequests('pw-reset-'.$email, 5, 300)) {
            return new Response('Too many attempts', 429);
        }

        // NEVER reveal if email exists (security)
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email=:e");
        $stmt->execute(['e'=>$email]);
        $exists = $stmt->fetch();

        if ($exists) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            $ins = $this->db->prepare("
                INSERT INTO password_resets (email, token, expires_at)
                VALUES (:email, :token, :expires)
            ");
            $ins->execute([
                'email'=>$email,
                'token'=>$token,
                'expires'=>$expires
            ]);

            $link = $_ENV['APP_URL'] . '/reset?token=' . urlencode($token);

            // send email
            (new SMTPMailer())->send(
                $email,
                "Reset your password",
                "<p>Click the link below to reset your password:</p>
                 <p><a href=\"$link\">Reset Password</a></p>
                 <p>This link expires in 1 hour.</p>"
            );
        }

        // Always show success (no enumeration)
        return new Response(
            $this->views->render('auth/forgot_success')
        );
    }

    public function resetForm(Request $req): Response
    {
        $token = $req->query->get('token', '');

        $stmt = $this->db->prepare("
            SELECT email, expires_at FROM password_resets WHERE token=:t LIMIT 1
        ");
        $stmt->execute(['t'=>$token]);
        $row = $stmt->fetch();

        if (!$row || strtotime($row['expires_at']) < time()) {
            return new Response(
                $this->views->render('auth/reset_expired')
            );
        }

        return new Response(
            $this->views->render('auth/reset', ['token'=>$token])
        );
    }

    public function updatePassword(Request $req): Response
    {
        $token = $req->request->get('token', '');
        $pw    = $req->request->get('password', '');

        $stmt = $this->db->prepare("SELECT email, expires_at FROM password_resets WHERE token=:t LIMIT 1");
        $stmt->execute(['t'=>$token]);
        $row = $stmt->fetch();

        if (!$row || strtotime($row['expires_at']) < time()) {
            return new Response(
                $this->views->render('auth/reset_expired')
            );
        }

        if (strlen($pw) < 6) {
            return new Response(
                $this->views->render('auth/reset', ['token'=>$token, 'error'=>'Password too short'])
            );
        }

        $email = $row['email'];
        $hash = password_hash($pw, PASSWORD_DEFAULT);

        // Update user password
        $upd = $this->db->prepare("UPDATE users SET password=:p WHERE email=:e");
        $upd->execute(['p'=>$hash, 'e'=>$email]);

        // Remove all tokens for that email
        $del = $this->db->prepare("DELETE FROM password_resets WHERE email=:e");
        $del->execute(['e'=>$email]);

        return new Response(
            $this->views->render('auth/reset_success')
        );
    }
}
