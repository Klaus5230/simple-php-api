<?php


// go up one directory and load the database config (which also loads env variables)
require_once __DIR__ . '/../config/database.php';

// Controller = handles HTTP requests and returns responses (MVC pattern)
class EmployeesController {

    // Returns the path to the JSON file (single source of truth for file storage)
    private static function filePath() {
        return __DIR__ . '/../data/employees.json';
    }

    // Read JSON file → convert to PHP associative array
    private static function getData() {
        return json_decode(file_get_contents(self::filePath()), true);
    }

    // Save PHP array → back to JSON file
    private static function saveData($data) {
        file_put_contents(
            self::filePath(),
            json_encode($data, JSON_PRETTY_PRINT) // readable formatting
        );
    }

    // Read raw HTTP request body (used for POST/PUT)
    private static function getInput() {
        return json_decode(file_get_contents("php://input"), true);
    }

    // =========================
    // GET /employees
    // =========================
    // called from route file employees.php
    public static function index() {

        // Get employees from JSON file
        $fileData = self::getData();

        // Get employees from database
        $db = Database::connect();
        $stmt = $db->query("SELECT * FROM employees");
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Combine both sources into one response
        $combined = [
            "file" => $fileData,
            "database" => $employees
        ];

        echo json_encode($combined);
        return; // stop execution
    }

    // =========================
    // GET /employees/:id
    // =========================
    public static function show($id) {
        $response = [];

        // ---- DATABASE LOOKUP ----
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([$id]);

        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee) {
            $response['database'] = $employee;
        } else {
            $response['database_error'] = "Employee not found in database";
        }

        // ---- FILE LOOKUP ----
        $employees = self::getData();

        $fileMatch = array_values(
            array_filter($employees, fn($e) => $e['id'] == $id)
        );

        if (!empty($fileMatch)) {
            $response['file'] = $fileMatch[0];
        } else {
            $response['file_error'] = "Employee not found in file";
        }

        // ---- STATUS CODE ----
        if (!isset($response['database']) && !isset($response['file'])) {
            http_response_code(404);
        } else {
            http_response_code(200);
        }

        echo json_encode($response);


    }

    // =========================
    // POST /employees (CREATE)
    // =========================
    public static function store() {
        // initialize response array
            $response = [
                "database" => [
                    "success" => false,
                    "data" => null,
                    "error" => null
                ],
                "file" => [
                    "success" => false,
                    "data" => null,
                    "error" => null
                ]
            ];

        // =========================
        // DATABASE INSERT
        // =========================
        try {
            $db = Database::connect();

            $input = json_decode(file_get_contents("php://input"), true);

            $stmt = $db->prepare(
                "INSERT INTO employees (firstname, lastname) VALUES (?, ?)"
            );

            $executed = $stmt->execute([
                $input['firstname'] ?? null,
                $input['lastname'] ?? null
            ]);

            if ($executed) {
                $response["database"]["success"] = true;
                $response["database"]["data"] = [
                    "message" => "Employee created",
                    "id" => $db->lastInsertId()
                ];
            } else {
                $response["database"]["error"] = "Insert failed";
            }

        } catch (Exception $e) {
            $response["database"]["error"] = $e->getMessage();
        }

        // =========================
        // FILE INSERT
        // =========================
        try {
            $employees = self::getData();
            $input = self::getInput();

            $newEmployee = [
                "id" => self::generateId($employees),
                "firstname" => $input['firstname'] ?? null,
                "lastname" => $input['lastname'] ?? null
            ];

            $employees[] = $newEmployee;

            $saved = self::saveData($employees);

            if ($saved !== false) {
                $response["file"]["success"] = true;
                $response["file"]["data"] = $newEmployee;
            } else {
                $response["file"]["error"] = "File save failed";
            }

        } catch (Exception $e) {
            $response["file"]["error"] = $e->getMessage();
        }

        // =========================
        // FINAL RESPONSE
        // =========================
        if ($response["database"]["success"] && $response["file"]["success"]) {
            http_response_code(201); // Created
        } elseif (!$response["database"]["success"] && !$response["file"]["success"]) {
            http_response_code(500); // Total failure
        } else {
            http_response_code(207); // Partial success (Multi-Status)
        }

        echo json_encode($response);
    }


    

    // =========================
    // PUT /employees/:id (UPDATE)
    // =========================
    public static function update($id) {
    
        // ---- DATABASE UPDATE (DYNAMIC) ----
        $db = Database::connect();
        $input = json_decode(file_get_contents("php://input"), true);

        $fields = [];
        $values = [];

        // Build query dynamically
        if (!empty($input['firstname'])) {
            $fields[] = "firstname = ?";
            $values[] = $input['firstname'];
        }

        if (!empty($input['lastname'])) {
            $fields[] = "lastname = ?";
            $values[] = $input['lastname'];
        }

        // ❗ Nothing to update
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(["message" => "No valid fields provided for update"]);
            return;
        }

        // Build final query
        $sql = "UPDATE employees SET " . implode(", ", $fields) . " WHERE id = ?";
        $values[] = $id;

        $stmt = $db->prepare($sql);
        $stmt->execute($values);

        // Result handling
        if ($stmt->rowCount() > 0) {
            $databaseResult = [
                "message" => "Employee with ID $id updated"
            ];
        } else {
            $databaseResult = [
                "message" => "Employee with ID $id not found or no changes made"
            ];
        }


    // ---- FILE UPDATE ----
        $employees = self::getData();
        $fileResult = null;

        foreach ($employees as &$employee) {
            if ($employee['id'] == $id) {

                $employee['firstname'] = $input['firstname'] ?? $employee['firstname'];
                $employee['lastname']  = $input['lastname'] ?? $employee['lastname'];

                self::saveData($employees);

                $fileResult = $employee;
                break; // stop looping once found
            }
        }

        if ($fileResult === null) {
            $fileResult = [
                "message" => "Employee with ID $id not found in file"
            ];
        }

        // ---- RESPONSE ----
        $notFoundDb   = ($stmt->rowCount() === 0);
        $notFoundFile = (isset($fileResult['message'])); // means it's an error message

        if ($notFoundDb || $notFoundFile) {
            http_response_code(404);
        }

        echo json_encode([
            "fileUpdateResult" => $fileResult,
            "databaseUpdateResult" => $databaseResult
        ]);


    }

    // =========================
    // DELETE /employees/:id
    // =========================
    public static function destroy($id) {

        // ---- DATABASE DELETE ----
        $db = Database::connect();

        $stmt = $db->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$id]);

        $dbDeleted = $stmt->rowCount() > 0;


      
        // ---- FILE DELETE ----
        $employees = self::getData();

        $filtered = []; // remaining employees
      
       $deletedEmployee = null; // deleted employee

        foreach ($employees as $e) {
            if ($e['id'] == $id) {
                $deletedEmployee = $e; //  deleted record removed from file
                continue;
            }
            $filtered[] = $e;
        }

        $fileDeleted = $deletedEmployee !== null;
        if ($fileDeleted) {
            self::saveData(array_values($filtered));
        }


        // ---- RESPONSE ----
        $response = [
            "database" => [
                 "id" => $id,
                "deleted" => $dbDeleted
            ],
            "file" => [
                "deleted" => $fileDeleted,
                "employee" => $deletedEmployee
            ]
        ];

        // Decide status
        if (!$dbDeleted && !$fileDeleted) {
            http_response_code(404);
        } else {
            http_response_code(200);
        }
    
        echo json_encode($response);
    }

      


    // =========================
    // Helper: Generate unique ID for JSON file
    // =========================
    private static function generateId($employees) {

        // Extract all IDs
        $ids = array_column($employees, 'id');

        // Return next ID
        return $ids ? max($ids) + 1 : 1;
    }
}