<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign Effectiveness Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        #campaign-tool{
            display: grid;
    justify-content: center;
        }
        #campaign-form{
padding: 35px 1px;
        }
        input.campaign_field {
    padding: 10px;
    margin-left: 15px;
    border-radius: 40px;
    border: 1px solid black;
    background-color: white !important;
}
label.campaign_field {
    font-size: 18px !important;
    line-height: 40px;
    background-color: white !important;
}
.campaign_submit {
    padding: 10px 20px;
    background-color: white;
    font-size: 15px;
    letter-spacing: 0.7px;
    border-radius: 40px;
    cursor: pointer;
    transition: .3s all ease-in-out;
    border: 1px solid black;
}
.campaign_submit:hover{
    color: white;
    background-color: #6597c1;
    transition: .3s all ease-in-out;
}
.campaign_row {
    box-shadow: 0px 2px 18px 0px rgba(0, 0, 0, 0.3);
    padding: 45px;
    border-radius: 15px;
}

    </style>
</head>
<body>
    <div id="campaign-tool">
        <div class="campaign_row">
        <h2>CampDash Dashboard</h2>

        <form id="campaign-form">
            <label class="campaign_field" for="campaign-name">Campaign Name:</label>
            <input class="campaign_field" type="text" id="campaign-name" name="campaign-name" required><br><br>
            <label class="campaign_field" for="campaign-cost">Campaign Cost:</label>
            <input class="campaign_field" type="number" id="campaign-cost" name="campaign-cost" required><br><br>
            <label class="campaign_field" for="campaign-revenue">Revenue Generated:</label>
            <input class="campaign_field" type="number" id="campaign-revenue" name="campaign-revenue" required><br><br>
            <input class="campaign_submit" type="submit" value="Calculate ROI">
        </form>

        <div id="result"></div>

        <h3>Google Analytics Data</h3>
        <canvas id="traffic-sources-chart"></canvas>
        <canvas id="top-pages-chart"></canvas>

        <h3>Google Search Console Data</h3>
        <canvas id="seo-trends-chart"></canvas>

        <h3>Recommendations</h3>
        <div id="recommendations"></div>
        </div>
    </div>
    <script>
    document.getElementById('campaign-form').addEventListener('submit', function(event) {
        event.preventDefault();
        var cost = parseFloat(document.getElementById('campaign-cost').value);
        var revenue = parseFloat(document.getElementById('campaign-revenue').value);
        var roi = ((revenue - cost) / cost) * 100;
        document.getElementById('result').innerHTML = '<h3>ROI: ' + roi.toFixed(2) + '%</h3>';

        fetchData();
    });

    function fetchData() {
        fetch('<?php echo plugins_url('fetch-data.php', __FILE__); ?>')
            .then(response => response.json())
            .then(data => {
                populateAnalyticsData(data.analytics);
                populateSearchConsoleData(data.search_console);
                generateRecommendations(data.search_console);
            });
    }

    function populateAnalyticsData(data) {
        var ctx = document.getElementById('traffic-sources-chart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: data.traffic_sources.labels,
                datasets: [{
                    data: data.traffic_sources.values,
                    backgroundColor: ['#ff6384', '#36a2eb', '#cc65fe', '#ffce56']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Traffic Sources'
                    }
                }
            }
        });

        var ctx2 = document.getElementById('top-pages-chart').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: data.top_pages.labels,
                datasets: [{
                    label: 'Page Views',
                    data: data.top_pages.values,
                    backgroundColor: '#36a2eb'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false,
                    },
                    title: {
                        display: true,
                        text: 'Top Pages'
                    }
                }
            }
        });
    }

    function populateSearchConsoleData(data) {
        var ctx = document.getElementById('seo-trends-chart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.queries.labels,
                datasets: [{
                    label: 'Impressions',
                    data: data.queries.values,
                    borderColor: '#ff6384',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'SEO Trends'
                    }
                }
            }
        });
    }

    function generateRecommendations(data) {
        var recommendations = '<ul>';
        if (data.queries.values[0] < 1000) {
            recommendations += '<li>Consider increasing your budget for SEO to improve visibility.</li>';
        }
        if (data.queries.values[1] < 400) {
            recommendations += '<li>Optimize content for better search engine ranking for Query 2.</li>';
        }
        recommendations += '<li>Regularly review and update your keywords to stay competitive.</li>';
        recommendations += '</ul>';

        document.getElementById('recommendations').innerHTML = recommendations;
    }
    </script>
</body>
</html>
