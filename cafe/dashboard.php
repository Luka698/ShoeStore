<?php include 'db.php'; ?>
<?php include 'header.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="content">
    <h2>Daily Revenues for July</h2>
    <canvas id="revenueChart"></canvas>
</div>

<script>
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const revenueData = {
        labels: [], // Fill with dates
        datasets: [{
            label: 'Revenue',
            data: [], // Fill with revenue amounts
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            borderColor: 'rgba(75, 192, 192, 1)',
            borderWidth: 1
        }]
    };

    // Fetch data from the database
    fetch('get_revenue_data.php')
        .then(response => response.json())
        .then(data => {
            revenueData.labels = data.labels;
            revenueData.datasets[0].data = data.values;
            new Chart(ctx, {
                type: 'line',
                data: revenueData,
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
</script>

<?php include 'footer.php'; ?>
