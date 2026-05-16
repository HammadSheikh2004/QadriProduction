<?php
require_once('../../../../server/config/config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $Firm = $_POST['Firm'];
    $Owner = $_POST['Owner'];
    // Sanitize phone numbers by removing any non-digit characters except + symbol
    $P_CellNo = preg_replace('/[^0-9+]/', '', $_POST['P_CellNo']);
    $S_CellNo = preg_replace('/[^0-9+]/', '', $_POST['S_CellNo']);
    $email = $_POST['email'];
    $NTH_NO = $_POST['NTH_NO'];
    $Sales = $_POST['Sales'];
    $Alt = $_POST['Alt'];
    $Discount = $_POST['Discount'];
    $Debit = $_POST['Debit'];
    $Credit = $_POST['Credit'];
    $Address = $_POST['Address'];

    try {
        // Prepare and execute the INSERT query
        $sql = "INSERT INTO vendors (`Firm`, `Owner`, `P_CellNo`, `S_CellNo`, `email`, `NTH_NO`, `Sales`, `Alt`, `Discount`, `Debit`, `Credit`, `Address`) 
                VALUES (:Firm, :Owner, :P_CellNo, :S_CellNo, :email, :NTH_NO, :Sales, :Alt, :Discount, :Debit, :Credit, :Address)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':Firm', $Firm);
        $stmt->bindParam(':Owner', $Owner);
        // Use PDO::PARAM_STR for phone numbers
        $stmt->bindParam(':P_CellNo', $P_CellNo, PDO::PARAM_STR);
        $stmt->bindParam(':S_CellNo', $S_CellNo, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':NTH_NO', $NTH_NO);
        $stmt->bindParam(':Sales', $Sales);
        $stmt->bindParam(':Alt', $Alt);
        $stmt->bindParam(':Discount', $Discount);
        $stmt->bindParam(':Debit', $Debit);
        $stmt->bindParam(':Credit', $Credit);
        $stmt->bindParam(':Address', $Address);
        $stmt->execute();

        // Redirect to the main page with a success message
        header("Location: index.php?success=Vendor added successfully!");
        exit();
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>