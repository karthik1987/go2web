<?php
/**
 * Main Entry Point
 * Displays list of webinars and handles navigation
 */

require_once 'config.php';
require_once 'Webinar.php';
require_once 'GoToWebinarClient.php';

// Load configuration
Config::load();

// Initialize
$webinarModel = new Webinar();
$gotoClient = new GoToWebinarClient();

// Handle messages
$message = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['message'], $_SESSION['error']);

// Get webinars
try {
    $webinars = $webinarModel->getAll();
} catch (Exception $e) {
    $error = "Error loading webinars: " . $e->getMessage();
    $webinars = [];
}

// Check authentication status
$isAuthenticated = $gotoClient->isAuthenticated();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoToWebinar Manager</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: #fff;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        h1 {
            color: #2c3e50;
            font-size: 28px;
        }
        
        .auth-status {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }
        
        .status-indicator.connected {
            background: #27ae60;
        }
        
        .status-indicator.disconnected {
            background: #e74c3c;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #229954;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-warning {
            background: #f39c12;
        }
        
        .btn-warning:hover {
            background: #d68910;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .actions {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        
        table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        thead {
            background: #34495e;
            color: white;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
        }
        
        tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-badge.synced {
            background: #d4edda;
            color: #155724;
        }
        
        .status-badge.local {
            background: #fff3cd;
            color: #856404;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
        }
        
        .empty-state h2 {
            color: #7f8c8d;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #95a5a6;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🎯 GoToWebinar Manager</h1>
            <div class="auth-status">
                <span class="status-indicator <?php echo $isAuthenticated ? 'connected' : 'disconnected'; ?>"></span>
                <span><?php echo $isAuthenticated ? 'Connected' : 'Not Connected'; ?></span>
                <?php if (!$isAuthenticated): ?>
                    <a href="oauth/authorize.php" class="btn btn-small btn-warning">Connect to GoToWebinar</a>
                <?php endif; ?>
            </div>
        </header>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (!$isAuthenticated): ?>
            <div class="alert alert-warning">
                ⚠️ You need to connect to GoToWebinar to sync webinars and register users. 
                <a href="oauth/authorize.php">Click here to connect</a>
            </div>
        <?php endif; ?>
        
        <div class="actions">
            <a href="webinar/create.php" class="btn btn-success">+ Create New Webinar</a>
        </div>
        
        <?php if (count($webinars) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Event Date</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($webinars as $webinar): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($webinar['name']); ?></strong><br>
                                <small style="color: #7f8c8d;">
                                    <?php echo htmlspecialchars(substr($webinar['description'], 0, 80)); ?>
                                    <?php echo strlen($webinar['description']) > 80 ? '...' : ''; ?>
                                </small>
                            </td>
                            <td><?php echo date('M j, Y g:i A', strtotime($webinar['event_date'])); ?></td>
                            <td><?php echo $webinar['event_duration']; ?> min</td>
                            <td>
                                <?php if ($webinar['gotowebinar_key']): ?>
                                    <span class="status-badge synced">✓ Synced</span>
                                <?php else: ?>
                                    <span class="status-badge local">Local Only</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="webinar/view.php?id=<?php echo $webinar['id']; ?>" class="btn btn-small">View</a>
                                    <a href="webinar/edit.php?id=<?php echo $webinar['id']; ?>" class="btn btn-small">Edit</a>
                                    <?php if (!$webinar['gotowebinar_key'] && $isAuthenticated): ?>
                                        <a href="webinar/sync.php?id=<?php echo $webinar['id']; ?>&action=create" 
                                           class="btn btn-small btn-success"
                                           onclick="return confirm('Create this webinar in GoToWebinar?')">
                                            Push to GTW
                                        </a>
                                    <?php endif; ?>
                                    <a href="webinar/delete.php?id=<?php echo $webinar['id']; ?>" 
                                       class="btn btn-small btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this webinar?')">
                                        Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <h2>No Webinars Yet</h2>
                <p>Get started by creating your first webinar</p>
                <a href="webinar/create.php" class="btn btn-success">Create First Webinar</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
