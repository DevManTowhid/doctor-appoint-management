<?php

include("include/db.php");

// Check for database connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Define constants and initial values
$specializations = range(3, 3); // Updated range for spec_id 1 to 19
$min_doctors_per_specialty = 2;
$total_doctors_required = 2;
$male_to_female_ratio = 1; // 1:1 ratio for male to female

// Initialize an array to track the count of male and female doctors per specialty
$doctor_count = array_fill_keys($specializations, ['male' => 0, 'female' => 0]);
$current_total_doctors = 0;




// Generate data until the total number of doctors reaches 80
while ($current_total_doctors < $total_doctors_required) {
    // Query to fetch the maximum doctor_id
    $query = "SELECT MAX(doctor_id) AS max_id FROM doctor";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $last_doctor_id = $row['max_id'] + 1;

    // Generate random dummy data
    $name = 'doctor' . ($last_doctor_id); // Correct concatenation
    $email = 'doctor' . ($last_doctor_id) . '@example.com'; // Correct concatenation

    $phone = str_pad(rand(1, 99999999999), 11, '0', STR_PAD_LEFT);
    $password = '1234';
    $confirm_password = '1234';

    $blood_groups = ["A+", "A-", "B+", "B-", "O+", "O-", "AB+", "AB-"];
    $blood_group = $blood_groups[rand(0, count($blood_groups) - 1)];

    $streets = ["Main St", "Second Ave", "Third Blvd", "Park Rd", "Oak St", "Pine Ln", "Maple Ct", "Cedar Way", "Walnut St", "Birch Ave"];
    $cities = ["Metropolis", "Gotham", "Star City", "Central City", "Coast City", "Hill Valley", "Riverdale", "Springwood", "Raccoon City", "Sunnydale"];
    $states = ["CA", "NY", "TX", "FL", "IL", "PA", "OH", "MI", "CO", "AZ"];
    $street = $streets[rand(0, count($streets) - 1)];
    $city = $cities[rand(0, count($cities) - 1)];
    $state = $states[rand(0, count($states) - 1)];
    $zip = rand(10000, 99999);
    $address = "$street, $city, $state $zip";

    $spec_id = $specializations[rand(0, count($specializations) - 1)];
    $gender = "Male";

    // Assign gender based on conditions
    if ($spec_id === 6) {
        $gender = "Female"; // Spec ID 15 must be female
    } else {
        $male_count = $doctor_count[$spec_id]['male'];
        $female_count = $doctor_count[$spec_id]['female'];

        // Maintain a 2:1 ratio of male to female
        if ($female_count < floor($male_count / $male_to_female_ratio)) {
            $gender = "Female";
        }
    }

    // Check if the specialty still requires more doctors
    $total_doctors_in_specialty = $doctor_count[$spec_id]['male'] + $doctor_count[$spec_id]['female'];
    if ($total_doctors_in_specialty >= $min_doctors_per_specialty && $current_total_doctors >= $total_doctors_required) {
        continue;
    }

    // Initialize errors array
    $errors = [];

    // Check if any required field is empty
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password) || empty($blood_group) || empty($address) || empty($gender) || empty($spec_id)) {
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
        $query = "SELECT * FROM doctor WHERE email = ?";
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

        $insert_query = "INSERT INTO doctor (name, email, phone, password, blood_group, address, gender, spec_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("sssssssi", $name, $email, $phone, $hashed_password, $blood_group, $address, $gender, $spec_id);

        if ($insert_stmt->execute()) {
            echo "Doctor with spec_id $spec_id ($gender) added successfully!<br>";
            $doctor_count[$spec_id][strtolower($gender)]++; // Increment the count
            $current_total_doctors++;
        } else {
            echo 'Error: ' . $insert_stmt->error . '<br>';
        }
    }
}

echo "Total $total_doctors_required doctors have been added successfully.<br>";
