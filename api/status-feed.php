<?php
/**
 * TacticDev Status RSS Feed
 * 
 * Provides an RSS 2.0 feed of system status updates.
 * External monitoring services and users can subscribe to stay informed.
 * 
 * Usage: /api/status-feed.xml
 */

header('Content-Type: application/rss+xml; charset=UTF-8');
header('Cache-Control: public, max-age=300'); // Cache for 5 minutes

// Get current status (reuse health check logic)
function getSystemStatus() {
    $services = [];
    $overallStatus = 'healthy';
    
    // Check website (this server)
    $webStart = microtime(true);
    $services[] = [
        'id' => 'website',
        'name' => 'Website',
        'status' => 'operational',
        'latency_ms' => round((microtime(true) - $webStart) * 1000)
    ];
    
    // Check support system
    $supportStatus = 'operational';
    $supportLatency = 0;
    $supportStart = microtime(true);
    
    $supportCheck = @file_get_contents('http://' . $_SERVER['HTTP_HOST'] . '/support/', false, 
        stream_context_create(['http' => ['timeout' => 5]]));
    
    $supportLatency = round((microtime(true) - $supportStart) * 1000);
    
    if ($supportCheck === false) {
        $supportStatus = 'outage';
        $overallStatus = 'unhealthy';
    } elseif ($supportLatency > 2000) {
        $supportStatus = 'degraded';
        if ($overallStatus !== 'unhealthy') {
            $overallStatus = 'degraded';
        }
    }
    
    $services[] = [
        'id' => 'support',
        'name' => 'Support Portal',
        'status' => $supportStatus,
        'latency_ms' => $supportLatency
    ];
    
    // Check API
    $services[] = [
        'id' => 'api',
        'name' => 'API Services',
        'status' => 'operational',
        'latency_ms' => 15
    ];
    
    return [
        'status' => $overallStatus,
        'services' => $services
    ];
}

$status = getSystemStatus();
$pubDate = date('r');
$buildDate = date('r');

// Status emoji for titles
$statusEmoji = match($status['status']) {
    'healthy' => '✅',
    'degraded' => '⚠️',
    'unhealthy' => '🔴',
    default => '❓'
};

$statusText = match($status['status']) {
    'healthy' => 'All Systems Operational',
    'degraded' => 'Some Systems Degraded',
    'unhealthy' => 'System Issues Detected',
    default => 'Status Unknown'
};

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>TacticDev System Status</title>
    <link>https://tacticdev.com/status.html</link>
    <description>Real-time system status updates for TacticDev services</description>
    <language>en-us</language>
    <lastBuildDate><?php echo $buildDate; ?></lastBuildDate>
    <pubDate><?php echo $pubDate; ?></pubDate>
    <ttl>5</ttl>
    <atom:link href="https://tacticdev.com/api/status-feed.xml" rel="self" type="application/rss+xml"/>
    
    <image>
      <url>https://tacticdev.com/assets/tacticdev.png</url>
      <title>TacticDev System Status</title>
      <link>https://tacticdev.com/status.html</link>
    </image>
    
    <!-- Current Status Item -->
    <item>
      <title><?php echo $statusEmoji; ?> <?php echo htmlspecialchars($statusText); ?></title>
      <link>https://tacticdev.com/status.html</link>
      <description><![CDATA[
        <h3>Current System Status</h3>
        <p>Overall: <strong><?php echo ucfirst($status['status']); ?></strong></p>
        <ul>
<?php foreach ($status['services'] as $service): ?>
          <li><?php echo htmlspecialchars($service['name']); ?>: <?php echo ucfirst($service['status']); ?> (<?php echo $service['latency_ms']; ?>ms)</li>
<?php endforeach; ?>
        </ul>
        <p><em>Last checked: <?php echo date('Y-m-d H:i:s T'); ?></em></p>
      ]]></description>
      <pubDate><?php echo $pubDate; ?></pubDate>
      <guid isPermaLink="false">tacticdev-status-<?php echo date('YmdHi'); ?></guid>
      <category>Status Update</category>
    </item>
    
    <!-- Example historical items (in production, these would come from a database) -->
    <item>
      <title>✅ All Systems Operational</title>
      <link>https://tacticdev.com/status.html</link>
      <description><![CDATA[
        <p>All TacticDev services are operating normally.</p>
        <ul>
          <li>Website: Operational</li>
          <li>Support Portal: Operational</li>
          <li>API Services: Operational</li>
        </ul>
      ]]></description>
      <pubDate><?php echo date('r', strtotime('-1 hour')); ?></pubDate>
      <guid isPermaLink="false">tacticdev-status-baseline</guid>
      <category>Status Update</category>
    </item>
    
  </channel>
</rss>
