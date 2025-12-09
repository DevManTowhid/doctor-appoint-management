<?php

include("include/db.php");

// Check for database connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Loop for 5 iterations to insert dummy data for doctors
for ($i = 0; $i < 4; $i++) {
    // Get the highest existing doctor_id
    $query = "SELECT MAX(admin_id) AS max_id FROM admin";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $next_id = ($row['max_id'] ?? 0) + 1;

    // Generate random dummy data
    $name = 'admin' . $next_id;
    $email = 'admin' . $next_id . '@example.com';
    $phone = str_pad(rand(1, 99999999999), 11, '0', STR_PAD_LEFT);
    $password = '1234';
    $confirm_password = '1234';

    $blood_groups = ["A+", "A-", "B+", "B-", "O+", "O-", "AB+", "AB-"];
    $blood_group = $blood_groups[rand(0, count($blood_groups) - 1)];

    // Randomly select address components
    $streets = [
        "Main St",
        "Second Ave",
        "Third Blvd",
        "Park Rd",
        "Oak St",
        "Pine Ln",
        "Maple Ct",
        "Cedar Way",
        "Walnut St",
        "Birch Ave"
    ];
    $cities = ["Metropolis", "Gotham", "Star City", "Central City", "Coast City", "Hill Valley", "Riverdale", "Springwood", "Raccoon City", "Sunnydale"];
    $states = ["CA", "NY", "TX", "FL", "IL", "PA", "OH", "MI", "CO", "AZ"];
    $street = $streets[rand(0, count($streets) - 1)];
    $city = $cities[rand(0, count($cities) - 1)];
    $state = $states[rand(0, count($states) - 1)];
    $zip = rand(10000, 99999);  // Generate a random 5-digit zip code
    $address = "$street, $city, $state $zip";

    // Randomly assign gender and specialization
    $genders = ["Male", "Female"];
    $gender = $genders[rand(0, count($genders) - 1)];
    $specializations = [1, 2, 3, 4, 5, 6];  // Example spec_id values for various specialties
    // $spec_id = $specializations[rand(0, count($specializations) - 1)];

    // Initialize errors array
    $errors = [];

    // Check if any required field is empty
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password) || empty($blood_group) || empty($address) || empty($gender)) {
        $errors[] = 'All fields are required.';
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }

    // Check if password and confirm password match
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // Check if email already exists
    if (empty($errors)) {
        $query = "SELECT * FROM admin WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $errors[] = 'Email already exists.';
        }
    }

    // If no errors, proceed to insert data
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $insert_query = "INSERT INTO admin (name, email, phone, password, blood_group, address, gender) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("sssssss", $name, $email, $phone, $hashed_password, $blood_group, $address, $gender);

        if ($insert_stmt->execute()) {
            echo "admin $i added successfully!<br>";
        } else {
            echo 'Error: ' . $insert_stmt->error . '<br>';
        }
    }
}
