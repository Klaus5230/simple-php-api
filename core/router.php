<?php
// This is the main entry point for the application. It sets up the router, loads middleware, and includes route definitions. 
// The index.php file is responsible for handling all incoming requests and directing them to the appropriate controllers based on the defined routes. It also includes a simple logging middleware to log each request to a file and the server's error log.

// The Router class is a simple implementation of a routing system. It allows you to define routes with specific HTTP methods and paths, and associate them with handler functions. It also supports middleware, which can be applied globally or to specific routes. The run() method processes incoming requests, matches them against the defined routes, and executes the appropriate handlers and middleware.

class Router {
    // $routes → stores all registered routes (GET, POST, etc.)
    private $routes = [];
    // $middlewares → stores all registered middleware functions
    private $middlewares = [];

    // use() → registers a global middleware function that runs on every request.
    // called in index.php to register the Logger::handle method function in router.php
    public function use($callback) {
        $this->middlewares[] = $callback;
    }

    // add() → registers a route with a specific HTTP method and path, along with a handler function and optional middleware.
    // called in routes/employees.php to define routes for employee-related operations, each with the JsonResponse::handle middleware to set the response content type to JSON.
  public function add($method, $path, $handler, $middlewares = []) {
    $this->routes[] = [
        'method' => $method,
        'path' => $path,
        'handler' => $handler,
        'middlewares' => $middlewares
    ];
}


public function run() {
// Get the Request URI and HTTP method from the server variables. The URI is parsed to remove any query parameters, and the base path of the application is stripped from the URI to get the relevant path for routing. The method is used to match against the defined routes.
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    $base = '/php_davegray/16SimpleSqlWebsite/public';

// Does this string begin with another string? Does $uri start with $base?
    if (str_starts_with($uri, $base)) {
        // Start cutting $uri right after the base path ends
        $uri = substr($uri, strlen($base));
    }

    $uri = '/' . trim($uri, '/');
   

    $method = $_SERVER['REQUEST_METHOD'];

    // Global middleware
    foreach ($this->middlewares as $mw) {
        call_user_func($mw);
    }

    foreach ($this->routes as $route) {

    // /:\w+/ matches any segment in the path that starts with a colon followed by one or more word characters 
    // ([^/]+) captures the value of that segment ( ) → capture group, [^/] → match anything except /, + → match one or more of the preceding token. So, :id in a route like /employees/:id would be replaced with ([^/]+) to capture the actual ID value from the URI when a request is made to that route.
        $pattern = "#^" . preg_replace('/:\w+/', '([^/]+)', $route['path']) . "$#";
      
        // Match Route ,remove the first element of $matches which is the full match, leaving only the captured groups (like :id) to be passed as arguments to the handler function.
        if ($route['method'] === $method && preg_match($pattern, $uri, $matches)) {
            array_shift($matches);
            
        // Route middleware - runs only for this specific route defined in routes/employees.php
           if (!empty($route['middlewares'])) {

                foreach ($route['middlewares'] as $mw) {
                    if (is_callable($mw)) {
                        call_user_func($mw);
                    } else {
                        throw new Exception("Invalid middleware");
                    }
                }
        }

            call_user_func_array($route['handler'], $matches);

            exit;
        }
    }

   if($uri !== '/') {
    http_response_code(404);
    echo json_encode(["message" => "Not Found"]);
   }  
}
}