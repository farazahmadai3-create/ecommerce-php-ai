<?php
namespace App\Services;

use App\Services\SMTPMailer;

final class MailQueue
{
    public function __construct(private \PDO $db) {}

    public function enqueue(string $to, string $subj, string $html, string $text='', array $meta=[]): void
    {
        $st = $this->db->prepare("
          INSERT INTO mail_queue (to_email, subject, body_html, body_text, meta)
          VALUES (:to, :s, :h, :t, :m)
        ");
        $st->execute([
            'to' => $to,
            's'  => $subj,
            'h'  => $html,
            't'  => $text ?: strip_tags($html),
            'm'  => json_encode($meta, JSON_UNESCAPED_UNICODE)
        ]);
    }

    /** Process N queued emails (cron or admin button) */
    public function process(int $limit = 50): int
    {
        $this->db->beginTransaction();
        // lock rows for this worker
        $sel = $this->db->prepare("
          SELECT * FROM mail_queue
          WHERE status='queued' AND scheduled_at <= NOW()
          ORDER BY id ASC
          LIMIT :lim
          FOR UPDATE
        ");
        $sel->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $sel->execute();
        $rows = $sel->fetchAll();
        $this->db->commit();

        $mailer = new SMTPMailer();
        $sent = 0;

        foreach ($rows as $r) {
            try {
                $mailer->send($r['to_email'], $r['subject'], $r['body_html'], $r['body_text'] ?? '');
                $upd = $this->db->prepare("UPDATE mail_queue SET status='sent', sent_at=NOW() WHERE id=:id");
                $upd->execute(['id'=>$r['id']]);
                $sent++;
            } catch (\Throwable $e) {
                $upd = $this->db->prepare("
                  UPDATE mail_queue SET status=IF(attempts>=3,'failed','queued'), attempts=attempts+1
                  WHERE id=:id
                ");
                $upd->execute(['id'=>$r['id']]);
            }
        }
        return $sent;
    }
}
