<?php
// This is the main entry point for the application. It sets up the router, loads middleware, and includes route definitions. 
// The index.php file is responsible for handling all incoming requests and directing them to the appropriate controllers based on the defined routes. It also includes a simple logging middleware to log each request to a file and the server's error log.
require_once __DIR__ . '/../config/env.php';
loadEnv(realpath(__DIR__ . '/../config/.env'));

require_once __DIR__ . '/../core/Router.php';
require_once __DIR__ . '/../middlewares/Logger.php';
require_once __DIR__ . '/../middlewares/JsonResponse.php';
 
// This object will: store routes, store middleware, handle requests and run middleware and route handlers
$router = new Router();

// Global middleware (like app.use()) Runs on every single request—no exceptions.
// use() method is called to register the Logger::handle method function in router.php
$router->use('Logger::handle');


// Load routes
require_once __DIR__ . '/../routes/employees.php';

// For testing, you can set these superglobals to simulate a request.
// $_SERVER['REQUEST_METHOD'] = 'GET';
// $_SERVER['REQUEST_URI'] = '/employees';

// Run app - this will process the incoming request and send a response based on the defined routes and middleware . Runs the function run() in router.php
$router->run();
// exit;
?>
<!DOCTYPE html>
<html>
<head>
  <title>Employees API Tester</title>
   <!-- <base href="/php_davegray/16backendRouters/public/"> -->
    <link rel="stylesheet" href="./css/styles.css"  />
</head>
<body>

  <h1>Employees API Tester</h1>

  <!-- GET all -->
  <button onclick="getEmployees()">GET All Employees</button>
  <pre id="output"></pre>
  <hr>

  <!-- GET one -->
  <input id="getId" placeholder="Employee ID">
  <button onclick="getEmployee()">GET By ID</button>

  <hr>

  <!-- CREATE -->
  <h3>Create Employee</h3>
  <input id="firstName" placeholder="First Name">
  <input id="lastName" placeholder="Last Name">
  <button onclick="createEmployee()">POST Create</button>

  <hr>

  <!-- UPDATE -->
  <h3>Update Employee</h3>
  <input id="updateId" placeholder="ID">
  <input id="updateFirst" placeholder="First Name">
  <input id="updateLast" placeholder="Last Name">
  <button onclick="updateEmployee()">PUT Update</button>

  <hr>

  <!-- DELETE -->
  <h3>Delete Employee</h3>
  <input id="deleteId" placeholder="ID">
  <button onclick="deleteEmployee()">DELETE</button>

<script src="./js/app.js"></script>



</body>
</html>