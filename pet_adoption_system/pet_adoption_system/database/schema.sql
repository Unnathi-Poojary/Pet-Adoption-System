-- Pet Adoption System Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS pet_adoption_system;
USE pet_adoption_system;

-- Users table for regular users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admin table for admin users
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Pets table
CREATE TABLE pets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    species VARCHAR(50) NOT NULL, -- dog, cat, bird, etc.
    breed VARCHAR(100),
    age INT, -- age in months
    gender ENUM('Male', 'Female') NOT NULL,
    size ENUM('Small', 'Medium', 'Large') NOT NULL,
    color VARCHAR(50),
    description TEXT,
    health_status TEXT,
    vaccination_status ENUM('Complete', 'Partial', 'None') DEFAULT 'None',
    image_url VARCHAR(255),
    is_available BOOLEAN DEFAULT TRUE,
    is_registered BOOLEAN DEFAULT FALSE, -- for admin to track registration status
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Adoptions table
CREATE TABLE adoptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pet_id INT NOT NULL,
    adoption_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') DEFAULT 'Pending',
    store_visit_scheduled BOOLEAN DEFAULT FALSE,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE
);

-- Store information table
CREATE TABLE store_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    opening_hours TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO admin (username, email, password, full_name) VALUES
('admin', 'admin@petadoption.com', 'admin123', 'System Administrator');

-- Insert store information
INSERT INTO store_info (name, address, phone, email, opening_hours) VALUES 
('Happy Paws Adoption Center', '123 Pet Street, Animal City, AC 12345', '+1-555-0123', 'info@happypaws.com', 'Monday-Friday: 9:00 AM - 6:00 PM, Saturday: 10:00 AM - 4:00 PM, Sunday: Closed');

-- Insert sample pets (12 pets total - 6 dogs and 6 cats)
INSERT INTO pets (name, species, breed, age, gender, size, color, description, health_status, vaccination_status, image_url, is_registered) VALUES
-- Dogs (6 pets)
('Buddy', 'dog', 'Golden Retriever', 24, 'Male', 'Large', 'Golden', 'Friendly and energetic dog, great with kids and other pets. Loves playing fetch and swimming.', 'Excellent health, regular checkups completed', 'Complete', 'assets/images/dog/1.jpg', TRUE),
('Charlie', 'dog', 'Beagle', 12, 'Male', 'Medium', 'Brown and White', 'Young and playful beagle, very social and loves walks. Great with children and other dogs.', 'Excellent health', 'Complete', 'assets/images/dog/2.jpg', FALSE),
('Max', 'dog', 'German Shepherd', 48, 'Male', 'Large', 'Black and Tan', 'Well-trained guard dog, loyal and protective. Needs experienced owner with large yard.', 'Good health, hip dysplasia monitoring', 'Complete', 'assets/images/dog/3.jpg', FALSE),
('Rocky', 'dog', 'Bulldog', 36, 'Male', 'Medium', 'Brindle', 'Calm and gentle bulldog, perfect for apartment living. Loves lounging and short walks.', 'Good health, breathing monitored', 'Complete', 'assets/images/dog/4.jpg', TRUE),
('Daisy', 'dog', 'Labrador', 18, 'Female', 'Large', 'Yellow', 'Sweet and gentle lab, excellent with children. Loves water and retrieving games.', 'Excellent health, spayed', 'Complete', 'assets/images/dog/5.jpg', TRUE),
('Rex', 'dog', 'Border Collie', 30, 'Male', 'Medium', 'Black and White', 'Highly intelligent and active dog. Needs mental stimulation and regular exercise.', 'Excellent health', 'Partial', 'assets/images/dog/6.jpg', FALSE),

-- Cats (6 pets)
('Luna', 'cat', 'Persian', 18, 'Female', 'Medium', 'White', 'Calm and affectionate cat, loves to cuddle and play with toys. Perfect lap cat.', 'Good health, spayed', 'Complete', 'assets/images/cat/1.jpg', TRUE),
('Bella', 'cat', 'Siamese', 36, 'Female', 'Medium', 'Cream and Brown', 'Mature cat, very intelligent and vocal. Good with quiet households.', 'Good health, minor dental work needed', 'Partial', 'assets/images/cat/2.jpg', TRUE),
('Whiskers', 'cat', 'Maine Coon', 60, 'Male', 'Large', 'Gray', 'Large, gentle giant. Very calm and good with children. Senior cat with lots of love to give.', 'Senior cat, arthritis management', 'Complete', 'assets/images/cat/3.jpg', TRUE),
('Mittens', 'cat', 'Domestic Shorthair', 24, 'Female', 'Small', 'Calico', 'Playful and curious cat, loves climbing and exploring. Great mouser and companion.', 'Excellent health, spayed', 'Complete', 'assets/images/cat/4.jpg', FALSE),
('Shadow', 'cat', 'Russian Blue', 42, 'Male', 'Medium', 'Blue-Gray', 'Quiet and reserved cat, very loyal to his family. Prefers calm environments.', 'Good health, neutered', 'Complete', 'assets/images/cat/5.jpg', FALSE),
('Ginger', 'cat', 'Orange Tabby', 15, 'Female', 'Medium', 'Orange', 'Young and energetic cat, loves playing with toys and chasing laser pointers.', 'Excellent health, spayed', 'Partial', 'assets/images/cat/6.jpg', TRUE);

-- Create indexes for better performance
CREATE INDEX idx_pets_species ON pets(species);
CREATE INDEX idx_pets_available ON pets(is_available);
CREATE INDEX idx_pets_registered ON pets(is_registered);
CREATE INDEX idx_adoptions_user ON adoptions(user_id);
CREATE INDEX idx_adoptions_pet ON adoptions(pet_id);
CREATE INDEX idx_adoptions_status ON adoptions(status);
