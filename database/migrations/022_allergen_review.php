<?php
return static function(PDO $pdo):void {
    // No earlier assignment or global setting constitutes a product review.
    $pdo->exec('ALTER TABLE products ADD COLUMN IF NOT EXISTS allergen_review_hash CHAR(64) NULL');
};
