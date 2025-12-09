<?php
include("include/db.php"); // Include your database connection

// Define the date range
$startDate = strtotime('2024-01-01'); // Start date (e.g., 1st Jan 2024)
$endDate = strtotime('2025-07-31');   // End date (e.g., 31st Dec 2024)

// Loop through each day in the range
for ($currentDate = $startDate; $currentDate <= $endDate; $currentDate = strtotime('+1 day', $currentDate)) {
    $date = date('Y-m-d', $currentDate); // Format the current date
    $status = ($currentDate >= time()) ? 'booked' : 'done'; // Set status based on the date

    // Loop through each doctor
    for ($doctor_id = 1; $doctor_id <= 25; $doctor_id++) {
        // Fetch the `spec_id` for the doctor
        $spec_query = "SELECT spec_id FROM doctor WHERE doctor_id = '$doctor_id'";
        $spec_result = $conn->query($spec_query);
        if ($spec_result && $spec_row = $spec_result->fetch_assoc()) {
            $spec_id = $spec_row['spec_id'];
        } else {
            echo "Error fetching spec_id for doctor $doctor_id: " . $conn->error . "<br>";
            continue;
        }

        // Select random timeslot IDs for this doctor (leave some slots blank)
        $timeslot_ids = range(1, 12);
        shuffle($timeslot_ids);
        $selected_slots = array_slice($timeslot_ids, 0, rand(3, 8)); // Randomly select 3 to 8 timeslots

        // Assign appointments for selected timeslots
        foreach ($selected_slots as $timeslot_id) {
            // Select a random patient
            $patient_id = rand(1, 100);

            // Fetch genders of the doctor and patient
            $doctor_gender_query = "SELECT gender FROM doctor WHERE doctor_id = '$doctor_id'";
            $doctor_gender_result = $conn->query($doctor_gender_query);
            $doctor_gender_row = $doctor_gender_result->fetch_assoc();
            $doctor_gender = $doctor_gender_row['gender'];

            $patient_gender_query = "SELECT gender FROM patient WHERE patient_id = '$patient_id'";
            $patient_gender_result = $conn->query($patient_gender_query);
            $patient_gender_row = $patient_gender_result->fetch_assoc();
            $patient_gender = $patient_gender_row['gender'];

            // Skip if genders don't match
            if ($doctor_gender !== $patient_gender) {
                continue;
            }

            // Enforce the gender-specific condition for `spec_id = 7`
            if ($spec_id == 7 && $patient_gender !== 'female') {
                continue; // Skip if the patient is not female and the doctor's spec_id is 7
            }

            // Check if the patient already has an appointment at the same date and time
            $check_patient_query = "SELECT COUNT(*) FROM appointment WHERE patient_id = '$patient_id' AND date = '$date' AND timeslot_id = '$timeslot_id'";
            $check_patient_result = $conn->query($check_patient_query);
            $check_patient_row = $check_patient_result->fetch_row();

            // Check if the doctor is already booked at the same date and time
            $check_doctor_query = "SELECT COUNT(*) FROM appointment WHERE doctor_id = '$doctor_id' AND date = '$date' AND timeslot_id = '$timeslot_id'";
            $check_doctor_result = $conn->query($check_doctor_query);
            $check_doctor_row = $check_doctor_result->fetch_row();
            $query = "SELECT MAX(appointment_id) AS max_id FROM appointment";
            $result = $conn->query($query);
            $row = $result->fetch_assoc();
            $last_appointment_id = $row['max_id'] + 1;
            // Skip if there's a conflict
            if ($check_patient_row[0] > 0 || $check_doctor_row[0] > 0) {
                continue;
            }

            // Generate a random booking datetime before the appointment date
            $random_days_before = rand(0, floor(($currentDate - $startDate) / (60 * 60 * 24))); // Random number of days before the appointment date
            $booking_day = strtotime("-$random_days_before days", $currentDate); // Random day before the appointment date
            $booking_time = rand(0, 86399); // Random time of the day (seconds in a day)

            $booking_datetime = date('Y-m-d H:i:s', strtotime("+$booking_time seconds", $booking_day)); // Full datetime including time

            // Insert the appointment with booking_date
            $query = "INSERT INTO appointment (doctor_id, patient_id, spec_id, date, timeslot_id, status, booking_date)
                      VALUES ('$doctor_id', '$patient_id', '$spec_id', '$date', '$timeslot_id', '$status', '$booking_datetime')";

            if ($conn->query($query) === TRUE) {
                echo "Appointment $last_appointment_id  inserted successfully for doctor $doctor_id on $date at timeslot $timeslot_id with booking date $booking_datetime.<br>";
            } else {
                echo "Error inserting appointment for doctor $doctor_id: " . $conn->error . "<br>";
            }
        }
    }
}

// Close the connection
$conn->close();
