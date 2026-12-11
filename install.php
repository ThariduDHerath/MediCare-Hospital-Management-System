<?php
// install.php
session_start();
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    $host = $_POST['host'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $dbname = $_POST['dbname'];
    
    // Test database connection
    try {
        $conn = new PDO("mysql:host=$host", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if it doesn't exist
        $conn->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
        $conn->exec("USE `$dbname`");
        
        // Store credentials in session for next step
        $_SESSION['db_host'] = $host;
        $_SESSION['db_username'] = $username;
        $_SESSION['db_password'] = $password;
        $_SESSION['db_name'] = $dbname;
        
        // Move to next step
        header('Location: install.php?step=2');
        exit();
    } catch(PDOException $e) {
        $error = "Connection failed: " . $e->getMessage();
    }
}

// Handle database installation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $host = $_SESSION['db_host'];
    $username = $_SESSION['db_username'];
    $password = $_SESSION['db_password'];
    $dbname = $_SESSION['db_name'];
    
    try {
        $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Read and execute SQL file
        $sql = file_get_contents('sql/hospital_db.sql');
        $conn->exec($sql);
        
        $success = "Database installed successfully!";
        
        // Create config file
        $configContent = "<?php
\$host = '$host';
\$dbname = '$dbname';
\$username = '$username';
\$password = '$password';

try {
    \$pdo = new PDO(\"mysql:host=\$host;dbname=\$dbname\", \$username, \$password);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException \$e) {
    die(\"Could not connect to the database: \" . \$e->getMessage());
}
?>";
        
        if (file_put_contents('config/database.php', $configContent)) {
            $success .= " Configuration file created successfully!";
        } else {
            $error .= " Failed to create configuration file. Please check file permissions.";
        }
        
        // Move to final step
        header('Location: install.php?step=3');
        exit();
    } catch(PDOException $e) {
        $error = "Installation failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management System - Installation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .installation-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .step {
            text-align: center;
            flex: 1;
            padding: 10px;
            border-bottom: 3px solid #dee2e6;
            color: #6c757d;
        }
        .step.active {
            border-bottom-color: #0d6efd;
            color: #0d6efd;
            font-weight: bold;
        }
        .step.completed {
            border-bottom-color: #198754;
            color: #198754;
        }
    </style>
</head>
<body class="bg-light">
    <div class="installation-container">
        <h1 class="text-center mb-4">Hospital Management System Installation</h1>
        
        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'completed' : ''; echo $step == 1 ? ' active' : ''; ?>">
                Database Configuration
            </div>
            <div class="step <?php echo $step >= 2 ? 'completed' : ''; echo $step == 2 ? ' active' : ''; ?>">
                Installation
            </div>
            <div class="step <?php echo $step >= 3 ? 'completed' : ''; echo $step == 3 ? ' active' : ''; ?>">
                Complete
            </div>
        </div>
        
        <!-- Error/Success Messages -->
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <!-- Step 1: Database Configuration -->
        <?php if ($step === 1): ?>
        <div class="card">
            <div class="card-header">
                <h3>Step 1: Database Configuration</h3>
            </div>
            <div class="card-body">
                <p>Please provide your MySQL database credentials. The installer will create the database and tables automatically.</p>
                <form method="POST" action="install.php?step=1">
                    <div class="mb-3">
                        <label for="host" class="form-label">Database Host</label>
                        <input type="text" class="form-control" id="host" name="host" value="localhost" required>
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label">Database Username</label>
                        <input type="text" class="form-control" id="username" name="username" value="root" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Database Password</label>
                        <input type="password" class="form-control" id="password" name="password">
                    </div>
                    <div class="mb-3">
                        <label for="dbname" class="form-label">Database Name</label>
                        <input type="text" class="form-control" id="dbname" name="dbname" value="hospital_db" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Test Connection & Continue</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Step 2: Installation -->
        <?php if ($step === 2): ?>
        <div class="card">
            <div class="card-header">
                <h3>Step 2: Install Database</h3>
            </div>
            <div class="card-body">
                <p>The system is ready to install the database. Click the button below to create all necessary tables and initial data.</p>
                <div class="alert alert-info">
                    <strong>Database Details:</strong><br>
                    Host: <?php echo $_SESSION['db_host']; ?><br>
                    Database: <?php echo $_SESSION['db_name']; ?><br>
                    Username: <?php echo $_SESSION['db_username']; ?>
                </div>
                <form method="POST" action="install.php?step=2">
                    <button type="submit" class="btn btn-success">Install Database</button>
                    <a href="install.php?step=1" class="btn btn-secondary">Go Back</a>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Step 3: Complete -->
        <?php if ($step === 3): ?>
        <div class="card">
            <div class="card-header">
                <h3>Step 3: Installation Complete</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-success">
                    <h4>✅ Installation Successful!</h4>
                    <p>The Hospital Management System has been successfully installed.</p>
                </div>
                
                <div class="mb-4">
                    <h5>Default Login Credentials:</h5>
                    <div class="alert alert-warning">
                        <strong>Username:</strong> admin<br>
                        <strong>Password:</strong> password
                    </div>
                    <p class="text-danger">Please change the default password after your first login.</p>
                </div>
                
                <div class="mb-4">
                    <h5>Next Steps:</h5>
                    <ol>
                        <li>Delete or rename the <code>install.php</code> file for security reasons</li>
                        <li>Navigate to the <a href="login.php">login page</a> to access the system</li>
                        <li>Add doctors, nurses, receptionists, and other staff members</li>
                        <li>Start managing patients and appointments</li>
                    </ol>
                </div>
                
                <div class="d-grid gap-2">
                    <a href="login.php" class="btn btn-primary btn-lg">Go to Login Page</a>
                    <a href="../" class="btn btn-secondary">View Website</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="mt-4 text-center text-muted">
            <p>Hospital Management System &copy; <?php echo date('Y'); ?></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>