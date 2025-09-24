<?php
session_start();

// --------------------
// Database connection
// --------------------
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // your DB name
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// --------------------
// Handle POST request
// --------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = $conn->real_escape_string($_POST['fullname']);
    $email = $conn->real_escape_string($_POST['email']);
    $username = $conn->real_escape_string($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT); // secure hash

    // Insert query (adjust table/columns to your schema)
    $sql = "INSERT INTO users (fullname, email, username, password) 
            VALUES ('$fullname', '$email', '$username', '$password')";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "User registered successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>User Registration</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex items-center justify-center min-h-screen bg-gradient-to-r from-green-400 to-blue-500">
  <div class="bg-white shadow-2xl rounded-2xl w-full max-w-md p-8">
    <h2 class="text-2xl font-bold text-center text-green-600 mb-6">User Registration</h2>

    <form id="registerForm" class="space-y-4">
      <div>
        <label class="block text-sm font-medium">Full Name</label>
        <input type="text" id="fullname" class="w-full px-4 py-2 mt-1 border rounded-lg focus:ring-2 focus:ring-green-500" required />
      </div>
      <div>
        <label class="block text-sm font-medium">Email</label>
        <input type="email" id="email" class="w-full px-4 py-2 mt-1 border rounded-lg focus:ring-2 focus:ring-green-500" required />
      </div>
      <div>
        <label class="block text-sm font-medium">Username</label>
        <input type="text" id="username" class="w-full px-4 py-2 mt-1 border rounded-lg focus:ring-2 focus:ring-green-500" required />
      </div>
      <div>
        <label class="block text-sm font-medium">Password</label>
        <input type="password" id="password" class="w-full px-4 py-2 mt-1 border rounded-lg focus:ring-2 focus:ring-green-500" required />
      </div>
      <button type="submit" class="w-full py-2 font-semibold text-white bg-green-600 rounded-lg hover:bg-green-700">Register</button>
    </form>

    <p class="mt-4 text-sm text-center">
      Already have an account? 
      <a href="login.html" class="text-green-600 hover:underline">Login here</a>
    </p>
  </div>

  <script>
    document.getElementById("registerForm").addEventListener("submit", (e) => {
      e.preventDefault();

      const fullname = document.getElementById("fullname").value;
      const email = document.getElementById("email").value;
      const username = document.getElementById("username").value;
      const password = document.getElementById("password").value;

      // ✅ Demo only — replace with backend PHP call
      if (fullname && email && username && password) {
        alert("User registered successfully!");
        window.location.href = "login.html";
      } else {
        alert("Please fill in all fields!");
      }
    });
  </script>
</body>
</html>
