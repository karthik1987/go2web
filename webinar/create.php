<?php
/**
 * Create Webinar Page
 */

session_start();
require_once '../config.php';
require_once '../Webinar.php';

Config::load('../.env');

$webinarModel = new Webinar();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    if (empty($_POST['name'])) {
        $errors[] = 'Name is required';
    }
    if (empty($_POST['event_date'])) {
        $errors[] = 'Event date is required';
    }
    
    if (empty($errors)) {
        try {
            // Create webinar
            $data = [
                'name' => $_POST['name'],
                'description' => $_POST['description'] ?? '',
                'event_date' => $_POST['event_date'],
                'event_duration' => $_POST['event_duration'] ?? 60
            ];
            
            $webinar = $webinarModel->create($data);
            
            // Optionally create in GoToWebinar immediately
            if (isset($_POST['create_in_gtw']) && $_POST['create_in_gtw'] === '1') {
                try {
                    $webinarModel->createInGoToWebinar($webinar['id']);
                    $_SESSION['message'] = 'Webinar created and synced to GoToWebinar successfully!';
                } catch (Exception $e) {
                    $_SESSION['message'] = 'Webinar created locally. Error syncing to GoToWebinar: ' . $e->getMessage();
                }
            } else {
                $_SESSION['message'] = 'Webinar created successfully!';
            }
            
            header('Location: ../index.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error creating webinar: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Webinar - GoToWebinar Manager</title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: #fff;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #2c3e50;
            font-size: 28px;
        }
        
        .back-link {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
            display: inline-block;
            margin-bottom: 10px;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        input[type="text"],
        input[type="datetime-local"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        input:focus,
        textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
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
        
        .btn-secondary {
            background: #95a5a6;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <a href="../index.php" class="back-link">← Back to Webinars</a>
            <h1>Create New Webinar</h1>
        </header>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <strong>Please fix the following errors:</strong>
                <ul style="margin-top: 10px; margin-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Webinar Name *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                           placeholder="e.g., Introduction to Digital Marketing">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" 
                              placeholder="Provide details about your webinar..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    <div class="help-text">This will be shown to potential attendees</div>
                </div>
                
                <div class="form-group">
                    <label for="event_date">Event Date & Time *</label>
                    <input type="datetime-local" id="event_date" name="event_date" required
                           value="<?php echo htmlspecialchars($_POST['event_date'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="event_duration">Duration (minutes)</label>
                    <input type="number" id="event_duration" name="event_duration" 
                           value="<?php echo htmlspecialchars($_POST['event_duration'] ?? '60'); ?>"
                           min="15" max="480" step="15">
                    <div class="help-text">How long will the webinar last?</div>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" id="create_in_gtw" name="create_in_gtw" value="1"
                           <?php echo (isset($_POST['create_in_gtw']) && $_POST['create_in_gtw'] === '1') ? 'checked' : ''; ?>>
                    <label for="create_in_gtw" style="margin-bottom: 0;">Create in GoToWebinar immediately</label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Create Webinar</button>
                    <a href="../index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
