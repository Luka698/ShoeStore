<?php include 'db.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="content">
    <h2>Revenue Report</h2>
    <?php
    $query = $pdo->query("SELECT SUM(amount) as total, AVG(amount) as average, MAX(amount) as highest, MIN(amount) as lowest FROM revenues");
    $report = $query->fetch(PDO::FETCH_ASSOC);
    ?>
    <p>Total Revenue: $<?php echo number_format($report['total'], 2); ?></p>
    <p>Average Revenue: $<?php echo number_format($report['average'], 2); ?></p>
    <p>Highest Revenue: $<?php echo number_format($report['highest'], 2); ?></p>
    <p>Lowest Revenue: $<?php echo number_format($report['lowest'], 2); ?></p>
</div>

<?php include 'footer.php'; ?>
