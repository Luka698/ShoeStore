<?php include 'db.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="content">
    <h2>Update Revenue Data</h2>
    <form action="update_revenue.php" method="POST">
        <label for="date">Date:</label>
        <input type="date" name="date" required>
        <label for="amount">Amount:</label>
        <input type="number" name="amount" step="0.01" required>
        <button type="submit">Update Revenue</button>
    </form>
</div>

<?php include 'footer.php'; ?>
