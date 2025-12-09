<?php

include("include/db.php");
// Loop for 50 iterations to insert dummy data
for ($i = 0; $i < 50; $i++) {
    // Get the highest existing patient_id
    $query = "SELECT MAX(patient_id) AS max_id FROM patient";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $next_id = ($row['max_id'] ?? 0) + 1;

    // Generate random dummy data
    $name = 'patient' . $next_id;
    $email = 'patient' . $next_id . '@gmail.com';
    $phone = str_pad(rand(1, 99999999999), 11, '0', STR_PAD_LEFT);
    $password = '1234';
    $confirm_password = '1234';
    $years_ago = rand(25, 60); // Randomly select a number of years between 25 and 60
    $birthdate = date('Y-m-d', strtotime("-$years_ago years"));
    $blood_groups = ["A+", "A-", "B+", "B-", "O+", "O-", "AB+", "AB-"];
    $blood_group = $blood_groups[rand(0, count($blood_groups) - 1)];

    // Randomly select address components
    $streets = [
        "Elm St",
        "Oak Ave",
        "Maple Rd",
        "Pine Blvd",
        "Birch Dr",
        "Cedar Ln",
        "Ash Ct",
        "Willow Way",
        "Cherry St",
        "Peach Ave"
    ];
    $cities = ["Springfield", "Rivertown", "Greenfield", "Lakeview", "Hilltop", "Sunnydale", "Pineville", "Milltown", "Fairview", "Rockport"];
    $states = ["IL", "TX", "CA", "NY", "FL", "OH", "PA", "MI", "CO", "AZ"];
    $street = $streets[rand(0, count($streets) - 1)];
    $city = $cities[rand(0, count($cities) - 1)];
    $state = $states[rand(0, count($states) - 1)];
    $zip = rand(10000, 99999);  // Generate a random 5-digit zip code
    $address = "$street, $city, $state $zip";

    // Randomly assign health conditions and gender
    $high_bp = rand(0, 1); // High blood pressure
    $diabetes = rand(0, 1); // Diabetes
    $genders = ["Male", "Female"];
    $gender = $genders[rand(0, count($genders) - 1)];

    // Initialize errors array
    $errors = [];

    // Check if any required field is empty
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password) || empty($birthdate) || empty($blood_group) || empty($address) || empty($gender)) {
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
        $query = "SELECT * FROM patient WHERE email = ?";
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

        $insert_query = "INSERT INTO patient (name, email, phone, password, birthdate, blood_group, address, high_bp, diabetes, gender) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("ssssssssss", $name, $email, $phone, $hashed_password, $birthdate, $blood_group, $address, $high_bp, $diabetes, $gender);

        if ($insert_stmt->execute()) {
            echo "Patient $i added successfully!<br>";
        } else {
            echo 'Error: ' . $insert_stmt->error . '<br>';
        }
    }
}
