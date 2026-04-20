<?php

require_once __DIR__ . '/../controllers/EmployeesController.php';

$router->add('GET', '/employees', ['EmployeesController', 'index'], [['JsonResponse', 'handle']]);
$router->add('GET', '/employees/:id', ['EmployeesController', 'show'], [['JsonResponse', 'handle']]);
$router->add('POST', '/employees', ['EmployeesController', 'store'], [['JsonResponse', 'handle']]);
$router->add('PUT', '/employees/:id', ['EmployeesController', 'update'], [['JsonResponse', 'handle']]);
$router->add('DELETE', '/employees/:id', ['EmployeesController', 'destroy'], [['JsonResponse', 'handle']]);