<?php
namespace App\Services;

final class ProductQAService
{
    public function __construct(private \PDO $db) {}

    public function addQuestion(int $productId, ?int $userId, string $guestName, string $question): void
    {
        $st=$this->db->prepare("
          INSERT INTO product_questions (product_id,user_id,guest_name,question,approved)
          VALUES (:p,:u,:g,:q,0)
        ");
        $st->execute([
          'p'=>$productId,'u'=>$userId ?: null,'g'=>$guestName ?: null,'q'=>$question
        ]);
    }

    public function addAnswer(int $questionId, ?int $userId, string $guestName, string $answer): void
    {
        $st=$this->db->prepare("
          INSERT INTO product_answers (question_id,user_id,guest_name,answer,approved)
          VALUES (:q,:u,:g,:a,0)
        ");
        $st->execute([
          'q'=>$questionId,'u'=>$userId ?: null,'g'=>$guestName ?: null,'a'=>$answer
        ]);
    }

    public function listQuestions(int $productId): array
    {
        $st=$this->db->prepare("
          SELECT * FROM product_questions
          WHERE product_id=:p AND approved=1
          ORDER BY helpful DESC, created_at DESC
        ");
        $st->execute(['p'=>$productId]);
        $q=$st->fetchAll();

        foreach($q as &$row){
            $ans=$this->db->prepare("
              SELECT * FROM product_answers
              WHERE question_id=:q AND approved=1
              ORDER BY helpful DESC, created_at ASC
            ");
            $ans->execute(['q'=>$row['id']]);
            $row['answers']=$ans->fetchAll();
        }
        return $q;
    }

    public function vote(string $type, int $itemId, ?int $userId, string $ip): bool
    {
        try {
            $st=$this->db->prepare("
              INSERT INTO qna_votes (type,item_id,user_id,ip) VALUES (:t,:i,:u,:ip)
            ");
            $st->execute(['t'=>$type,'i'=>$itemId,'u'=>$userId ?: null,'ip'=>$ip]);

            if ($type==='q') {
                $this->db->prepare("UPDATE product_questions SET helpful=helpful+1 WHERE id=:id")
                         ->execute(['id'=>$itemId]);
            } else {
                $this->db->prepare("UPDATE product_answers SET helpful=helpful+1 WHERE id=:id")
                         ->execute(['id'=>$itemId]);
            }
            return true;
        } catch (\Throwable $e) {
            return false; // already voted
        }
    }
}
