<?php
/**
 * View Webinar Details Page
 */

session_start();
require_once '../config.php';
require_once '../Webinar.php';

Config::load('../.env');

if (!isset($_GET['id'])) {
    header('Location: ../index.php');
    exit;
}

$webinarModel = new Webinar();

try {
    $webinar = $webinarModel->getById($_GET['id']);
    if (!$webinar) {
        $_SESSION['error'] = 'Webinar not found';
        header('Location: ../index.php');
        exit;
    }
    
    $registrants = $webinarModel->getRegistrants($_GET['id']);
} catch (Exception $e) {
    $_SESSION['error'] = 'Error loading webinar: ' . $e->getMessage();
    header('Location: ../index.php');
    exit;
}

$message = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['message'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($webinar['name']); ?> - GoToWebinar Manager</title>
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .back-link {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        .webinar-header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .webinar-meta {
            display: flex;
            gap: 30px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        
        .meta-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .meta-value {
            font-size: 16px;
            color: #2c3e50;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 13px;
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
        
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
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
        
        .btn-warning {
            background: #f39c12;
        }
        
        .btn-warning:hover {
            background: #d68910;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section h2 {
            color: #2c3e50;
            font-size: 20px;
            margin-bottom: 20px;
        }
        
        .description {
            color: #555;
            line-height: 1.8;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        
        th {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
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
        
        .register-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus {
            outline: none;
            border-color: #3498db;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="../index.php" class="back-link">← Back to Webinars</a>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="webinar-header">
            <h1><?php echo htmlspecialchars($webinar['name']); ?></h1>
            
            <div class="webinar-meta">
                <div class="meta-item">
                    <span class="meta-label">Event Date</span>
                    <span class="meta-value"><?php echo date('F j, Y', strtotime($webinar['event_date'])); ?></span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Time</span>
                    <span class="meta-value"><?php echo date('g:i A', strtotime($webinar['event_date'])); ?></span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Duration</span>
                    <span class="meta-value"><?php echo $webinar['event_duration']; ?> minutes</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Status</span>
                    <span class="meta-value">
                        <?php if ($webinar['gotowebinar_key']): ?>
                            <span class="status-badge synced">✓ Synced with GoToWebinar</span>
                        <?php else: ?>
                            <span class="status-badge local">Local Only</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            
            <div class="actions">
                <a href="edit.php?id=<?php echo $webinar['id']; ?>" class="btn">Edit Webinar</a>
                <?php if (!$webinar['gotowebinar_key']): ?>
                    <a href="sync.php?id=<?php echo $webinar['id']; ?>&action=create" 
                       class="btn btn-success"
                       onclick="return confirm('Create this webinar in GoToWebinar?')">
                        Push to GoToWebinar
                    </a>
                <?php else: ?>
                    <a href="sync.php?id=<?php echo $webinar['id']; ?>&action=sync" 
                       class="btn btn-warning"
                       onclick="return confirm('Sync updates to GoToWebinar?')">
                        Sync Changes
                    </a>
                <?php endif; ?>
                <a href="delete.php?id=<?php echo $webinar['id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to delete this webinar?')">
                    Delete
                </a>
            </div>
        </div>
        
        <div class="section">
            <h2>Description</h2>
            <div class="description">
                <?php if (!empty($webinar['description'])): ?>
                    <?php echo nl2br(htmlspecialchars($webinar['description'])); ?>
                <?php else: ?>
                    <p style="color: #7f8c8d;">No description provided</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="section">
            <h2>Register New Attendee</h2>
            <?php if ($webinar['gotowebinar_key']): ?>
                <form action="register.php" method="POST" class="register-form">
                    <input type="hidden" name="webinar_id" value="<?php echo $webinar['id']; ?>">
                    
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-success">Register Attendee</button>
                    </div>
                </form>
            <?php else: ?>
                <p style="color: #7f8c8d;">This webinar must be synced to GoToWebinar before you can register attendees.</p>
                <a href="sync.php?id=<?php echo $webinar['id']; ?>&action=create" class="btn btn-success" style="margin-top: 15px;">
                    Push to GoToWebinar
                </a>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2>Registered Attendees (<?php echo count($registrants); ?>)</h2>
            
            <?php if (count($registrants) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Registered At</th>
                            <th>Join URL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrants as $registrant): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($registrant['first_name'] . ' ' . $registrant['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($registrant['email']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($registrant['registered_at'])); ?></td>
                                <td>
                                    <?php if ($registrant['join_url']): ?>
                                        <a href="<?php echo htmlspecialchars($registrant['join_url']); ?>" 
                                           target="_blank" class="btn btn-small">View Link</a>
                                    <?php else: ?>
                                        <span style="color: #7f8c8d;">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No attendees registered yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
