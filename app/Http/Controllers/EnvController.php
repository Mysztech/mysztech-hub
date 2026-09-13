<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Http\Request;

class EnvController extends Controller
{
    /**
     * The password required to access environment variables
     * You can change this to any password you want
     */
    private $accessPassword = 'env123!@#MTS2025';

    /**
     * Show login form or environment variables based on authentication
     *
     * @param Request $request
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function showEnvVariables(Request $request)
    {
        // Handle logout
        if ($request->input('logout')) {
            $request->session()->forget('env_access_password');
            return redirect()->to($request->url());
        }

        // Check if password is provided and correct
        $password = $request->input('password');
        $sessionPassword = $request->session()->get('env_access_password');

        if (!$password && !$sessionPassword) {
            return $this->showLoginForm();
        }

        if ($password) {
            if ($password !== $this->accessPassword) {
                return $this->showLoginForm('Incorrect password. Please try again.');
            }
            // Store password in session for subsequent requests
            $request->session()->put('env_access_password', $password);
        } elseif ($sessionPassword !== $this->accessPassword) {
            return $this->showLoginForm('Session expired. Please login again.');
        }

        // Get all environment variables
        $envVariables = $_ENV;

        // Also get from getenv() to catch any additional variables
        $additionalEnvVars = [];
        foreach (array_keys($envVariables) as $key) {
            $value = getenv($key);
            if ($value !== false && $value !== $envVariables[$key]) {
                $additionalEnvVars[$key] = $value;
            }
        }

        // Merge both arrays
        $allEnvVariables = array_merge($envVariables, $additionalEnvVars);

        // Sort alphabetically for better readability
        ksort($allEnvVariables);

        // Create HTML output
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Environment Variables</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .env-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .env-table th,
        .env-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            word-break: break-all;
        }
        .env-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #495057;
        }
        .env-table tr:hover {
            background-color: #f8f9fa;
        }
        .env-key {
            font-weight: bold;
            color: #007bff;
            min-width: 200px;
        }
        .env-value {
            font-family: monospace;
            background-color: #f8f9fa;
            padding: 4px 8px;
            border-radius: 4px;
            max-width: 600px;
            overflow-wrap: break-word;
        }
        .sensitive {
            background-color: #fff3cd;
            color: #856404;
        }
        .count {
            text-align: center;
            margin-bottom: 20px;
            color: #6c757d;
        }
        .search-box {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div style="text-align: right; margin-bottom: 10px;">
            <a href="?logout=1" style="background-color: #dc3545; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; font-size: 14px;">🔓 Logout</a>
        </div>
        <h1>Environment Variables</h1>
        <div class="count">Total Variables: ' . count($allEnvVariables) . '</div>
        
        <input type="text" id="searchBox" class="search-box" placeholder="Search environment variables..." onkeyup="filterTable()">
        
        <table class="env-table" id="envTable">
            <thead>
                <tr>
                    <th>Variable Name</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($allEnvVariables as $key => $value) {
            // Check if this might be sensitive data
            $isSensitive = $this->isSensitiveKey($key);
            $sensitiveClass = $isSensitive ? 'sensitive' : '';

            // Convert value to string and handle null values
            $displayValue = $value === null ? 'null' : (string) $value;

            // Truncate very long values for display
            if (strlen($displayValue) > 500) {
                $displayValue = substr($displayValue, 0, 500) . '... (truncated)';
            }

            $html .= '<tr>
                <td class="env-key ' . $sensitiveClass . '">' . htmlspecialchars($key) . '</td>
                <td class="env-value ' . $sensitiveClass . '">' . htmlspecialchars($displayValue) . '</td>
            </tr>';
        }

        $html .= '</tbody>
        </table>
    </div>

    <script>
        function filterTable() {
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById("searchBox");
            filter = input.value.toUpperCase();
            table = document.getElementById("envTable");
            tr = table.getElementsByTagName("tr");

            for (i = 1; i < tr.length; i++) {
                td = tr[i].getElementsByTagName("td")[0];
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }
    </script>
</body>
</html>';

        return response($html);
    }

    /**
     * Check if an environment variable key might contain sensitive information
     *
     * @param string $key
     * @return bool
     */
    private function isSensitiveKey($key)
    {
        $sensitiveKeywords = [
            'password',
            'secret',
            'key',
            'token',
            'api',
            'auth',
            'credential',
            'private',
            'secure',
            'salt',
            'hash',
            'signature',
            'client_secret',
            'access_token',
            'refresh_token',
            'jwt',
            'oauth'
        ];

        $keyLower = strtolower($key);

        foreach ($sensitiveKeywords as $keyword) {
            if (strpos($keyLower, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Show the login form for accessing environment variables
     *
     * @param string|null $error
     * @return Response
     */
    private function showLoginForm($error = null)
    {
        $errorMessage = $error ? '<div class="error-message">' . htmlspecialchars($error) . '</div>' : '';

        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Environment Variables - Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .login-title {
            color: #333;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: bold;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: bold;
        }
        .form-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        .form-input:focus {
            outline: none;
            border-color: #667eea;
        }
        .login-button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .login-button:hover {
            transform: translateY(-2px);
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .info-text {
            color: #666;
            font-size: 14px;
            margin-top: 20px;
        }
        .logout-link {
            margin-top: 15px;
        }
        .logout-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        .logout-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1 class="login-title">🔒 Environment Variables Access</h1>
        
        ' . $errorMessage . '
        
        <form method="GET" action="">
            <div class="form-group">
                <label for="password" class="form-label">Enter Password:</label>
                <input type="password" id="password" name="password" class="form-input" required autofocus>
            </div>
            
            <button type="submit" class="login-button">Access Environment Variables</button>
        </form>
        
        <div class="info-text">
            This page displays sensitive server environment variables.<br>
            Access is restricted to authorized personnel only.
        </div>
        
        <div class="logout-link">
            <a href="?logout=1">Clear Session</a>
        </div>
    </div>
</body>
</html>';

        return response($html);
    }
}
