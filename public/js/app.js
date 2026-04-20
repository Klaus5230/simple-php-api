const API = "/php_davegray/16SimpleSqlWebsite/public/employees";

// helper to show output function in employeesController.php
function show(data) {
	document.getElementById("output").textContent = JSON.stringify(data, null, 2);
}

async function getEmployees() {
	//sends an HTTP request (GET by default) to route file in employees.php
	// and route calls function index() in employeesController.php
	const res = await fetch(API);
	// reads the body of the response and parses it. Now data is a JavaScript object/array
	const data = await res.json();
	// console.log("Raw response:", data);
	show(data);
}

async function getEmployee() {
	const id = document.getElementById("getId").value;

	const res = await fetch(`${API}/${id}`);
	const data = await res.json();
	show(data);
}

async function createEmployee() {
	const data = {
		firstname: document.getElementById("firstName").value,
		lastname: document.getElementById("lastName").value,
	};

	const res = await fetch(API, {
		method: "POST",
		headers: {
			"Content-Type": "application/json",
		},
		body: JSON.stringify(data),
	});

	show(await res.json());
}

async function updateEmployee() {
	const id = document.getElementById("updateId").value;

	const data = {
		firstname: document.getElementById("updateFirst").value,
		lastname: document.getElementById("updateLast").value,
	};

	const res = await fetch(`${API}/${id}`, {
		method: "PUT",
		headers: {
			"Content-Type": "application/json",
		},
		body: JSON.stringify(data),
	});

	show(await res.json());
}

async function deleteEmployee() {
	const id = document.getElementById("deleteId").value;

	const res = await fetch(`${API}/${id}`, {
		method: "DELETE",
	});

	show(await res.json());
}
