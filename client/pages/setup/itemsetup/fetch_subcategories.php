<?php
require_once('../../../../server/config/config.php'); // Adjust the path as needed

if (isset($_POST['category'])) {
    $category = $_POST['category'];

    // Fetch subcategories for the selected category
    $query = $pdo->prepare("SELECT * FROM subcategories WHERE category = :category");
    $query->bindParam(':category', $category);
    $query->execute();
    $subcategories = $query->fetchAll(PDO::FETCH_ASSOC);

    if ($subcategories) {
        $options = '<option value="">Select Sub Category</option>';
        foreach ($subcategories as $subcategory) {
            $options .= '<option value="' . $subcategory['id'] . '">' . $subcategory['subcategory'] . '</option>';
        }
        echo $options; // Return the options as HTML
    } else {
        echo '<option value="">No subcategories found</option>';
    }
} else {
    echo '<option value="">Invalid request</option>';
}
?>