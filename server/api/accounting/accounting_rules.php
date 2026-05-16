<?php
require_once '../../config/config.php';

class AccountingRules {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Validate a transaction against accounting rules
     */
    public function validateTransaction($debitAccountHead, $creditAccountHead, $transactionType) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM accounting_rules 
            WHERE transaction_type = ? 
            AND debit_account_head = ? 
            AND credit_account_head = ?
        ");
        
        $stmt->execute([$transactionType, $debitAccountHead, $creditAccountHead]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Get suggested transaction type based on account heads
     */
    public function suggestTransactionType($debitAccountHead, $creditAccountHead) {
        $stmt = $this->pdo->prepare("
            SELECT transaction_type, description 
            FROM accounting_rules 
            WHERE debit_account_head = ? 
            AND credit_account_head = ?
        ");
        
        $stmt->execute([$debitAccountHead, $creditAccountHead]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get accounting rule description
     */
    public function getRuleDescription($transactionType) {
        $stmt = $this->pdo->prepare("
            SELECT description 
            FROM accounting_rules 
            WHERE transaction_type = ?
        ");
        
        $stmt->execute([$transactionType]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['description'] : null;
    }
    
    /**
     * Add a new accounting rule
     */
    public function addRule($transactionType, $debitAccountHead, $creditAccountHead, $description) {
        $stmt = $this->pdo->prepare("
            INSERT INTO accounting_rules 
            (transaction_type, debit_account_head, credit_account_head, description)
            VALUES (?, ?, ?, ?)
        ");
        
        return $stmt->execute([$transactionType, $debitAccountHead, $creditAccountHead, $description]);
    }
}

// Helper function to get account head type for an account
function getAccountHeadType($pdo, $accountId) {
    $stmt = $pdo->prepare("
        SELECT ah.name as head_type
        FROM accounts a
        JOIN sub_accounts sa ON a.sub_account_id = sa.id
        JOIN accounts_head ah ON sa.account_head_id = ah.id
        WHERE a.id = ?
    ");
    
    $stmt->execute([$accountId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['head_type'] : null;
}
?>
