<?php
// require 'vendor/autoload.php';
header('Content-Type: application/json');
function fetch_google_analytics_data() {
    $client_id = get_option('campaign_tool_ga_client_id');
    $client_secret = get_option('campaign_tool_ga_client_secret');
    $view_id = get_option('campaign_tool_ga_view_id');
    $client = new Google_Client();
    $client->setClientId($client_id);
    $client->setClientSecret($client_secret);
    $client->setAccessType('offline');
    $client->setScopes(['https://www.googleapis.com/auth/analytics.readonly']);
    $analytics = new Google_Service_Analytics($client);
    $dateRange = new Google_Service_AnalyticsReporting_DateRange();
    $dateRange->setStartDate('30daysAgo');
    $dateRange->setEndDate('today');
    $sessions = new Google_Service_AnalyticsReporting_Metric();
    $sessions->setExpression('ga:sessions');
    $sessions->setAlias('sessions');
    $request = new Google_Service_AnalyticsReporting_ReportRequest();
    $request->setViewId($view_id);
    $request->setDateRanges($dateRange);
    $request->setMetrics([$sessions]);
    $body = new Google_Service_AnalyticsReporting_GetReportsRequest();
    $body->setReportRequests([$request]);
    $reports = $analytics->reports->batchGet($body);
    $response = $reports->getReports()[0]->getData()->getTotals()[0]->getValues();
    return [
        'traffic_sources' => [
            'labels' => ['Organic', 'Direct', 'Referral', 'Social'],
            'values' => [intval($response[0]), 30, 5, 5] // Example data
        ],
        'top_pages' => [
            'labels' => ['Homepage', 'Product Page', 'Blog', 'Contact Us'],
            'values' => [200, 150, 100, 50] // Example data
        ]
    ];
}
function fetch_google_search_console_data() {
    $client_id = get_option('campaign_tool_gsc_client_id');
    $client_secret = get_option('campaign_tool_gsc_client_secret');
    $client = new Google_Client();
    $client->setClientId($client_id);
    $client->setClientSecret($client_secret);
    $client->setAccessType('offline');
    $client->setScopes(['https://www.googleapis.com/auth/webmasters.readonly']);
    $webmasters = new Google_Service_Webmasters($client);
    $siteUrl = 'YOUR_SITE_URL';
    $request = new Google_Service_Webmasters_SearchAnalyticsQueryRequest();
    $request->setStartDate('30daysAgo');
    $request->setEndDate('today');
    $request->setDimensions(['query']);
    $request->setRowLimit(5);
    $response = $webmasters->searchanalytics->query($siteUrl, $request);
    $rows = $response->getRows();
    $labels = [];
    $values = [];
    foreach ($rows as $row) {
        $labels[] = $row->getKeys()[0];
        $values[] = $row->getClicks();
    }
    return [
        'queries' => [
            'labels' => $labels,
            'values' => $values
        ]
    ];
}
$analytics_data = fetch_google_analytics_data();
$search_console_data = fetch_google_search_console_data();
echo json_encode([
    'analytics' => $analytics_data,
    'search_console' => $search_console_data
]);
?>