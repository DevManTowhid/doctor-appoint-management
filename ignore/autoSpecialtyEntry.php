<?php

include("include/db.php");

// Check for database connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// List of specialties to be added
$outpatientSpecialtiesBD = [
    "Cardiology",             // Heart-related diseases and conditions
    "Dermatology",            // Skin-related issues
    "Endocrinology",          // Hormonal disorders like diabetes, thyroid
    "Gastroenterology",       // Digestive system disorders
    "Neurology",              // Nervous system disorders like strokes, epilepsy
    "Nephrology",             // Kidney-related conditions
    "Oncology",               // Cancer treatment and consultations
    "Pulmonology",            // Respiratory issues, lung diseases
    "Rheumatology",           // Joint disorders, arthritis
    "General Surgery",        // Minor surgeries, wound care, checkups
    "Otorhinolaryngology (ENT)", // Ear, nose, and throat conditions
    "Plastic Surgery",        // Cosmetic and reconstructive surgery
    "Urology",                // Urinary tract and male reproductive health
    "Pediatrics",             // Child healthcare and development
    "Obstetrics and Gynecology (OB-GYN)", // Women's health, pregnancy care
    "Psychiatry",             // Mental health care and counseling
    "Ophthalmology",          // Eye-related issues and vision care
    "Radiology",              // Imaging for diagnostic purposes
    "Pathology",              // Diagnostic tests and lab results
    "Family Medicine",        // Primary care, general health check-ups
    "Occupational Medicine", // Work-related health issues
    "Community Medicine",    // Public health and preventive care
    "Infectious Disease",    // Treatment of infectious diseases like TB, malaria, etc.
    "Diabetology",            // Management of diabetes
    "Neonatology",            // Care for newborn babies
    "Hepatology",             // Liver-related diseases
    "Maternal and Child Health", // Care for mothers and children
    "Nutrition and Dietetics", // Diet and nutrition consultations
    "Emergency Medicine",     // Acute conditions, first aid
    "Allergy and Immunology", // Allergy testing and treatment
    "Sports Medicine",        // Treatment of sports-related injuries
    "Pain Medicine",          // Management of chronic pain
    "Palliative Care"         // Care for terminally ill patients
];


foreach ($outpatientSpecialtiesBD as $specialty) {
    // Check if the specialty already exists
    $query = "SELECT spec_id FROM specialization WHERE category = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $specialty);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        // Specialty does not exist, insert it
        $insertQuery = "INSERT INTO specialization (category) VALUES (?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("s", $specialty);

        if ($insertStmt->execute()) {
            echo "Specialty '$specialty' added successfully!<br>";
        } else {
            echo "Error inserting specialty '$specialty': " . $insertStmt->error . "<br>";
        }
    } else {
        echo "Specialty '$specialty' already exists.<br>";
    }
}

$conn->close();
