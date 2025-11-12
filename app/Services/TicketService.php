<?php

namespace App\Services;

final class TicketService
{
    public function __construct(private \PDO $db) {}

    public function createTicket(?int $userId, string $name, string $email, string $subject, string $message): int
    {
        $ins = $this->db->prepare("
          INSERT INTO tickets (user_id, name, email, subject)
          VALUES (:u,:n,:e,:s)
        ");
        $ins->execute(['u'=>$userId,'n'=>$name,'e'=>$email,'s'=>$subject]);
        $ticketId = (int)$this->db->lastInsertId();

        $this->addMessage($ticketId, 'user', $message);

        return $ticketId;
    }

    public function addMessage(int $ticketId, string $sender, string $message): void
    {
        $ins = $this->db->prepare("
          INSERT INTO ticket_messages (ticket_id, sender, message)
          VALUES (:t,:s,:m)
        ");
        $ins->execute(['t'=>$ticketId,'s'=>$sender,'m'=>$message]);
    }

    public function getTicket(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM tickets WHERE id=:id");
        $st->execute(['id'=>$id]);
        return $st->fetch() ?: null;
    }

    public function getMessages(int $ticketId): array
    {
        $st = $this->db->prepare("
          SELECT sender, message, created_at
          FROM ticket_messages
          WHERE ticket_id=:t
          ORDER BY id ASC
        ");
        $st->execute(['t'=>$ticketId]);
        return $st->fetchAll();
    }

    public function listTickets(): array
    {
        return $this->db->query("
          SELECT id, subject, email, status, created_at
          FROM tickets
          ORDER BY id DESC
        ")->fetchAll();
    }

    public function close(int $ticketId): void
    {
        $st = $this->db->prepare("UPDATE tickets SET status='closed' WHERE id=:t");
        $st->execute(['t'=>$ticketId]);
    }
}
