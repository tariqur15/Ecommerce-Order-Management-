<?php
// Start output buffering to prevent "headers already sent" errors during the redirect
ob_start();
include "db.php";

$message = ""; // Variable to hold any error messages

if(isset($_POST['signup'])){
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // SECURITY FIX: Using Prepared Statements to prevent SQL Injection
    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    
    if($stmt) {
        // 'sss' means we are binding 3 strings
        $stmt->bind_param("sss", $name, $email, $password);
        
        if($stmt->execute()){
            // REDIRECT: Send the user to login.php on success
            header("Location: login.php");
            exit(); 
        } else {
            $message = "Error creating account. This email may already be registered.";
        }
        $stmt->close();
    } else {
        $message = "Database error. Please try again later.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <style>
        /* Base Reset & Typography */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            /* Smooth, modern background */
            background-color: #f3f4f6; 
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: #333;
        }

        /* Centered Form Card */
        .signup-container {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 400px;
        }

        .signup-container h2 {
            text-align: center;
            margin-bottom: 24px;
            color: #1f2937;
            font-size: 28px;
            font-weight: 600;
        }

        /* Input Fields */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.2s ease-in-out;
            background-color: #f9fafb;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        /* Submit Button */
        button {
            width: 100%;
            background-color: #3b82f6;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease-in-out;
            margin-top: 8px;
        }

        button:hover {
            background-color: #2563eb;
        }

        /* Error Message Banner */
        .error-message {
            color: #b91c1c;
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        /* Login Redirect Link */
        .login-link {
            text-align: center;
            margin-top: 24px;
            font-size: 14px;
            color: #6b7280;
        }

        .login-link a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="signup-container">
    <h2>Create Account</h2>

    <?php if(!empty($message)): ?>
        <div class="error-message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <input name="name" type="text" placeholder="Full Name" required autocomplete="name">
        </div>
        <div class="form-group">
            <input name="email" type="email" placeholder="Email Address" required autocomplete="email">
        </div>
        <div class="form-group">
            <input name="password" type="password" placeholder="Password" required autocomplete="new-password">
        </div>
        
        <button type="submit" name="signup">Sign Up</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Log in</a>
    </div>
</div>

</body>
</html>
<?php 
// Flush output buffer
ob_end_flush(); 
?>